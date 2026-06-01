<?php

namespace App\Services;

use App\Models\Drug;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Reduce stock for a drug using FIFO (First-In, First-Out) across multiple batches.
     *
     * @param Drug $drug
     * @param int $quantity
     * @return void
     */
    public function reduceStock(Drug $drug, $quantity)
    {
        $remainingToDeduct = $quantity;
        
        $batches = InventoryItem::where('drug_id', $drug->id)
            ->where('quantity', '>', 0)
            ->where('expiry_date', '>', now())
            ->orderBy('expiry_date', 'asc')
            ->get();

        foreach ($batches as $batch) {
            if ($remainingToDeduct <= 0) break;

            if ($batch->quantity >= $remainingToDeduct) {
                $batch->decrement('quantity', $remainingToDeduct);
                $remainingToDeduct = 0;
            } else {
                $remainingToDeduct -= $batch->quantity;
                $batch->update(['quantity' => 0]);
            }
        }
        
        // After reducing stock, check if a reorder is needed
        $this->checkAndTriggerReorder($drug);
    }

    /**
     * Check if a drug's stock is below the threshold and trigger an auto-reorder if necessary.
     *
     * @param Drug $drug
     * @return void
     */
    public function checkAndTriggerReorder(Drug $drug)
    {
        $drug->refresh(); // Ensure we have the latest total_stock
        $threshold = $drug->reorder_level ?? 10;

        if ($drug->total_stock < $threshold && $drug->supplier_id) {
            // Check if there's already a pending purchase order for this drug
            $existingPOItem = PurchaseOrderItem::where('drug_id', $drug->id)
                ->whereHas('purchaseOrder', function($q) {
                    $q->where('status', 'pending');
                })->exists();

            if (!$existingPOItem) {
                $unitCost = $drug->trade_price ?? 0;
                $quantity = 50;
                
                $po = PurchaseOrder::create([
                    'supplier_id' => $drug->supplier_id,
                    'order_date' => now(),
                    'status' => 'pending',
                    'total_amount' => $unitCost * $quantity,
                ]);

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'drug_id' => $drug->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                ]);

                // Send email to supplier
                if ($po->supplier->email) {
                    \Illuminate\Support\Facades\Mail::to($po->supplier->email)->send(new \App\Mail\PurchaseOrderCreated($po));
                }
            }
        }
    }

    /**
     * Increment stock for a drug (used for returns).
     *
     * @param Drug $drug
     * @param mixed $quantity
     * @return void
     */
    public function restock(Drug $drug, $quantity)
    {
        // Find the most recently added active batch or create a default one
        $batch = InventoryItem::where('drug_id', $drug->id)
            ->orderBy('id', 'desc')
            ->first();

        if ($batch) {
            $batch->increment('quantity', $quantity);
        } else {
            // Create a new batch if none exists
            InventoryItem::create([
                'drug_id' => $drug->id,
                'quantity' => $quantity,
                'batch_number' => 'RESTOCK-' . now()->format('Ymd'),
                'expiry_date' => now()->addYear(),
            ]);
        }

        $drug->refresh();
    }
}
