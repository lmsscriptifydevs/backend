<?php

namespace App\Http\Controllers;

use App\Models\UserWallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SetbillingwallatController extends Controller
{
    public function savePayoutMethod(Request $request)
    {
        try {
            $request->validate([
                'wallet_type' => 'required|string',
                'mobile_number' => 'required|string',
                'account_title' => 'required|string',
            ]);

            $userId = auth()->id();
            if (!$userId) {
                return response([
                    "status" => false,
                    "message" => "Unauthorized access. Please login first."
                ], 401);
            }

            $wallet = UserWallet::updateOrCreate(
                [
                    'user_id' => $userId,
                    'wallet_type' => $request->wallet_type
                ],
                [
                    'mobile_number' => $request->mobile_number,
                    'account_title' => $request->account_title,
                ]
            );

            return response([
                "status" => true,
                "message" => "Payout method saved successfully",
                "data" => $wallet
            ], 200);

        } catch (\Throwable $e) {
            Log::error('savePayoutMethod error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response([
                "status" => false,
                "message" => "Failed to save: " . $e->getMessage()
            ], 500);
        }
    }

    public function getPayoutMethod(Request $request)
    {
        try {
            $userId = auth()->id();
            if (!$userId) {
                return response([
                    "status" => false,
                    "message" => "Unauthorized access."
                ], 401);
            }

            $wallets = UserWallet::where('user_id', $userId)->get();

            if ($wallets->isEmpty()) {
                return response([
                    "status" => false,
                    "message" => "No payout method found",
                    "data" => null
                ], 404);
            }

            return response([
                "status" => true,
                "message" => "Payout methods fetched successfully",
                "data" => $wallets
            ], 200);

        } catch (\Throwable $e) {
            Log::error('getPayoutMethod error: ' . $e->getMessage());
            return response([
                "status" => false,
                "message" => "Failed to fetch: " . $e->getMessage()
            ], 500);
        }
    }

    public function updatePayoutMethod(Request $request)
    {
        try {
            $request->validate([
                'wallet_id' => 'required|integer',
                'wallet_type' => 'required|string',
                'mobile_number' => 'required|string',
                'account_title' => 'required|string',
            ]);

            $userId = auth()->id();
            if (!$userId) {
                return response([
                    "status" => false,
                    "message" => "Unauthorized access."
                ], 401);
            }

            $wallet = UserWallet::where('id', $request->wallet_id)
                                ->where('user_id', $userId)
                                ->first();

            if (!$wallet) {
                return response([
                    "status" => false,
                    "message" => "Payout method not found"
                ], 404);
            }

            $wallet->wallet_type = $request->wallet_type;
            $wallet->mobile_number = $request->mobile_number;
            $wallet->account_title = $request->account_title;
            $wallet->save();

            return response([
                "status" => true,
                "message" => "Payout method updated successfully",
                "data" => $wallet
            ], 200);

        } catch (\Throwable $e) {
            Log::error('updatePayoutMethod error: ' . $e->getMessage());
            return response([
                "status" => false,
                "message" => "Failed to update: " . $e->getMessage()
            ], 500);
        }
    }

    // --- NAYA FUNCTION: DELETE PAYOUT METHOD ---
    public function deletePayoutMethod(Request $request)
    {
        try {
            $request->validate([
                'wallet_id' => 'required|integer',
            ]);

            $userId = auth()->id();
            if (!$userId) {
                return response([
                    "status" => false,
                    "message" => "Unauthorized access."
                ], 401);
            }

            $wallet = UserWallet::where('id', $request->wallet_id)
                                ->where('user_id', $userId)
                                ->first();

            if (!$wallet) {
                return response([
                    "status" => false,
                    "message" => "Payout method not found"
                ], 404);
            }

            $wallet->delete();

            return response([
                "status" => true,
                "message" => "Payout method deleted successfully"
            ], 200);

        } catch (\Throwable $e) {
            Log::error('deletePayoutMethod error: ' . $e->getMessage());
            return response([
                "status" => false,
                "message" => "Failed to delete: " . $e->getMessage()
            ], 500);
        }
    }
}