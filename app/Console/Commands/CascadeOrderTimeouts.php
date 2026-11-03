<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\OrderSellerQueue;

class CascadeOrderTimeouts extends Command
{
    protected $signature = 'orders:cascade-timeouts';

    protected $description = 'Automatically reassign pending orders after 15 minutes';

    public function handle()
    {
        $cutoffTime = now()->subMinutes(15);

        // Find orders whose currently assigned seller has timed out
        $orderIds = DB::table('orders')
            ->join('order_seller_queue', function ($join) {
                $join->on('orders.id', '=', 'order_seller_queue.order_id')
                    ->on('orders.seller_id', '=', 'order_seller_queue.seller_id');
            })
            ->where('orders.status', 'pending_acceptance')
            ->where('order_seller_queue.status', 'pending')
            ->whereNotNull('order_seller_queue.assigned_at')
            ->where('order_seller_queue.assigned_at', '<=', $cutoffTime)
            ->pluck('orders.id');

        $processed = 0;

        foreach ($orderIds as $orderId) {

            try {

                DB::transaction(function () use ($orderId, $cutoffTime, &$processed) {

                    $order = Order::where('id', $orderId)
                        ->lockForUpdate()
                        ->first();

                    if (!$order || $order->status !== 'pending_acceptance') {
                        return;
                    }

                    if (!$order->seller_id) {
                        return;
                    }

                    // Lock the current seller queue row
                    $currentQueue = OrderSellerQueue::where('order_id', $order->id)
                        ->where('seller_id', $order->seller_id)
                        ->where('status', 'pending')
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$currentQueue ||
                        !$currentQueue->assigned_at ||
                        $currentQueue->assigned_at->gt($cutoffTime)
                    ) {
                        return;
                    }

                    $currentQueue->status = 'timed_out';
                    $currentQueue->save();

                    // Find next seller according to priority
                    $nextSeller = OrderSellerQueue::where('order_id', $order->id)
                        ->where('status', 'pending')
                        ->where('priority', '>', $currentQueue->priority)
                        ->orderBy('priority')
                        ->lockForUpdate()
                        ->first();

                    if ($nextSeller) {

                        // Assign order to next seller
                        $order->seller_id = $nextSeller->seller_id;
                        $order->status = 'pending_acceptance';
                        $order->save();
                        $nextSeller->assigned_at = now();
                        $nextSeller->save();

                        $order->orderDetails()->update([
                            'seller_id' => $nextSeller->seller_id
                        ]);

                        Log::info('Order automatically reassigned', [
                            'order_id' => $order->id,
                            'previous_seller' => $currentQueue->seller_id,
                            'next_seller' => $nextSeller->seller_id,
                            'priority' => $nextSeller->priority
                        ]);

                    } else {

                        // All sellers have timed out
                        $order->seller_id = null;
                        $order->status = 'failed';
                        $order->save();

                        Log::critical('Order cascade failed: All sellers timed out', [
                            'order_id' => $order->id,
                            'last_seller' => $currentQueue->seller_id
                        ]);

                        // TODO: Trigger your Admin notification/email here.
                    }

                    $processed++;

                }, 3);

            } catch (\Throwable $e) {

                Log::error('Order Cascade Timeout Error', [
                    'order_id' => $orderId,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("Cascade timeout completed. Processed: {$processed}");

        return Command::SUCCESS;
    }
}
