<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

class OrderReceiptController extends Controller
{
    public function __invoke(Order $order): View
    {
        $order->load(['customer', 'items.service']);

        return view('orders.receipt', [
            'order' => $order,
            'settings' => Setting::allValues(),
        ]);
    }
}
