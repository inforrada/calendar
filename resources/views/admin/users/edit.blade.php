<x-layouts.app :title="'Editar usuario · '.$user->name">
    <div class="max-w-2xl space-y-6">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="text-xs text-slate-500 hover:underline">← Volver a Administración</a>
            <h1 class="mt-1 text-2xl font-semibold">Editar usuario</h1>
        </div>

        <form method="POST" action="{{ route('admin.users.update', $user) }}"
              class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700">Nombre</label>
                <input name="name" type="text" value="{{ old('name', $user->name) }}" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input name="email" type="email" value="{{ old('email', $user->email) }}" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Rol</label>
                    @php($currentRole = old('role', $user->getRoleNames()->first() ?? 'comercial'))
                    <select name="role" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($currentRole === $role->value)>
                                {{ $role->label() }} ({{ $role->value }})
                            </option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700">Zona horaria</label>
                    <select name="timezone" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (['Europe/Madrid', 'Atlantic/Canary', 'UTC', 'America/Mexico_City', 'America/Bogota', 'America/Argentina/Buenos_Aires'] as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $user->is_active))
                       @disabled(auth()->id() === $user->id)
                       class="rounded border-slate-300">
                <span>Usuario activo (puede iniciar sesión y recibir leads)</span>
            </label>

            <div class="pt-4 border-t border-slate-100 space-y-3">
                <h2 class="text-sm font-semibold text-slate-900">Restablecer contraseña (opcional)</h2>
                <p class="text-xs text-slate-500">Déjalo vacío si no deseas cambiar la contraseña actual del usuario.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Nueva contraseña</label>
                        <input name="password" type="password"
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Confirmar contraseña</label>
                        <input name="password_confirmation" type="password"
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="pt-2 flex items-center gap-3">
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                    Guardar usuario
                </button>
                <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-100">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
</x-layouts.app>

