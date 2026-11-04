# Especificación Funcional: Módulo de Postulaciones y Pipeline de Reclutamiento

## 1. Propósito y Alcance
Administrar el proceso de captación y evaluación de candidatos por requerimiento mediante tres fuentes de origen (Internos, Currículums Vitae, LinkedIn), un pipeline unificado de selección por estados, control estricto de vacantes y cierre formal con acta en PDF y firma digital SHA-256 con reautenticación de contraseña.

---

## 2. Esquema de Base de Datos y Relaciones

### Entidades y Estructura
1. **`origen_candidato`**:
   - `id`: Clave primaria autoincremental.
   - `nombre_origen`: `varchar(50)` ('Interno', 'CV', 'LinkedIn'). Los tres valores se siembran en la migración y en `OrigenCandidatoSeeder`.

2. **`persona`** (solo personal interno):
   - `id`, `nombres`, `apellidos`, `celular`, `correo` y `habilidades` json (`{"tecnicas": [...], "blandas": [...]}`).
   - Contiene **solo empleados**. Los candidatos externos no se guardan aquí hasta que se contratan.

3. **`candidato_externo`** (candidatos de CV y LinkedIn, sin relación con el personal):
   - `id`; `nombres`/`apellidos` varchar(150) nullable (pueden ser `desconocido` si la IA no los detecta); `celular` varchar(20) nullable; `correo` varchar(100) nullable (indexado); `habilidades` json nullable; `enlace_linkedin` varchar(255) nullable (indexado); `cv_ruta` varchar(255) nullable (último CV en el disco privado `local`); `timestamps`.
   - `fk_persona_contratada` nullable → `persona` (`nullOnDelete`) y `contratado_at`: se completan solo cuando el candidato es contratado y se convierte en empleado.
   - **Reutilización:** un CV o escaneo con el mismo `enlace_linkedin` o `correo` (sin distinguir mayúsculas) reutiliza el candidato existente y solo completa sus datos vacíos (`RegistroCandidatosExternos`). Así un externo puede postular a varios requerimientos sin duplicarse.

4. **`postulacion`**:
   - `id`: clave primaria autoincremental.
   - `fk_persona`: foránea **nullable** a `persona(id)`. Siempre presente en las postulaciones internas; en las externas, se asigna al contratarse.
   - `fk_candidato`: foránea **nullable** a `candidato_externo(id)` (`restrictOnDelete`). Siempre presente en las postulaciones de CV y LinkedIn.
   - `fk_requerimiento`: foránea a `requerimiento(id)`.
   - `fk_origen`: foránea a `origen_candidato(id)`.
   - `enlace_perfil`: `varchar(255)`, nullable (LinkedIn enviado en esta postulación).
   - `doc_solicitud`: `varchar(255)`, nullable (CV enviado en esta postulación, en el disco privado `local`: `storage/app/private/curriculums`).
   - `fec_postulacion`: `date` (asignada automáticamente al crear si no se envía).
   - `estado`: `enum('inicial', 'evaluado', 'contratado', 'liberado')`, por defecto `'inicial'`. `liberado` es una contratación terminada que se conserva como historial (ver `docs/contrataciones/CONTRATACIONES_SPEC.md`).
   - `contratado_at` (timestamp, lo asigna el modelo al pasar a `contratado`), `fin_contrato` (date opcional, se elige en el modal de contratar), `liberado_at` (date), `motivo_liberacion` (clave de `Postulacion::MOTIVOS_LIBERACION`) y `observacion_liberacion` (varchar 255).
   - **Restricciones de unicidad:** `(fk_persona, fk_requerimiento)` y `(fk_candidato, fk_requerimiento)`.
   - `Postulacion::postulante()` devuelve la persona si existe (interno o externo contratado) o, si no, el candidato. Las vistas leen los datos del postulante solo mediante ese método.

5. **Contratación de un externo:** dentro de la transacción de `contratar` (con el lock del requerimiento) se crea la `persona` con los datos del candidato y su `empleado` activo, con el rol elegido en el modal (`ContratarRequest`, "Colaborador" preseleccionado). Luego se asigna `fk_persona` a la postulación y se marca el candidato (`fk_persona_contratada`, `contratado_at`). Un externo contratado aparece una sola vez, en su pestaña de origen (no se duplica en Internos), y su perfil de candidato redirige al perfil de empleado.

