# Especificación Funcional: Módulo de Requerimientos

## 1. Objetivo
Gestionar el ciclo de vida de los requerimientos de personal: creación asistida por agente IA (n8n), edición, visualización en formato documental corporativo, firma digital criptográfica (hash SHA-256) y control estricto de mutabilidad.

---
## 2. Organización de Archivos del Módulo

- **Controlador:** `app/Http/Controllers/RequerimientoController.php`
- **Form Requests:**
  - `app/Http/Requests/Requerimiento/StoreRequerimientoRequest.php`
  - `app/Http/Requests/Requerimiento/UpdateRequerimientoRequest.php`
- **Vistas:**
  - `resources/views/requerimientos/index.blade.php`
  - `resources/views/requerimientos/create.blade.php`
  - `resources/views/requerimientos/edit.blade.php`
  - `resources/views/requerimientos/show.blade.php`
- **Rutas:** `routes/requerimientos.php` (cargado dentro del grupo auth en `routes/web.php`)

## 3. Matriz de Rutas y Métodos del Controlador

| Método | Ruta | Nombre de Ruta | Propósito |
| --- | --- | --- | --- |
| **GET** | `/requerimientos` | `requerimientos.index` | Muestra la tabla principal con todos los requerimientos creados y sus estados. |
| **GET** | `/requerimientos/crear` | `requerimientos.create` | Muestra el formulario vacío junto al chat con el agente n8n para definir el perfil. |
| **POST** | `/requerimientos` | `requerimientos.store` | Valida y guarda en la base de datos el nuevo requerimiento en estado `pendiente`. |
| **GET** | `/requerimientos/{requerimiento}` | `requerimientos.show` | Renderiza el requerimiento como documento formal corporativo con o sin sello digital. |
| **GET** | `/requerimientos/{requerimiento}/editar` | `requerimientos.edit` | Muestra el formulario con los datos cargados para modificarlos (solo si está `pendiente`). |
| **PUT** | `/requerimientos/{requerimiento}` | `requerimientos.update` | Procesa y actualiza los cambios enviados desde la vista de edición. |
| **DELETE** | `/requerimientos/{requerimiento}` | `requerimientos.destroy` | Elimina el requerimiento de la base de datos (solo si está en borrador `pendiente`). |
| **POST** | `/requerimientos/{requerimiento}/aprobar` | `requerimientos.aprobar` | Genera el hash SHA-256, crea el registro en `firma_requerimiento` y cambia el estado a `firmado`. |


## 4. Flujo Operativo y Vistas

### A. Creación y Edición (`create.blade.php` / `edit.blade.php`)
- **Campos generales del formulario:**
  - `titulo` (string)
  - `cantidad_vacantes` (integer)
  - `fecha_limite` (date)
  - `fk_departamento` (select con opciones de tabla `departamento`)
  - `fk_reclutador` (select con opciones de tabla `empleado`)
- **Detalle Técnico (Asistido por Agente n8n):**
  - Componente de chat interactivo en Alpine.js que consume el webhook de n8n.
  - Mientras `completado: false`: muestra la conversación para que el reclutador responda.
  - Al recibir `completado: true`: convierte los arrays a texto separado por comas (`.join(', ')`) y rellena automáticamente dos campos:
    - Input `habilidades_tecnicas`
    - Input `habilidades_blandas`
- **Persistencia en Base de Datos:**
  - El campo `detalles` (JSON) en la tabla `requerimiento` almacena exclusivamente:
    ```json
    {
      "habilidades_tecnicas": ["Habilidad 1", "Habilidad 2"],
      "habilidades_blandas": ["Competencia 1", "Competencia 2"]
    }
    ```
- **Modo Edición (`edit.blade.php`):**
  - Muestra el mismo formulario poblado con los datos actuales.
  - Permite reiniciar o continuar el chat para ajustar tecnologías o datos generales.
  - **Restricción:** Solo accesible si el requerimiento NO ha sido firmado.

---

### B. Gestión y Listado (`index.blade.php`)
- Tabla estructurada con: Título, Vacantes, Departamento, Reclutador, Fecha Límite, Estado Firma, Acciones.
- **Lógica de botones por fila:**
  - **Si NO está firmado:**
    - Botón `Ver` (lleva a `show`).
    - Botón `Editar` (lleva a `edit`).
    - Botón `Eliminar` (formulario POST/DELETE con confirmación).
    - Botón destacado `Aprobar y Firmar` (dispara la acción de firmado).
  - **Si YA está firmado:**
    - Botón `Ver` (activo).
    - Botón `Editar` (OCULTO / NO RENDERIZADO).
    - Botón `Eliminar` (OCULTO / NO RENDERIZADO).
    - Botón `Aprobar y Firmar` (OCULTO / Reemplazado por badge "Aprobado").

---

