<?php

namespace App\Events;

use App\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentReceived
{
    use Dispatchable, SerializesModels;

    public $payment;

    /**
     * Créer une nouvelle instance de l'événement.
     */
    public function __construct(Payment $payment)
    {
        $this->payment = $payment;
    }
}