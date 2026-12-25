<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleStoreRequest;
use App\Http\Requests\Admin\RoleUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('view-roles'), 403);
        $query = Role::withCount('permissions');

        // Search
        if ($request->has('search') && $request->search) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $roles = $query->paginate(15)->withQueryString();

        return Inertia::render('Admin/Administration/Roles/Index', [
            'roles' => $roles,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        abort_unless(auth()->user()->can('create-roles'), 403);
        $permissions = Permission::all();

        return Inertia::render('Admin/Administration/Roles/Create', [
            'permissions' => $permissions,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleStoreRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('create-roles'), 403);
        $this->authorizePermissionGrant($request->user(), $request->input('permissions', []));

        $role = Role::create(['name' => $request->name]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->route('admin.administration.roles.index')
            ->with('success', 'Role created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Role $role): Response
    {
        abort_unless(auth()->user()->can('view-roles'), 403);
        $role->load('permissions');
        $permissions = Permission::all();

        return Inertia::render('Admin/Administration/Roles/Edit', [
            'role' => $role,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role): Response
    {
        abort_unless(auth()->user()->can('edit-roles'), 403);
        $this->authorizeRoleEdit(auth()->user(), $role);
        $role->load('permissions');
        $permissions = Permission::all();

        return Inertia::render('Admin/Administration/Roles/Edit', [
            'role' => $role,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoleUpdateRequest $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->can('edit-roles'), 403);
        $this->authorizeRoleEdit($request->user(), $role);
        $this->authorizePermissionGrant($request->user(), $request->input('permissions', []));

        if ($role->name === User::ADMIN_ROLE && $request->name !== User::ADMIN_ROLE) {
            return redirect()->back()
                ->with('error', 'The admin role cannot be renamed.');
        }

        $role->update(['name' => $request->name]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->route('admin.administration.roles.index')
            ->with('success', 'Role updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        abort_unless(auth()->user()->can('delete-roles'), 403);
        $this->authorizeRoleEdit(auth()->user(), $role);

        if ($role->name === User::ADMIN_ROLE) {
            return redirect()->back()
                ->with('error', 'The admin role cannot be deleted.');
        }

        // Check if role is assigned to any users
        if ($role->users()->count() > 0) {
            return redirect()->back()
                ->with('error', 'Cannot delete role that is assigned to users.');
        }

        $role->delete();

        return redirect()->route('admin.administration.roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /**
     * Non-admins may not change the admin role or any role they hold
     * themselves (that would let them widen their own access).
     */
    private function authorizeRoleEdit(User $actor, Role $role): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        abort_if($role->name === User::ADMIN_ROLE, 403, 'Only admins can change the admin role.');
        abort_if($actor->hasRole($role), 403, 'You cannot change a role you hold.');
    }

    /**
     * Non-admins may only put permissions they already hold into a role.
     *
     * @param  array<int, int|string>  $permissionIds
     */
    private function authorizePermissionGrant(User $actor, array $permissionIds): void
    {
        if ($actor->isAdmin() || $permissionIds === []) {
            return;
        }

        $names = Permission::whereIn('id', $permissionIds)->pluck('name');

        abort_unless($actor->canGrantPermissions($names), 403, 'You cannot grant permissions you do not have.');
    }
}
