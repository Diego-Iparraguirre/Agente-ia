# Contexto del Proyecto

Sistema de gestión de requerimientos de personal con firmas electrónicas (SHA-256), pagos por Yape y módulos de IA.

## Stack Técnico
- **Framework:** Laravel 13 (PHP 8.3+)
- **Base de Datos:** MySQL (`aplicacion`, 127.0.0.1:3306)
- **Frontend:** Blade, Tailwind CSS, Alpine.js (Laravel Breeze)
- **Documentos y QR:** dompdf (`barryvdh/laravel-dompdf`) y `simplesoftwareio/simple-qrcode` con salida SVG en base64.

## Protocolo Obligatorio de Lectura Previa

Antes de escribir o modificar código de cualquier módulo, es obligatorio revisar y respetar:

1. `docs/UI_GUIDELINES.md`: pautas de diseño, paleta de colores, componentes Blade (`x-button`, `x-confirm-modal`, `x-notification`) y reglas de interacción.
2. `docs/[modulo]/[MODULO]_SPEC.md`: especificaciones funcionales, reglas de negocio, esquema de base de datos y flujos específicos del módulo. Para Requerimientos: `docs/requerimiento/REQUERIMIENTOS_SPEC.md`.

Si la especificación de un módulo no existe o está desactualizada, debe crearse o actualizarse antes de implementar. No se permite introducir estilos, componentes o flujos que contradigan estas guías.

## Estructura Modular por Carpetas

Cada módulo debe mantener sus artefactos en carpetas dedicadas para conservar el desacoplamiento y permitir la escalabilidad del sistema:

- **Documentación:** `docs/[modulo]/`
- **Form Requests:** `app/Http/Requests/[Modulo]/`
- **Controladores:** `app/Http/Controllers/[Modulo]/` o un controlador con el nombre explícito del módulo.
- **Modelos:** `app/Models/`
- **Vistas:** `resources/views/[modulo]/`
- **Componentes Blade específicos o parciales:** `resources/views/[modulo]/partials/`
- **Tests:** `tests/Feature/[Modulo]/` y `tests/Unit/[Modulo]/`
- **Rutas:** `routes/[modulo].php`, importadas desde `routes/web.php`

Todo módulo nuevo debe seguir exactamente este estándar. No se deben crear carpetas o archivos ad hoc fuera de esta convención.

El módulo de Requerimientos ya usa este esquema de forma parcial: requests en `app/Http/Requests/Requerimiento/`, controlador `RequerimientoController`, vistas en `resources/views/requerimientos/` con `partials/` y rutas en `routes/requerimientos.php`. Como deuda técnica, su test principal está en `tests/Feature/RequerimientoModuleTest.php` y debe migrarse a `tests/Feature/Requerimiento/`; los nuevos tests del módulo deben crearse ya en la carpeta correspondiente.

El módulo de Configuración sigue el estándar completo: `app/Http/Controllers/Configuracion/ConfiguracionController.php`, `app/Http/Requests/Configuracion/` (reglas compartidas en `ReglasEmpresa`), vistas en `resources/views/configuracion/`, rutas en `routes/configuracion.php` y pruebas en `tests/Feature/Configuracion/`.

El módulo de Planes sigue el estándar completo: `app/Http/Controllers/Plan/PlanController.php`, `app/Http/Requests/Plan/`, `app/Services/Plan/PlanOrganizacion.php`, vistas en `resources/views/planes/` con `partials/`, rutas en `routes/planes.php` y pruebas en `tests/Feature/Plan/` y `tests/Unit/Plan/`.

El módulo de Empleados sigue el estándar completo: requests en `app/Http/Requests/Empleado/`, controlador en `app/Http/Controllers/Empleado/EmpleadoController.php`, vistas en `resources/views/empleados/` con `partials/`, rutas en `routes/empleados.php` y pruebas en `tests/Feature/Empleado/` y `tests/Unit/Empleado/`.

## Estado Actual del Sistema

### Módulos y capacidades implementadas

