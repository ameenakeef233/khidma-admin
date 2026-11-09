<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverApplication;
use App\Models\Profile;
use Illuminate\Support\Facades\Http;

class DriverApplicationController extends Controller
{
    public function index()
    {
        $applications = DriverApplication::with('profile')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        return view('admin.driver-applications.index', compact('applications'));
    }

    public function show(DriverApplication $driverApplication)
    {
        $driverApplication->load('profile');
        return view('admin.driver-applications.show', compact('driverApplication'));
    }

    public function approve(DriverApplication $driverApplication)
    {
        $driverApplication->update(['status' => 'approved']);
        $profile = Profile::where('id', $driverApplication->user_id)->first();
        if ($profile) {
            $profile->update(['role' => 2]);
            if (config('services.resend.key')) {
                Http::withToken(config('services.resend.key'))
                    ->post('https://api.resend.com/emails', [
                        'from' => 'Khidma <onboarding@resend.dev>',
                        'to' => [$profile->email],
                        'subject' => 'Khidma — Permohonan Driver Diluluskan!',
                        'html' => '<h2>Tahniah!</h2><p>Permohonan anda diluluskan. Boleh mula terima tempahan.</p>',
                    ]);
            }
        }
        return redirect()->route('driver-applications.index')->with('success', 'Application diluluskan.');
    }

    public function reject(DriverApplication $driverApplication)
    {
        $driverApplication->update(['status' => 'rejected']);
        return redirect()->route('driver-applications.index')->with('success', 'Application ditolak.');
    }
}