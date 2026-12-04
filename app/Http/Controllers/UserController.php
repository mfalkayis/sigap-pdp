<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class UserController extends Controller
{
    /**
     * Menampilkan daftar seluruh akun pengguna khusus DPO (UC-15).
     */
    public function index(): InertiaResponse
    {
        $users = User::orderBy('role')->orderBy('name')->get()->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role->value,
            'role_label' => $u->role->label(),
            'is_active' => $u->is_active,
            'is_locked' => $u->isLocked(),
            'created_at' => $u->created_at?->toISOString(),
        ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'roles' => collect(UserRole::cases())->map(fn (UserRole $r) => [
                'value' => $r->value,
                'label' => $r->label(),
            ]),
        ]);
    }

    /**
     * Membuat akun pengguna baru (UC-15).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'email.unique' => 'This email is already registered.',
        ]);

        $subService = app(\App\Services\SubscriptionService::class);
        if (! $subService->canActivateOrCreateUser()) {
            $usage = $subService->usageSummary($request->user());
            \App\Services\AuditLogger::record(
                action: 'quota_blocked',
                entityType: 'User',
                detail: ['quota' => 'active_users', 'current' => $usage['active_users'], 'max' => $usage['max_active_users']]
            );

            return redirect()->route('users.index')
                ->with('error', "Active user account quota reached ({$usage['active_users']}/{$usage['max_active_users']} on {$usage['plan_label']}). Upgrade to Premium to add up to 15 users.");
        }

        $created = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        \App\Services\AuditLogger::record(
            action: 'user_created',
            entityType: 'User',
            entityId: $created->id,
            detail: ['email' => $created->email, 'role' => $validated['role']]
        );

        return redirect()->route('users.index')
            ->with('success', "User account for {$validated['name']} has been created.");
    }

    /**
     * Mengubah nama atau role akun pengguna (UC-15).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $target = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
        ], [
            'email.unique' => 'This email is already registered.',
        ]);

        // Proteksi SRS UC-15: minimal harus ada 1 DPO aktif
        if ($target->isDpo() && $target->is_active && $validated['role'] !== UserRole::DPO->value) {
            $activeDpoCount = User::where('role', UserRole::DPO)->where('is_active', true)->count();
            if ($activeDpoCount <= 1) {
                return redirect()->route('users.index')
                    ->with('error', 'At least one active DPO is required.');
            }
        }

        $target->update($validated);

        return redirect()->route('users.index')
            ->with('success', "User {$target->name} has been updated.");
    }

    /**
     * Mereset kata sandi & membuka kunci akun (UC-15).
     */
    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $target = User::findOrFail($id);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $target->update([
            'password' => $validated['password'],
            'failed_attempts' => 0,
            'locked_until' => null,
        ]);

        return redirect()->route('users.index')
            ->with('success', "Password for {$target->name} has been reset.");
    }

    /**
     * Menonaktifkan atau mengaktifkan kembali akun pengguna (UC-15).
     */
    public function toggleActive(int $id): RedirectResponse
    {
        $target = User::findOrFail($id);

        if ($target->isDpo() && $target->is_active) {
            $activeDpoCount = User::where('role', UserRole::DPO)->where('is_active', true)->count();
            if ($activeDpoCount <= 1) {
                return redirect()->route('users.index')
                    ->with('error', 'At least one active DPO is required.');
            }
        }

        if (! $target->is_active) {
            $subService = app(\App\Services\SubscriptionService::class);
            if (! $subService->canActivateOrCreateUser()) {
                $usage = $subService->usageSummary();
                \App\Services\AuditLogger::record(
                    action: 'quota_blocked',
                    entityType: 'User',
                    entityId: $target->id,
                    detail: ['quota' => 'active_users', 'current' => $usage['active_users'], 'max' => $usage['max_active_users']]
                );

                return redirect()->route('users.index')
                    ->with('error', "Active user account quota reached ({$usage['active_users']}/{$usage['max_active_users']} on {$usage['plan_label']}). Upgrade to Premium to reactivate more accounts.");
            }
        }

        $target->update([
            'is_active' => ! $target->is_active,
            'failed_attempts' => 0,
            'locked_until' => null,
        ]);

        $stateLabel = $target->is_active ? 'activated' : 'deactivated';

        return redirect()->route('users.index')
            ->with('success', "Account {$target->name} has been {$stateLabel}.");
    }
}