6. **Migración de datos** (`2026_11_01_120200_move_external_candidates_out_of_persona.php`): las personas sin empleado que tenían postulaciones pasaron a `candidato_externo`. Las no contratadas se eliminaron de `persona`; las contratadas se regularizaron como empleados con rol "Colaborador"

7. **`acta_contratacion`**:
   - `id`: Clave primaria autoincremental.
   - `fk_requerimiento`: Foránea a `requerimiento(id)`.
   - `fk_user`: Foránea a `users(id)` (firmante).
   - `hash`: `varchar(64)` único, SHA-256 de los datos del acta.
   - `hash_archivo`: `varchar(64)`, SHA-256 binario del PDF emitido.
   - `ruta_documento`: `varchar(255)`, ruta relativa en el disco privado `local` (`storage/app/private/actas`).
   - Máximo un acta por requerimiento (se garantiza en el controlador con bloqueo `lockForUpdate` sobre el requerimiento).
   - `ip_origen`: `varchar(45)`, nullable.
   - `timestamps`: fecha y hora de emisión.

8. **`escaneo_linkedin`**:
   - `id`, `fk_requerimiento` (cascade), `fk_user` (nullable).
   - `estado`: `enum('en_cola', 'en_proceso', 'completado', 'fallido', 'cancelado')`.
   - `registrados`: cantidad de perfiles registrados; `mensaje`: resultado mostrado al usuario.
   - `iniciado_at`, `finalizado_at`, `timestamps`.

---

## 3. Flujo Visual y Vistas (`resources/views/postulaciones/`)

### A. Vista Principal: Directorio de Requerimientos (`index.blade.php`)
- **Filtros superiores (Pills):** "Todos", "Firmados", "Completos". La vista inicial por defecto es **Firmados** (requerimientos con el pipeline abierto); "Todos" usa `?estado=todos`.
- **Búsqueda dinámica** por nombre del requerimiento (`q`, cada palabra en el título), acumulable con el estado y sin botón (`filtrosDinamicos`). Las pills conservan la búsqueda.
- **Grid de Cards institucionales:**
  - Estilo: Fondo blanco (`bg-white`), borde sutil (`border border-stone-200`), esquinas redondeadas (`rounded-2xl`).
  - Datos mostrados:
    * Título del requerimiento.
    * Estado (`<x-badge>`).
    * Fecha límite.
    * Nombre y apellido del reclutador asignado (`fk_empleado -> persona`).
  - Acción: Clic en el card redirige a `/postulaciones/{requerimiento}`.

---

### B. Vista de Detalle y Pipeline (`show.blade.php`)
- Layout dividido con dos secciones principales:
  
#### Sección 1: Pestañas de Origen (Filtros de Candidatos)
1. **Pestaña 1 - Internos:**
   - Consulta al vuelo cruzando las habilidades técnicas del requerimiento con `persona.habilidades->tecnicas` de los empleados activos (`activo = 1`).
   - Algoritmo de cálculo de coincidencia:
     $$\text{Match} = \left( \frac{\text{Habilidades coincidentes}}{\text{Total habilidades técnicas requeridas}} \right) \times 100$$
   - Ordenamiento: Descendente estricto por porcentaje de coincidencia.
   - Tabla: ver **Tabla común de candidatos** más abajo (subtítulo: rol del empleado).
   - Acciones: Botón "Ver perfil" (redirige al perfil del empleado con contexto `from=postulaciones` y `requerimiento`) y Botón "Avanzar" (crea la postulación en estado `evaluado` con `fk_origen = Interno`).

2. **Pestaña 2 - Currículums Vitae (CV) (función Premium):**
   - En el plan gratuito "Subir CV" se reemplaza por el bloqueo Premium y la ruta `postulaciones.cv.store` está protegida por el middleware `agentes`; los CV ya cargados siguen descargables. Ver `docs/planes/PLANES_SPEC.md`.
   - Botón superior "Subir CV" con modal interactivo Alpine.js que solo solicita el archivo PDF (`accept="application/pdf"`, máximo 10 MB) y muestra el estado de carga "Procesando..." mientras se envía.
   - La subida almacena el archivo en el disco privado `local` (`storage/app/private/curriculums`) y lo envía al webhook de n8n como archivo multipart en el campo `data`, junto con `requerimiento_id`, `titulo` y `habilidades_tecnicas`.
   - El backend procesa el resultado del LLM e inserta en `persona` y `postulacion` (`estado = 'inicial'`). No hay captura manual de datos de contacto en el modal.
   - Tabla: ver **Tabla común de candidatos** (subtítulo: "Postuló el …"; acción extra "Ver CV").
   - El documento se descarga mediante la ruta autenticada `GET /postulaciones/candidatos/{postulacion}/descargar-cv`; el archivo no es accesible desde `/storage`. Los CV heredados del disco `public` siguen descargables como respaldo.

