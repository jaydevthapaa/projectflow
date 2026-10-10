<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

class DepartmentController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Department::class);
        $departments = Department::with('departmentHead')
            ->withCount('members')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.departments.index', compact('departments'));
    }

    public function create(): View
    {
        Gate::authorize('create', Department::class);
        $users = User::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.departments.create', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Department::class);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'department_head_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    if ($value && ! User::whereKey($value)
                        ->where('is_active', true)
                        ->exists()) {
                        $fail('The department head must be an active user.');
                    }
                },
            ],
        ]);

        Department::create($validated);

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Department created successfully.');
    }

    public function show(Department $department): View
    {
        Gate::authorize('view', $department);
        $department->load([
            'departmentHead',
            'members' => fn($query) => $query->orderBy('name'),
        ]);

        return view('admin.departments.show', compact('department'));
    }

    public function edit(Department $department): View
    {
        Gate::authorize('update', $department);
        $users = User::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view(
            'admin.departments.edit',
            compact('department', 'users')
        );
    }

    public function update(
        Request $request,
        Department $department
    ): RedirectResponse {
        Gate::authorize('update', $department);
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments', 'name')->ignore($department->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'department_head_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    if ($value && ! User::whereKey($value)
                        ->where('is_active', true)
                        ->exists()) {
                        $fail('The department head must be an active user.');
                    }
                },
            ],
        ]);

        $department->update($validated);

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        Gate::authorize('delete', $department);
        $department->delete();

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Department deleted successfully.');
    }
}
