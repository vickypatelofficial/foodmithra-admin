<?php

namespace App\Console\Commands;

use Exception;
use App\Models\User;
use App\Models\Subscription;
use Illuminate\Console\Command;
use App\CentralLogics\Helpers;
use App\CentralLogics\OrderLogic;

class ProcessDailySubscriptions extends Command
{
    protected $signature = 'subscriptions:process-daily';
    protected $description = 'Create recurring subscription orders for today and expire ended customer subscriptions';

    public function handle()
    {
        $this->createTodayOrderLogs();
        $this->expireEndedSubscriptions();
    }

    /**
     * Create today's recurring orders for all active customer subscriptions.
     * Bypasses the date-guard used in middleware so the cron always runs at midnight.
     */
    private function createTodayOrderLogs()
    {
        try {
            Helpers::insert_business_settings_key('check_subscription_validity_on', now()->format('Y-m-d'));
            Helpers::create_subscription_order_logs();
            $this->info('Subscription order logs created for ' . now()->format('Y-m-d'));
        } catch (Exception $e) {
            $this->error('Failed to create subscription order logs: ' . $e->getMessage());
            info('ProcessDailySubscriptions@createTodayOrderLogs: ' . $e->getMessage());
        }
    }

    /**
     * Expire all customer subscriptions whose end_at has passed
     * and refund any overpaid balance back to wallet.
     */
    private function expireEndedSubscriptions()
    {
        $userIds = Subscription::expired()->distinct()->pluck('user_id');

        $count = 0;
        foreach ($userIds as $userId) {
            $user = User::find($userId);
            if (!$user) {
                continue;
            }
            try {
                OrderLogic::check_subscription($user);
                $count++;
            } catch (Exception $e) {
                $this->error("Failed to expire subscriptions for user #{$userId}: " . $e->getMessage());
                info("ProcessDailySubscriptions@expireEndedSubscriptions user#{$userId}: " . $e->getMessage());
            }
        }

        $this->info("Expired subscriptions processed for {$count} user(s).");
    }
}
