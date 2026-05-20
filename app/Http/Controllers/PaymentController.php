<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;
use AKCybex\JazzCash\Facades\JazzCash;

class PaymentController extends Controller
{


public function jazzCashPay(Request $req)
{
    $data = JazzCash::request()
        ->setAmount($req->amount)
        ->toArray([
            'billRef' => 'INV-' . now()->timestamp,
            'description' => 'Freelance service',
        ]);

    return view('jazzcash-form', compact('data'));
}

    public function googlePay(Request $request)
    {
        $request->validate([
            'token'  => 'required|string',
            'amount' => 'required|numeric|min:1',
        ]);

        Log::info('GPay token received: '.$request->token);

        // Example using Checkout.com API
        $client = new Client(['base_uri' => 'https://api.checkout.com/']);
        $resp = $client->post('payments', [
            'json' => [
                'source' => [
                   'type'  => 'token',
                   'token' => $request->token
                ],
                'amount'         => $request->amount * 100, // in minor units
                'currency'       => 'PKR',
                'capture'        => true,
                'reference'      => 'bid-purchase-'.uniqid(),
                'customer'       => ['email' => auth()->user()->email],
            ],
            'headers' => [
               'Authorization' => 'Bearer '.config('services.checkout.secret_key'),
               'Content-Type'  => 'application/json'
            ]
        ]);

        $body = json_decode($resp->getBody(), true);

        if ($body['response_code'] === '10000') {
            // Success! Credit the user’s bids:
            $bids = floor($request->amount / 15);
            auth()->user()->increment('total_bids', $bids);
            return response()->json([
              'status'  => true,
              'message' => "Payment captured, $bids bids added.",
            ]);
        }

        Log::error('GPay → checkout failed', $body);
        return response()->json([
          'status'  => false,
          'message' => 'Payment gateway error.',
        ], 400);
    }
}
