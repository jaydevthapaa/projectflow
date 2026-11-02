<?php

namespace App\Http\Controllers;

use App\Services\DashboardAnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        DashboardAnalyticsService $dashboardAnalytics,
    ): View {
        return view('dashboard', $dashboardAnalytics->for($request->user()));
    }
}
