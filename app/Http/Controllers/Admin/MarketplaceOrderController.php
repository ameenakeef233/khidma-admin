<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceOrder;

class MarketplaceOrderController extends Controller
{
    public function index()
    {
        $orders = MarketplaceOrder::with(['buyer', 'seller', 'item'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.marketplace-orders.index', compact('orders'));
    }

    public function show(MarketplaceOrder $marketplaceOrder)
    {
        return view('admin.marketplace-orders.show', compact('marketplaceOrder'));
    }
}
