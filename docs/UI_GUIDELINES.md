# Guía Global de Estilos y Componentes UI/UX - Admin Panel

## 1. Arquitectura de Layout del Admin Panel
- **Contenedor Principal:** Pantalla completa sin scroll horizontal (`min-h-screen flex bg-white`).
- **Sidebar (Panel lateral izquierdo):**
  - Ancho fijo de 64 (`w-64 flex-shrink-0 min-h-screen bg-[#F5F0EA] border-r border-stone-200 flex flex-col justify-between p-4`).
  - Navegación vertical con enlaces y estados:
    - **Item Activo:** `bg-[#E8DFC8] text-stone-900 font-semibold rounded-lg px-3 py-2 flex items-center gap-3`.
    - **Item Inactivo:** `text-stone-700 hover:bg-[#EFE9E1] hover:text-stone-900 rounded-lg px-3 py-2 flex items-center gap-3 transition-colors`.
- **Main Content (Área de trabajo derecha):**
  - Ocupa el espacio restante (`flex-1 min-w-0 bg-white overflow-y-auto`).
  - **Fondo obligatorio:** blanco puro (`bg-white`) en todas las vistas internas autenticadas, incluyendo `/dashboard`, requerimientos, empleados y perfil. No se debe usar beige, `#fcfbf9` ni tonos similares como fondo del área de trabajo administrativa.
  - Cabecera de contenido opcional (Breadcrumb / Título de módulo + Botón de acción principal superior).
  - Área interna con padding consistente: `p-8 max-w-7xl mx-auto`.

---

## 2. Paleta de Colores y Tokens de Diseño

### A. Superficies
- **Fondo de Barra Lateral:** `#F5F0EA` (`bg-[#F5F0EA]`). El beige se conserva únicamente en el sidebar y en componentes específicos.
- **Fondo del Área de Trabajo Administrativa:** `#FFFFFF` (`bg-white`). Es el fondo global de `/dashboard`, requerimientos, empleados y demás páginas internas autenticadas.
- **Superficie de Tarjetas y Tablas:** `#FFFFFF` (`bg-white` con `border border-stone-200`).
- **Superficie Secundaria / Secciones Tenues:** `#FAF7F2` (`bg-[#FAF7F2]`), solo para componentes internos como paneles de chat, cajas de datos o estados; nunca como fondo global del contenido.
- **Bordes y Divisores:** `#E7E5E4` (`border-stone-200`).

### B. Tipografía
- **Texto Principal (Títulos, datos clave):** `#1C1917` (`text-stone-900` / negro neutro profundo).
- **Texto Secundario (Descripciones, cabeceras de tabla):** `#78716C` (`text-stone-500`).
- **Placeholders e Inactivos:** `#A8A29E` (`text-stone-400`).

### C. Acciones e Interactividad (Armonizadas con la paleta institucional)
- **Acción Principal (Primario):** Café ámbar oscuro (`bg-amber-900 hover:bg-amber-950 text-white shadow-sm`).
- **Acción Secundaria (Neutro):** Fondo beige claro (`bg-[#EFE9E1] hover:bg-[#E5DDCF] text-stone-900 border border-stone-300`).
- **Acción de Éxito / Aprobación / Firma:** Verde institucional (`bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm`).
- **Acción Destructiva / Peligro:** Rojo carmesí (`bg-red-600 hover:bg-red-700 text-white shadow-sm`).

### D. Badges de Estado Estandarizados
- **Pendiente / En Proceso:** `bg-amber-100 text-amber-900 border border-amber-300`.
- **Aprobado / Firmado / Activo:** `bg-emerald-100 text-emerald-900 border border-emerald-300`.
- **Completado / Informativo:** `bg-blue-100 text-blue-900 border border-blue-300`.
- **Rechazado / Inactivo / Descartado:** `bg-stone-100 text-stone-700 border border-stone-300`.

---

## 3. Patrones de Pantallas Administrativas

Todas las vistas administrativas heredan el fondo blanco puro (`bg-white`) del `x-admin-layout`. El beige se reserva para el sidebar, botones secundarios, cabeceras de tabla y superficies internas de componentes.

