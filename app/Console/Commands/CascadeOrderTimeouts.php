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

        $orderIds = DB::table('orders')
            ->join('order_seller_queue', function ($join) {
                $join->on('orders.id', '=', 'order_seller_queue.order_id')
                    ->on('orders.seller_id', '=', 'order_seller_queue.seller_id');
            })
            ->where('orders.status', 'pending_acceptance')
            ->where('order_seller_queue.status', 'pending')
            ->whereNotNull('order_seller_queue.assigned_at')
            ->where('order_seller_queue.assigned_at', '<=', $cutoffTime)
            ->distinct()
            ->pluck('orders.id');

        $processed = 0;
        $adminAssigned = 0;

        foreach ($orderIds as $orderId) {

            try {

                $result = DB::transaction(function () use ($orderId, $cutoffTime) {

                    // Lock order
                    $order = Order::where('id', $orderId)
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$order ||
                        $order->status !== 'pending_acceptance' ||
                        !$order->seller_id
                    ) {
                        return 'skipped';
                    }

                    $admin = get_admin();
                    if ($admin && $order->seller_id == $admin->id) {
                        return 'skipped';
                    }

                    // Get current seller queue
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
                        return 'skipped';
                    }

                    $currentQueue->status = 'timed_out';
                    $currentQueue->save();

                    // Find next pending seller by priority
                    $nextSeller = OrderSellerQueue::where('order_id', $order->id)
                        ->where('status', 'pending')
                        ->where('priority', '>', $currentQueue->priority)
                        ->orderBy('priority', 'asc')
                        ->lockForUpdate()
                        ->first();

                    // Assign next seller
                    if ($nextSeller) {

                        $nextSeller->assigned_at = now();
                        $nextSeller->save();

                        $order->seller_id = $nextSeller->seller_id;
                        $order->status = 'pending_acceptance';
                        $order->save();

                        $order->orderDetails()->update([
                            'seller_id' => $nextSeller->seller_id
                        ]);

                        Log::info('Order automatically reassigned', [
                            'order_id' => $order->id,
                            'previous_seller' => $currentQueue->seller_id,
                            'next_seller' => $nextSeller->seller_id,
                            'priority' => $nextSeller->priority,
                        ]);

                        return 'reassigned';
                    }

                    $order->seller_id = null;
                    $order->status = 'failed';
                    $order->save();

                    $order->orderDetails()->update([
                        'seller_id' => null
                    ]);

                    // Log::critical('Order transferred to Admin', [
                    //     'order_id' => $order->id,
                    //     'previous_seller' => $currentQueue->seller_id,
                    //     'last_priority' => $currentQueue->priority,
                    // ]);

                    Log::critical('Order marked failed - all sellers timed out, unassigned', [
                        'order_id' => $order->id,
                        'status' => 'failed',
                        'previous_seller' => $currentQueue->seller_id,
                        'last_priority' => $currentQueue->priority,
                    ]);

                    // 1. Direct Admin Email Alert
                    try {
                        $admin = get_admin();
                        if ($admin && $admin->email) {
                            $mailData = [
                                'subject' => 'Action Required: Order #' . $order->code . ' Failed to Assign',
                                'content' => '<p>Hello <strong>' . $admin->name . '</strong>,</p>'
                                           . '<p>Order <strong>#' . $order->code . '</strong> could not be accepted by any seller within the timeout window and is now unassigned.</p>'
                                           . '<p>Please log in to the Admin Panel to review and manage this order.</p>'
                            ];
                            \Illuminate\Support\Facades\Mail::to($admin->email)->send(new \App\Mail\MailManager($mailData));
                        }
                    } catch (\Throwable $e) {
                        Log::error('Admin alert email failed: ' . $e->getMessage());
                    }

                    // 2. Panel notification
                    try {
                        \App\Utility\NotificationUtility::sendNotification($order, 'failed');
                    } catch (\Throwable $e) {
                        Log::error('Admin alert notification failed: ' . $e->getMessage());
                    }

                    return 'admin';
                }, 3);

                if ($result === 'reassigned') {
                    $processed++;
                } elseif ($result === 'admin') {
                    $processed++;
                    $adminAssigned++;
                }
            } catch (\Throwable $e) {

                Log::error('Order Cascade Timeout Error', [
                    'order_id' => $orderId,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);
            }
        }

        $this->info("Cascade timeout completed.");
        $this->info("Processed: {$processed}");
        $this->info("Assigned to Admin: {$adminAssigned}");

        return Command::SUCCESS;
    }
}