3. **Pestaña 3 - LinkedIn (escaneo en segundo plano, función Premium):**
   - En el plan gratuito el botón de escaneo se reemplaza por el bloqueo Premium y `postulaciones.linkedin.escanear` está protegida por el middleware `agentes`; el job también verifica el plan al ejecutarse.
   - "Iniciar escaneo" crea un registro en `escaneo_linkedin` (`en_cola`) y encola `App\Jobs\Postulacion\EscanearLinkedinJob`; la petición vuelve de inmediato a `?tab=linkedin`.
   - Solo puede haber un escaneo activo por requerimiento (bloqueo `lockForUpdate`); los clics repetidos muestran un aviso. Un escaneo sin actividad por más de `EscaneoLinkedin::MINUTOS_EXPIRACION` (10) minutos se considera abandonado y se cierra como `fallido` al iniciar uno nuevo.
   - Mientras está activo: indicador giratorio en la pestaña, panel de progreso con el tiempo transcurrido, botón "Escaneando…" deshabilitado y etiqueta "Escaneando LinkedIn" en la card del directorio. El usuario puede seguir trabajando o navegar: el job continúa en el servidor.
   - La vista consulta `GET /postulaciones/{requerimiento}/linkedin/escaneo` cada 4 s. Al terminar, reemplaza la tabla de LinkedIn, actualiza el contador y muestra el resultado con `x-notification` (evento JS `notificar`).
   - El job no se reintenta automáticamente (`tries = 1`) para no duplicar el consumo de Tavily y del LLM.
   - **Detener escaneo:** el panel de progreso incluye el botón "Detener escaneo" (`POST /postulaciones/{requerimiento}/linkedin/escaneo/cancelar`). Un escaneo en cola no llega a ejecutarse; uno en proceso descarta los perfiles devueltos por n8n (la ejecución en n8n termina por su cuenta). La cancelación es definitiva: el job nunca la sobrescribe.
   - Un job que el worker toma después de la expiración no llama a n8n y se cierra como `fallido`.
   - **Requiere un worker de colas:** `composer dev` (incluye `queue:listen`) o `php artisan queue:work` junto al servidor. Sin worker el escaneo queda `en_cola` y la vista lo indica después de 20 s.
   - Botón superior "Escanear candidatos en LinkedIn". Dispara petición a n8n pasando habilidades técnicas del requerimiento.
   - n8n consulta la API externa, sintetiza hasta 5 perfiles en un solo llamado a LLM y retorna los datos a Laravel.
   - El backend registra en `persona` y `postulacion` (`fk_origen = LinkedIn`, `enlace_perfil`).
   - Tabla: ver **Tabla común de candidatos** (subtítulo: "Postuló el …"; acción extra "Abrir LinkedIn"), **sin la columna Coincidencia**, porque los perfiles de LinkedIn rara vez listan habilidades. Orden: contratados primero y luego los más recientes. El perfil del candidato sigue marcando las habilidades en verde/rojo.

#### Tabla común de candidatos (`partials/tabla-candidatos.blade.php`)
- Las pestañas Internos, CV y LinkedIn usan la misma tabla (`<x-table flush>`, sin borde redondeado propio).
- **Columnas:**
  - **Candidato:** avatar y nombre enlazado al perfil con `from=postulaciones&requerimiento`.
  - **Contacto:** celular y correo.
  - **Coincidencia:** badge con el % y "N de M habilidades". No se lista en qué tecnologías coincide.
  - **Acciones:**
    - "Ver perfil", y en CV / LinkedIn "Ver CV" / "Abrir LinkedIn".
    - **Inicial:** "Avanzar". **Evaluado:** "Degradar".
    - **Contratado / Liberado:** sin botón de estado.
