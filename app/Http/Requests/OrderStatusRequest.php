<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Order;
use App\Services\OrderService;

class OrderStatusRequest extends FormRequest
{
    public function rules()
    {
        return [
            'order_id' => 'required|exists:orders,id',
            'status' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    $order = Order::find($this->order_id);
                    if ($order && !OrderService::isValidStatusTransition($order->status, $value)) {
                        $fail("Invalid status transition from {$order->status} to {$value}");
                    }
                }
            ]
        ];
    }
}
