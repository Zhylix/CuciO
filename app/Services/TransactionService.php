<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Washer;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function create(array $data, User $cashier): Transaction
    {
        return DB::transaction(function () use ($data, $cashier): Transaction {
            $services = Service::whereIn('id', collect($data['items'])->pluck('service_id'))->get()->keyBy('id');

            $subtotal = 0;
            $lineItems = [];

            foreach ($data['items'] as $row) {
                $service = $services->get($row['service_id']);
                if (! $service) {
                    continue;
                }

                $qty = max(1, (int) ($row['quantity'] ?? 1));
                $unitPrice = $service->priceForVehicleType(
                    isset($data['vehicle_type_id']) ? (int) $data['vehicle_type_id'] : null
                );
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

            $discount = min($subtotal, max(0, (int) ($data['discount_amount'] ?? 0)));
            $totalAmount = max(0, $subtotal - $discount);

            $washer = ! empty($data['washer_id']) ? Washer::find($data['washer_id']) : null;
            $commission = $washer ? $washer->calculateCommission($totalAmount) : 0;

            $isPaid = ($data['payment_status'] ?? 'unpaid') === 'paid';
            $now = now();

            $transaction = Transaction::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'customer_id' => $data['customer_id'] ?? null,
                'customer_name' => $data['customer_name'] ?? null,
                'plate_number' => strtoupper(trim($data['plate_number'])),
                'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                'washer_id' => $washer?->id,
                'cashier_id' => $cashier->id,
                'wash_status' => $data['wash_status'] ?? 'waiting',
                'payment_status' => $isPaid ? 'paid' : 'unpaid',
                'payment_method' => $data['payment_method'] ?? 'cash',
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $totalAmount,
                'washer_commission' => $commission,
                'stock_deducted' => false,
                'notes' => $data['notes'] ?? null,
                'transaction_at' => $now,
                'paid_at' => $isPaid ? $now : null,
                'completed_at' => ($data['wash_status'] ?? 'waiting') === 'completed' ? $now : null,
            ]);

            foreach ($lineItems as $item) {
                $transaction->items()->create($item);
            }

            if ($transaction->customer_id) {
                Customer::whereKey($transaction->customer_id)->increment('visit_count');
            }

            $this->inventoryService->deductForTransaction($transaction, $cashier);

            return $transaction->load(['items', 'customer', 'vehicleType', 'washer', 'cashier']);
        });
    }

    public function updateWashStatus(Transaction $transaction, string $status): Transaction
    {
        $payload = ['wash_status' => $status];

        if ($status === 'completed' && ! $transaction->completed_at) {
            $payload['completed_at'] = now();
        }

        $transaction->update($payload);

        return $transaction->refresh();
    }

    public function markPaid(Transaction $transaction, ?string $paymentMethod = null): Transaction
    {
        $transaction->update([
            'payment_status' => 'paid',
            'payment_method' => $paymentMethod ?? $transaction->payment_method,
            'paid_at' => $transaction->paid_at ?? now(),
        ]);

        return $transaction->refresh();
    }

    public function delete(Transaction $transaction): void
    {
        $transaction->delete();
    }

    private function generateInvoiceNumber(): string
    {
        $datePrefix = now()->format('Ymd');
        $countToday = Transaction::withTrashed()
            ->whereDate('transaction_at', now()->toDateString())
            ->count() + 1;

        return sprintf('INV-%s-%04d', $datePrefix, $countToday);
    }
}
