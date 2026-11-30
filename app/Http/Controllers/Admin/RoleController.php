<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleStoreRequest;
use App\Http\Requests\RoleUpdateRequest;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_staff_roles')->only('index');
        $this->middleware('permission:add_staff_role')->only(['create', 'store']);
        $this->middleware('permission:edit_staff_role')->only(['edit', 'update']);
        $this->middleware('permission:delete_staff_role')->only('destroy');
    }

    public function index()
    {
        $roles = Role::with('permissions')->latest()->paginate(10);

        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        $permissions = $this->permissionsGrouped();

        return view('admin.roles.create', compact('permissions'));
    }

    public function store(RoleStoreRequest $request)
    {
        $role = Role::create(['name' => $request->name]);
        $role->givePermissionTo($request->permissions ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function edit(Role $role)
    {
        $permissions = $this->permissionsGrouped();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('admin.roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(RoleUpdateRequest $request, Role $role)
    {
        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        $role->delete();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /**
     * Permissions grouped by section, ordered view-first
     * (view → add/create → edit/update → others) then alphabetically.
     */
    private function permissionsGrouped(): array
    {
        return Permission::query()
            ->get()
            ->sortBy(fn (Permission $permission) => sprintf(
                '%s|%d|%s',
                $permission->section,
                $this->permissionPriority($permission),
                $permission->name,
            ))
            ->groupBy('section')
            ->all();
    }

    private function permissionPriority(Permission $permission): int
    {
        return match (true) {
            str_starts_with($permission->name, 'view_') => 0,
            str_starts_with($permission->name, 'add_'),
            str_starts_with($permission->name, 'create_') => 1,
            str_starts_with($permission->name, 'edit_'),
            str_starts_with($permission->name, 'update_') => 2,
            default => 3,
        };
    }
}