- No se muestran badges de estado junto a los botones.
- **Orden:**
  - **Internos:** siempre por % de coincidencia descendente y luego nombre.
  - **CV:** contratados primero, luego % descendente y nombre (`PostulacionController::ordenarCandidatos`).
- **Contratados en este requerimiento:** fila con fondo verde suave y borde izquierdo verde (`data-contratado`), con la leyenda "Contratado para este requerimiento".
- **Internos contratados en otro requerimiento:** siguen apareciendo, con la fila en gris (`data-contratado-otro`, `title="Contratado en «…»"`), el subtítulo "Rol · Contratado" y la leyenda "Contratado en otro requerimiento". Al liberarlos dejan de verse en gris.
- **Liberados de este requerimiento:** fila atenuada (`data-liberado`) con el subtítulo "Liberado · motivo · fecha" y sin acciones; no se pueden volver a avanzar en el mismo requerimiento.
- La coincidencia se calcula con `App\Services\Postulacion\CoincidenciaHabilidades`, compartida con el perfil, que pinta en verde las habilidades que coinciden y en rojo las que no.

#### Sección 2: Panel Consolidado de Evaluados y Contratación
- Muestra en tiempo real todos los postulantes del requerimiento con estado `evaluado` o `contratado`.
- El modal "Contratar" incluye la **fecha de fin de contrato** opcional (`fin_contrato`, no anterior a hoy).
- Cada contratado tiene el botón **"Liberar"** (`contrataciones/partials/modal-liberar.blade.php`), el mismo del módulo Contrataciones.
- Se actualiza al recargar la página después de cada acción (Avanzar, Degradar, Contratar); no tiene botón de refresco manual.
- Columnas: Nombre completo, Origen (`<x-badge>`: Interno / CV / LinkedIn), Estado actual, Acciones.
- **Acción "Degradar":** Cambia de `evaluado` a `inicial`.
- **Acción "Contratar":**
  - Valida antes de persistir:
    ```php
    $contratados = Postulacion::where('fk_requerimiento',$req->id)->where('estado', 'contratado')->count();
    abort_if($contratados >=$requerimiento->vacantes, 422, 'Límite de vacantes alcanzado.');
    ```
  - Al completar las vacantes, el requerimiento actualiza su estado a `completo` y deshabilita futuras contrataciones.

---

### C. Acta de Cierre y Firma Digital
- Botón "Generar Acta de Contratación" (activo únicamente cuando el requerimiento está `completo`).
- Solo el rol `admin` (`puedeFirmar()`) puede emitir el acta; para el resto el botón aparece deshabilitado y la ruta responde 403.
- Modal de confirmación que solicita contraseña del administrador (`current_password`). Usa `x-confirm-modal` con la prop `descarga`: el formulario se envía en segundo plano. Si la contraseña es incorrecta, el error se muestra dentro del modal sin recargar. Si es válida, se descarga el PDF, el modal se cierra, aparece una notificación de éxito y el botón pasa a "Descargar acta".
- **Acta única:** si el requerimiento ya tiene acta, el botón pasa a "Descargar acta" y la ruta entrega la existente sin crear otro registro ni otro hash. Si el PDF almacenado falta, se regenera para la misma acta.
- Generación de PDF institucional con:
  * Encabezado corporativo, datos del requerimiento y reclutador.
  * Lista detallada de los postulantes contratados.
- Al emitirse, el acta guarda una copia de los contratados en `acta_contratacion.contratados` (json: postulacion_id, nombre, correo, celular, origen). La verificación pública lee esa copia, así que liberar a alguien después no altera un acta emitida.
  * Hash criptográfico SHA-256 de integridad y código QR de validación.
- El PDF se almacena en `storage/app/private/actas/acta_{requerimiento}_{acta}.pdf`, se registra el hash binario en `acta_contratacion.hash_archivo` y se descarga como `acta_requerimiento_{id}.pdf`.
- El código QR apunta a la verificación pública `GET /verificar-acta/{hash}`.

---

## 4. Organización de Archivos Implementada

- **Controlador:** `app/Http/Controllers/Postulacion/PostulacionController.php`
- **Form Requests:**
  - `app/Http/Requests/Postulacion/SubirCvRequest.php`
  - `app/Http/Requests/Postulacion/GenerarActaRequest.php`
