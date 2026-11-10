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
- **Página de inicio pública** (`/`, `InicioController`): marca "Dinamite Team" (`APP_NAME`); funciones principales; verificación pública de documentos por código (`GET /verificar-documento?codigo=`, que redirige a la verificación del requerimiento o del acta); planes Básico y Superior con precio mensual y anual; formulario **Contáctanos**; botón **Probar aplicación** (demo con un clic); "Ir al panel" con la sesión iniciada. No hay registro público ni enlace de login: es el sitio de venta del proveedor (`SITIO_VENTA=true`); en la instalación de cada cliente (`SITIO_VENTA=false`) `/` redirige al login y las rutas de venta dan 404 (middleware `sitio-venta`). La aplicación está en español (`APP_LOCALE=es`, `lang/es/`).

- **Autenticación y control de acceso base:** Laravel Breeze con login (sin registro público: las cuentas las crea el admin), recuperación de contraseña, verificación de correo y perfil de usuario. La tabla `users` incluye el campo `rol` (`admin` o `reclutador`, con default `reclutador`) y el modelo `User` expone los helpers `esAdmin()`, `esReclutador()`, `puedeFirmar()` (solo `admin`) y `puedeGestionarPostulaciones()` (`admin` y `reclutador`).
- **Requerimientos de Personal:** CRUD completo, estados `pendiente` y `firmado` en el flujo operativo (el esquema conserva `completo`), aprobación con confirmación de contraseña actual (`required|current_password`), firma digital SHA-256 y bloqueo de edición, eliminación y re-firma después de firmar.
- **Empleados:** CRUD transaccional entre `persona` y `empleado`, listado con filtros acumulables de estado y rol, formulario wizard de dos pasos con Alpine.js, perfil institucional de competencias y baja lógica mediante `PATCH /empleados/{empleado}/deshabilitar`.
- **Integración con n8n:** webhook con Chat Trigger para asistencia interactiva en el perfil del puesto y autocompletado del título (máximo 60 caracteres) y de habilidades técnicas y blandas. La URL se configura en `N8N_REQUERIMIENTOS_WEBHOOK_URL` (`config/services.php`). El autocompletado depende de que el workflow devuelva la estructura JSON esperada; el título manual se conserva y la sugerencia requiere confirmación explícita.
- **Generación documental:** plantilla PDF institucional A4 con dompdf, metadatos, tablas de datos y competencias, sello de certificación y código QR en SVG base64.
- **Doble integridad criptográfica:** `firma_requerimiento.hash` contiene el SHA-256 de los datos de negocio, mientras que `firma_requerimiento.hash_archivo` contiene el SHA-256 binario del PDF almacenado.
- **Descarga protegida:** `GET /requerimientos/{requerimiento}/descargar-pdf` entrega el PDF oficial solo si el requerimiento está firmado y el archivo existe.
- **Verificación pública:** `GET /verificar/{hash}` permite auditoría externa sin autenticación, mostrando los datos inmutables o una alerta si el hash no existe.
- **Suite de pruebas automatizadas:** pruebas unitarias base y de integración/feature para autenticación, perfil y flujo completo de requerimientos, incluyendo firma, PDF, descarga y verificación pública. También cubre los roles de usuario (`tests/Unit/Auth/UserRoleTest.php`), el valor por defecto de `empleado.activo` (`tests/Unit/Empleado/EmpleadoTest.php`), el CRUD de empleados con filtros, JSON de habilidades y baja lógica (`tests/Feature/Empleado/EmpleadoTest.php`), la confirmación de contraseña para la firma de requerimientos (`tests/Feature/Requerimiento/FirmaPasswordTest.php`) y el pipeline de postulaciones, coincidencia de internos, límite de vacantes y acta firmada (`tests/Feature/Postulacion/PostulacionTest.php`).
- **Planes y pagos:** sin plan gratuito. Básico Mensual (S/ 29.90) y Básico Anual (S/ 322.90), sin agentes; Superior Mensual (S/ 49.90) y Superior Anual (S/ 538.90), con agentes de IA. Sin suscripción vigente la organización no tiene plan activo (`PlanOrganizacion::planActual()` devuelve `null`) y los agentes quedan bloqueados; la renovación o el cambio de plan suma los días al vencimiento actual. La suscripción es global a la organización y solo el admin la contrata mediante un pago simulado (Yape, Plin o tarjeta de prueba; sin pasarela real). Especificación: `docs/planes/PLANES_SPEC.md`.
- **Contáctanos** (`ContactoController`, `routes/contacto.php`): formulario público de la página principal que guarda `solicitud_contacto`, avisa por correo a `VENTAS_CORREO` y se gestiona en Configuración › Solicitudes de contacto (admin). Especificación: `docs/contacto/CONTACTO_SPEC.md`.
- **Demo** (`DemoController`, servicio `CuentaDemo`, `routes/demo.php`): "Probar aplicación" inicia sesión con la cuenta `es_demo` (rol admin sin gestión de planes, usuarios ni sistema) y permite los agentes con un cupo diario por visitante y agente con tope por IP (`uso_agente_demo`, `config/demo.php`). Cada visita dura 30 minutos (`ExpirarSesionDemo`) y no puede eliminar, deshabilitar ni liberar (`sin-demo`, `User::puedeEliminarDatos()`). Especificación: `docs/demo/DEMO_SPEC.md`.
- **Contrataciones** (`ContratacionController`, servicio `LiberacionContratos`, `/contrataciones`): personas contratadas activas (con fin de contrato y avisos) y liberadas. "Liberar" termina una contratación (motivo, fecha, observación; opciones de reabrir la vacante y deshabilitar al empleado) y la conserva como historial con estado `liberado`. Admin y reclutador (`puedeGestionarPostulaciones()`). Especificación: `docs/contrataciones/CONTRATACIONES_SPEC.md`.
- **Postulaciones y reclutamiento:** directorio de requerimientos con filtros por estado, pipeline por origen (Internos, CV y LinkedIn), cálculo de coincidencia de habilidades internas, panel consolidado de evaluados, contratación con control de vacantes, cierre del requerimiento y acta PDF institucional con hash SHA-256, QR público y reautenticación por contraseña. Los webhooks de n8n se configuran en `N8N_POSTULACIONES_CV_WEBHOOK_URL` y `N8N_POSTULACIONES_LINKEDIN_WEBHOOK_URL`.

