<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics)
    {
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user && $user->is_active && $user->can('view analytics'), 403);

        // Explicit precedence keeps multi-role accounts on the broadest
        // authorized dashboard rather than rendering a lower-privilege view.
        if ($user->hasRole('Super Admin')) {
            return view('dashboards.admin', $this->analytics->adminDashboard());
        }

        if ($user->hasRole('Manager')) {
            return view('dashboards.manager', $this->analytics->managerDashboard($user));
        }

        if ($user->hasRole('Employee')) {
            return view('dashboards.employee', $this->analytics->employeeDashboard($user));
        }

        if ($user->hasRole('Viewer')) {
            return view('dashboards.viewer', $this->analytics->viewerDashboard());
        }

        abort(403, 'Your account does not have a dashboard role.');
    }
}
