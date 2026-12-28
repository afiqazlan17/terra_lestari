<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $project = $request->user()->currentProject();

        $staff = User::where('project_id', $project->id)
            ->whereIn('role', [User::ROLE_MANAGER, User::ROLE_CASHIER])
            ->orderBy('name')
            ->get();

        return view('staff.index', [
            'project' => $project,
            'staff' => $staff,
            'admins' => User::whereIn('role', [User::ROLE_OWNER, User::ROLE_SUPERUSER])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = $request->user()->currentProject();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:'.User::ROLE_MANAGER.','.User::ROLE_CASHIER],
            'password' => ['required_if:role,'.User::ROLE_MANAGER, 'nullable', 'string', 'min:8'],
            'pin' => ['required_if:role,'.User::ROLE_CASHIER, 'nullable', 'digits:4'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password'] ?? Str::password(20)),
            'pin' => $validated['pin'] ?? null,
            'role' => $validated['role'],
            'project_id' => $project->id,
            'email_verified_at' => now(),
        ]);

        return back()->with('success', 'Akaun staff berjaya dibuat.');
    }

    public function updatePin(Request $request, User $staffMember): RedirectResponse
    {
        abort_unless($staffMember->project_id === $request->user()->currentProject()?->id, 403);
        abort_unless($staffMember->isCashier(), 400, 'Hanya akaun Cashier ada PIN.');

        $validated = $request->validate([
            'pin' => ['required', 'digits:4'],
        ]);

        $staffMember->update(['pin' => $validated['pin']]);

        return back()->with('success', 'PIN dikemaskini.');
    }

    public function toggle(Request $request, User $staffMember): RedirectResponse
    {
        // Owner-tier accounts aren't pinned to a project. They can be switched
        // off too (it removes them from the login screen), but never your own
        // account, and a superuser only by another superuser.
        if ($staffMember->hasFullAccess()) {
            abort_if($staffMember->is($request->user()), 422, 'Tak boleh nyahaktif akaun sendiri.');
            abort_if($staffMember->isSuperuser() && ! $request->user()->isSuperuser(), 403);
        } else {
            abort_unless($staffMember->project_id === $request->user()->currentProject()?->id, 403);
        }

        $staffMember->update(['is_active' => ! $staffMember->is_active]);

        return back()->with('success', 'Status staff dikemaskini.');
    }

    public function destroy(Request $request, User $staffMember): RedirectResponse
    {
        abort_unless($staffMember->project_id === $request->user()->currentProject()?->id, 403);

        $staffMember->delete();

        return back()->with('success', 'Akaun staff dipadam.');
    }
}
