<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

final class AdminUserController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => RoleEnum::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(RoleEnum::values())],
            'timezone' => ['required', 'string', 'timezone:all'],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::query()->create([
            'name' => (string) $validated['name'],
            'email' => (string) $validated['email'],
            'timezone' => (string) $validated['timezone'],
            'is_active' => $request->boolean('is_active', true),
            'password' => Hash::make((string) $validated['password']),
            'email_verified_at' => now(),
        ]);

        $user->syncRoles([(string) $validated['role']]);

        return redirect()
            ->route('admin.dashboard')
            ->with('status', "Usuario {$user->name} creado correctamente.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => RoleEnum::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(RoleEnum::values())],
            'timezone' => ['required', 'string', 'timezone:all'],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $isSelf = (int) $request->user()->id === (int) $user->id;
        $isActive = $isSelf ? true : $request->boolean('is_active');

        $payload = [
            'name' => (string) $validated['name'],
            'email' => (string) $validated['email'],
            'timezone' => (string) $validated['timezone'],
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make((string) $validated['password']);
        }

        $user->update($payload);
        $user->syncRoles([(string) $validated['role']]);

        return redirect()
            ->route('admin.dashboard')
            ->with('status', "Usuario {$user->name} actualizado correctamente.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        if ((int) $request->user()->id === (int) $user->id) {
            abort(403, 'No puedes eliminar tu propio usuario.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.dashboard')
            ->with('status', "Usuario {$name} eliminado correctamente.");
    }
}