### C. Visualización Documental (`show.blade.php`)
- Vista con maquetación HTML simulando un documento formal/corporativo impreso (hoja membretada, metadatos, tabla de competencias).
- **Si NO está firmado:**
  - Botón visible: `Editar Requerimiento`.
  - Botón visible: `Aprobar y Firmar`.
- **Si YA está firmado:**
  - El botón `Editar` NO aparece.
  - Bloque visual de firma digital al pie con:
    - Nombre del firmante (`users.name`)
    - Fecha y hora (`firma_requerimiento.fec_firma`)
    - Dirección IP (`firma_requerimiento.ip_origen`)
    - Código Hash SHA-256 en contenedor monoespaciado.

---

### D. Firma Criptográfica (`RequerimientoController@aprobar`)
- Acción mediante ruta `POST requerimientos/{requerimiento}/aprobar`.
- Concatena los datos del requerimiento con metadatos de auditoría:
  - `ID|titulo|vacantes|fecha_limite|fk_departamento|fk_reclutador|detalles_json|user_id|ip|timestamp`
- Genera el hash `hash('sha256', $cadena)`.
- Inserta el registro en `firma_requerimiento`:
  - `fk_requerimiento` = ID del requerimiento
  - `fk_user` = ID del usuario autenticado
  - `hash` = Hash SHA-256 generado (64 caracteres)
  - `ip_origen` = `$request->ip()`
  - `fec_firma` = `now()`

---

### 5. Reglas de Integridad y Seguridad
1. En `update()` y `destroy()` de `RequerimientoController`:
   - Validar si existe registro en `firma_requerimiento` asociado a ese ID.
   - Si existe, abortar inmediatamente con código HTTP `403 Forbidden` impidiendo cualquier cambio o borrado.
2. Formatos de fecha controlados y consistentes con la zona horaria del servidor.

## 6. Generación de PDF Institucional, Integridad y Verificación

### A. Flujo de Aprobación, Criptografía y Emisión
1. Al ejecutar `POST /requerimientos/{requerimiento}/aprobar`:
   - Validar que el requerimiento se encuentre estrictamente en estado `pendiente` (retornar 403 si ya está firmado o procesado).
   - Generar el hash criptográfico SHA-256 de los datos inmutables del requerimiento concatenados con fecha/hora, ID de usuario responsable e IP de origen.
   - Insertar el registro correspondiente en la tabla `firma_requerimiento`.
   - Actualizar el estado del requerimiento a `'firmado'`.
   - Renderizar la vista Blade institucional `requerimientos.pdf` con el código QR y sello estampados.
   - Almacenar el archivo binario en `storage/app/public/requerimientos/requerimiento_{id}.pdf`.
   - Calcular el hash binario del archivo generado (`hash_file('sha256', ...)`) y guardarlo en la columna `hash_archivo` de `firma_requerimiento` para auditoría física.
   - Actualizar la columna `ruta_documento` de la tabla `requerimiento` con la ruta relativa del archivo generado.

### B. Matriz de Rutas de Verificación y Documentos
| Método | Ruta | Nombre de Ruta | Acceso | Propósito |
| :--- | :--- | :--- | :--- | :--- |
| **GET** | `/requerimientos/{requerimiento}/descargar-pdf` | `requerimientos.pdf` | Autenticado | Descarga directa del archivo PDF oficial generado. |
| **GET** | `/verificar/{hash}` | `requerimientos.verificar` | Público | Consulta pública que valida la autenticidad e inmutabilidad de los datos comparando contra la base de datos oficial. |

### C. Especificaciones del Documento PDF (`requerimientos/pdf.blade.php`)
- Formato A4 institucional vertical estructurado para renderizado con `barryvdh/laravel-dompdf`.
- Inyección de metadatos del documento (título, autor y hash SHA-256 en las etiquetas `<meta>` del PDF).
- Encabezado corporativo: logotipo/identificador, folio único y fecha de emisión.
- Ficha estructurada: título del puesto, número de vacantes, departamento, modalidad y fecha de cierre.
- Perfil de competencias: habilidades técnicas y habilidades blandas presentadas como etiquetas o tablas legibles.
- Bloque de Certificación Digital en el pie:
  - Datos de auditoría: nombres, apellidos, correo y rol del firmante, marca temporal exacta (YYYY-MM-DD HH:mm:ss) y dirección IP.
  - Bloque visual con el hash SHA-256 de integridad en tipografía monoespaciada legible.
  - Código QR generado dinámicamente apuntando a la URL pública: `{{ route('requerimientos.verificar', ['hash' => $firma->codigo_hash]) }}`.

### D. Vista Pública de Verificación (`requerimientos/verificar.blade.php`)
- Vista minimalista responsive accesible sin autenticación.
- Si el hash existe: muestra estado "Documento Oficial Verificado", fecha y hora de emisión, firmante y el detalle exacto de los datos aprobados para evidenciar cualquier adulteración en documentos externos.
- Si el hash no coincide: muestra alerta roja de "Documento no auténtico o no registrado".