- **Dashboard** (`DashboardController`, servicio `MetricasDashboard`): primeros pasos, indicadores clave, avisos accionables, requerimientos próximos a vencer, embudo, efectividad por origen y tiempo de contratación con filtro de periodo, y actividad reciente para el admin. Especificación: `docs/dashboard/DASHBOARD_SPEC.md`.
- **Página de inicio pública** (`/`, `InicioController`): marca "Dinamite Team" (`APP_NAME`); funciones principales; verificación pública de documentos por código (`GET /verificar-documento?codigo=`, que redirige a la verificación del requerimiento o del acta); planes con precios reales; botones Iniciar sesión / Registrarse (o "Ir al panel" con la sesión iniciada). La aplicación está en español (`APP_LOCALE=es`, `lang/es/`).

- **Autenticación y control de acceso base:** Laravel Breeze con login, registro, recuperación de contraseña, verificación de correo y perfil de usuario. La tabla `users` incluye el campo `rol` (`admin` o `reclutador`, con default `reclutador`) y el modelo `User` expone los helpers `esAdmin()`, `esReclutador()`, `puedeFirmar()` (solo `admin`) y `puedeGestionarPostulaciones()` (`admin` y `reclutador`).
- **Requerimientos de Personal:** CRUD completo, estados `pendiente` y `firmado` en el flujo operativo (el esquema conserva `completo`), aprobación con confirmación de contraseña actual (`required|current_password`), firma digital SHA-256 y bloqueo de edición, eliminación y re-firma después de firmar.
- **Empleados:** CRUD transaccional entre `persona` y `empleado`, listado con filtros acumulables de estado y rol, formulario wizard de dos pasos con Alpine.js, perfil institucional de competencias y baja lógica mediante `PATCH /empleados/{empleado}/deshabilitar`.
- **Integración con n8n:** webhook con Chat Trigger para asistencia interactiva en el perfil del puesto y autocompletado del título (máximo 60 caracteres) y de habilidades técnicas y blandas. La URL se configura en `N8N_REQUERIMIENTOS_WEBHOOK_URL` (`config/services.php`). El autocompletado depende de que el workflow devuelva la estructura JSON esperada; el título manual se conserva y la sugerencia requiere confirmación explícita.
- **Generación documental:** plantilla PDF institucional A4 con dompdf, metadatos, tablas de datos y competencias, sello de certificación y código QR en SVG base64.
- **Doble integridad criptográfica:** `firma_requerimiento.hash` contiene el SHA-256 de los datos de negocio, mientras que `firma_requerimiento.hash_archivo` contiene el SHA-256 binario del PDF almacenado.
- **Descarga protegida:** `GET /requerimientos/{requerimiento}/descargar-pdf` entrega el PDF oficial solo si el requerimiento está firmado y el archivo existe.
- **Verificación pública:** `GET /verificar/{hash}` permite auditoría externa sin autenticación, mostrando los datos inmutables o una alerta si el hash no existe.
- **Suite de pruebas automatizadas:** pruebas unitarias base y de integración/feature para autenticación, perfil y flujo completo de requerimientos, incluyendo firma, PDF, descarga y verificación pública. También cubre los roles de usuario (`tests/Unit/Auth/UserRoleTest.php`), el valor por defecto de `empleado.activo` (`tests/Unit/Empleado/EmpleadoTest.php`), el CRUD de empleados con filtros, JSON de habilidades y baja lógica (`tests/Feature/Empleado/EmpleadoTest.php`), la confirmación de contraseña para la firma de requerimientos (`tests/Feature/Requerimiento/FirmaPasswordTest.php`) y el pipeline de postulaciones, coincidencia de internos, límite de vacantes y acta firmada (`tests/Feature/Postulacion/PostulacionTest.php`).
- **Planes y pagos:** planes Gratuito (sin agentes), Premium Mensual (S/ 49.90, 30 días) y Premium Anual (S/ 538.90, 365 días), con agentes de IA. Al vencer, la organización vuelve automáticamente a Gratuito; la renovación suma los días al vencimiento actual. La suscripción es global a la organización y solo el admin la contrata mediante un pago simulado (Yape, Plin o tarjeta de prueba; sin pasarela real). En el plan gratuito quedan bloqueados el asistente de perfil, la subida de CV y el escaneo de LinkedIn. Especificación: `docs/planes/PLANES_SPEC.md`.
- **Contrataciones** (`ContratacionController`, servicio `LiberacionContratos`, `/contrataciones`): personas contratadas activas (con fin de contrato y avisos) y liberadas. "Liberar" termina una contratación (motivo, fecha, observación; opciones de reabrir la vacante y deshabilitar al empleado) y la conserva como historial con estado `liberado`. Admin y reclutador (`puedeGestionarPostulaciones()`). Especificación: `docs/contrataciones/CONTRATACIONES_SPEC.md`.
- **Postulaciones y reclutamiento:** directorio de requerimientos con filtros por estado, pipeline por origen (Internos, CV y LinkedIn), cálculo de coincidencia de habilidades internas, panel consolidado de evaluados, contratación con control de vacantes, cierre del requerimiento y acta PDF institucional con hash SHA-256, QR público y reautenticación por contraseña. Los webhooks de n8n se configuran en `N8N_POSTULACIONES_CV_WEBHOOK_URL` y `N8N_POSTULACIONES_LINKEDIN_WEBHOOK_URL`.

