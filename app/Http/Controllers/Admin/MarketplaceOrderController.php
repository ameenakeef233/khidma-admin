<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\AdminRecords;
use App\Http\Controllers\Controller;
use App\Models\MarketplaceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarketplaceOrderController extends Controller
{
    public function index(Request $request, AdminRecords $records): View
    {
        return $records->index($request, 'marketplace-orders');
    }

    public function show(MarketplaceOrder $marketplaceOrder, AdminRecords $records): View
    {
        return $records->show($marketplaceOrder, 'marketplace-orders');
    }

    public function cancel(Request $request, MarketplaceOrder $marketplaceOrder, AdminActions $actions): RedirectResponse
    {
        $actions->cancel($request, 'marketplace-orders', $marketplaceOrder);

        return redirect()->route('marketplace-orders.show', $marketplaceOrder)->with('success', 'Cancelled. The record and its history have been preserved.');
    }

    public function destroy(Request $request, MarketplaceOrder $marketplaceOrder, AdminActions $actions): RedirectResponse
    {
        return redirect()->route('marketplace-orders.show', $marketplaceOrder)->withErrors(['record' => 'Use Cancel with a reason for eligible requests. Service and payment history cannot be deleted.']);
    }
}
