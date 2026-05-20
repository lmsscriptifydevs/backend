<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Carbon\Carbon;

class EvaluateUserLevels extends Command
{
    protected $signature = 'users:evaluate-levels';
    protected $description = 'Evaluate and update user levels based on orders, income, and ratings';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $users = User::all(); // Fetch all users

        foreach ($users as $user) {
            // Count orders in the last 6 months
            $orders = $user->orders()
                ->where('created_at', '>=', Carbon::now()->subMonths(6))
                ->count();

            // Calculate total income in the last 6 months
            $income = $user->orders()->sum('amount');

            // Calculate average rating
            $rating = $user->reviews()->avg('rating'); // Assuming `reviews` relation exists

            // Determine user level
            if ($orders >= 100 && $income >= 1000 && $rating >= 4) {
                $user->update(['level' => 'Top Rated']);
            } elseif ($orders >= 20 && $income >= 200 && $rating >= 4) {
                $user->update(['level' => 'Level 3']);
            } elseif ($orders >= 10 && $income >= 100 && $rating >= 4) {
                $user->update(['level' => 'Level 2']);
            } elseif ($orders >= 5 && $income >= 25 && $rating >= 4) {
                $user->update(['level' => 'Level 1']);
            } else {
                $user->update(['level' => 'New']); // Default level
            }
        }

        $this->info('User levels updated successfully!');
    }
}