### A. Vistas de Listado y Tablas de Gestión (`index`)
- **Contenedor:** Tarjeta base `bg-white border border-stone-200 rounded-xl overflow-hidden shadow-sm`.
- **Estructura de Tabla:**
  - `table.w-full.text-left.border-collapse`
  - **Cabecera (`<thead>`):** `bg-[#F9F7F4] text-stone-700 text-xs font-semibold uppercase tracking-wider border-b border-stone-200`.
  - **Filas (`<tr>`):** `border-b border-stone-100 hover:bg-stone-50/60 transition-colors`.
  - **Celdas (`<td>`):** `px-6 py-4 text-sm text-stone-900 align-middle`.
  - **Columna de Acciones:** Alineada a la derecha con botones compactos o iconos agrupados, manteniendo separada visualmente la acción destacada del flujo principal si aplica.

### B. Vistas de Formulario e Interacción (`create` / `edit`)
- **Campos de Entrada (Inputs, Selects, Textareas):**
  - Base: `w-full rounded-lg border-stone-300 text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900 text-sm py-2 px-3`.
  - Labels: `block text-xs font-semibold uppercase tracking-wider text-stone-700 mb-1`.
  - Mensajes de error: `text-xs text-red-600 mt-1`.
- **Layout en Paneles Asistidos (ej. Formularios con Agente/Chat lateral):**
  - Grid de 2 columnas responsivo (`grid grid-cols-1 lg:grid-cols-12 gap-8`).
  - Columna de datos convencionales: 7 columnas.
  - Columna de módulo interactivo / chat: 5 columnas (`bg-[#FAF7F2] border border-stone-200 rounded-xl p-4 flex flex-col`).

### C. Vistas de Documento o Detalle Formal (`show`)
- Contenedor central simulando documento impreso o ficha ejecutiva:
  - `max-w-4xl mx-auto bg-white border border-stone-200 rounded-xl shadow-sm p-8 md:p-12 text-stone-900`.
  - Encabezados claros, divisores horizontales con `border-stone-200`.
  - Secciones de certificación, auditoría o hashes criptográficos en cajas dedicadas con fuente monoespaciada (`font-mono text-xs break-all`).

---

## 4. Componentes Blade Reutilizables Requeridos (`resources/views/components/`)

1. **`x-admin-layout`**: Envoltorio principal con el sidebar beige fijo y el área de contenido con fondo blanco.
2. **`x-card`**: Contenedor estándar blanco con borde suave (`bg-white border border-stone-200 rounded-xl p-6 shadow-sm`).
3. **`x-button`**: Botón parametrizable mediante `variant` (`primary`, `secondary`, `success`, `danger`).
4. **`x-badge`**: Etiqueta para estados con variantes semánticas (`pending`, `success`, `info`, `danger`).
5. **`x-table`**: Estructura base para tablas con las clases de cabecera y fila ya integradas. Con la prop `flush` se renderiza sin borde redondeado, sin borde propio y sin sombra, para tablas incrustadas dentro de tarjetas o paneles (por ejemplo, las pestañas del pipeline). Para destacar una fila (por ejemplo, un candidato contratado) se usa fondo `!bg-emerald-50` y borde izquierdo `border-l-4 border-emerald-600` en la primera celda.
6. **`x-confirm-modal`**: Modal de confirmación con formulario integrado para acciones `POST`, `PUT`, `PATCH`, `DELETE` o `GET`, con soporte para campos adicionales mediante el slot `body`.
7. **`x-notification`**: Notificaciones flash institucionales para mensajes de éxito, error y advertencia. También admite avisos desde JavaScript con el evento `notificar` (`window.dispatchEvent(new CustomEvent('notificar', { detail: { tipo, mensaje } }))`).
9. **`x-marca`**: identidad de la aplicación (inicial en un cuadro café ámbar más `config('app.name')` y el subtítulo "Gestión de personal"). Props: `tamano` (`sm`, `md` o `lg`), `claro` (para fondos oscuros), `subtitulo` y `href`. Se usa en el sidebar, la página de inicio, los layouts de invitado y las páginas públicas de verificación.
8. **`planes.partials.bloqueo-premium`** (parcial): estado bloqueado de funciones con agentes de IA en el plan gratuito. Variante completa (icono de candado, título, descripción, badge `Premium` y botón "Ver planes" solo para admin) y variante `compacto` para cabeceras de pestañas.

