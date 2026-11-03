<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $status = $request->query('status');

        $users = User::with(['roles', 'department'])
            ->when(
                in_array($status, ['active', 'inactive'], true),
                function ($query) use ($status) {
                    $query->where(
                        'is_active',
                        $status === 'active'
                    );
                }
            )
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }


    public function create(): View
    {
        Gate::authorize('create', User::class);

        $roles = Role::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $departments = Department::orderBy('name')->get();

        return view('admin.users.create', compact(
            'roles',
            'departments'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults(), 'confirmed'],
            'role' => [
                'required',
                Rule::exists('roles', 'name')
                    ->where('guard_name', 'web'),
            ],
            'department_id' => [
                'nullable',
                'integer',
                'exists:departments,id',
            ],
            'is_active' => ['required', 'boolean'],
        ]);

        $actor = $request->user();
        DB::transaction(function () use ($validated, $actor) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'department_id' => $validated['department_id'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $user->assignRole($validated['role']);
            app(ActivityLogger::class)->record(
                $actor,
                'user.role_changed',
                $user,
                ['before' => ['roles' => []], 'after' => ['roles' => [$validated['role']]]],
                $actor->name . ' assigned the ' . $validated['role'] . ' role to ' . $user->name . '.'
            );
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $user->load(['roles', 'department']);

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $user->load('roles');

        $roles = Role::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $departments = Department::orderBy('name')->get();

        return view('admin.users.edit', compact(
            'user',
            'roles',
            'departments'
        ));
    }

    public function update(
        Request $request,
        User $user
    ): RedirectResponse {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', Password::defaults(), 'confirmed'],
            'role' => [
                'required',
                Rule::exists('roles', 'name')
                    ->where('guard_name', 'web'),
            ],
            'department_id' => [
                'nullable',
                'integer',
                'exists:departments,id',
            ],
            'is_active' => ['required', 'boolean'],
        ]);

        $newRole = $validated['role'];
        $willBeActive = (bool) $validated['is_active'];
        $previousRoles = $user->getRoleNames()->sort()->values()->all();
        $actor = $request->user();

        DB::transaction(function () use (
            $validated,
            $user,
            $newRole,
            $willBeActive,
            $previousRoles,
            $actor
        ) {
            $isLastActiveSuperAdmin =
                $user->hasRole('Super Admin')
                && $user->is_active
                && (
                    $newRole !== 'Super Admin'
                    || ! $willBeActive
                )
                && User::where('is_active', true)
                ->whereHas('roles', function ($query) {
                    $query->where('name', 'Super Admin')
                        ->where('guard_name', 'web');
                })
                ->count() <= 1;

            if ($isLastActiveSuperAdmin) {
                abort(
                    422,
                    'The last active Super Admin cannot be demoted or deactivated.'
                );
            }

            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'department_id' => $validated['department_id'] ?? null,
                'is_active' => $willBeActive,
            ];

            if (! empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }

            $user->update($data);
            $user->syncRoles([$newRole]);

            $currentRoles = $user->fresh()->getRoleNames()->sort()->values()->all();
            if ($previousRoles !== $currentRoles) {
                app(ActivityLogger::class)->record(
                    $actor,
                    'user.role_changed',
                    $user,
                    ['before' => ['roles' => $previousRoles], 'after' => ['roles' => $currentRoles]],
                    $actor->name . ' changed the roles for ' . $user->name . ' from ' . implode(', ', $previousRoles ?: ['none']) . ' to ' . implode(', ', $currentRoles ?: ['none']) . '.'
                );
            }
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        if ((int) $user->getKey() === (int) request()->user()->getKey()) {
            return back()->with(
                'error',
                'You cannot delete your own account.'
            );
        }

        if (
            $user->hasRole('Super Admin')
            && $user->is_active
            && User::where('is_active', true)
            ->whereHas('roles', function ($query) {
                $query->where('name', 'Super Admin')
                    ->where('guard_name', 'web');
            })
            ->count() <= 1
        ) {
            return back()->with(
                'error',
                'The last active Super Admin cannot be deleted.'
            );
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }
}
