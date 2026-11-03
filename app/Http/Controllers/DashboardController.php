<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardAnalyticsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics
    ) {}

    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_unless($user && $user->is_active, 403);

        $data = $this->cachedDashboardData(
            $user,
            fn(): array => $this->analytics->for($user)
        );

        return view('dashboard', $data);
    }

    /**
     * Cache dashboard aggregates briefly, with an isolated key per account.
     * The access fingerprint prevents reuse after a role or permission change.
     *
     * @return array<string, mixed>
     */
    private function cachedDashboardData(User $user, Closure $resolver): array
    {
        $ttl = max(
            0,
            (int) config('projectflow.dashboard_cache_seconds', 20)
        );

        if ($ttl === 0) {
            return $resolver();
        }

        $roles = $user->getRoleNames()
            ->sort()
            ->values()
            ->all();

        $permissions = $user->getAllPermissions()
            ->pluck('name')
            ->sort()
            ->values()
            ->all();

        $accessFingerprint = hash(
            'sha256',
            json_encode(
                [$roles, $permissions],
                JSON_THROW_ON_ERROR
            )
        );

        $updatedAt = $user->updated_at?->getTimestamp() ?? 0;

        $key = sprintf(
            'projectflow:dashboard:v1:user:%d:updated:%d:access:%s',
            $user->getKey(),
            $updatedAt,
            $accessFingerprint
        );

        return Cache::remember(
            $key,
            now()->addSeconds($ttl),
            $resolver
        );
    }
}
