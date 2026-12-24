<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\AdminRecords;
use App\Http\Controllers\Controller;
use App\Models\SosAlert;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SosAlertController extends Controller
{
    public function index(Request $request, AdminRecords $records): View
    {
        return $records->index($request, 'sos-alerts');
    }

    public function show(SosAlert $sosAlert, AdminRecords $records): View
    {
        return $records->show($sosAlert, 'sos-alerts');
    }

    public function resolve(Request $request, SosAlert $sosAlert): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $sosAlert, $data): void {
            $locked = SosAlert::whereKey($sosAlert->id)->lockForUpdate()->firstOrFail();
            if ($locked->resolved) {
                throw ValidationException::withMessages(['alert' => 'This SOS alert has already been resolved.']);
            }
            $locked->update(['resolved' => true, 'resolved_at' => now()]);
            AdminActions::record($request, 'sos-alerts', (string) $locked->id, 'resolved', ['resolved' => false], ['resolved' => true], $data['reason']);
        }, 3);

        return redirect()->route('sos-alerts.show', $sosAlert)->with('success', 'SOS alert resolved. Your follow-up note has been saved.');
    }
}
