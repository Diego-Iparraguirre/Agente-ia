# Especificación Funcional: Módulo de Requerimientos

## 1. Objetivo
Gestionar el ciclo de vida de los requerimientos de personal: creación asistida por agente IA (n8n), edición, visualización en formato documental corporativo, firma digital criptográfica (hash SHA-256) y control estricto de mutabilidad.

---
## 2. Organización de Archivos del Módulo

- **Controlador:** `app/Http/Controllers/RequerimientoController.php`
- **Form Requests:**
  - `app/Http/Requests/Requerimiento/StoreRequerimientoRequest.php`
  - `app/Http/Requests/Requerimiento/UpdateRequerimientoRequest.php`
  - `app/Http/Requests/Requerimiento/AprobarRequerimientoRequest.php`
- **Vistas:**
  - `resources/views/requerimientos/index.blade.php`
  - `resources/views/requerimientos/create.blade.php`
  - `resources/views/requerimientos/edit.blade.php`
  - `resources/views/requerimientos/show.blade.php`
  - `resources/views/requerimientos/partials/signature-modal.blade.php`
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
| **POST** | `/requerimientos/{requerimiento}/aprobar` | `requerimientos.aprobar` | Valida la contraseña actual del usuario, genera el hash SHA-256, crea el registro en `firma_requerimiento` y cambia el estado a `firmado`. |


## 4. Flujo Operativo y Vistas

### A. Creación y Edición (`create.blade.php` / `edit.blade.php`)
- **Campos generales del formulario:**
  - `titulo` (string)
  - `cantidad_vacantes` (integer)
  - `fecha_limite` (date)
  - `fk_departamento` (select con opciones de tabla `departamento`)
  - `fk_reclutador` (select que solo lista empleados activos con rol Reclutador, `fk_rol = Rol::RECLUTADOR` (2), mediante el scope `Empleado::reclutadores()`; el backend valida la misma condición con `Rule::exists` y rechaza cualquier otro empleado)
- **Detalle Técnico (Asistido por Agente n8n):**
  - Componente de chat interactivo en Alpine.js que consume el webhook de n8n a través del proxy `POST /requerimientos/asistente` (`RequerimientoController::asistente`); la URL de n8n no se expone al navegador.
  - Función del plan Superior: sin él la ruta responde 403 (middleware `agentes:asistente`) y el panel muestra `planes.partials.bloqueo-premium`. La cuenta demo la usa con cupo diario. Ver `docs/planes/PLANES_SPEC.md`.
  - Mientras `completado: false`: muestra la conversación para que el reclutador responda.
  - Al recibir `completado: true`, el agente debe devolver una respuesta estructurada con el siguiente esquema:
    ```json
    {
      "completado": true,
      "titulo": "Desarrollador Backend Senior",
      "habilidades_tecnicas": ["Habilidad 1", "Habilidad 2"],
      "habilidades_blandas": ["Competencia 1", "Competencia 2"]
    }
    ```
  - **Campo `titulo`:** string corto, sobrio y representativo del puesto solicitado. Es requerido en la respuesta estructurada de finalización, debe tener un máximo de 60 caracteres y no debe incluir florituras ni palabras de relleno. Si el agente no lo envía, el formulario conserva el título que ya tenga el usuario.
  - **Autocompletado del título:**
    - El valor `data.titulo` se enlaza al input `name="titulo"` mediante `x-model="titulo"`.
    - Si el input está vacío, se completa automáticamente con la sugerencia del agente y se muestra una nota indicando que el usuario puede editarla.
    - Si el usuario ya escribió un título manualmente, no se sobrescribe. La sugerencia se muestra en un bloque aparte con la acción explícita **Usar sugerencia**; solo se aplica si el usuario la confirma.
    - El título final se valida en el backend como string requerido y con un máximo de 60 caracteres.
  - Al recibir las habilidades, convierte los arrays a texto separado por comas (`.join(', ')`) y rellena automáticamente:
    - Input `habilidades_tecnicas`
    - Input `habilidades_blandas`
