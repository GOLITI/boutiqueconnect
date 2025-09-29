<?php

namespace App\Listeners;

use App\Events\CreditCreated;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class SendCreditNotification
{
    /**
     * Gérer l'événement de création de crédit.
     */
    public function handle(CreditCreated $event): void
    {
        try {
            $credit = $event->credit;
            $customerName = $credit->customer ? $credit->customer->name : 'Client inconnu';
            
            // Créer une notification pour le nouveau crédit
            Notification::create([
                'user_id' => $credit->user_id,
                'type' => 'credit_created',
                'message' => "Nouveau crédit accordé à {$customerName} : " . number_format($credit->amount, 0, ',', '.') . " FCFA",
                'data' => [
                    'credit_id' => $credit->id,
                    'amount' => $credit->amount,
                    'customer_name' => $customerName,
                    'due_date' => $credit->due_date
                ],
                'is_read' => false
            ]);

            Log::info('Notification de crédit créée', ['credit_id' => $credit->id]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de la notification de crédit', [
                'credit_id' => $event->credit->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}