## 5. Bloques de Diálogo y Notificaciones

Para mantener la estética corporativa y no utilizar ventanas emergentes nativas del navegador (`alert()` o `confirm()`):

### A. Modal de Confirmación (`x-confirm-modal`)
- **Fondo oscuro (Backdrop):** `fixed inset-0 bg-stone-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4`.
- **Caja de diálogo:** `bg-white border border-stone-200 rounded-2xl shadow-xl max-w-md w-full p-6 text-stone-900`.
- **Estructura interna:**
  - Icono circular según la acción: ámbar para confirmación general, verde para éxito y rojo para eliminación.
  - Título en negrita (`text-lg font-semibold text-stone-900`).
  - Mensaje descriptivo con texto secundario (`text-sm text-stone-600 mt-2`).
  - Cuerpo opcional mediante el slot `body`, renderizado dentro del formulario. Se usa para campos adicionales como contraseñas y sus errores de validación.
  - Contenedor de botones alineado a la derecha (`mt-6 flex justify-end gap-3`):
    - Botón **Cancelar**: Estilo secundario (`variant="secondary"`).
    - Botón **Confirmar**: Estilo según la acción (`variant="success"` para aprobar/firmar o `variant="danger"` para eliminar).
- **Control de estado:** Gestionado mediante Alpine.js (`x-data`, `x-show`, `x-on:keydown.escape.window`). La prop `open` permite que el modal se muestre abierto al renderizar la página, por ejemplo para reabrir automáticamente el formulario tras un error de validación.
- **Comportamiento:**
  - El modal se teletransporta al `body` con `x-teleport="body"` para evitar recortes en tablas o contenedores con `overflow`.
  - Se cierra con `Escape`, al hacer clic en el backdrop o con el botón Cancelar; al cerrarse, limpia los campos del formulario mediante `form.reset()`.
  - Al abrirse, bloquea el scroll del documento y enfoca el campo marcado con `x-ref="passwordInput"` si existe; en su defecto, enfoca el botón Cancelar para evitar confirmaciones accidentales.
  - El slot del componente es el contenido del botón disparador. Si está vacío, se usa `confirm-label`.

**Props disponibles:**

| Prop | Valor por defecto | Descripción |
| --- | --- | --- |
| `title` | `¿Confirmar acción?` | Título del diálogo. |
| `description` | `null` | Texto descriptivo de la acción. |
| `confirm-label` | `Confirmar` | Texto del botón que envía el formulario. |
| `cancel-label` | `Cancelar` | Texto del botón que cierra el modal. |
| `variant` | `primary` | Define el estilo e icono: `primary`, `secondary`, `success` o `danger`. |
| `action` | Requerido | URL que recibe el formulario. |
| `method` | `POST` | Método HTTP: `POST`, `PUT`, `PATCH`, `DELETE` o `GET`. |
| `trigger-variant` | Igual a `variant` | Variante visual del botón disparador. |
| `trigger-size` | `md` | Tamaño del botón disparador: `sm` o `md`. |
| `open` | `false` | Abre el modal al renderizar; útil para reabrir tras errores de validación. |
| `descarga` | `false` | Envía el formulario con `fetch` y descarga el archivo devuelto. El modal se cierra solo cuando el servidor acepta la operación; los errores de validación (JSON 422) quedan disponibles como `errores.campo` dentro del slot `body`, y los generales se muestran en el modal. Al terminar emite el evento `descarga-completada` en `window`. |

El slot `body` se renderiza dentro del `<form>` del modal, por lo que los campos adicionales se envían junto con la acción confirmada.

**Ejemplo de eliminación:**

```blade
<x-confirm-modal
    title="Eliminar requerimiento"
    description="¿Eliminar este requerimiento? Esta acción no se puede deshacer."
    confirm-label="Eliminar"
    variant="danger"
    :action="route('requerimientos.destroy', $requerimiento)"
    method="DELETE"
    trigger-size="sm"
>
    Eliminar
</x-confirm-modal>
```

**Ejemplo de aprobación y firma con contraseña:**

