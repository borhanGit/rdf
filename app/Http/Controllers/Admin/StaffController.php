<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffStoreRequest;
use App\Http\Requests\StaffUpdateRequest;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_all_staffs')->only('index');
        $this->middleware('permission:add_staff')->only(['create', 'store']);
        $this->middleware('permission:edit_staff')->only(['edit', 'update']);
        $this->middleware('permission:delete_staff')->only('destroy');
    }

    public function index()
    {
        $staffs = Staff::with('user', 'role')->latest()->paginate(10);

        return view('admin.staff.index', compact('staffs'));
    }

    public function create()
    {
        $roles = Role::orderBy('name')->get();

        return view('admin.staff.create', compact('roles'));
    }

    public function store(StaffStoreRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email ?? null,
            'phone' => $request->phone,
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);

        Staff::create([
            'user_id' => $user->id,
            'role_id' => $request->role_id ?? null,
            'salary_amount' => $request->input('salary_amount') ?: null,
        ]);

        if ($request->role_id) {
            $user->assignRole(Role::findOrFail($request->role_id));
        }

        return redirect()
            ->route('admin.staffs.index')
            ->with('success', 'Staff member added successfully.');
    }

    public function edit(Staff $staff)
    {
        $roles = Role::orderBy('name')->get();

        return view('admin.staff.edit', compact('staff', 'roles'));
    }

    public function update(StaffUpdateRequest $request, Staff $staff)
    {
        $user = $staff->user;
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->save();

        $staff->update([
            'role_id' => $request->role_id ?? null,
            'salary_amount' => $request->input('salary_amount') ?: null,
        ]);

        if ($request->role_id) {
            $user->syncRoles(Role::findOrFail($request->role_id));
        } else {
            $user->syncRoles([]);
        }

        return redirect()
            ->route('admin.staffs.index')
            ->with('success', 'Staff member updated successfully.');
    }

    public function destroy(Staff $staff)
    {
        $user = $staff->user;
        $staff->delete();
        $user->delete();

        return redirect()
            ->route('admin.staffs.index')
            ->with('success', 'Staff member deleted successfully.');
    }
}