- **Modelos:** `Postulacion`, `OrigenCandidato`, `ActaContratacion`, relaciones en `Persona` y `Requerimiento`.
- **Vistas:**
  - `resources/views/postulaciones/index.blade.php`
  - `resources/views/postulaciones/show.blade.php`
  - `resources/views/postulaciones/partials/internos.blade.php`
  - `resources/views/postulaciones/partials/cv.blade.php`
  - `resources/views/postulaciones/partials/linkedin.blade.php`
  - `resources/views/postulaciones/partials/evaluados-contenido.blade.php`
  - `resources/views/postulaciones/pdf/acta.blade.php`
  - `resources/views/postulaciones/verificar-acta.blade.php`
- **Rutas:** `routes/postulaciones.php`, cargadas dentro del grupo `auth` de `routes/web.php`.
- **Pruebas:** `tests/Feature/Postulacion/PostulacionTest.php`
- **Migraciones:**
  - `2026_10_27_130000_align_postulacion_module_tables.php`
  - `2026_10_27_130100_seed_origen_candidato_values.php`
  - `2026_10_27_130200_create_acta_contratacion_table.php`

## 5. Matriz de Rutas

| Método | Ruta | Nombre | Propósito |
| --- | --- | --- | --- |
| GET | `/postulaciones` | `postulaciones.index` | Directorio de requerimientos con filtros Todos, Firmados y Completos. |
| GET | `/postulaciones/{requerimiento}` | `postulaciones.show` | Pipeline del requerimiento con pestañas Internos, CV y LinkedIn. |
| GET | `/postulaciones/candidatos-externos/{candidato}` | `postulaciones.candidato.show` | Perfil del candidato externo (verde/rojo con contexto); si ya fue contratado, redirige al perfil de empleado. |
| POST | `/postulaciones/{requerimiento}/internos/{empleado}/avanzar` | `postulaciones.internos.avanzar` | Registra un colaborador activo como postulación interna evaluada. |
| POST | `/postulaciones/{requerimiento}/cv` | `postulaciones.cv.store` | Almacena el CV y crea persona/postulación en una transacción. |
| GET | `/postulaciones/candidatos/{postulacion}/descargar-cv` | `postulaciones.cv.download` | Descarga autenticada del CV almacenado en el disco privado `local`. |
| POST | `/postulaciones/{requerimiento}/linkedin/escanear` | `postulaciones.linkedin.escanear` | Solicita a n8n hasta 5 perfiles y los registra. |
| GET | `/postulaciones/{requerimiento}/linkedin/escaneo` | `postulaciones.linkedin.estado` | Estado JSON del último escaneo; al finalizar incluye la tabla HTML de LinkedIn. |
| POST | `/postulaciones/{requerimiento}/linkedin/escaneo/cancelar` | `postulaciones.linkedin.cancelar` | Detiene el escaneo en curso (JSON 200, o 409 si no hay ninguno). |
| POST/PATCH | `/postulaciones/candidatos/{postulacion}/estado` | `postulaciones.cambiarEstado` | Alterna entre `inicial` y `evaluado`. |
| POST | `/postulaciones/candidatos/{postulacion}/contratar` | `postulaciones.contratar` | Contrata respetando las vacantes y cierra el requerimiento. Los externos exigen `fk_rol` y se convierten en empleados. |
| POST | `/postulaciones/{requerimiento}/acta` | `postulaciones.acta` | Solo admin. Valida la contraseña; emite el acta única (PDF + SHA-256) o descarga la existente. |
| GET | `/verificar-acta/{hash}` | `postulaciones.verificarActa` | Verificación pública del acta sin autenticación. |

## 6. Integración con n8n

- `N8N_POSTULACIONES_CV_WEBHOOK_URL`: recibe el CV como archivo multipart en el campo `data` y devuelve los datos del candidato.
- `N8N_POSTULACIONES_LINKEDIN_WEBHOOK_URL`: recibe el título y las habilidades técnicas del requerimiento y devuelve una lista de hasta 5 candidatos (workflow con AI Agent + Tavily; ruta `postulaciones-linkedin`).
- `N8N_POSTULACIONES_LINKEDIN_TIMEOUT`: segundos de espera de la respuesta del agente (por defecto 90).
- Variables declaradas en `.env.example`. Para pruebas manuales con el editor de n8n se puede usar `http://localhost:5678/webhook-test/{ruta}`; en producción, `http://localhost:5678/webhook/{ruta}`.
- Estructura esperada para CV (JSON plano o envuelto en `candidato`, `persona`, `data`, `output`, `response` o `resultado`):
  ```json
  {
    "nombres": "María",
    "apellidos": "López",
    "celular": "987654321",
    "correo": "maria@example.com",
    "habilidades_tecnicas": ["PHP", "Laravel"],
    "habilidades_blandas": ["Comunicación"]
  }
  ```
