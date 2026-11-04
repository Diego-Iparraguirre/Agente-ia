# Especificación Funcional: Módulo de Empleados

## 1. Propósito y Alcance
Gestionar el ciclo de vida del personal corporativo mediante un CRUD modular con creación y edición en flujo guiado por pasos (Wizard), visualización de perfil detallado, filtros acumulativos de estado y baja lógica (deshabilitación sin eliminación física), cumpliendo estrictamente con `docs/UI_GUIDELINES.md` y `AGENTS.md`.

---

## 2. Esquema de Datos y Transaccionalidad

### Entidades involucradas
1. **`persona`**:
   - `id`: Clave primaria autoincremental.
   - `nombres`: `varchar(150)`, obligatorio.
   - `apellidos`: `varchar(150)`, obligatorio.
   - `celular`: `varchar(20)`, obligatorio. Se guarda **normalizado a 9 dígitos** con `App\Support\Telefono::normalizar()`: quita espacios y símbolos y el prefijo de Perú (`+51`, `0051`). Se aplica también a los celulares que llegan desde CV/LinkedIn y al pago con Yape/Plin.
   - `correo`: `varchar(100)`, opcional / nullable. Se valida con `email:rfc,dns`: el dominio debe poder recibir correos, por eso dominios de ejemplo como `@example.com` se rechazan con un mensaje explícito.
   - `habilidades`: `json`, nullable. Estructura esperada:
     ```json
     {
       "tecnicas": ["PHP", "Laravel", "MySQL"],
       "blandas": ["Comunicación asertiva", "Liderazgo"]
     }
     ```
2. **`empleado`**:
   - `id`: Clave primaria autoincremental.
   - `fk_persona`: Clave foránea a `persona(id)`.
   - `fk_rol`: Clave foránea a `rol(id)`.
   - `fec_incorporacion`: `date`, obligatorio (se registra automáticamente con la fecha actual del sistema al crear).
   - `activo`: `boolean`, por defecto `true` (1: Activo, 0: Inactivo/Deshabilitado).
   - `timestamps`: `created_at`, `updated_at`.

### Regla Transaccional Obligatoria
La creación y actualización de empleados debe ejecutarse dentro de una transacción de base de datos (`DB::transaction`) para garantizar la consistencia atómica entre `persona` y `empleado`. Si falla alguna inserción, se revierte toda la operación.

---

### Datos obligatorios y aviso de registros incompletos
- **Todos los datos del empleado son obligatorios:**
  - Nombres y apellidos reales (no "desconocido").
  - Celular de 9 dígitos.
  - Correo válido.
  - Al menos 1 habilidad técnica y al menos 1 habilidad blanda.
- Se exigen en `StoreEmpleadoRequest` / `UpdateEmpleadoRequest` y en el wizard.
- `Persona::camposFaltantes()` devuelve los datos faltantes o inválidos; `estaCompleta()` indica si no falta ninguno.
- En `/empleados`, un aviso ámbar muestra cuántos empleados **activos** tienen datos incompletos, con el botón "Ver incompletos" (`?incompletos=1`).
  - Cada fila incompleta muestra el badge "Datos incompletos" con los faltantes en el `title`, y su botón "Editar" pasa a "Completar".
  - Los empleados que vienen de una contratación externa muestran "Contratado desde CV/LinkedIn" (`Persona::candidatoOrigen()`).
- El perfil de un empleado incompleto muestra "Registro incompleto. Faltan: …" con el botón "Completar datos".

### Búsqueda dinámica
- `q` filtra por nombres y/o apellidos (cada palabra debe aparecer en alguno de los dos campos).
- Se acumula con estado, rol e incompletos.
- Se actualiza al escribir, sin botón (componente `filtrosDinamicos`).

### Altas desde el reclutamiento
- Además del CRUD, un empleado nace al **contratar a un candidato externo** en Postulaciones: se crea su `persona` con los datos del candidato y un `empleado` activo con el rol elegido en el modal de contratación. Los candidatos no contratados nunca se guardan en `persona` (ver `docs/postulaciones/POSTULACIONES_SPEC.md`).

