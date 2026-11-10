# Especificación Funcional: Módulo de Autenticación y Consentimiento Legal

## 1. Propósito y Alcance
Estandarizar las vistas y flujos de autenticación (Login y Recuperación de Contraseña; no hay registro público) del sistema conforme a `docs/UI_GUIDELINES.md`, incorporando el consentimiento obligatorio de la Política de Privacidad y Tratamiento de Datos Personales para postulantes y colaboradores internos y externos (se encuentra en docs/legal/POLITICAS_PRIVACIDAD.md)

## 2. Pautas Visuales y Layout (`guest.blade.php`)
- **Pantalla dividida (por defecto, `dividida = true`)** para login y recuperación de contraseña:
  - **Panel de marca** (solo en escritorio, `lg`): fondo café ámbar (`bg-amber-900`) con `<x-marca claro>`, un titular, tres beneficios del sistema y el pie con el copyright y la política de privacidad.
  - **Columna del formulario:** fondo blanco y enlace "Volver al inicio". En celulares se muestra la marca arriba del formulario.
- **Tarjeta centrada (`:dividida="false"`)** para páginas largas como la Política de Privacidad.
- **Identidad corporativa:** componente `<x-marca>` (inicial en un cuadro café ámbar más `config('app.name')`, hoy "Dinamite Team"). Ya no se usa la imagen `public/images/logo.png`.
- **Idioma:** la aplicación usa `APP_LOCALE=es`, con las traducciones en `lang/es/` (`auth`, `passwords`, `pagination` y `validation`).
- **Componentes Blade:**
  - Botones primarios mediante `<x-button variant="primary">`.
  - Botones secundarios o enlaces mediante `<x-button variant="secondary">` o tipografía `text-stone-600 hover:text-stone-900`.
  - Inputs con estilos corporativos (`border-stone-300 focus:border-stone-500 focus:ring-stone-500 rounded-lg`).
  - Prohibición total de ventanas emergentes o diálogos nativos (`alert()`, `confirm()`).

---

## 3. Matriz de Rutas y Controladores

| Método | Ruta | Nombre de Ruta | Acceso | Controlador / Acción | Propósito |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **GET** | `/login` | `login` | Invitado | `AuthenticatedSessionController@create` | Formulario de inicio de sesión. |
| **POST** | `/login` | `login` | Invitado | `AuthenticatedSessionController@store` | Autenticación y creación de sesión. |
| **POST** | `/logout` | `logout` | Autenticado | `AuthenticatedSessionController@destroy` | Cierre de sesión y revocación. |
| **GET** | `/politicas-privacidad` | `politicas.privacidad` | Público | Vista estática / Controlador Legal | Consulta pública de términos y privacidad. |

---

## 4. Especificación de Vistas

### A. Vista de Inicio de Sesión (`resources/views/auth/login.blade.php`)
- **Encabezado:** Título "Bienvenido de nuevo" con descripción breve del acceso.
- **Campos del Formulario:**
  - Correo electrónico (`type="email"`, obligatorio).
  - Contraseña (`type="password"`, obligatorio):
    - Botón con ícono de ojo para **mostrar u ocultar** la contraseña (Alpine `verContrasena`).
    - Aviso **"Bloq Mayús está activado"** (`getModifierState('CapsLock')`).
- **Acciones y Controles:**
  - Checkbox "Recordarme" (`remember_me`).
  - Enlace "¿Olvidaste tu contraseña?" (`route('password.request')`).
  - Botón de envío de ancho completo: al enviarse muestra **"Ingresando…"** con un indicador de carga y se desactiva para evitar dobles envíos.
  - El error de credenciales se muestra en español: "Estas credenciales no coinciden con nuestros registros." 
  - Enlace inferior: "¿Tu empresa aún no usa Dinamite Team? Contáctanos" (`/#contacto`).

### B. Sin registro público
- El sistema se implementa para cada empresa cliente: **no existe** `/register` (responde 404). Las cuentas las crea el admin en Configuración › Usuarios y permisos.
- Las empresas interesadas escriben desde **Contáctanos** de la página principal (`docs/contacto/CONTACTO_SPEC.md`) y pueden **probar la aplicación** con la cuenta demo (`docs/demo/DEMO_SPEC.md`).
- El consentimiento de la Política de Privacidad se pide en el formulario de contacto (`politica_privacidad`, `accepted`).
- La página de venta no muestra "Iniciar sesión": cada cliente tiene su propia instalación (`SITIO_VENTA=false`), donde `/` lleva directo al login. El enlace "Contáctanos" del login solo aparece en el sitio de venta.

### C. Vista Pública de Política de Privacidad (`resources/views/legal/privacidad.blade.php`)
- Vista con diseño de lectura limpia bajo el mismo fondo beige.
- Contenido estructurado:
  1. Identificación del responsable del tratamiento de datos.
  2. Finalidad del tratamiento (evaluación de convocatorias internas y externas, perfiles de competencias).
  3. Integridad documental y auditoría mediante hashes SHA-256.
  4. Distinción del tratamiento para personal interno (legajo laboral) y postulantes externos.
  5. Derechos ARCO y política de no cesión a terceros.
- Enlaces de retorno a Contáctanos (`/#contacto`) y al login.

---

## 5. Roles de Usuario y Permisos

- La tabla `users` incluye el campo `rol` (`string(30)`, valor por defecto `reclutador`).
- Roles soportados: `admin` y `reclutador`.
- Los usuarios que crea el admin reciben el rol `reclutador` por defecto.
- La cuenta demo (`es_demo = true`) tiene rol `admin`, pero `puedeGestionarPlan()`, `puedeGestionarUsuarios()` y `puedeAdministrarSistema()` devuelven `false`; tampoco puede editar su perfil, cambiar su contraseña ni eliminarse.
- El modelo `User` expone los helpers de autorización:
  - `esAdmin(): bool`: verdadero cuando `rol === 'admin'`.
  - `esReclutador(): bool`: verdadero cuando `rol === 'reclutador'`.
  - `puedeFirmar(): bool`: verdadero solo para `admin` (firma de requerimientos, actas y eliminación de requerimientos).
  - `puedeGestionarPostulaciones(): bool`: verdadero para `admin` y `reclutador` (operación del pipeline de postulaciones).
- `UserFactory` genera usuarios con rol `reclutador` por defecto y ofrece los estados `admin()` y `reclutador()`.
- `DatabaseSeeder` crea el administrador inicial (`admin@example.com`) y la cuenta demo (`demo@dinamite.test`).