<?php

namespace App\Http\Controllers\Admin;

use App\AdminActions;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CommunityReportController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(['open', 'resolved', 'dismissed'])], 'search' => ['nullable', 'string', 'max:160']]);
        $available = Schema::hasTable('campus_reports');
        $reviewsAvailable = Schema::hasTable('admin_report_reviews');
        $reports = null;
        if ($available) {
            $query = DB::table('campus_reports as reports')
                ->leftJoin('profiles as reporter', 'reporter.id', '=', 'reports.reporter')
                ->leftJoin('profiles as subject', 'subject.id', '=', 'reports.subject_id')
                ->select('reports.*', 'reporter.name as reporter_name', 'subject.name as subject_name');
            if ($reviewsAvailable) {
                $query->leftJoin('admin_report_reviews as review', 'review.report_id', '=', 'reports.id')
                    ->addSelect('review.status as review_status', 'review.resolution_note', 'review.reviewed_at');
                if ($status = $data['status'] ?? null) {
                    $status === 'open' ? $query->where(fn ($q) => $q->whereNull('review.status')->orWhere('review.status', 'open')) : $query->where('review.status', $status);
                }
            }
            if ($term = trim($data['search'] ?? '')) {
                $query->where(fn ($q) => $q->whereLike('reports.reason', '%'.$term.'%')->orWhereLike('subject.name', '%'.$term.'%')->orWhereLike('reporter.name', '%'.$term.'%'));
            }
            $reports = $query->orderByDesc('reports.created_at')->orderByDesc('reports.id')->paginate(20)->withQueryString();
        }

        return view('admin.community-reports', compact('reports', 'available', 'reviewsAvailable'));
    }

    public function review(Request $request, string $report): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'resolved', 'dismissed'])], 'resolution_note' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $report, $data): void {
            abort_unless(DB::table('campus_reports')->where('id', $report)->lockForUpdate()->first(), 404);
            $before = DB::table('admin_report_reviews')->where('report_id', $report)->first();
            DB::table('admin_report_reviews')->updateOrInsert(['report_id' => $report], $data + ['reviewed_by' => (string) $request->user()->getAuthIdentifier(), 'reviewed_at' => now()]);
            AdminActions::record($request, 'community-reports', $report, 'reviewed', ['status' => $before?->status ?? 'open'], ['status' => $data['status']], $data['resolution_note']);
        }, 3);

        return redirect()->route('community-reports.index')->with('success','Report review saved. Account permissions are unchanged.');
    }
}
