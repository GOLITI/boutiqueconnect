<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\NotificationService;

class NotificationApiController extends Controller
{
    /**
     * Obtenir les notifications non lues en AJAX
     */
    public function getUnread()
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['error' => 'Non autorisé'], 401);
        }

        $notifications = $user->notifications()
            ->where('is_read', false)
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'message' => $notification->message,
                    'created_at' => $notification->created_at->format('d/m/Y H:i'),
                    'data' => $notification->data
                ];
            });

        return response()->json([
            'notifications' => $notifications,
            'count' => $notifications->count()
        ]);
    }

    /**
     * Obtenir le nombre de notifications non lues
     */
    public function getUnreadCount()
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['error' => 'Non autorisé'], 401);
        }

        $count = NotificationService::getUnreadCount($user->id);

        return response()->json(['count' => $count]);
    }

    /**
     * Marquer une notification comme lue via AJAX
     */
    public function markAsRead($id)
    {
        $user = Auth::user();
        
        $notification = $user->notifications()->findOrFail($id);
        $notification->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    /**
     * Marquer toutes les notifications comme lues via AJAX
     */
    public function markAllAsRead()
    {
        $user = Auth::user();
        NotificationService::markAllAsRead($user->id);

        return response()->json(['success' => true]);
    }
}