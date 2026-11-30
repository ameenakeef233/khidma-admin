<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SosAlert;

class SosAlertController extends Controller
{
    public function index()
    {
        $alerts = SosAlert::with('user')
            ->orderByRaw('resolved ASC')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        return view('admin.sos-alerts.index', compact('alerts'));
    }

    public function show(SosAlert $sosAlert)
    {
        $sosAlert->load('user');
        return view('admin.sos-alerts.show', compact('sosAlert'));
    }

    public function resolve(SosAlert $sosAlert)
    {
        SosAlert::whereKey($sosAlert->getKey())->where('resolved', false)
            ->update(['resolved' => true, 'resolved_at' => now()]);
        return redirect()->route('sos-alerts.index')->with('success', 'SOS ditandakan selesai.');
    }
}