## 3. Matriz de Rutas y Controladores

**Archivo de rutas dedicado:** `routes/empleados.php` (importado en `routes/web.php` bajo middleware `auth`).  
**Controlador:** `app/Http/Controllers/Empleado/EmpleadoController.php`.

| Método | Ruta | Nombre de Ruta | Acción | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| **GET** | `/empleados` | `empleados.index` | `index` | Listado general con filtros acumulables. |
| **GET** | `/empleados/crear` | `empleados.create` | `create` | Formulario en dos pasos (Wizard). |
| **POST** | `/empleados` | `empleados.store` | `store` | Inserción atómica en `persona` y `empleado`. |
| **GET** | `/empleados/{empleado}` | `empleados.show` | `show` | Vista de perfil institucional del empleado. |
| **GET** | `/empleados/persona/{persona}` | `empleados.persona.show` | `showPersona` | Perfil de una persona aunque no tenga registro de empleado (candidatos externos). |
| **GET** | `/empleados/{empleado}/editar` | `empleados.edit` | `edit` | Formulario en dos pasos con datos cargados. |
| **PUT** | `/empleados/{empleado}` | `empleados.update` | `update` | Actualización de `persona` y `empleado`. |
| **PATCH** | `/empleados/{empleado}/deshabilitar` | `empleados.deshabilitar` | `deshabilitar` | Alternar estado lógico (`activo = 0` / `activo = 1`). |

---

## 4. Especificación de Vistas y Componentes

### A. Vista Principal: Listado (`resources/views/empleados/index.blade.php`)
- **Encabezado:** Título "Empleados" y subtítulo "Administra el personal interno, sus roles y competencias registradas".
- **Botón de acción superior:** `<x-button variant="primary" href="{{ route('empleados.create') }}">Nuevo empleado</x-button>`.
- **Filtros acumulativos superiores:**
  - Botones o pills de filtro por estado:
    - **Todos**
    - **Activos** (`activo = 1`): **vista inicial por defecto** de `/empleados` (y también ante un valor inválido). "Limpiar filtros" vuelve a esta vista.
    - **Inactivos** (`activo = 0`)
  - Filtro adicional por rol (`fk_rol`) mediante select discreto.
- **Tabla de datos institucional (`<x-table>` o estructura estándar):**
  - Columnas: Empleado (Nombres y Apellidos), Contacto (Celular / Correo), Rol asignado, Fecha de incorporación, Estado (`<x-badge>` verde si activo, gris/rojo sutil si inactivo), Acciones.
  - Columna de Acciones:
    - **Ver:** Enlace a `empleados.show`.
    - **Editar:** Enlace a `empleados.edit`.
    - **Deshabilitar / Habilitar:** Botón interactivo mediante `<x-confirm-modal>` (prohibido `confirm()` nativo). Al presionar, ejecuta `PATCH /empleados/{empleado}/deshabilitar`.

---

### B. Formulario de Creación / Edición en Pasos (`resources/views/empleados/create.blade.php` y `edit.blade.php`)
Implementado mediante Alpine.js (`x-data="{ paso: 1, ... }"`) para transición fluida sin recarga de página.

#### Paso 1: Datos Personales
- **Indicador de progreso:** Barra de pasos sobria (Paso 1: Identificación y Contacto / Paso 2: Competencias y Rol).
- **Campos:**
  - **Nombres:** Input de texto, obligatorio, máximo 150 caracteres.
  - **Apellidos:** Input de texto, obligatorio, máximo 150 caracteres.
  - **Celular:** obligatorio, 9 dígitos. Acepta el número con código de país (`+51 987 654 321`): se normaliza al salir del campo y al guardar, sin recortar dígitos (`inputmode="tel"`, `maxlength="20"`).
  - **Correo:** Input de tipo `email`, obligatorio formato válido con `@`.
