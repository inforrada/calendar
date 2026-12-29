<x-layouts.app title="Registrar Lead">
    <div class="max-w-xl bg-white border border-slate-200 rounded-xl p-6">
        <h1 class="text-xl font-semibold mb-4">Registrar Lead Manual</h1>
        <p class="text-xs text-slate-500 mb-6">
            El lead quedará en estado <strong>Pendiente de Validación</strong> hasta que un administrador lo apruebe.
        </p>

        <form method="POST" action="{{ route('leads.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-slate-700">Nombre de contacto</label>
                <input name="contact_name" type="text" value="{{ old('contact_name') }}" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input name="email" type="email" value="{{ old('email') }}" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Teléfono</label>
                <input name="phone" type="text" value="{{ old('phone') }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Empresa</label>
                <input name="company_name" type="text" value="{{ old('company_name') }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Sitio web</label>
                <input name="website" type="text" value="{{ old('website') }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Notas privadas (solo visibles para ti y administración)</label>
                <textarea name="private_notes" rows="3"
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('private_notes') }}</textarea>
            </div>

            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Guardar Lead
            </button>
        </form>
    </div>
</x-layouts.app>

