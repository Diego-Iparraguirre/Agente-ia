# Especificación Funcional: Demo "Probar aplicación"

## 1. Propósito
Que las empresas interesadas prueben el sistema desde la página principal, sin registrarse, con un número limitado de usos de los agentes de IA, para animarse a contratar un plan.

> Prototipo académico: la demo usa la misma base de datos MySQL de la aplicación, así que muestra los datos que ya existen.

## 2. Ingreso con un clic
- Botón **"Probar aplicación"** en la barra superior, el hero y la sección de planes (solo invitados): `POST /demo` (`demo.ingresar`, `throttle:10,1`, `routes/demo.php`).
- `App\Http\Controllers\Demo\DemoController` obtiene la cuenta con `CuentaDemo::usuario()`, inicia sesión, regenera la sesión, audita `acceso.demo` y redirige al dashboard.
- Si `config('demo.habilitada')` es falso, o la instalación no es el sitio de venta (`app.sitio_venta`), la ruta responde 404 y la página principal oculta el botón.

## 3. Cuenta demo
- Usuario `config('demo.correo')` (`demo@dinamite.test`) con `users.es_demo = true`, rol `admin`, correo verificado y contraseña `config('demo.password')` (`demo1234`, necesaria para firmar). Se crea o se corrige en cada ingreso y en `DatabaseSeeder`.
- Puede usar todo el flujo, incluso firmar requerimientos y actas.
- **No puede:** contratar planes ni descargar comprobantes (`puedeGestionarPlan()`), gestionar usuarios (`puedeGestionarUsuarios()`), administrar el sistema (`puedeAdministrarSistema()`: catálogos, integraciones, seguridad, retención, auditoría y solicitudes de contacto), editar su perfil, cambiar su contraseña ni eliminar su cuenta.
- Banner `data-banner-demo` en `x-admin-layout`: "Estás en modo demo", la contraseña para firmar, los usos de IA restantes de hoy y el enlace "Contáctanos para contratar".

## 4. Límites anti-abuso
### Cupo de agentes de IA por visitante
- La demo usa los agentes **aunque la organización no tenga el plan Superior**, con un cupo diario **por visitante** y agente (`config/demo.php`, `limite_agentes`): asistente 15 mensajes, CV 3 subidas, LinkedIn 2 escaneos.
- Cada ingreso con el botón crea una visita en la sesión (`demo.visitante`, UUID, y `demo.inicio`) con `CuentaDemo::iniciarVisita()`.
- **Tope por IP:** una IP puede usar como máximo `limite × multiplicador_ip` (3 por defecto) al día, así volver a entrar no reinicia el cupo y un aula que comparte la red sigue teniendo usos.
- Tabla `uso_agente_demo` (`fk_user`, `agente`, `visitante`, `ip`, `created_at`); servicio `App\Services\Demo\CuentaDemo` (`usosRestantes(Request, agente)`, `resumenUsos(Request)`, `registrarUso()`).
- El middleware `agentes:{agente}` registra un uso cuando la respuesta no es de error y, al agotarse el cupo, responde "Alcanzaste el límite diario de la demo para este agente de IA. Contáctanos para contratar el plan Superior." (403 en JSON o aviso `warning`).
- `User::tieneAgentes()` es verdadero para la demo mientras al visitante le quede cupo en algún agente. `EscanearLinkedinJob` no cancela los escaneos lanzados por la demo aunque no haya plan.

### Duración de la visita
- Cada visita dura `demo.minutos_sesion` minutos (30). El middleware `ExpirarSesionDemo` (grupo `web`) cierra la sesión al vencer y redirige a `/#contacto` con "Tu sesión de demo terminó. Contáctanos para implementarlo en tu empresa." (401 en JSON).
- Si se entra a la cuenta demo por `/login`, la visita empieza en la primera petición autenticada.
- El banner muestra los minutos restantes.

### Sin eliminar ni deshabilitar
- El middleware `sin-demo` (`BloquearAccionesDemo`) bloquea `requerimientos.destroy`, `empleados.deshabilitar` y `contrataciones.liberar` con el aviso "Esta acción no está disponible en la demo.".
- `User::puedeEliminarDatos()` es falso para la demo; las vistas ocultan los botones Eliminar, Deshabilitar/Habilitar y Liberar.

## 5. Configuración (`.env`)
`DEMO_HABILITADA`, `DEMO_CORREO`, `DEMO_PASSWORD`, `DEMO_MINUTOS_SESION`, `DEMO_MULTIPLICADOR_IP`, `DEMO_LIMITE_ASISTENTE`, `DEMO_LIMITE_CV`, `DEMO_LIMITE_LINKEDIN`.

## 6. Pruebas
`tests/Feature/Demo/DemoTest.php`: ingreso y banner, demo deshabilitada, cupo por visitante con tope por IP, vencimiento de la visita, acciones destructivas bloqueadas y restricciones de la cuenta.
