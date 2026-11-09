<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryRequest;

class DeliveryRequestController extends Controller
{
    public function index()
    {
        $deliveries = DeliveryRequest::orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.delivery-requests.index', compact('deliveries'));
    }

    public function show(DeliveryRequest $deliveryRequest)
    {
        return view('admin.delivery-requests.show', compact('deliveryRequest'));
    }

    public function destroy(DeliveryRequest $deliveryRequest)
    {
        $deliveryRequest->delete();

        return redirect()
            ->route('delivery-requests.index')
            ->with('success', 'Rekod dipadam.');
    }
}