- **Botón de navegación:** `<x-button variant="primary" @click="validarPaso1()">Siguiente</x-button>`. Valida que los campos no estén vacíos y cumplan formato antes de pasar a `paso = 2`.

#### Paso 2: Perfil Profesional y Competencias
- **Campos de Competencias (Gestión reactiva con Alpine.js):**
  - **Habilidades Técnicas:**
    - Input de texto con evento `@keydown.enter.prevent="agregarTecnica()"`.
    - Contenedor inferior de badges/burbujas: Verde institucional según `docs/UI_GUIDELINES.md` (`bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full px-3 py-1 text-xs font-medium inline-flex items-center gap-1`).
    - Al hacer clic en la burbuja o en su icono `x`, se remueve del listado.
    - Se serializa a un `input type="hidden" name="habilidades_tecnicas"` (JSON o array).
  - **Habilidades Blandas:**
    - Input de texto con idéntico comportamiento (`@keydown.enter.prevent="agregarBlanda()"`).
    - Mismo contenedor visual de burbujas interactivas y removibles.
    - Serializado a `input type="hidden" name="habilidades_blandas"`.
- **Asignación de Rol Corporativo:**
  - Select / Combobox alimentado dinámicamente con los registros de la tabla `rol` (`fk_rol`).
- **Botones de pie:**
  - `<x-button variant="secondary" @click="paso = 1">Atrás</x-button>`.
  - `<x-button variant="primary" type="submit">Guardar empleado</x-button>`.

---

### C. Vista de Detalle / Perfil (`resources/views/empleados/show.blade.php`)
- **Estructura tipo expediente corporativo:**
  - Encabezado con Nombres y Apellidos, Rol actual y Badge de estado (Activo / Inactivo).
  - Tarjeta de Datos Personales: Celular, Correo, Fecha de incorporación oficial.
  - Tarjeta de Competencias:
    - Sección de Habilidades Técnicas representadas en burbujas verdes institucionales.
    - **Contexto de postulación:** si el perfil se abre desde el pipeline (`?from=postulaciones&requerimiento={id}`), cada habilidad técnica se pinta en **verde** si coincide con las habilidades técnicas del requerimiento y en **rojo** si no. Encima se muestra "N de M habilidades requeridas por «título»" y una leyenda. La comparación usa `App\Services\Postulacion\CoincidenciaHabilidades` (sin distinguir mayúsculas ni espacios).
    - Sección de Habilidades Blandas representadas en burbujas visuales.
  - Ocultación total de identificadores de base de datos (`id`, `fk_persona`, `fk_rol`).
- **Acciones:**
  - Botón "Editar empleado" (`route('empleados.edit', $empleado)`).
  - Botón "Volver al listado" (`route('empleados.index')`).
- **Contexto de postulaciones:** si la URL incluye `from=postulaciones`, se ocultan "Editar empleado" y "Deshabilitar", y "Volver al listado" redirige a `route('postulaciones.show', request('requerimiento'))`; si no hay requerimiento, a `route('postulaciones.index')`. El perfil de una persona sin empleado se sirve por `empleados.persona.show` y muestra sus habilidades técnicas y blandas.

---

## 5. Reglas de Validación (`StoreEmpleadoRequest` y `UpdateEmpleadoRequest`)

Ubicación: `app/Http/Requests/Empleado/`.

```php
return [
    'nombres' => ['required', 'string', 'max:150'],
    'apellidos' => ['required', 'string', 'max:150'],
    'celular' => ['required', 'regex:/^[0-9]{9}$/'], // tras Telefono::normalizar() en prepareForValidation
    'correo' => ['nullable', 'email:rfc,dns', 'max:100'],
    'fk_rol' => ['required', 'exists:rol,id'],
    'habilidades_tecnicas' => ['nullable', 'array'],
    'habilidades_tecnicas.*' => ['string', 'max:50'],
    'habilidades_blandas' => ['nullable', 'array'],
    'habilidades_blandas.*' => ['string', 'max:50'],
];