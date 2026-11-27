<?php

namespace App\Exceptions;

use App\Models\Transaction;
use DomainException;

class PaymentRequiredException extends DomainException
{
    public function __construct(
        public readonly Transaction $transaction,
        ?string $message = null
    ) {
        parent::__construct($message ?? __('pos.payment_required_for_completion'));
    }
}