## Modelos y Tablas

### Personas y acceso
- `User` (`users`): id, name, email (unique), email_verified_at, password, rol varchar(30) default 'reclutador' (`User::ROLES`), activo boolean default true (los deshabilitados no pueden iniciar sesión; middleware `CerrarSesionDeshabilitada`), remember_token, timestamps. Se gestionan en Configuración › Usuarios y permisos (solo admin, `puedeGestionarUsuarios()`); el listado nunca expone `password` ni `remember_token`. Helpers: `esAdmin()`, `esReclutador()`, `puedeFirmar()` (solo admin), `puedeGestionarPostulaciones()` (admin y reclutador). `DatabaseSeeder` crea `admin@example.com` (rol `admin`) y `test@example.com` (rol `reclutador`).
- `Persona` (`persona`): id, nombres varchar(150), apellidos varchar(150), celular varchar(20) (siempre normalizado a 9 dígitos con `App\Support\Telefono::normalizar()`), correo varchar(100) nullable, habilidades json nullable. Contiene **solo personal interno**: los candidatos externos viven en `candidato_externo` hasta ser contratados. Usa el trait `App\Models\Concerns\DatosDePostulante` (`nombre_completo`, `habilidadesTecnicas()`, `habilidadesBlandas()`).
- `CandidatoExterno` (`candidato_externo`): id, nombres, apellidos, celular, correo, habilidades json, enlace_linkedin, cv_ruta (todos nullable), fk_persona_contratada nullable, contratado_at, timestamps. Usa el mismo trait. Al contratarse se crea su `persona` + `empleado` (rol elegido) y se vincula con `fk_persona_contratada`.
- `Rol` (`rol`): id, nombre_rol varchar(50).
- `Departamento` (`departamento`): id, nombre_departamento varchar(50).
- `Modalidad` (`modalidad`): id, nombre_modalidad varchar(50).
- `Empleado` (`empleado`): id, fk_persona, fk_rol, fec_incorporacion date, activo boolean default true, timestamps. El modelo asigna `fec_incorporacion` con la fecha actual al crear si no se envía y define `$attributes = ['activo' => true]` para que las nuevas instancias nazcan activas. `belongsTo` Persona, Rol; `hasMany` Requerimiento.

### Requerimientos
- `Requerimiento` (`requerimiento`): id, titulo varchar(255), fecha_limite date nullable, ruta_documento varchar(255) nullable, fk_empleado, detalles json nullable, estado enum(pendiente, firmado, completo, finalizado) default 'pendiente' (`finalizado`: ya no se necesita personal, pipeline cerrado; `finalizado_at` timestamp nullable), completado_at, cantidad_vacantes int, fk_departamento, fk_modalidad. `belongsTo` Empleado, Departamento, Modalidad; `hasMany` Postulacion, FirmaRequerimiento.
- `OrigenCandidato` (`origen_candidato`): id, nombre_origen varchar(50).
- `Postulacion` (`postulacion`): id, fk_persona nullable (internos y externos contratados), fk_candidato nullable (externos), fk_requerimiento, fk_origen, enlace_perfil varchar(255) nullable, doc_solicitud varchar(255) nullable, fec_postulacion date, estado enum(inicial, evaluado, contratado, liberado) default 'inicial', contratado_at timestamp nullable (lo asigna el modelo al contratar), fin_contrato date nullable, liberado_at date nullable, motivo_liberacion varchar(40) nullable (`Postulacion::MOTIVOS_LIBERACION`), observacion_liberacion varchar(255) nullable, timestamps. Solo `contratado` ocupa vacante. Índices únicos (`fk_persona`, `fk_requerimiento`) y (`fk_candidato`, `fk_requerimiento`). `belongsTo` Persona, CandidatoExterno, Requerimiento, OrigenCandidato. Leer los datos del postulante con `postulante()`; nunca crear filas de `persona` para candidatos externos.
- `ActaContratacion` (`acta_contratacion`): id, fk_requerimiento, fk_user, hash varchar(64) unique, hash_archivo varchar(64) nullable, ruta_documento varchar(255) nullable, ip_origen varchar(45) nullable, contratados json nullable (copia de los contratados al emitir; la verificación pública la usa para que el acta no cambie), timestamps. `belongsTo` Requerimiento, User.

