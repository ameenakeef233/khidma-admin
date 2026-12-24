<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\AdminRecords;
use App\Http\Controllers\Controller;
use App\Models\DriverApplication;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DriverApplicationController extends Controller
{
    public function index(Request $request, AdminRecords $records): View
    {
        return $records->index($request, 'driver-applications');
    }

    public function show(DriverApplication $driverApplication, AdminRecords $records): View
    {
        return $records->show($driverApplication, 'driver-applications');
    }

    public function approve(Request $request, DriverApplication $driverApplication): RedirectResponse
    {
        $this->review($request, $driverApplication, 'approved');

        return redirect()->route('driver-applications.show', $driverApplication)->with('success', 'Driver application approved. The account can switch to Job mode in the app.');
    }

    public function reject(Request $request, DriverApplication $driverApplication): RedirectResponse
    {
        $this->review($request, $driverApplication, 'rejected');

        return redirect()->route('driver-applications.show', $driverApplication)->with('success', 'Driver application rejected. The applicant has been notified.');
    }

    private function review(Request $request, DriverApplication $application, string $status): void
    {
        $data = $request->validate(['reason' => [$status === 'rejected' ? 'required' : 'nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $application, $status, $data): void {
            $profile = Profile::whereKey($application->user_id)->lockForUpdate()->first();
            $locked = DriverApplication::whereKey($application->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending' || ! $profile) {
                throw ValidationException::withMessages(['application' => 'This application has already been reviewed or its account is unavailable. Refresh the application.']);
            }
            if ($status === 'approved') {
                $profile->update(['role' => 2, 'is_active' => false]);
            }
            $locked->update(['status' => $status]);
            AdminActions::record($request, 'driver-applications', (string) $locked->id, $status, ['status' => 'pending'], ['status' => $status], $data['reason'] ?? null);
            AdminActions::notify([$profile->id], 'admin_driver_application_'.$status, 'Driver application '.$status, $data['reason'] ?? 'Your driver application has been approved. Open your profile to switch to Job mode.', 'profile', $profile->id);
        }, 3);
    }
}