- **Persistencia en Base de Datos:**
  - El campo `titulo` se almacena en `requerimiento.titulo`.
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
- Tabla estructurada con: Título, Vacantes, Departamento, Reclutador, Fecha Límite, Estado, Acciones.
- La columna Acciones contiene solo botones, alineados a la izquierda: Ver, Editar y Eliminar en una fila (`flex-nowrap`) y "Aprobar y firmar" debajo, para dejar más ancho al título. El estado se muestra únicamente en la columna Estado.
- **Búsqueda y filtros acumulables** (GET, conservados en la paginación):
  - `q`: busca en el título y en los nombres/apellidos del reclutador. Cada palabra debe coincidir en alguno de esos campos.
  - Pills de estado: Todos / Pendientes / Firmados / Completos (`estado`).
  - Select de departamento (`departamento`).
  - Rango de fecha límite (`desde` / `hasta`).
  - Los valores inválidos se ignoran. "Limpiar filtros" vuelve al listado completo.
  - **Sin botón "Buscar":** los resultados se actualizan al escribir (con 350 ms de espera) o al cambiar un filtro, sin recargar la página (`filtrosDinamicos`).
- **Formulario de creación/edición:** el título del puesto tiene su propia tarjeta ("Título del puesto", con el badge "Asistido por IA"), separada de "Datos generales", igual que el "Perfil de competencias".
- **Lógica de botones por fila:**
  - **Si NO está firmado:**
    - Botón `Ver` (lleva a `show`).
    - Botón `Editar` (lleva a `edit`).
    - Botón `Eliminar` (formulario POST/DELETE con confirmación).
    - Botón destacado `Aprobar y Firmar` (abre el modal de confirmación con contraseña; no envía el formulario directamente).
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
  - Botón visible: `Aprobar y Firmar` (abre el modal de confirmación con contraseña; no envía el formulario directamente).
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
- **Confirmación de contraseña:** antes de procesar la firma, el usuario debe autorizar la operación en el modal institucional **Confirmación de firma digital**.
  - El modal muestra la advertencia: “Al firmar este requerimiento se generará el sello digital SHA-256 y no podrá volver a ser editado. Ingresa tu contraseña para autorizar la operación.”
  - Incluye un input `name="password"`, `type="password"`, obligatorio y con placeholder `Ingresa tu contraseña actual`.
  - El botón `Cancelar` cierra el modal y limpia el formulario; el botón `Confirmar y firmar` envía la solicitud.
  - La validación se centraliza en `AprobarRequerimientoRequest` con las reglas `required` y `current_password`.
  - Si la contraseña falta o es incorrecta, se redirige de vuelta con errores de validación y el mensaje `Contraseña incorrecta`; el requerimiento permanece en estado `pendiente`, no se crea la firma y no se genera el PDF.
  - El modal se reabre automáticamente cuando existe un error de contraseña, identificando la fila o sección de origen mediante los campos ocultos `requerimiento_id` y `origen`.
  - La autorización exige que el usuario pueda firmar (`puedeFirmar()`, solo rol `admin`) y que el requerimiento no esté firmado. Los demás roles no ven el modal de firma ni el botón de eliminar, y reciben 403 si llaman a las rutas `aprobar` o `destroy`.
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
2. La aprobación y firma requiere la contraseña actual del usuario autenticado. La validación `required|current_password` es obligatoria y un fallo no debe alterar el requerimiento ni crear registros en `firma_requerimiento`.
3. Formatos de fecha controlados y consistentes con la zona horaria del servidor.

## 6. Generación de PDF Institucional, Integridad y Verificación

### A. Flujo de Aprobación, Criptografía y Emisión
1. Al ejecutar `POST /requerimientos/{requerimiento}/aprobar`:
   - Validar que el requerimiento se encuentre estrictamente en estado `pendiente` (retornar 403 si ya está firmado o procesado).
   - Validar la contraseña actual del usuario con `required|current_password`; si falla, redirigir con el error `Contraseña incorrecta` y no ejecutar ningún cambio.
   - Generar el hash criptográfico SHA-256 de los datos inmutables del requerimiento concatenados con fecha/hora, ID de usuario responsable e IP de origen.
   - Insertar el registro correspondiente en la tabla `firma_requerimiento`.
   - Actualizar el estado del requerimiento a `'firmado'`.
   - Renderizar la vista Blade institucional `requerimientos.pdf` con el código QR y sello estampados.
   - Almacenar el archivo binario en `storage/app/private/requerimientos/requerimiento_{id}.pdf` (disco privado `local`; los PDF antiguos en el disco `public` siguen descargables como respaldo). dompdf se ejecuta con `isRemoteEnabled = false`.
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