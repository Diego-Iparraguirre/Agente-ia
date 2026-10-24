<x-admin-layout title="UI Showcase">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-[#78716C]">Dev</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-[#1C1917]">UI Showcase</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-badge variant="info">Entorno de prueba</x-badge>
    </x-slot>

    <div class="space-y-10">
        <!-- Encabezado -->
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-[#B45309]">Sistema de diseño</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-[#1C1917]">
                Muestrario de componentes
            </h1>
            <p class="mt-2 max-w-2xl text-base text-[#78716C]">
                Referencia visual de tipografía, botones, badges, tarjetas y tablas del panel administrativo.
            </p>
        </header>

        <!-- Tipografía -->
        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-[#1C1917]">Tipografía</h2>
                <p class="mt-1 text-sm text-[#78716C]">
                    Título principal en <code class="rounded bg-[#F5F0EA] px-1.5 py-0.5 text-xs text-[#1C1917]">#1C1917</code>
                    y texto secundario en <code class="rounded bg-[#F5F0EA] px-1.5 py-0.5 text-xs text-[#1C1917]">#78716C</code>.
                </p>
            </div>

            <x-card>
                <div class="space-y-6">
                    <div>
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">Título principal · 30px</p>
                        <p class="text-3xl font-semibold tracking-tight text-[#1C1917]">
                            Requerimiento de personal
                        </p>
                    </div>

                    <div class="border-t border-stone-200 pt-6">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">Título de sección · 18px</p>
                        <p class="text-lg font-semibold text-[#1C1917]">Detalle del puesto</p>
                    </div>

                    <div class="border-t border-stone-200 pt-6">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">Texto de cuerpo · 16px</p>
                        <p class="max-w-3xl text-base leading-relaxed text-[#1C1917]">
                            Se requiere un profesional con experiencia comprobada en desarrollo de aplicaciones web,
                            manejo de bases de datos relacionales y trabajo colaborativo bajo metodologías ágiles.
                        </p>
                    </div>

                    <div class="border-t border-stone-200 pt-6">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">Texto secundario · 14px</p>
                        <p class="max-w-3xl text-sm text-[#78716C]">
                            La fecha límite de postulación vence el 31 de octubre de 2026. Las postulaciones recibidas
                            fuera de plazo no serán consideradas en el proceso.
                        </p>
                    </div>

                    <div class="border-t border-stone-200 pt-6">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">Texto auxiliar · 12px</p>
                        <p class="text-xs text-[#78716C]">
                            Última actualización: hace 5 minutos · Responsable: Recursos Humanos
                        </p>
                    </div>
                </div>
            </x-card>
        </section>

        <!-- Botones -->
        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-[#1C1917]">Botones</h2>
                <p class="mt-1 text-sm text-[#78716C]">
                    Variantes <code class="rounded bg-[#F5F0EA] px-1.5 py-0.5 text-xs text-[#1C1917]">primary</code>,
                    <code class="rounded bg-[#F5F0EA] px-1.5 py-0.5 text-xs text-[#1C1917]">secondary</code>,
                    <code class="rounded bg-[#F5F0EA] px-1.5 py-0.5 text-xs text-[#1C1917]">success</code> y
                    <code class="rounded bg-[#F5F0EA] px-1.5 py-0.5 text-xs text-[#1C1917]">danger</code>.
                </p>
            </div>

            <x-card>
                <div class="space-y-6">
                    <div>
                        <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">Variantes · tamaño md</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-button variant="primary">Guardar cambios</x-button>
                            <x-button variant="secondary">Cancelar</x-button>
                            <x-button variant="success">Aprobar y firmar</x-button>
                            <x-button variant="danger">Eliminar</x-button>
                        </div>
                    </div>

                    <div class="border-t border-stone-200 pt-6">
                        <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">Tamaño sm</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-button variant="primary" size="sm">Guardar</x-button>
                            <x-button variant="secondary" size="sm">Ver</x-button>
                            <x-button variant="success" size="sm">Firmar</x-button>
                            <x-button variant="danger" size="sm">Eliminar</x-button>
                        </div>
                    </div>

                    <div class="border-t border-stone-200 pt-6">
                        <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">Estado deshabilitado</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-button variant="primary" disabled>Guardar cambios</x-button>
                            <x-button variant="secondary" disabled>Cancelar</x-button>
                            <x-button variant="success" disabled>Aprobar y firmar</x-button>
                            <x-button variant="danger" disabled>Eliminar</x-button>
                        </div>
                    </div>
                </div>
            </x-card>
        </section>

        <!-- Badges -->
        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-[#1C1917]">Badges de estado</h2>
                <p class="mt-1 text-sm text-[#78716C]">
                    Estados del requerimiento: pendiente, firmado y completo.
                </p>
            </div>

            <x-card>
                <div class="flex flex-wrap items-center gap-3">
                    <x-badge variant="pending">Pendiente</x-badge>
                    <x-badge variant="success">Firmado</x-badge>
                    <x-badge variant="info">Completo</x-badge>
                    <x-badge variant="danger">Descartado</x-badge>
                </div>
            </x-card>
        </section>

        <!-- Tarjeta con formulario -->
        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-[#1C1917]">Tarjeta con formulario</h2>
                <p class="mt-1 text-sm text-[#78716C]">
                    Inputs con borde neutro y estados de focus en tono café/ámbar
                    (<code class="rounded bg-[#FAF7F2] px-1.5 py-0.5 text-xs text-stone-700">amber-900</code>).
                </p>
            </div>

            <x-card title="Nuevo requerimiento" description="Completa los datos generales del puesto solicitado.">
                <x-slot name="actions">
                    <x-badge variant="pending">Borrador</x-badge>
                </x-slot>

                <form class="space-y-6">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <label for="titulo" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Título del puesto</label>
                            <input
                                id="titulo"
                                name="titulo"
                                type="text"
                                value="Desarrollador Backend Senior"
                                class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                            >
                        </div>

                        <div>
                            <label for="vacantes" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Cantidad de vacantes</label>
                            <input
                                id="vacantes"
                                name="cantidad_vacantes"
                                type="number"
                                value="2"
                                min="1"
                                class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                            >
                        </div>

                        <div>
                            <label for="departamento" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Departamento</label>
                            <select
                                id="departamento"
                                name="departamento"
                                class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                            >
                                <option>Tecnología</option>
                                <option>Recursos Humanos</option>
                                <option>Finanzas</option>
                                <option>Operaciones</option>
                            </select>
                        </div>

                        <div>
                            <label for="fecha_limite" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Fecha límite</label>
                            <input
                                id="fecha_limite"
                                name="fecha_limite"
                                type="date"
                                value="2026-10-31"
                                class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="descripcion" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Descripción del puesto</label>
                        <textarea
                            id="descripcion"
                            name="descripcion"
                            rows="4"
                            placeholder="Describe las responsabilidades y requisitos principales..."
                            class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                        ></textarea>
                        <p class="mt-2 text-xs text-[#78716C]">Máximo 500 caracteres.</p>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-stone-200 pt-6">
                        <a href="#" class="text-sm font-medium text-[#78716C] transition hover:text-[#1C1917]">
                            Volver al listado
                        </a>

                        <div class="flex items-center gap-3">
                            <x-button variant="secondary">Cancelar</x-button>
                            <x-button variant="primary">Guardar requerimiento</x-button>
                        </div>
                    </div>
                </form>
            </x-card>
        </section>

        <!-- Tabla -->
        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-[#1C1917]">Tabla de datos</h2>
                <p class="mt-1 text-sm text-[#78716C]">
                    Cabecera en <code class="rounded bg-[#F5F0EA] px-1.5 py-0.5 text-xs text-[#1C1917]">#F9F7F4</code>,
                    filas con borde y hover definidos.
                </p>
            </div>

            <x-table :headers="['Título', 'Vacantes', 'Departamento', 'Fecha límite', 'Estado', 'Acciones']">
                <tr>
                    <td class="px-6 py-4 font-medium text-[#1C1917]">Desarrollador Backend Senior</td>
                    <td class="px-6 py-4 text-[#78716C]">2</td>
                    <td class="px-6 py-4 text-[#78716C]">Tecnología</td>
                    <td class="px-6 py-4 text-[#78716C]">31/10/2026</td>
                    <td class="px-6 py-4">
                        <x-badge variant="pending">Pendiente</x-badge>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-end gap-2">
                            <x-button variant="secondary" size="sm">Ver</x-button>
                            <x-button variant="primary" size="sm">Firmar</x-button>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="px-6 py-4 font-medium text-[#1C1917]">Analista de Datos</td>
                    <td class="px-6 py-4 text-[#78716C]">1</td>
                    <td class="px-6 py-4 text-[#78716C]">Finanzas</td>
                    <td class="px-6 py-4 text-[#78716C]">15/11/2026</td>
                    <td class="px-6 py-4">
                        <x-badge variant="success">Firmado</x-badge>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-end gap-2">
                            <x-button variant="secondary" size="sm">Ver</x-button>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="px-6 py-4 font-medium text-[#1C1917]">Especialista en Reclutamiento</td>
                    <td class="px-6 py-4 text-[#78716C]">1</td>
                    <td class="px-6 py-4 text-[#78716C]">Recursos Humanos</td>
                    <td class="px-6 py-4 text-[#78716C]">08/11/2026</td>
                    <td class="px-6 py-4">
                        <x-badge variant="info">Completo</x-badge>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-end gap-2">
                            <x-button variant="secondary" size="sm">Ver</x-button>
                            <x-button variant="danger" size="sm">Eliminar</x-button>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="px-6 py-4 font-medium text-[#1C1917]">Diseñador UX/UI</td>
                    <td class="px-6 py-4 text-[#78716C]">1</td>
                    <td class="px-6 py-4 text-[#78716C]">Tecnología</td>
                    <td class="px-6 py-4 text-[#78716C]">20/10/2026</td>
                    <td class="px-6 py-4">
                        <x-badge variant="danger">Descartado</x-badge>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-end gap-2">
                            <x-button variant="secondary" size="sm">Ver</x-button>
                            <x-button variant="danger" size="sm">Eliminar</x-button>
                        </div>
                    </td>
                </tr>
            </x-table>
        </section>
    </div>
</x-admin-layout>
