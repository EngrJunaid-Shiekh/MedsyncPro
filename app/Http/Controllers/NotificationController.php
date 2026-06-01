<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\InventoryItem;
use App\Models\User;
use App\Notifications\AlertNotification;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Sync alerts into the notifications table
        $this->syncAlerts($user);

        $notifications = $user->unreadNotifications->map(function ($notification) {
            return [
                'id' => $notification->id,
                'type' => $notification->data['type'],
                'title' => $notification->data['title'],
                'message' => $notification->data['message'],
                'drug_id' => $notification->data['drug_id'] ?? null,
                'date' => $notification->created_at->diffForHumans(),
                'severity' => $notification->data['severity'] ?? 'warning',
                'is_new' => $notification->created_at->gt(now()->subMinutes(5)),
            ];
        });

        return response()->json([
            'notifications' => $notifications,
            'count' => $notifications->count()
        ]);
    }

    public function markAsRead($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    public function markAllAsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();
        return response()->json(['success' => true]);
    }

    private function syncAlerts($user)
    {
        $expiryDays = 30;
        $expiryThreshold = Carbon::now()->addDays($expiryDays);

        // 1. Expiry Alerts
        $expiringItems = InventoryItem::with('drug')
            ->where('quantity', '>', 0)
            ->where('expiry_date', '<=', $expiryThreshold)
            ->get();

        $activeExpiryDrugIds = $expiringItems->pluck('drug_id')->unique()->toArray();

        foreach ($expiringItems as $item) {
            // Check if ANY notification exists for this drug as expiry (don't recreate if read)
            $exists = $user->notifications()
                ->where('data->type', 'expiry')
                ->where('data->drug_id', $item->drug_id)
                ->exists();

            if (!$exists) {
                $user->notify(new AlertNotification([
                    'type' => 'expiry',
                    'title' => 'Expiring Soon',
                    'message' => "{$item->drug->name} (Batch: {$item->batch_number}) expires on {$item->expiry_date->format('M d, Y')}",
                    'drug_id' => $item->drug_id,
                    'severity' => $item->expiry_date->isPast() ? 'critical' : 'warning',
                ]));
            }
        }

        // Cleanup resolved expiry alerts (if item is gone or expiry updated)
        $user->notifications()
            ->where('data->type', 'expiry')
            ->get()
            ->each(function ($n) use ($activeExpiryDrugIds) {
                if (!in_array($n->data['drug_id'], $activeExpiryDrugIds)) {
                    $n->delete();
                }
            });

        // 2. Low Stock Alerts
        $lowStockDrugs = Drug::all()->filter(function ($drug) {
            return $drug->available_stock <= $drug->reorder_level;
        });

        $activeLowStockDrugIds = $lowStockDrugs->pluck('id')->toArray();

        foreach ($lowStockDrugs as $drug) {
            // Check if ANY notification exists for this drug as low stock (don't recreate if read)
            $exists = $user->notifications()
                ->where('data->type', 'low_stock')
                ->where('data->drug_id', $drug->id)
                ->exists();

            if (!$exists) {
                $user->notify(new AlertNotification([
                    'type' => 'low_stock',
                    'title' => 'Low Stock Alert',
                    'message' => "{$drug->name} is running low. Current stock: {$drug->available_stock}",
                    'drug_id' => $drug->id,
                    'severity' => $drug->available_stock == 0 ? 'critical' : 'warning',
                ]));
            }
        }

        // Cleanup resolved low stock alerts
        $user->notifications()
            ->where('data->type', 'low_stock')
            ->get()
            ->each(function ($n) use ($activeLowStockDrugIds) {
                if (!in_array($n->data['drug_id'], $activeLowStockDrugIds)) {
                    $n->delete();
                }
            });
    }
}
