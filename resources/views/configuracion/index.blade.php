@php
    $puedeEditar = auth()->user()->puedeGestionarPlan();
    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900 disabled:bg-stone-50 disabled:text-stone-600';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $errorClass = 'border-red-400 focus:border-red-500 focus:ring-red-200';
    $tipoInicial = old('tipo_documento', $empresa?->tipo_documento ?? \App\Models\Empresa::RUC);
@endphp

<x-admin-layout title="Configuración">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-stone-500">Sistema</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Configuración</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Organización</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Configuración</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">
                Administra los datos de la organización y el acceso de sus usuarios.
            </p>
        </header>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <aside class="lg:col-span-3">
                @include('configuracion.partials.menu', ['activa' => 'empresa'])
            </aside>

            <div class="space-y-6 lg:col-span-9">

        @unless ($empresa)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status" data-empresa-pendiente>
                <span class="font-semibold">Aún no registraste los datos de la empresa.</span>
                Son necesarios para emitir los comprobantes de pago.
            </div>
        @endunless

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="xl:col-span-7">
                <x-card title="Datos de la empresa" description="Receptor de los comprobantes de pago.">
                    <form
                        method="POST"
                        action="{{ route('configuracion.empresa.update') }}"
                        class="space-y-5"
                        x-data="{ tipo: @js($tipoInicial) }"
                    >
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                            <div>
                                <label for="tipo_documento" class="{{ $labelClass }}">Documento <span class="text-red-600">*</span></label>
                                <select id="tipo_documento" name="tipo_documento" x-model="tipo" @disabled(! $puedeEditar) class="{{ $inputClass }} pr-9">
                                    <option value="RUC" @selected($tipoInicial === 'RUC')>RUC</option>
                                    <option value="DNI" @selected($tipoInicial === 'DNI')>DNI</option>
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="numero_documento" class="{{ $labelClass }}">Número <span class="text-red-600">*</span></label>
                                <input
                                    id="numero_documento"
                                    name="numero_documento"
                                    type="text"
                                    inputmode="numeric"
                                    x-bind:maxlength="tipo === 'RUC' ? 11 : 8"
                                    x-bind:placeholder="tipo === 'RUC' ? '20XXXXXXXXX' : '8 dígitos'"
                                    value="{{ old('numero_documento', $empresa?->numero_documento) }}"
                                    @disabled(! $puedeEditar)
                                    required
                                    @class([$inputClass, $errorClass => $errors->has('numero_documento')])
                                >
                                <x-input-error :messages="$errors->get('numero_documento')" class="mt-1" />
                            </div>
                        </div>

                        <p class="rounded-lg border border-stone-200 bg-[#FAF7F2] px-3 py-2 text-xs text-stone-600">
                            Con <span class="font-semibold">RUC</span> se emite <span class="font-semibold">Factura electrónica</span> (serie {{ config('facturacion.series.factura') }});
                            con <span class="font-semibold">DNI</span>, <span class="font-semibold">Boleta de venta electrónica</span> (serie {{ config('facturacion.series.boleta') }}).
                        </p>

                        <div>
                            <label for="razon_social" class="{{ $labelClass }}">
                                <span x-text="tipo === 'RUC' ? 'Razón social' : 'Nombre completo'">Razón social</span> <span class="text-red-600">*</span>
                            </label>
                            <input id="razon_social" name="razon_social" type="text" maxlength="150" value="{{ old('razon_social', $empresa?->razon_social) }}" @disabled(! $puedeEditar) required
                                @class([$inputClass, $errorClass => $errors->has('razon_social')])>
                            <x-input-error :messages="$errors->get('razon_social')" class="mt-1" />
                        </div>

                        <div>
                            <label for="direccion" class="{{ $labelClass }}">Dirección <span class="text-red-600">*</span></label>
                            <input id="direccion" name="direccion" type="text" maxlength="255" value="{{ old('direccion', $empresa?->direccion) }}" @disabled(! $puedeEditar) required
                                @class([$inputClass, $errorClass => $errors->has('direccion')])>
                            <x-input-error :messages="$errors->get('direccion')" class="mt-1" />
                        </div>

                        <div>
                            <label for="correo" class="{{ $labelClass }}">Correo <span class="text-red-600">*</span></label>
                            <input id="correo" name="correo" type="email" maxlength="100" value="{{ old('correo', $empresa?->correo) }}" @disabled(! $puedeEditar) required
                                @class([$inputClass, $errorClass => $errors->has('correo')])>
                            <x-input-error :messages="$errors->get('correo')" class="mt-1" />
                        </div>

                        @if ($puedeEditar)
                            <div class="flex justify-end border-t border-stone-100 pt-4">
                                <x-button type="submit" variant="primary">Guardar datos</x-button>
                            </div>
                        @else
                            <p class="border-t border-stone-100 pt-4 text-xs text-stone-500">Solo un administrador puede modificar estos datos.</p>
                        @endif
                    </form>
                </x-card>
            </div>

            <aside class="xl:col-span-5">
                <x-card title="Emisor de los comprobantes" description="Datos fijos del proveedor del servicio.">
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-stone-500">Razón social</dt>
                            <dd class="mt-0.5 text-stone-900">{{ $emisor['razon_social'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-stone-500">RUC</dt>
                            <dd class="mt-0.5 font-mono text-stone-900">{{ $emisor['ruc'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-stone-500">Dirección</dt>
                            <dd class="mt-0.5 text-stone-900">{{ $emisor['direccion'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-stone-500">Correo</dt>
                            <dd class="mt-0.5 text-stone-900">{{ $emisor['correo'] }}</dd>
                        </div>
                    </dl>
                </x-card>
            </aside>
        </div>
            </div>
        </div>
    </div>
</x-admin-layout>