### Firmas
- `FirmaRequerimiento` (`firma_requerimiento`): id, fk_requerimiento, fk_user, hash varchar(64) nullable, hash_archivo varchar(64) nullable, ip_origen varchar(45) nullable, timestamps. `belongsTo` Requerimiento, User. El accessor `codigo_hash` expone `hash` para el QR y la verificación pública.

### Planes y pagos
- `Ajuste` (`ajuste`): clave/valor de los ajustes del sistema editados en Configuración (URLs de n8n, timeout, duración de sesión, retención). `App\Services\Configuracion\Ajustes` los aplica sobre `config` al iniciar; vacío = valor del `.env`.
- `Auditoria` (`auditoria`): registro de solo agregar (fk_user, accion `categoria.evento`, descripcion, entidad, entidad_id, ip, user_agent, created_at). Registrar con el helper `auditar()` en toda acción relevante nueva.
- `Empresa` (`empresa`): perfil único de la organización y receptor de los comprobantes: tipo_documento enum(RUC, DNI), numero_documento, razon_social, direccion, correo, timestamps. `Empresa::actual()`, `guardarPerfil()`. Se edita en Configuración (`docs/configuracion/CONFIGURACION_SPEC.md`).
- `Comprobante` (`comprobante`): factura (F001, receptor con RUC) o boleta (B001, receptor con DNI) de cada pago; fk_pago único, serie + correlativo únicos, copia de emisor y receptor, descripcion, op_gravada, igv, total (los precios incluyen IGV 18 %), hash, ruta_documento, hash_archivo, emitido_at. Lo emite `App\Services\Plan\EmisionComprobantes`; los datos del emisor están en `config/facturacion.php`.
- `Plan` (`plan`): id, nombre_plan varchar(50), precio decimal(10,2), permite_agentes boolean nullable. `hasMany` Suscripcion.
- `Suscripcion` (`suscripcion`): id, fk_user, fk_plan, estado boolean nullable, timestamps. `belongsTo` User, Plan; `hasMany` Pago.
- `Pago` (`pago`): id, fk_suscripcion, monto decimal(10,2), metodo varchar(50) default 'yape', telefono_yape varchar(20) nullable, transaccion_id varchar(100) unique nullable, estado boolean nullable, timestamps. `belongsTo` Suscripcion.