## Modelos y Tablas

### Personas y acceso
- `User` (`users`): id, name, email (unique), email_verified_at, password, rol varchar(30) default 'reclutador' (`User::ROLES`), activo boolean default true (los deshabilitados no pueden iniciar sesión; middleware `CerrarSesionDeshabilitada`), es_demo boolean default false (cuenta demo, `esDemo()`), remember_token, timestamps. Se gestionan en Configuración › Usuarios y permisos (solo admin, `puedeGestionarUsuarios()`); el listado nunca expone `password` ni `remember_token`. Helpers: `esAdmin()`, `esReclutador()`, `puedeFirmar()` (solo admin), `puedeGestionarPostulaciones()` (admin y reclutador). `DatabaseSeeder` crea `admin@example.com` (rol `admin`) y la cuenta demo `demo@dinamite.test`.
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
- `Plan` (`plan`): id, nombre_plan varchar(50), precio decimal(10,2), permite_agentes boolean nullable, duracion_dias nullable. Constantes `BASICO_MENSUAL`, `BASICO_ANUAL`, `SUPERIOR_MENSUAL`, `SUPERIOR_ANUAL`; helpers `esSuperior()`, `nivel()`, `esAnual()`, `Plan::niveles()`. `hasMany` Suscripcion.
- `SolicitudContacto` (`solicitud_contacto`): nombres, empresa, correo, celular (9 dígitos), fk_plan nullable, mensaje, atendido, atendido_at, ip, timestamps.
- `UsoAgenteDemo` (`uso_agente_demo`): fk_user, agente (`asistente`, `cv`, `linkedin`), visitante (uuid de la sesión), ip, created_at. Cupo diario de la demo por visitante y por IP.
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
- Toda funcionalidad que use un agente de IA (n8n, LLM, Tavily) debe protegerse con el middleware `agentes:{agente}` en su ruta (el parámetro identifica el cupo de la demo; agregar el agente a `UsoAgenteDemo`, `CuentaDemo::AGENTES` y `config/demo.php`) y mostrar `planes.partials.bloqueo-premium` en la interfaz cuando `auth()->user()->tieneAgentes()` sea falso.
- Consultar el plan solo mediante `User::tieneAgentes()`, `User::puedeGestionarPlan()` o `App\Services\Plan\PlanOrganizacion`; no comparar nombres de plan directamente.
- Los jobs de agentes deben volver a comprobar el plan al ejecutarse (aceptando los lanzados por la cuenta demo).
- No existe plan gratuito: tratar `PlanOrganizacion::planActual()` como `?Plan`.
- La cuenta demo nunca debe poder gestionar planes, usuarios ni el sistema: usar los helpers de `User`, que ya la excluyen. Toda acción nueva que elimine o deshabilite datos lleva el middleware `sin-demo` y oculta su botón con `puedeEliminarDatos()`.
- El navegador nunca llama a n8n directamente: usar un endpoint proxy de Laravel (por ejemplo, `requerimientos.asistente`).
- Los pagos son simulados: nunca guardar números de tarjeta, titulares ni CVV; solo una `referencia` enmascarada.
- En los tests que ejercitan agentes, usar el trait `Tests\Concerns\ConPlanSuperior`.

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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
