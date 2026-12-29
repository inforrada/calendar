<x-layouts.guest title="Iniciar sesión">
    <h1 class="text-xl font-semibold mb-6">Iniciar sesión</h1>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('email')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Contraseña</label>
            <input id="password" name="password" type="password" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('password')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300">
            Recordarme
        </label>

        <button type="submit" class="w-full py-2 px-4 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
            Entrar
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        ¿No tienes cuenta?
        <a href="{{ route('register') }}" class="font-medium text-slate-900 hover:underline">Registrarse</a>
    </p>
</x-layouts.guest>

