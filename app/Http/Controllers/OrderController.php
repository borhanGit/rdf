<?php

namespace App\Http\Controllers;

use App\Models\Order;

class OrderController extends Controller
{
    public function thankyou(Order $order)
    {
        return view('orders.thankyou', compact('order'));
    }
}