- La extracción de CV depende del webhook de n8n. Si no está configurado o no devuelve datos, el candidato se registra con los valores por defecto (`desconocido`); el escaneo de LinkedIn informa que falta configuración.
- Los datos devueltos se normalizan antes de persistir; los nombres ausentes se registran como `desconocido`.
- Normalización tolerante a variantes del LLM:
  - Nombre: `nombres`/`nombre`/`name`/`nombre_completo`/`full_name`; apellidos: `apellidos`/`apellido`/`last_name`. Si llega solo el nombre completo, se divide con la convención peruana: las dos últimas palabras son apellidos (solo la última si el nombre tiene dos palabras).
  - Enlace: `enlace_perfil`, `linkedin_url`, `linkedin`, `perfil`, `profile_url` o `url`.
  - Los textos `"null"`, `"none"`, `"N/A"`, `"-"`, `"sin dato"`, etc. se tratan como vacíos (null).
  - Los campos no reconocidos (por ejemplo `cargo`) se ignoran.
- Las pruebas usan `Http::fake()` y `Http::preventStrayRequests()`, por lo que no requieren n8n en ejecución.

## 7. Reglas de Negocio y Pruebas

- Las acciones del pipeline (avanzar interno, subir CV, escanear LinkedIn, cambiar estado y contratar) solo se permiten si el requerimiento está `firmado`. En `pendiente` o `completo` no se modifica nada y se redirige a la página anterior con un aviso `warning` (`x-notification`): "El requerimiento aún no está firmado..." o "El requerimiento ya cubrió todas sus vacantes...". Las peticiones JSON reciben 422 con `message`. Las validaciones de contratación (ya contratado, no evaluado, límite de vacantes) también se comunican como aviso. Además, la vista `show` muestra un aviso fijo (con enlace al requerimiento cuando está `pendiente`) y deshabilita de antemano Subir CV, Escanear LinkedIn, Avanzar, Degradar y Contratar; el controlador expone `pipelineAbierto` y `avisoPipeline` en `datosPanel()`. Así no se puede llegar a `completo` sin firma previa.
- La contratación vuelve a leer la postulación con `lockForUpdate` dentro de la transacción.
- Los logs de la integración con n8n no registran el cuerpo de la respuesta ni rutas absolutas, para no persistir datos personales.
- La coincidencia de internos se calcula con `(coincidencias / total habilidades técnicas) * 100`, sin distinguir mayúsculas y ordenando de forma descendente.
- Solo se consideran empleados con `activo = 1`.
- Un candidato contratado no puede degradarse ni volver a contratarse. Uno liberado queda como historial: no cambia de etapa ni se vuelve a contratar en el mismo requerimiento.
- Solo las postulaciones `contratado` ocupan vacantes: liberar en un requerimiento `firmado` libera la vacante automáticamente.
- Estado del requerimiento `finalizado`: ya no se necesita personal y el pipeline queda cerrado. Se llega con el botón "Finalizar" (admin) o al liberar al último contratado porque el puesto terminó. Detalle en `docs/contrataciones/CONTRATACIONES_SPEC.md` §7.
- Al contratar la última vacante, el requerimiento pasa a `completo`.
- El acta requiere `password => required|current_password`; una contraseña incorrecta devuelve `Contraseña incorrecta` y no crea registros ni archivos.
- La suite `PostulacionTest` cubre cálculo de coincidencia, transiciones de estado, límite de vacantes, carga de CV con webhook n8n simulado (`Http::fake`), descarga autenticada del CV, filtros y firma del acta.
- CV y actas se guardan en el disco privado `local` y no requieren `storage:link`. La descarga se hace por rutas autenticadas con `Storage::download`, sin exponer `Storage::url`.
  