```blade
<x-confirm-modal
    title="Confirmación de firma digital"
    description="Al firmar este requerimiento se generará el sello digital SHA-256 y no podrá volver a ser editado. Ingresa tu contraseña para autorizar la operación."
    confirm-label="Confirmar y firmar"
    variant="success"
    :action="route('requerimientos.aprobar', $requerimiento)"
>
    <x-slot name="body">
        <input type="hidden" name="requerimiento_id" value="{{ $requerimiento->id }}">
        <div>
            <label for="password-{{ $requerimiento->id }}" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">
                Contraseña actual
            </label>
            <input
                id="password-{{ $requerimiento->id }}"
                name="password"
                type="password"
                required
                placeholder="Ingresa tu contraseña actual"
                autocomplete="current-password"
                x-ref="passwordInput"
                class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900"
            >
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
    </x-slot>

    Aprobar y firmar
</x-confirm-modal>
```

La acción del controlador debe validar `password` con `required|current_password` y responder con el error `Contraseña incorrecta` cuando la contraseña no coincida.

### B. Mensajes y Alertas Flash (`x-notification`)
- **Ubicación:** Contenedor flotante en la esquina superior derecha (`fixed top-6 right-6 z-50`), con apilado vertical para varios mensajes.
- **Inclusión:** Se declara una sola vez en `x-admin-layout`, antes del contenedor principal:

```blade
<body class="bg-white font-sans text-stone-900 antialiased">
    <x-notification />
    ...
```

- **Claves de sesión admitidas:**
  - `session('success')`: operación realizada correctamente.
  - `session('status')`: compatibilidad con el flash existente de Laravel; se muestra como éxito.
  - `session('error')`: error de operación o bloqueo.
  - `session('warning')`: advertencia.
- **Variantes visuales:**
  - **Éxito (Operación realizada, firma completada):** Fondo `bg-emerald-50`, texto `text-emerald-900`, borde `border border-emerald-300`.
  - **Peligro / Error (Bloqueo 403, error de operación):** Fondo `bg-red-50`, texto `text-red-900`, borde `border border-red-300`.
  - **Advertencia:** Fondo `bg-amber-50`, texto `text-amber-900`, borde `border border-amber-300`.
- **Comportamiento:** Desvanecimiento automático después de 4 segundos usando Alpine.js (`x-init="setTimeout(() => visible = false, 4000)"`), con botón de cierre manual.
- **Accesibilidad:** Los mensajes de éxito usan `role="status"`; los de error y advertencia usan `role="alert"`.
- **Ejemplo desde el controlador:**

```php
return redirect()
    ->route('requerimientos.show', $requerimiento)
    ->with('success', 'Requerimiento aprobado y firmado digitalmente.');
```

### C. Filtros dinámicos (`filtrosDinamicos` + `x-busqueda`)
- Los listados con búsqueda **no usan un botón "Buscar"**: filtran al escribir y al cambiar un select o una fecha.
- **Formulario:** `<form method="GET" x-data="filtrosDinamicos" x-on:submit.prevent="actualizar()" x-on:change="actualizar()">`.
- **Caja de texto:** componente `<x-busqueda :value="$q" placeholder="…" />`. Espera 350 ms después de la última tecla (debounce), muestra un indicador mientras carga y conserva el foco.
- **Zonas que cambian:** se marcan con `data-dinamico="clave"`, por ejemplo `resultados`, `pills`, `resumen` o `aviso-incompletos`. El componente pide la misma URL con `fetch`, reemplaza esas zonas con las de la respuesta y actualiza la URL con `history.replaceState`. Si falla, navega normalmente.
- **Sin JavaScript:** queda un botón dentro de `<noscript>`.
- Las pills de estado siguen siendo enlaces y deben conservar los demás filtros (`q`, etc.).

### D. Regla de Interacción
- No usar `alert()` ni `confirm()` nativos del navegador en vistas administrativas.
- Toda confirmación destructiva o irreversible debe resolverse con `x-confirm-modal`.
- Las acciones que requieren reautenticación deben incluir un campo `password` en el slot `body` y validarse en el backend con `required|current_password`.
- Todo resultado de guardado, actualización, eliminación o firma debe comunicarse mediante `x-notification`.