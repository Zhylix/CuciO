<?php

namespace App\Services;

use App\Exceptions\PaymentRequiredException;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Models\Washer;
use App\Rules\IndonesianPlateNumber;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    private const MAX_INVOICE_RETRY_ATTEMPTS = 5;

    private const WASH_STATUS_ORDER = [
        'waiting' => 0,
        'washing' => 1,
        'ready' => 2,
        'completed' => 3,
    ];

    protected ?CarbonInterface $invoiceBusinessDate = null;

    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function create(array $data, User $cashier): Transaction
    {
        $idempotencyKey = isset($data['idempotency_key']) && is_string($data['idempotency_key']) && trim($data['idempotency_key']) !== ''
            ? substr(trim($data['idempotency_key']), 0, 64)
            : null;

        if ($idempotencyKey !== null) {
            $existing = Transaction::withTrashed()
                ->where('idempotency_key', $idempotencyKey)
                ->where('cashier_id', $cashier->id)
                ->first();
            if ($existing) {
                return $existing->load(['items', 'customer', 'vehicleType', 'washer', 'cashier']);
            }
        }

        $washStatus = $data['wash_status'] ?? 'waiting';
        $isPaid = ($data['payment_status'] ?? 'unpaid') === 'paid';
        $allowUnpaidCompletion = (bool) ($data['allow_unpaid_completion'] ?? false);
        $reason = isset($data['reason']) ? trim((string) $data['reason']) : null;

        if ($washStatus === 'completed' && ! $isPaid) {
            $this->authorizeAndValidateUnpaidCompletion(
                actor: $cashier,
                transaction: null,
                allowUnpaidCompletion: $allowUnpaidCompletion,
                reason: $reason
            );
        }

        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return DB::transaction(function () use ($data, $cashier, $washStatus, $isPaid, $allowUnpaidCompletion, $reason, $idempotencyKey): Transaction {
                    $vehicleTypeId = ! empty($data['vehicle_type_id']) ? (int) $data['vehicle_type_id'] : null;
                    $vehicleType = $vehicleTypeId ? VehicleType::with('basePriceService')->find($vehicleTypeId) : null;

                    $rawItems = $data['items'] ?? [];
                    $services = Service::with('servicePrices')
                        ->whereIn('id', collect($rawItems)->pluck('service_id'))
                        ->get()
                        ->keyBy('id');

                    $subtotal = 0;
                    $lineItems = [];

                    if ($vehicleType && (int) $vehicleType->price > 0) {
                        $vtPrice = (int) $vehicleType->price;
                        $subtotal += $vtPrice;

                        $lineItems[] = [
                            'service_id' => null,
                            'washer_id' => $data['washer_id'] ?? null,
                            'service_name' => 'Cuci '.$vehicleType->name,
                            'unit_price' => $vtPrice,
                            'quantity' => 1,
                            'subtotal' => $vtPrice,
                        ];
                    }

                    foreach ($rawItems as $row) {
                        $service = $services->get($row['service_id']);
                        if (! $service) {
                            continue;
                        }

                        $qty = max(1, (int) ($row['quantity'] ?? 1));
                        $unitPrice = $this->resolveValidatedServicePrice($service, $vehicleTypeId, $vehicleType);
                        $lineSubtotal = $unitPrice * $qty;
                        $subtotal += $lineSubtotal;

                        $lineItems[] = [
                            'service_id' => $service->id,
                            'washer_id' => $row['washer_id'] ?? ($data['washer_id'] ?? null),
                            'service_name' => $service->name,
                            'unit_price' => $unitPrice,
                            'quantity' => $qty,
                            'subtotal' => $lineSubtotal,
                        ];
                    }

                    $grossPositiveSubtotal = $subtotal;
                    $totalDeductions = 0;

                    foreach ($data['custom_addons'] ?? [] as $addon) {
                        $addonName = isset($addon['name']) ? trim((string) $addon['name']) : '';
                        $addonPrice = max(0, (int) ($addon['price'] ?? 0));
                        $addonQty = max(1, (int) ($addon['quantity'] ?? 1));
                        $isDeduction = ($addon['type'] ?? 'addon') === 'deduction';

                        if ($addonName === '' || $addonPrice <= 0) {
                            continue;
                        }

                        $addonSubtotal = $addonPrice * $addonQty;

                        if ($isDeduction) {
                            $totalDeductions += $addonSubtotal;
                            $subtotal -= $addonSubtotal;

                            $lineItems[] = [
                                'service_id' => null,
                                'washer_id' => $addon['washer_id'] ?? ($data['washer_id'] ?? null),
                                'service_name' => $addonName,
                                'is_deduction' => true,
                                'unit_price' => -$addonPrice,
                                'quantity' => $addonQty,
                                'subtotal' => -$addonSubtotal,
                            ];
                        } else {
                            $grossPositiveSubtotal += $addonSubtotal;
                            $subtotal += $addonSubtotal;

                            $lineItems[] = [
                                'service_id' => null,
                                'washer_id' => $addon['washer_id'] ?? ($data['washer_id'] ?? null),
                                'service_name' => $addonName,
                                'is_deduction' => false,
                                'unit_price' => $addonPrice,
                                'quantity' => $addonQty,
                                'subtotal' => $addonSubtotal,
                            ];
                        }
                    }

                    if ($totalDeductions > $grossPositiveSubtotal) {
                        throw ValidationException::withMessages([
                            'custom_addons' => 'Total pengurangan harga tidak boleh melebihi subtotal layanan.',
                        ]);
                    }

                    $subtotal = max(0, $subtotal);

                    $discount = min($subtotal, max(0, (int) ($data['discount_amount'] ?? 0)));
                    $discountReason = isset($data['discount_reason']) ? trim((string) $data['discount_reason']) : null;
                    $this->authorizeAndValidateDiscount($cashier, $subtotal, $discount, $discountReason);
                    $discountApprovedBy = ($discount > 0 && $cashier->hasAnyRole(['owner', 'manager'])) ? $cashier->id : null;
                    $totalAmount = max(0, $subtotal - $discount);

                    $washer = ! empty($data['washer_id']) ? Washer::find($data['washer_id']) : null;
                    [$lineItems, $commission] = $this->allocateDiscountsAndCommissions(
                        $lineItems,
                        $subtotal,
                        $discount,
                        $totalAmount
                    );

                    $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
                    $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
                    if (! empty($data['transaction_at'])) {
                        $rawDate = trim((string) $data['transaction_at']);
                        $parsed = Carbon::parse($rawDate, $displayTimezone);
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1) {
                            $nowInDisplay = now($displayTimezone);
                            $parsed->setTime($nowInDisplay->hour, $nowInDisplay->minute, $nowInDisplay->second);
                        }
                        $transactionAt = $parsed->timezone($appTimezone);
                    } else {
                        $transactionAt = now();
                    }
                    $customerId = $data['customer_id'] ?? null;
                    $existingCustomer = $customerId ? Customer::find($customerId) : null;
                    $rawPlate = isset($data['plate_number']) ? trim((string) $data['plate_number']) : '';
                    $normalizedPlate = $rawPlate !== ''
                        ? (IndonesianPlateNumber::normalize($rawPlate) ?? strtoupper($rawPlate))
                        : ($existingCustomer?->plate_number ?: '-');

                    if (empty($customerId) && ! empty($data['save_as_customer'])) {
                        if ($normalizedPlate !== '-') {
                            $customer = Customer::firstOrCreate(
                                ['plate_number' => $normalizedPlate],
                                [
                                    'name' => ! empty($data['customer_name']) ? trim((string) $data['customer_name']) : $normalizedPlate,
                                    'phone' => ! empty($data['customer_phone']) ? trim((string) $data['customer_phone']) : null,
                                    'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                                    'visit_count' => 0,
                                ]
                            );
                        } else {
                            $customer = Customer::create([
                                'name' => ! empty($data['customer_name']) ? trim((string) $data['customer_name']) : 'Pelanggan',
                                'phone' => ! empty($data['customer_phone']) ? trim((string) $data['customer_phone']) : null,
                                'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                                'visit_count' => 0,
                            ]);
                        }
                        $customerId = $customer->id;
                    }

                    $this->invoiceBusinessDate = $transactionAt;
                    try {
                        $invoiceNumber = $this->generateInvoiceNumber();
                    } finally {
                        $this->invoiceBusinessDate = null;
                    }

                    $transaction = Transaction::create([
                        'invoice_number' => $invoiceNumber,
                        'idempotency_key' => $idempotencyKey,
                        'customer_id' => $customerId,
                        'customer_name' => $data['customer_name'] ?? null,
                        'plate_number' => $normalizedPlate,
                        'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                        'washer_id' => $washer?->id,
                        'cashier_id' => $cashier->id,
                        'wash_status' => $washStatus,
                        'payment_status' => $isPaid ? 'paid' : 'unpaid',
                        'payment_method' => $data['payment_method'] ?? 'cash',
                        'subtotal' => $subtotal,
                        'discount_amount' => $discount,
                        'discount_reason' => $discount > 0 ? $discountReason : null,
                        'discount_approved_by' => $discountApprovedBy,
                        'total_amount' => $totalAmount,
                        'washer_commission' => $commission,
                        'stock_deducted' => false,
                        'notes' => $data['notes'] ?? null,
                        'transaction_at' => $transactionAt,
                        'paid_at' => $isPaid ? $transactionAt : null,
                        'completed_at' => $washStatus === 'completed' ? $transactionAt : null,
                    ]);

                    foreach ($lineItems as $item) {
                        $transaction->items()->create($item);
                    }

                    if ($transaction->customer_id) {
                        Customer::whereKey($transaction->customer_id)->increment('visit_count');
                    }

                    $this->inventoryService->deductForTransaction($transaction, $cashier);

                    if ($washStatus === 'completed' && ! $isPaid && $allowUnpaidCompletion) {
                        $this->logUnpaidCompletionOverride($transaction, $cashier, (string) $reason);
                    }

                    if ($subtotal > 0 && $discount > (int) floor($subtotal * 0.20)) {
                        $this->logDiscountOverride($transaction, $cashier, $subtotal, $discount, (string) $discountReason);
                    }

                    return $transaction->load(['items', 'customer', 'vehicleType', 'washer', 'cashier']);
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($idempotencyKey !== null) {
                    $existing = Transaction::withTrashed()
                        ->where('idempotency_key', $idempotencyKey)
                        ->first();
                    if ($existing) {
                        return $existing->load(['items', 'customer', 'vehicleType', 'washer', 'cashier']);
                    }
                }

                if ($attempt >= self::MAX_INVOICE_RETRY_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }

    public function update(Transaction $transaction, array $data, User $actor): Transaction
    {
        if (! $actor->hasAnyRole(['owner', 'manager'])) {
            throw new AuthorizationException('Hanya Manager atau Owner yang dapat mengedit transaksi.');
        }

        $editReason = isset($data['edit_reason']) ? trim((string) $data['edit_reason']) : '';
        if (mb_strlen($editReason) < 5) {
            throw ValidationException::withMessages([
                'edit_reason' => 'Alasan koreksi transaksi wajib diisi minimal 5 karakter.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $data, $actor, $editReason): Transaction {
            $lockedTx = Transaction::withTrashed()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($lockedTx->voided_at !== null || $lockedTx->trashed()) {
                throw ValidationException::withMessages([
                    'edit_reason' => 'Tidak dapat mengedit transaksi yang sudah dibatalkan (void).',
                ]);
            }

            $before = [
                'transaction_at' => $lockedTx->transaction_at?->toIso8601String(),
                'plate_number' => $lockedTx->plate_number,
                'customer_id' => $lockedTx->customer_id,
                'customer_name' => $lockedTx->customer_name,
                'vehicle_type_id' => $lockedTx->vehicle_type_id,
                'washer_id' => $lockedTx->washer_id,
                'wash_status' => $lockedTx->wash_status,
                'payment_status' => $lockedTx->payment_status,
                'payment_method' => $lockedTx->payment_method,
                'subtotal' => (int) $lockedTx->subtotal,
                'discount_amount' => (int) $lockedTx->discount_amount,
                'total_amount' => (int) $lockedTx->total_amount,
                'washer_commission' => (int) $lockedTx->washer_commission,
                'notes' => $lockedTx->notes,
            ];

            $wasCompletedUnpaid = $lockedTx->wash_status === 'completed' && $lockedTx->payment_status !== 'paid';
            $oldCustomerId = $lockedTx->customer_id;

            $vehicleTypeId = ! empty($data['vehicle_type_id']) ? (int) $data['vehicle_type_id'] : null;
            $vehicleType = $vehicleTypeId ? VehicleType::with('basePriceService')->find($vehicleTypeId) : null;

            $rawItems = $data['items'] ?? [];
            $services = Service::with('servicePrices')
                ->whereIn('id', collect($rawItems)->pluck('service_id'))
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $lineItems = [];

            if ($vehicleType && (int) $vehicleType->price > 0) {
                $vtPrice = (int) $vehicleType->price;
                $subtotal += $vtPrice;

                $lineItems[] = [
                    'service_id' => null,
                    'washer_id' => $data['washer_id'] ?? null,
                    'service_name' => 'Cuci '.$vehicleType->name,
                    'is_deduction' => false,
                    'unit_price' => $vtPrice,
                    'quantity' => 1,
                    'subtotal' => $vtPrice,
                ];
            }

            foreach ($rawItems as $row) {
                $service = $services->get($row['service_id']);
                if (! $service) {
                    continue;
                }

                $qty = max(1, (int) ($row['quantity'] ?? 1));
                $unitPrice = $this->resolveValidatedServicePrice($service, $vehicleTypeId, $vehicleType);
                $lineSubtotal = $unitPrice * $qty;
                $subtotal += $lineSubtotal;

                $lineItems[] = [
                    'service_id' => $service->id,
                    'washer_id' => $row['washer_id'] ?? ($data['washer_id'] ?? null),
                    'service_name' => $service->name,
                    'is_deduction' => false,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $grossPositiveSubtotal = $subtotal;
            $totalDeductions = 0;

            foreach ($data['custom_addons'] ?? [] as $addon) {
                $addonName = isset($addon['name']) ? trim((string) $addon['name']) : '';
                $addonPrice = max(0, (int) ($addon['price'] ?? 0));
                $addonQty = max(1, (int) ($addon['quantity'] ?? 1));
                $isDeduction = ($addon['type'] ?? 'addon') === 'deduction';

                if ($addonName === '' || $addonPrice <= 0) {
                    continue;
                }

                $addonSubtotal = $addonPrice * $addonQty;

                if ($isDeduction) {
                    $totalDeductions += $addonSubtotal;
                    $subtotal -= $addonSubtotal;

                    $lineItems[] = [
                        'service_id' => null,
                        'washer_id' => $addon['washer_id'] ?? ($data['washer_id'] ?? null),
                        'service_name' => $addonName,
                        'is_deduction' => true,
                        'unit_price' => -$addonPrice,
                        'quantity' => $addonQty,
                        'subtotal' => -$addonSubtotal,
                    ];
                } else {
                    $grossPositiveSubtotal += $addonSubtotal;
                    $subtotal += $addonSubtotal;

                    $lineItems[] = [
                        'service_id' => null,
                        'washer_id' => $addon['washer_id'] ?? ($data['washer_id'] ?? null),
                        'service_name' => $addonName,
                        'is_deduction' => false,
                        'unit_price' => $addonPrice,
                        'quantity' => $addonQty,
                        'subtotal' => $addonSubtotal,
                    ];
                }
            }

            if ($totalDeductions > $grossPositiveSubtotal) {
                throw ValidationException::withMessages([
                    'custom_addons' => 'Total pengurangan harga tidak boleh melebihi subtotal layanan.',
                ]);
            }

            $subtotal = max(0, $subtotal);

            $discount = min($subtotal, max(0, (int) ($data['discount_amount'] ?? 0)));
            $discountReason = isset($data['discount_reason']) ? trim((string) $data['discount_reason']) : null;
            $this->authorizeAndValidateDiscount($actor, $subtotal, $discount, $discountReason);
            $discountApprovedBy = $discount > 0 ? $actor->id : null;
            $totalAmount = max(0, $subtotal - $discount);

            $washer = ! empty($data['washer_id']) ? Washer::find($data['washer_id']) : null;
            [$lineItems, $commission] = $this->allocateDiscountsAndCommissions(
                $lineItems,
                $subtotal,
                $discount,
                $totalAmount
            );

            $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
            $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
            $rawDate = trim((string) ($data['transaction_at'] ?? ''));
            if ($rawDate !== '') {
                $parsed = Carbon::parse($rawDate, $displayTimezone);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1) {
                    $referenceTime = ($lockedTx->transaction_at ?? now())->copy()->timezone($displayTimezone);
                    $parsed->setTime($referenceTime->hour, $referenceTime->minute, $referenceTime->second);
                }
                $transactionAt = $parsed->timezone($appTimezone);
            } else {
                $transactionAt = $lockedTx->transaction_at ?? now();
            }

            $newCustomerId = ! empty($data['customer_id']) ? (int) $data['customer_id'] : null;
            $existingCustomer = $newCustomerId ? Customer::find($newCustomerId) : null;
            $rawPlate = isset($data['plate_number']) ? trim((string) $data['plate_number']) : '';
            $normalizedPlate = $rawPlate !== ''
                ? (IndonesianPlateNumber::normalize($rawPlate) ?? strtoupper($rawPlate))
                : ($existingCustomer?->plate_number ?: '-');

            $washStatus = $data['wash_status'] ?? $lockedTx->wash_status;
            $isPaid = ($data['payment_status'] ?? $lockedTx->payment_status) === 'paid';

            $paidAt = $isPaid ? ($lockedTx->paid_at ?? $transactionAt) : null;
            $completedAt = $washStatus === 'completed' ? ($lockedTx->completed_at ?? $transactionAt) : null;

            $lockedTx->items()->delete();
            foreach ($lineItems as $item) {
                $lockedTx->items()->create($item);
            }

            if ($oldCustomerId !== $newCustomerId) {
                if ($oldCustomerId) {
                    Customer::whereKey($oldCustomerId)
                        ->where('visit_count', '>', 0)
                        ->decrement('visit_count');
                }
                if ($newCustomerId) {
                    Customer::whereKey($newCustomerId)->increment('visit_count');
                }
            }

            $lockedTx->update([
                'customer_id' => $newCustomerId,
                'customer_name' => $data['customer_name'] ?? null,
                'plate_number' => $normalizedPlate,
                'vehicle_type_id' => $vehicleTypeId,
                'washer_id' => $washer?->id,
                'wash_status' => $washStatus,
                'payment_status' => $isPaid ? 'paid' : 'unpaid',
                'payment_method' => $data['payment_method'] ?? $lockedTx->payment_method,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'discount_reason' => $discount > 0 ? $discountReason : null,
                'discount_approved_by' => $discountApprovedBy,
                'total_amount' => $totalAmount,
                'washer_commission' => $commission,
                'notes' => $data['notes'] ?? null,
                'transaction_at' => $transactionAt,
                'paid_at' => $paidAt,
                'completed_at' => $completedAt,
            ]);

            $this->inventoryService->reconcileForTransaction($lockedTx, $actor, $editReason);

            if ($washStatus === 'completed' && ! $isPaid && ! $wasCompletedUnpaid) {
                $this->logUnpaidCompletionOverride($lockedTx, $actor, $editReason);
            }

            $after = [
                'transaction_at' => $lockedTx->transaction_at?->toIso8601String(),
                'plate_number' => $lockedTx->plate_number,
                'customer_id' => $lockedTx->customer_id,
                'customer_name' => $lockedTx->customer_name,
                'vehicle_type_id' => $lockedTx->vehicle_type_id,
                'washer_id' => $lockedTx->washer_id,
                'wash_status' => $lockedTx->wash_status,
                'payment_status' => $lockedTx->payment_status,
                'payment_method' => $lockedTx->payment_method,
                'subtotal' => (int) $lockedTx->subtotal,
                'discount_amount' => (int) $lockedTx->discount_amount,
                'total_amount' => (int) $lockedTx->total_amount,
                'washer_commission' => (int) $lockedTx->washer_commission,
                'notes' => $lockedTx->notes,
            ];

            activity()
                ->performedOn($lockedTx)
                ->causedBy($actor)
                ->withProperties([
                    'invoice_number' => $lockedTx->invoice_number,
                    'reason' => $editReason,
                    'before' => $before,
                    'after' => $after,
                ])
                ->log('transaction_edited');

            return $lockedTx->fresh(['items', 'customer', 'vehicleType', 'washer', 'cashier']);
        });
    }

    public function updateWashStatus(
        Transaction $transaction,
        string $status,
        ?User $actor = null,
        bool $allowUnpaidCompletion = false,
        ?string $reason = null
    ): Transaction {
        $reason = $reason !== null ? trim($reason) : null;

        if (! array_key_exists($status, self::WASH_STATUS_ORDER)) {
            throw ValidationException::withMessages([
                'wash_status' => 'Status cuci tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $status, $actor, $allowUnpaidCompletion, $reason): Transaction {
            $lockedTx = Transaction::lockForUpdate()->findOrFail($transaction->id);
            $previousStatus = $lockedTx->wash_status;

            $currentOrder = self::WASH_STATUS_ORDER[$previousStatus] ?? 0;
            $nextOrder = self::WASH_STATUS_ORDER[$status];
            $isBackwardTransition = $nextOrder < $currentOrder;

            if ($isBackwardTransition) {
                if (! $actor || ! $actor->hasAnyRole(['owner', 'manager'])) {
                    throw new AuthorizationException('Hanya Manager atau Owner yang dapat memundurkan status cuci.');
                }

                if ($reason === null || mb_strlen($reason) < 5) {
                    throw ValidationException::withMessages([
                        'reason' => 'Alasan pengembalian status cuci wajib diisi minimal 5 karakter.',
                    ]);
                }
            }

            $isTransitionToCompletedUnpaid = $status === 'completed' && $lockedTx->payment_status !== 'paid';

            if ($isTransitionToCompletedUnpaid) {
                $this->authorizeAndValidateUnpaidCompletion(
                    actor: $actor,
                    transaction: $lockedTx,
                    allowUnpaidCompletion: $allowUnpaidCompletion,
                    reason: $reason
                );
            }

            $payload = ['wash_status' => $status];

            if ($status === 'completed' && ! $lockedTx->completed_at) {
                $payload['completed_at'] = now();
            }

            $lockedTx->update($payload);

            if ($isBackwardTransition) {
                activity()
                    ->performedOn($lockedTx)
                    ->causedBy($actor)
                    ->withProperties([
                        'invoice_number' => $lockedTx->invoice_number,
                        'from_status' => $previousStatus,
                        'to_status' => $status,
                        'reason' => $reason,
                    ])
                    ->log('wash_status_reverted');
            }

            if ($isTransitionToCompletedUnpaid && $allowUnpaidCompletion && $actor) {
                $this->logUnpaidCompletionOverride($lockedTx, $actor, (string) $reason);
            }

            return $lockedTx->refresh();
        });
    }

    public function markPaid(
        Transaction $transaction,
        ?string $paymentMethod = null,
        ?User $actor = null,
        ?string $reason = null
    ): Transaction {
        $cleanReason = $reason !== null ? trim($reason) : null;

        return DB::transaction(function () use ($transaction, $paymentMethod, $actor, $cleanReason): Transaction {
            $lockedTx = Transaction::lockForUpdate()->findOrFail($transaction->id);

            if ($lockedTx->payment_status === 'paid') {
                $isMethodChange = $paymentMethod !== null && $paymentMethod !== $lockedTx->payment_method;

                if (! $isMethodChange) {
                    throw ValidationException::withMessages([
                        'payment_status' => 'Transaksi ini sudah dibayar dan tidak dapat ditandai lunas ulang.',
                    ]);
                }

                if (! $actor || ! $actor->hasAnyRole(['owner', 'manager'])) {
                    throw new AuthorizationException('Hanya Manager atau Owner yang dapat mengubah metode pembayaran setelah lunas.');
                }

                if ($cleanReason === null || mb_strlen($cleanReason) < 5) {
                    throw ValidationException::withMessages([
                        'reason' => 'Alasan perubahan metode pembayaran wajib diisi minimal 5 karakter.',
                    ]);
                }

                $oldMethod = $lockedTx->payment_method;
                $lockedTx->update([
                    'payment_method' => $paymentMethod,
                ]);

                activity()
                    ->performedOn($lockedTx)
                    ->causedBy($actor)
                    ->withProperties([
                        'invoice_number' => $lockedTx->invoice_number,
                        'old_payment_method' => $oldMethod,
                        'new_payment_method' => $paymentMethod,
                        'changed_by' => $actor->id,
                        'changed_at' => now()->toIso8601String(),
                        'reason' => $cleanReason,
                    ])
                    ->log('payment_method_changed');

                return $lockedTx->refresh();
            }

            $lockedTx->update([
                'payment_status' => 'paid',
                'payment_method' => $paymentMethod ?? $lockedTx->payment_method,
                'paid_at' => $lockedTx->paid_at ?? now(),
            ]);

            return $lockedTx->refresh();
        });
    }

    public function addCustomAddon(Transaction $transaction, array $data, User $actor): Transaction
    {
        $type = ($data['type'] ?? 'addon') === 'deduction' ? 'deduction' : 'addon';
        $isDeduction = $type === 'deduction';
        $name = isset($data['name']) ? trim((string) $data['name']) : '';
        $unitPrice = (int) ($data['price'] ?? 0);
        $quantity = max(1, (int) ($data['quantity'] ?? 1));

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Keterangan add-on / jasa wajib diisi.',
            ]);
        }

        if ($unitPrice <= 0) {
            throw ValidationException::withMessages([
                'price' => 'Nominal harga minimal Rp 1.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $isDeduction, $name, $unitPrice, $quantity, $actor): Transaction {
            $lockedTx = Transaction::withTrashed()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($lockedTx->voided_at !== null || $lockedTx->trashed()) {
                throw ValidationException::withMessages([
                    'name' => 'Tidak dapat mengubah transaksi yang sudah dibatalkan.',
                ]);
            }

            if ($lockedTx->wash_status === 'completed' && $lockedTx->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'name' => 'Tidak dapat mengubah transaksi yang sudah selesai dan lunas.',
                ]);
            }

            $oldTotal = (int) $lockedTx->total_amount;
            $addonSubtotal = $unitPrice * $quantity;

            if ($isDeduction && $addonSubtotal > $oldTotal) {
                throw ValidationException::withMessages([
                    'price' => 'Nominal pengurangan harga tidak boleh melebihi total transaksi saat ini.',
                ]);
            }

            $signedUnitPrice = $isDeduction ? -$unitPrice : $unitPrice;
            $signedSubtotal = $isDeduction ? -$addonSubtotal : $addonSubtotal;

            $lockedTx->items()->create([
                'service_id' => null,
                'washer_id' => $lockedTx->washer_id,
                'service_name' => $name,
                'is_deduction' => $isDeduction,
                'unit_price' => $signedUnitPrice,
                'quantity' => $quantity,
                'subtotal' => $signedSubtotal,
                'commission_amount' => 0,
            ]);

            $items = $lockedTx->items()->orderBy('id')->get();
            $newSubtotal = max(0, (int) $items->sum('subtotal'));
            $discount = min($newSubtotal, max(0, (int) $lockedTx->discount_amount));
            $newTotal = max(0, $newSubtotal - $discount);

            $lineItems = $items->map(fn ($item): array => [
                'id' => $item->id,
                'service_id' => $item->service_id,
                'washer_id' => $item->washer_id ?? $lockedTx->washer_id,
                'service_name' => $item->service_name,
                'is_deduction' => (bool) $item->is_deduction,
                'unit_price' => (int) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'subtotal' => (int) $item->subtotal,
            ])->all();

            [$allocatedItems, $newCommission] = $this->allocateDiscountsAndCommissions(
                $lineItems,
                $newSubtotal,
                $discount,
                $newTotal
            );

            foreach ($allocatedItems as $allocated) {
                $lockedTx->items()
                    ->whereKey($allocated['id'])
                    ->update(['commission_amount' => $allocated['commission_amount']]);
            }

            $lockedTx->update([
                'subtotal' => $newSubtotal,
                'discount_amount' => $discount,
                'total_amount' => $newTotal,
                'washer_commission' => $newCommission,
            ]);

            activity()
                ->performedOn($lockedTx)
                ->causedBy($actor)
                ->withProperties([
                    'invoice_number' => $lockedTx->invoice_number,
                    'adjustment_type' => $isDeduction ? 'deduction' : 'addon',
                    'addon_name' => $name,
                    'unit_price' => $signedUnitPrice,
                    'quantity' => $quantity,
                    'addon_subtotal' => $signedSubtotal,
                    'old_total' => $oldTotal,
                    'new_total' => $newTotal,
                ])
                ->log($isDeduction ? 'transaction_deduction_added' : 'transaction_addon_added');

            return $lockedTx->fresh(['items', 'customer', 'vehicleType', 'washer', 'cashier']);
        });
    }

    public function delete(Transaction $transaction, ?User $actor = null, ?string $reason = null): void
    {
        $cleanReason = $reason !== null ? trim($reason) : '';
        if (mb_strlen($cleanReason) < 5) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan (void) transaksi wajib diisi minimal 5 karakter.',
            ]);
        }

        DB::transaction(function () use ($transaction, $actor, $cleanReason): void {
            $lockedTx = Transaction::withTrashed()
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            // Idempotent guard: prevent double void
            if ($lockedTx->voided_at !== null || $lockedTx->trashed()) {
                return;
            }

            if ($actor && ! $actor->hasAnyRole(['owner', 'manager'])) {
                if ($lockedTx->payment_status === 'paid') {
                    throw new AuthorizationException('Hanya Manager atau Owner yang dapat membatalkan transaksi yang sudah dibayar.');
                }

                if ($lockedTx->wash_status === 'completed') {
                    throw new AuthorizationException('Hanya Manager atau Owner yang dapat membatalkan transaksi yang sudah selesai.');
                }
            }

            if ($lockedTx->stock_deducted) {
                $this->inventoryService->restoreForVoidedTransaction($lockedTx, $actor, $cleanReason);
            }

            if ($lockedTx->customer_id) {
                Customer::whereKey($lockedTx->customer_id)
                    ->where('visit_count', '>', 0)
                    ->decrement('visit_count');
            }

            $lockedTx->update([
                'stock_deducted' => false,
                'voided_at' => now(),
                'voided_by' => $actor?->id,
                'void_reason' => $cleanReason,
            ]);

            $lockedTx->delete();

            activity()
                ->performedOn($lockedTx)
                ->causedBy($actor)
                ->withProperties([
                    'invoice_number' => $lockedTx->invoice_number,
                    'total_amount' => $lockedTx->total_amount,
                    'payment_status' => $lockedTx->payment_status,
                    'reason' => $cleanReason,
                ])
                ->log('transaction_voided');
        });
    }

    /**
     * Generate a daily sequential invoice number using atomic row locking
     * on invoice_sequences (Opsi A), keyed by business date in Asia/Jakarta.
     */
    protected function generateInvoiceNumber(): string
    {
        $jakartaNow = ($this->invoiceBusinessDate ? Carbon::instance($this->invoiceBusinessDate) : now())->copy()->timezone('Asia/Jakarta');
        $businessDate = $jakartaNow->toDateString();
        $datePrefix = $jakartaNow->format('Ymd');

        $sequence = DB::table('invoice_sequences')
            ->where('date', $businessDate)
            ->lockForUpdate()
            ->first();

        if (! $sequence) {
            $existingMax = $this->findMaxSequenceForDatePrefix($datePrefix);

            DB::table('invoice_sequences')->insertOrIgnore([
                'date' => $businessDate,
                'last_number' => $existingMax,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = DB::table('invoice_sequences')
                ->where('date', $businessDate)
                ->lockForUpdate()
                ->first();
        }

        $nextNumber = ((int) ($sequence->last_number ?? 0)) + 1;

        DB::table('invoice_sequences')
            ->where('date', $businessDate)
            ->update([
                'last_number' => $nextNumber,
                'updated_at' => now(),
            ]);

        return sprintf('INV-%s-%04d', $datePrefix, $nextNumber);
    }

    private function findMaxSequenceForDatePrefix(string $datePrefix): int
    {
        $prefix = "INV-{$datePrefix}-";

        $invoices = Transaction::withTrashed()
            ->where('invoice_number', 'like', $prefix.'%')
            ->pluck('invoice_number');

        $max = 0;
        foreach ($invoices as $invoice) {
            if (preg_match('/^INV-\d{8}-(\d+)$/', (string) $invoice, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return $max;
    }

    private function authorizeAndValidateUnpaidCompletion(
        ?User $actor,
        ?Transaction $transaction,
        bool $allowUnpaidCompletion,
        ?string $reason
    ): void {
        if (! $allowUnpaidCompletion) {
            throw new PaymentRequiredException($transaction ?? new Transaction);
        }

        if (! $actor) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        if ($transaction) {
            Gate::forUser($actor)->authorize('completeUnpaid', $transaction);
        } elseif (! $actor->hasAnyRole(['owner', 'manager'])) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        if ($reason === null || $reason === '') {
            throw ValidationException::withMessages([
                'reason' => __('pos.unpaid_completion_reason_required'),
            ]);
        }
    }

    /**
     * Allocate transaction discount proportionally across items and compute per-item
     * washer commission using the effective washer (item washer_id, fallback to tx washer_id).
     *
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    private function allocateDiscountsAndCommissions(
        array $lineItems,
        int $subtotal,
        int $discount,
        int $totalAmount
    ): array {
        $count = count($lineItems);
        if ($count === 0) {
            return [$lineItems, 0];
        }

        // 1. Proportional discount allocation across positive items (deduction items stay negative with 0 discount)
        $positiveIndices = [];
        $positiveSubtotal = 0;
        foreach ($lineItems as $idx => $item) {
            if ((int) $item['subtotal'] > 0) {
                $positiveIndices[] = $idx;
                $positiveSubtotal += (int) $item['subtotal'];
            }
        }

        $allocatedDiscount = 0;
        $positiveCount = count($positiveIndices);
        foreach ($lineItems as $idx => &$item) {
            $itemSubtotal = (int) $item['subtotal'];
            if ($itemSubtotal <= 0 || $positiveSubtotal <= 0 || $discount <= 0) {
                $item['_net_amount'] = $itemSubtotal;
            } else {
                $posInPositive = array_search($idx, $positiveIndices, true);
                if ($posInPositive === $positiveCount - 1) {
                    $item['_net_amount'] = max(0, $itemSubtotal - ($discount - $allocatedDiscount));
                } else {
                    $itemDiscount = (int) floor(($itemSubtotal / $positiveSubtotal) * $discount);
                    $allocatedDiscount += $itemDiscount;
                    $item['_net_amount'] = max(0, $itemSubtotal - $itemDiscount);
                }
            }
            $item['commission_amount'] = 0;
        }
        unset($item);

        // 2. Group net amounts by effective washer_id and calculate commission per washer
        $washerIds = collect($lineItems)->pluck('washer_id')->filter()->unique()->values();
        $washers = Washer::whereIn('id', $washerIds)->get()->keyBy('id');

        $indicesByWasher = [];
        foreach ($lineItems as $idx => $item) {
            if (! empty($item['washer_id'])) {
                $indicesByWasher[(int) $item['washer_id']][] = $idx;
            }
        }

        $totalCommission = 0;
        foreach ($indicesByWasher as $wId => $indices) {
            $washerModel = $washers->get($wId);
            if (! $washerModel) {
                continue;
            }

            $washerNetTotal = 0;
            $washerPositiveIndices = [];
            $washerPositiveNetTotal = 0;
            foreach ($indices as $idx) {
                $net = (int) $lineItems[$idx]['_net_amount'];
                $washerNetTotal += $net;
                if ($net > 0) {
                    $washerPositiveIndices[] = $idx;
                    $washerPositiveNetTotal += $net;
                }
            }

            $washerNetTotal = max(0, $washerNetTotal);
            $washerCommission = $washerNetTotal > 0 ? $washerModel->calculateCommission($washerNetTotal) : 0;
            $totalCommission += $washerCommission;

            // Allocate washer's commission proportionally across its positive items only
            $allocatedComm = 0;
            $positiveCountForWasher = count($washerPositiveIndices);
            foreach ($washerPositiveIndices as $pos => $idx) {
                if ($washerPositiveNetTotal <= 0 || $washerCommission <= 0) {
                    $lineItems[$idx]['commission_amount'] = 0;
                } elseif ($pos === $positiveCountForWasher - 1) {
                    $lineItems[$idx]['commission_amount'] = max(0, $washerCommission - $allocatedComm);
                } else {
                    $part = (int) floor(($lineItems[$idx]['_net_amount'] / $washerPositiveNetTotal) * $washerCommission);
                    $allocatedComm += $part;
                    $lineItems[$idx]['commission_amount'] = $part;
                }
            }
        }

        foreach ($lineItems as &$item) {
            unset($item['_net_amount']);
        }
        unset($item);

        return [$lineItems, min($totalAmount, max(0, $totalCommission))];
    }

    private function resolveValidatedServicePrice(Service $service, ?int $vehicleTypeId, ?VehicleType $vehicleType = null): int
    {
        if (! $service->is_active) {
            throw ValidationException::withMessages([
                'items' => "Layanan {$service->name} tidak aktif.",
            ]);
        }

        if ($vehicleTypeId !== null) {
            $explicitPrice = $service->relationLoaded('servicePrices')
                ? $service->servicePrices->firstWhere('vehicle_type_id', $vehicleTypeId)
                : $service->servicePrices()->where('vehicle_type_id', $vehicleTypeId)->first();

            if ($explicitPrice) {
                if (! $explicitPrice->is_active || (int) $explicitPrice->price <= 0) {
                    throw ValidationException::withMessages([
                        'items' => "Tarif layanan {$service->name} untuk jenis kendaraan terpilih tidak aktif atau tidak valid.",
                    ]);
                }

                return (int) $explicitPrice->price;
            }
        }

        $price = (int) $service->price;
        if ($price === 0 && ! $service->is_addon && $vehicleType && (int) $vehicleType->price > 0) {
            return 0;
        }

        if ($price <= 0) {
            throw ValidationException::withMessages([
                'items' => "Harga layanan {$service->name} tidak valid.",
            ]);
        }

        return $price;
    }

    private function authorizeAndValidateDiscount(
        User $actor,
        int $subtotal,
        int $discount,
        ?string $reason
    ): void {
        if ($subtotal <= 0 || $discount <= 0) {
            return;
        }

        if ($reason === null || mb_strlen($reason) < 5) {
            throw ValidationException::withMessages([
                'discount_reason' => 'Alasan diskon wajib diisi minimal 5 karakter.',
            ]);
        }

        $cashierMax = (int) floor($subtotal * 0.20);

        if ($discount >= $subtotal && ! $actor->isOwner()) {
            throw ValidationException::withMessages([
                'discount_amount' => 'Diskon 100% hanya dapat diberikan oleh Owner.',
            ]);
        }

        if ($discount > $cashierMax && ! $actor->hasAnyRole(['owner', 'manager'])) {
            throw ValidationException::withMessages([
                'discount_amount' => 'Diskon melebihi batas maksimal kasir (20% dari subtotal) dan memerlukan persetujuan Manager/Owner.',
            ]);
        }
    }

    private function logDiscountOverride(
        Transaction $transaction,
        User $actor,
        int $subtotal,
        int $discount,
        string $reason
    ): void {
        activity()
            ->performedOn($transaction)
            ->causedBy($actor)
            ->withProperties([
                'invoice_number' => $transaction->invoice_number,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'reason' => $reason,
            ])
            ->log('discount_override');
    }

    private function logUnpaidCompletionOverride(Transaction $transaction, User $actor, string $reason): void
    {
        activity()
            ->performedOn($transaction)
            ->causedBy($actor)
            ->withProperties([
                'invoice_number' => $transaction->invoice_number,
                'total_amount' => $transaction->total_amount,
                'payment_status' => $transaction->payment_status,
                'reason' => $reason,
            ])
            ->log('completed_unpaid_override');
    }
}
