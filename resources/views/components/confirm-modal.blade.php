@props([
    'title' => '¿Confirmar acción?',
    'description' => null,
    'confirmLabel' => 'Confirmar',
    'cancelLabel' => 'Cancelar',
    'variant' => 'primary',
    'action',
    'method' => 'POST',
    'triggerVariant' => null,
    'triggerSize' => 'md',
    'open' => false,
    // descarga: submit in the background, download the returned file and close the modal
    // only after the server accepts it (validation errors stay inside the modal).
    'descarga' => false,
])

@php
    $method = strtoupper($method);
    $formMethod = in_array($method, ['GET', 'POST'], true) ? $method : 'POST';
    $triggerVariant = $triggerVariant ?? $variant;
    $modalId = 'confirm-modal-'.\Illuminate\Support\Str::uuid();
    $titleId = $modalId.'-title';
    $descriptionId = $modalId.'-description';
    $hasBody = isset($body) && ! $body->isEmpty();

    $confirmVariant = in_array($variant, ['primary', 'secondary', 'success', 'danger'], true)
        ? $variant
        : 'primary';

    $iconClasses = match ($variant) {
        'danger' => 'bg-red-50 text-red-600',
        'success' => 'bg-emerald-50 text-emerald-700',
        'secondary' => 'bg-stone-100 text-stone-700',
        default => 'bg-amber-50 text-amber-900',
    };
@endphp

<div
    x-data="{
        open: @js($open),
        enviando: false,
        errores: {},
        close() {
            this.open = false;
            this.errores = {};
            this.$nextTick(() => this.$refs.confirmForm?.reset());
        },
        async enviarDescarga(formulario) {
            if (this.enviando) {
                return;
            }

            this.enviando = true;
            this.errores = {};

            try {
                const respuesta = await fetch(formulario.action, {
                    method: 'POST',
                    body: new FormData(formulario),
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                const tipo = respuesta.headers.get('Content-Type') ?? '';

                if (! respuesta.ok || tipo.includes('application/json')) {
                    const datos = tipo.includes('application/json') ? await respuesta.json() : {};
                    this.errores = datos.errors
                        ?? { general: [datos.message ?? 'No se pudo completar la operación.'] };

                    return;
                }

                const disposicion = respuesta.headers.get('Content-Disposition') ?? '';
                const nombre = (disposicion.match(/filename\*?=(?:UTF-8'')?\x22?([^\x22;]+)\x22?/i) ?? [])[1] ?? 'documento.pdf';
                const url = URL.createObjectURL(await respuesta.blob());
                const enlace = Object.assign(document.createElement('a'), { href: url, download: decodeURIComponent(nombre) });

                document.body.appendChild(enlace);
                enlace.click();
                enlace.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1000);

                this.close();
                window.dispatchEvent(new CustomEvent('notificar', {
                    detail: { tipo: 'success', mensaje: 'Documento validado y descargado correctamente.' },
                }));
                window.dispatchEvent(new CustomEvent('descarga-completada', { detail: { action: formulario.action } }));
            } catch (error) {
                this.errores = { general: ['No se pudo conectar con el servidor. Intenta nuevamente.'] };
            } finally {
                this.enviando = false;
            }
        },
    }"
    x-on:keydown.escape.window="close()"
    x-effect="document.body.classList.toggle('overflow-hidden', open); if (open) { $nextTick(() => ($refs.passwordInput ?? $refs.cancelButton)?.focus()); }"
    {{ $attributes->merge(['class' => 'inline-flex']) }}
>
    <x-button
        type="button"
        :variant="$triggerVariant"
        :size="$triggerSize"
        x-on:click="open = true"
    >
        @if ($slot->isEmpty())
            {{ $confirmLabel }}
        @else
            {{ $slot }}
        @endif
    </x-button>

    <template x-teleport="body">
        <div
            x-show="open"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-stone-900/50 p-4 backdrop-blur-sm"
            style="display: none;"
            role="dialog"
            aria-modal="true"
            aria-labelledby="{{ $titleId }}"
            @if ($description) aria-describedby="{{ $descriptionId }}" @endif
            x-on:click.self="close()"
        >
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 sm:scale-95"
                class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-6 text-stone-900 shadow-xl"
            >
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full {{ $iconClasses }}">
                        @if ($variant === 'danger')
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                        @elseif ($variant === 'success')
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @else
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @endif
                    </span>

                    <div class="min-w-0">
                        <h2 id="{{ $titleId }}" class="text-lg font-semibold text-stone-900">
                            {{ $title }}
                        </h2>

                        @if ($description)
                            <p id="{{ $descriptionId }}" class="mt-2 text-sm text-stone-600">
                                {{ $description }}
                            </p>
                        @endif
                    </div>
                </div>

                <form
                    method="{{ $formMethod }}"
                    action="{{ $action }}"
                    class="mt-6"
                    x-ref="confirmForm"
                    @if ($descarga) x-on:submit.prevent="enviarDescarga($el)" @endif
                >
                    @if ($formMethod !== 'GET')
                        @csrf

                        @if ($method !== 'POST')
                            @method($method)
                        @endif
                    @endif

                    @if ($hasBody)
                        <div class="space-y-4">
                            {{ $body }}
                        </div>
                    @endif

                    @if ($descarga)
                        <p
                            x-show="errores.general"
                            x-text="errores.general?.[0]"
                            class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                            style="display: none;"
                            role="alert"
                        ></p>
                    @endif

                    <div class="{{ $hasBody ? 'mt-6' : '' }} flex justify-end gap-3">
                        <x-button type="button" variant="secondary" x-ref="cancelButton" x-on:click="close()">
                            {{ $cancelLabel }}
                        </x-button>

                        @if ($descarga)
                            <x-button type="submit" :variant="$confirmVariant" x-bind:disabled="enviando">
                                <svg x-show="enviando" style="display: none;" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span x-text="enviando ? 'Procesando…' : @js($confirmLabel)">{{ $confirmLabel }}</span>
                            </x-button>
                        @else
                            <x-button type="submit" :variant="$confirmVariant">
                                {{ $confirmLabel }}
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
