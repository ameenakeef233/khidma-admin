<?php

namespace App\Http\Controllers\Admin;

use App\AdminMetrics;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(AdminMetrics $metrics): View
    {
        return view('admin.dashboard', ['stats' => $metrics->snapshot()]);
    }
}