## Reglas de Desarrollo
- Cumplir siempre el protocolo de lectura previa antes de modificar un módulo.
- Mantener la estructura modular definida en este documento; los módulos nuevos deben crearse completos en sus carpetas.
- Usar migraciones nativas respetando tipos de datos y llaves foráneas.
- Poblar en orden: maestras -> users/persona -> empleado -> requerimiento -> transaccionales.
- Declarar relaciones Eloquent explícitas (`hasOne`, `hasMany`, `belongsTo`).
- Usar los componentes institucionales (`x-button`, `x-badge`, `x-card`, `x-table`, `x-confirm-modal`, `x-notification`) y respetar la paleta de `docs/UI_GUIDELINES.md`.
- No usar `alert()` ni `confirm()` nativos del navegador en vistas administrativas.
- Respetar la inmutabilidad del requerimiento después de la firma: no permitir edición, eliminación ni nueva firma.
- La aprobación y firma debe abrir el modal de confirmación con contraseña, validar `required|current_password` y mostrar `Contraseña incorrecta` sin modificar el requerimiento cuando la validación falle.
- Usar los helpers `esAdmin()`, `esReclutador()`, `puedeFirmar()` y `puedeGestionarPostulaciones()` del modelo `User` para autorización por rol; no comparar strings de rol directamente en controladores o vistas.
- Solo el rol `admin` firma requerimientos, emite actas de contratación y elimina requerimientos pendientes; la interfaz oculta esas acciones al resto de roles y el backend responde 403.
- Los documentos con datos personales o firmados (CV, PDF de requerimientos y actas) se guardan en el disco privado `local` (`storage/app/private`) y solo se entregan mediante rutas autenticadas. Los archivos heredados en el disco `public` siguen siendo descargables como respaldo.
- Las acciones del pipeline de postulaciones (avanzar, subir CV, escanear LinkedIn, cambiar estado, contratar) solo se permiten sobre requerimientos en estado `firmado`; en otro estado redirigen a la página anterior con un aviso `warning` mostrado por `x-notification` (las peticiones JSON reciben 422 con `message`). No usar `abort()` para reglas de negocio que el usuario puede provocar desde la interfaz.
- Cada requerimiento tiene como máximo un acta de contratación; las emisiones posteriores descargan la existente.
- Las integraciones lentas con n8n (escaneo de LinkedIn) se ejecutan como jobs en cola (`app/Jobs/[Modulo]/`) con su estado persistido en base de datos y visible en la interfaz; nunca bloquear la petición HTTP esperando al agente. En desarrollo, levantar el proyecto con `composer dev` para que el worker de colas esté activo.
- La normalización de respuestas de n8n vive en `App\Services\Postulacion\NormalizadorCandidatos`; reutilizarla en lugar de duplicar parsers.
- Las notificaciones generadas desde JavaScript usan el evento `notificar` de `x-notification` (`window.dispatchEvent(new CustomEvent('notificar', { detail: { tipo, mensaje } }))`).
- Mantener `empleado.activo` con default `true` tanto en la base de datos como en el modelo.
- La baja de empleados es lógica: usar `PATCH /empleados/{empleado}/deshabilitar` y nunca eliminar registros de `persona` o `empleado`.
- La creación y edición de empleados debe sincronizar `persona` y `empleado` dentro de `DB::transaction`; `fec_incorporacion` se asigna automáticamente al crear.
- Toda funcionalidad nueva debe incluir o actualizar sus pruebas en `tests/Feature/[Modulo]/` y `tests/Unit/[Modulo]/` según corresponda.
- Mantener actualizada la documentación `docs/[modulo]/[MODULO]_SPEC.md` cuando cambien reglas de negocio, esquema de datos o flujos.
- Código limpio y sin dependencias no solicitadas.

## Reglas de Planes y Agentes de IA
- Toda funcionalidad que use un agente de IA (n8n, LLM, Tavily) debe protegerse con el middleware `agentes` en su ruta y mostrar `planes.partials.bloqueo-premium` en la interfaz cuando `auth()->user()->tieneAgentes()` sea falso.
- Consultar el plan solo mediante `User::tieneAgentes()`, `User::puedeGestionarPlan()` o `App\Services\Plan\PlanOrganizacion`; no comparar nombres de plan directamente.
- Los jobs de agentes deben volver a comprobar el plan al ejecutarse.
- El navegador nunca llama a n8n directamente: usar un endpoint proxy de Laravel (por ejemplo, `requerimientos.asistente`).
- Los pagos son simulados: nunca guardar números de tarjeta, titulares ni CVV; solo una `referencia` enmascarada.
- En los tests que ejercitan agentes, usar el trait `Tests\Concerns\ConPlanPremium`.

## Reglas de Configuración y Auditoría
- Toda acción relevante nueva (firmas, pagos, cambios de permisos o de configuración, eliminaciones) debe registrarse con `auditar('categoria.evento', 'Descripción legible', $entidad)`.
- Los valores configurables desde la interfaz se leen siempre con `config()` (los ajustes ya están aplicados) y se guardan con `App\Services\Configuracion\Ajustes::guardar()`; no leer `env()` fuera de los archivos de `config/`.
- Las opciones nuevas de Configuración usan `<x-configuracion-layout activa="clave" titulo="…">` y se agregan al menú `configuracion/partials/menu.blade.php`, con su permiso en `visible`.
- Las tareas de administración del sistema se autorizan con `User::puedeAdministrarSistema()`.

## Validación Antes de Cerrar un Cambio
- Ejecutar `php artisan test`.
- Ejecutar `php artisan view:cache` cuando se modifiquen vistas Blade.
- Ejecutar `npm run build` cuando se modifiquen estilos, componentes o vistas con Tailwind.
- Ejecutar `composer validate` cuando se modifiquen dependencias o `composer.json`.
