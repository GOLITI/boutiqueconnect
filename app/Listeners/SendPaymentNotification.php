<?php

namespace App\Listeners;

use App\Events\PaymentReceived;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class SendPaymentNotification
{
    /**
     * Gérer l'événement de réception de paiement.
     */
    public function handle(PaymentReceived $event): void
    {
        try {
            $payment = $event->payment;
            $credit = $payment->credit;
            $customerName = $credit->customer ? $credit->customer->name : 'Client inconnu';
            
            // Créer une notification pour le paiement reçu
            Notification::create([
                'user_id' => $payment->user_id,
                'type' => 'payment_received',
                'message' => "Paiement reçu de {$customerName} : " . number_format($payment->amount, 0, ',', '.') . " FCFA",
                'data' => [
                    'payment_id' => $payment->id,
                    'credit_id' => $credit->id,
                    'amount' => $payment->amount,
                    'customer_name' => $customerName
                ],
                'is_read' => false
            ]);

            Log::info('Notification de paiement créée', ['payment_id' => $payment->id]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de la notification de paiement', [
                'payment_id' => $event->payment->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}