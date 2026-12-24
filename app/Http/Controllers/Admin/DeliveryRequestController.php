<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\AdminRecords;
use App\Http\Controllers\Controller;
use App\Models\DeliveryRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeliveryRequestController extends Controller
{
    public function index(Request $request, AdminRecords $records): View
    {
        return $records->index($request, 'delivery-requests');
    }

    public function show(DeliveryRequest $deliveryRequest, AdminRecords $records): View
    {
        return $records->show($deliveryRequest, 'delivery-requests');
    }

    public function cancel(Request $request, DeliveryRequest $deliveryRequest, AdminActions $actions): RedirectResponse
    {
        $actions->cancel($request, 'delivery-requests', $deliveryRequest);

        return redirect()->route('delivery-requests.show', $deliveryRequest)->with('success', 'Cancelled. The record and its history have been preserved.');
    }

    public function destroy(Request $request, DeliveryRequest $deliveryRequest, AdminActions $actions): RedirectResponse
    {
        return redirect()->route('delivery-requests.show', $deliveryRequest)->withErrors(['record' => 'Use Cancel with a reason for eligible requests. Service and payment history cannot be deleted.']);
    }
}
