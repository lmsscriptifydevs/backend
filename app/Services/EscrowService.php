<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class EscrowService
{
    protected $baseUrl;
    protected $userName;
    protected $apiKey;
    protected $apiSecret;

    public function __construct()
    {
        $this->baseUrl = config('escrow.base_url');
        $this->userName = config('escrow.user_name');
        $this->apiKey   = config('escrow.api_key');
        $this->apiSecret = config('escrow.api_secret');
    }

 public function createTransaction(array $data): array
{
    try {
        $payload = [
            'currency'     => 'USD',
            'description'  => $data['description'],
            'parties'      => [
                ['role' => 'buyer',  'customer' => $data['buyer']['email']],
                ['role' => 'seller', 'customer' => $data['seller']['email']],
            ],
            'items'        => [
                [
                    'title'              => $data['project_title'],
                    'description'        => $data['project_description'],
                    'type'               => 'service',
                    'inspection_period'  => 86400,
                    'quantity'           => 1,
                    'schedule'           => [
                        [
                            'amount'              => (float) $data['amount'],
                            'payer_customer'      => $data['buyer']['email'],
                            'beneficiary_customer'=> $data['seller']['email'],
                        ]
                    ]
                ]
            ]
        ];

        Log::info('Creating Escrow transaction', ['payload' => $payload]);

        $response = Http::withToken($this->apiKey)
            ->post("{$this->baseUrl}/transaction", $payload);

        if ($response->successful()) {
            return ['success' => true, 'data' => $response->json()];
        }

        Log::error('Escrow API error', [
            'status' => $response->status(),
            'body' => $response->body()
        ]);

        return ['success' => false, 'error' => $response->json()['message'] ?? 'Unknown error'];
    } catch (Exception $e) {
        Log::error('Escrow exception', ['message' => $e->getMessage()]);
        return ['success' => false, 'error' => 'Escrow service unavailable'];
    }
}


    /**
     * Get transaction details
     */
    public function getTransaction($transactionId)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->get($this->baseUrl . '/transactions/' . $transactionId);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Transaction not found'
            ];
        } catch (Exception $e) {
            Log::error('Get Transaction Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Service unavailable'
            ];
        }
    }

    /**
     * Release funds to seller
     */
    public function releaseFunds($transactionId)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/transactions/' . $transactionId . '/release');

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Release failed'
            ];
        } catch (Exception $e) {
            Log::error('Release Funds Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Service unavailable'
            ];
        }
    }

    /**
     * Cancel transaction (refund to buyer)
     */
    public function cancelTransaction($transactionId)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/transactions/' . $transactionId . '/cancel');

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Cancel failed'
            ];
        } catch (Exception $e) {
            Log::error('Cancel Transaction Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Service unavailable'
            ];
        }
    }
}
