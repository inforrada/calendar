<x-layouts.app title="Perfil de usuario">
    <div class="max-w-2xl space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">Perfil de usuario</h1>
            <p class="mt-1 text-sm text-slate-600">
                Actualiza tus datos básicos y cambia tu contraseña de acceso.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}"
              class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            @csrf
            @method('PUT')

            <h2 class="text-base font-semibold text-slate-900">Datos personales</h2>

            <div>
                <label class="block text-sm font-medium text-slate-700">Nombre</label>
                <input name="name" type="text" value="{{ old('name', $user->name) }}" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input type="email" value="{{ $user->email }}" disabled
                       class="mt-1 block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Zona horaria</label>
                <select name="timezone" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['Europe/Madrid', 'Atlantic/Canary', 'UTC', 'America/Mexico_City', 'America/Bogota', 'America/Argentina/Buenos_Aires'] as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Guardar datos
            </button>
        </form>

        @if (session('password_status'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('password_status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('profile.password.update') }}"
              class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            @csrf
            @method('PUT')

            <h2 class="text-base font-semibold text-slate-900">Cambiar contraseña</h2>

            <div>
                <label class="block text-sm font-medium text-slate-700">Contraseña actual</label>
                <input name="current_password" type="password" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Nueva contraseña</label>
                <input name="password" type="password" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Confirmar nueva contraseña</label>
                <input name="password_confirmation" type="password" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <button type="submit" class="px-4 py-2 rounded-lg bg-[#e11d2e] text-white text-sm font-medium hover:opacity-90">
                Actualizar contraseña
            </button>
        </form>
    </div>
</x-layouts.app>

