<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AutoCancelOverdueOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:auto-cancel';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically cancel orders that are overdue and have maxed out deadline extensions';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $orders = \App\Models\Order::with('offer')
            ->whereNotIn('status', ['completed', 'cancelled', 'delivered', 'disputed'])
            ->where('deadline_extensions_count', '>=', 4)
            ->get();

        $count = 0;

        foreach ($orders as $order) {
            $offer = $order->offer;
            if (!$offer || !$offer->date) continue;

            $deadline = \Carbon\Carbon::parse($offer->date)->addDays($order->deadline_extended_by_days);

            if (\Carbon\Carbon::now()->isAfter($deadline)) {
                $order->update(['status' => 'cancelled']);
                $count++;
            }
        }

        $this->info("Auto-canceled $count overdue orders.");
        return 0;
    }
}
