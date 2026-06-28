<?php

namespace App\Console\Commands;

use App\CentralLogics\Helpers;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Console\Command;

class BroadcastScheduledOrders extends Command
{
    protected $signature = 'orders:broadcast-scheduled';
    protected $description = 'Retry driver broadcast for unassigned orders (instant + scheduled), alert admin if overdue';

    // Re-broadcast every 5 minutes if still no driver
    const RETRY_INTERVAL_MINUTES = 5;

    // Notify admin if no driver accepts this many minutes after order was placed/scheduled
    const ADMIN_ALERT_AFTER_MINUTES = 10;

    // Stop retrying orders older than this many minutes (prevents stale orders from flooding drivers)
    const MAX_ORDER_AGE_MINUTES = 120;

    public function handle()
    {
        $this->broadcastInitialScheduled();
        $this->retryUnacceptedScheduled();
        $this->retryUnacceptedInstant();
    }

    /**
     * First broadcast: scheduled=1 orders due within 10 minutes
     */
    private function broadcastInitialScheduled()
    {
        $orders = Order::with(['zone', 'restaurant.vendor', 'customer', 'guest'])
            ->where('scheduled', 1)
            ->where('order_type', 'delivery')
            ->whereNull('delivery_man_id')
            ->whereIn('order_status', ['confirmed', 'pending'])
            ->whereBetween('schedule_at', [
                Carbon::now()->toDateTimeString(),
                Carbon::now()->addMinutes(10)->toDateTimeString(),
            ])
            ->withoutGlobalScopes()
            ->get();

        foreach ($orders as $order) {
            $this->broadcastToDrivers($order, 'scheduled');
            // scheduled=2 → first broadcast sent, now watching for driver acceptance
            Order::withoutGlobalScopes()->where('id', $order->id)->update(['scheduled' => 2]);
            $this->info("Initial broadcast: scheduled order #{$order->id}");
        }
    }

    /**
     * Retry: scheduled=2 orders still with no driver after schedule_at passed
     * Re-broadcast every RETRY_INTERVAL_MINUTES, alert admin after ADMIN_ALERT_AFTER_MINUTES
     */
    private function retryUnacceptedScheduled()
    {
        $orders = Order::with(['zone', 'restaurant.vendor', 'customer', 'guest'])
            ->where('scheduled', 2)
            ->where('order_type', 'delivery')
            ->whereNull('delivery_man_id')
            ->whereIn('order_status', ['confirmed', 'pending'])
            ->where('schedule_at', '<', Carbon::now()->toDateTimeString())
            ->where('schedule_at', '>=', Carbon::now()->subMinutes(self::MAX_ORDER_AGE_MINUTES)->toDateTimeString())
            ->withoutGlobalScopes()
            ->get();

        foreach ($orders as $order) {
            $minutesSinceScheduled = Carbon::parse($order->schedule_at)->diffInMinutes(Carbon::now());
            $minutesSinceLastUpdate = Carbon::parse($order->updated_at)->diffInMinutes(Carbon::now());

            if ($minutesSinceLastUpdate >= self::RETRY_INTERVAL_MINUTES) {
                $this->broadcastToDrivers($order, 'scheduled');
                Order::withoutGlobalScopes()->where('id', $order->id)->update(['updated_at' => Carbon::now()]);
                $this->info("Retry broadcast: scheduled order #{$order->id} ({$minutesSinceScheduled} mins overdue)");
            }

            if ($minutesSinceScheduled >= self::ADMIN_ALERT_AFTER_MINUTES) {
                $this->alertAdmin($order, $minutesSinceScheduled, 'scheduled');
            }
        }
    }

    /**
     * Retry: instant orders (scheduled=0) with no driver still unassigned
     * Only runs when order_confirmation_model=deliveryman
     * Re-broadcast every RETRY_INTERVAL_MINUTES, alert admin after ADMIN_ALERT_AFTER_MINUTES
     */
    private function retryUnacceptedInstant()
    {
        $orders = Order::with(['zone', 'restaurant.vendor', 'customer', 'guest'])
            ->where('scheduled', 0)
            ->where('order_type', 'delivery')
            ->whereNull('delivery_man_id')
            ->whereIn('order_status', ['confirmed', 'pending'])
            ->where('created_at', '<', Carbon::now()->subMinutes(self::RETRY_INTERVAL_MINUTES)->toDateTimeString())
            ->where('created_at', '>=', Carbon::now()->subMinutes(self::MAX_ORDER_AGE_MINUTES)->toDateTimeString())
            ->withoutGlobalScopes()
            ->get();

        foreach ($orders as $order) {
            $minutesSincePlaced = Carbon::parse($order->created_at)->diffInMinutes(Carbon::now());
            $minutesSinceLastUpdate = Carbon::parse($order->updated_at)->diffInMinutes(Carbon::now());

            if ($minutesSinceLastUpdate >= self::RETRY_INTERVAL_MINUTES) {
                $this->broadcastToDrivers($order, 'instant');
                Order::withoutGlobalScopes()->where('id', $order->id)->update(['updated_at' => Carbon::now()]);
                $this->info("Retry broadcast: instant order #{$order->id} ({$minutesSincePlaced} mins since placed)");
            }

            if ($minutesSincePlaced >= self::ADMIN_ALERT_AFTER_MINUTES) {
                $this->alertAdmin($order, $minutesSincePlaced, 'instant');
            }
        }
    }

    private function broadcastToDrivers(Order $order, string $type)
    {
        try {
            if ($order->restaurant->sub_self_delivery) {
                $message = Helpers::order_status_update_message('deliveryman_new_order', 'en', 'deliveryman');
                $data = Helpers::makeDataForPushNotification(
                    title: translate('New_Order_Notification'),
                    message: $message,
                    orderId: $order->id,
                    type: '',
                    orderStatus: ''
                );
                Helpers::send_push_notif_to_topic($data, 'restaurant_dm_'.$order->restaurant_id, 'order_request');
            } else {
                Helpers::sentNotificationToDeliveryManTopic($order, 'cron_retry');
            }
        } catch (\Exception $e) {
            $this->error("Broadcast failed for {$type} order #{$order->id}: ".$e->getMessage());
            info("BroadcastOrders: broadcast failed for {$type} order #{$order->id} - ".$e->getMessage());
        }
    }

    private function alertAdmin(Order $order, int $minutesOverdue, string $type)
    {
        try {
            $label = $type === 'scheduled' ? 'Scheduled order' : 'Order';
            $data = Helpers::makeDataForPushNotification(
                title: translate('No Driver Found'),
                message: "{$label} #{$order->id} has no driver assigned ({$minutesOverdue} mins overdue). Please assign manually.",
                orderId: $order->id,
                type: 'new_order_admin',
                orderStatus: ''
            );
            Helpers::send_push_notif_to_topic($data, 'admin_message', 'order_request', url('/').'/admin/order/list/all');
        } catch (\Exception $e) {
            info("BroadcastOrders: admin alert failed for {$type} order #{$order->id} - ".$e->getMessage());
        }
    }
}
