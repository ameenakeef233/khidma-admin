<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CommunityReportController extends Controller
{
    public function index()
    {
        $available = Schema::hasTable('campus_reports');
        $reports = $available ? DB::table('campus_reports as reports')
            ->leftJoin('profiles as reporter', 'reporter.id', '=', 'reports.reporter')
            ->leftJoin('profiles as subject', 'subject.id', '=', 'reports.subject_id')
            ->select('reports.*', 'reporter.name as reporter_name', 'subject.name as subject_name')
            ->orderByDesc('reports.created_at')->paginate(25) : null;

        return view('admin.community-reports', compact('reports', 'available'));
    }
}
