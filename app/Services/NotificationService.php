<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Models\Credit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Créer une notification générique
     */
    public static function createNotification($userId, $type, $message, $data = [])
    {
        try {
            return Notification::create([
                'user_id' => $userId,
                'type' => $type,
                'message' => $message,
                'data' => $data,
                'is_read' => false
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de notification', [
                'user_id' => $userId,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Vérifier les échéances de crédit et envoyer des alertes
     */
    public static function checkCreditDueDates()
    {
        $dueSoon = Credit::with('customer', 'user')
            ->where('status', 'pending')
            ->whereBetween('due_date', [Carbon::now(), Carbon::now()->addDays(7)])
            ->get();

        foreach ($dueSoon as $credit) {
            // Vérifier si une alerte n'a pas déjà été envoyée récemment
            $existingAlert = Notification::where('user_id', $credit->user_id)
                ->where('type', 'credit_due_soon')
                ->where('is_read', false)
                ->whereJsonContains('data->credit_id', $credit->id)
                ->where('created_at', '>=', Carbon::now()->subDays(2))
                ->first();

            if (!$existingAlert) {
                $daysUntilDue = Carbon::now()->diffInDays($credit->due_date);
                $customerName = $credit->customer ? $credit->customer->name : 'Client inconnu';
                
                self::createNotification(
                    $credit->user_id,
                    'credit_due_soon',
                    "Échéance proche : {$customerName} doit {$credit->remaining_amount}€ dans {$daysUntilDue} jour(s)",
                    [
                        'credit_id' => $credit->id,
                        'customer_name' => $customerName,
                        'amount' => $credit->remaining_amount,
                        'due_date' => $credit->due_date,
                        'days_until_due' => $daysUntilDue
                    ]
                );
            }
        }

        // Vérifier les crédits en retard
        $overdue = Credit::with('customer', 'user')
            ->where('status', 'pending')
            ->where('due_date', '<', Carbon::now())
            ->get();

        foreach ($overdue as $credit) {
            // Vérifier si une alerte n'a pas déjà été envoyée récemment
            $existingAlert = Notification::where('user_id', $credit->user_id)
                ->where('type', 'credit_overdue')
                ->where('is_read', false)
                ->whereJsonContains('data->credit_id', $credit->id)
                ->where('created_at', '>=', Carbon::now()->subDays(1))
                ->first();

            if (!$existingAlert) {
                $daysOverdue = Carbon::now()->diffInDays($credit->due_date);
                $customerName = $credit->customer ? $credit->customer->name : 'Client inconnu';
                
                self::createNotification(
                    $credit->user_id,
                    'credit_overdue',
                    "RETARD : {$customerName} doit {$credit->remaining_amount}€ depuis {$daysOverdue} jour(s)",
                    [
                        'credit_id' => $credit->id,
                        'customer_name' => $customerName,
                        'amount' => $credit->remaining_amount,
                        'due_date' => $credit->due_date,
                        'days_overdue' => $daysOverdue
                    ]
                );
            }
        }
    }

    /**
     * Obtenir le nombre de notifications non lues pour un utilisateur
     */
    public static function getUnreadCount($userId)
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Marquer toutes les notifications comme lues pour un utilisateur
     */
    public static function markAllAsRead($userId)
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    /**
     * Supprimer les anciennes notifications lues
     */
    public static function cleanupOldNotifications($daysToKeep = 30)
    {
        $cutoffDate = Carbon::now()->subDays($daysToKeep);
        
        return Notification::where('is_read', true)
            ->where('created_at', '<', $cutoffDate)
            ->delete();
    }
}