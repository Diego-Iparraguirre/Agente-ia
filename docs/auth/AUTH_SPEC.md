# Especificación Funcional: Módulo de Autenticación, Registro y Consentimiento Legal

## 1. Propósito y Alcance
Estandarizar las vistas y flujos de autenticación (Login, Registro, Recuperación de Contraseña) del sistema conforme a `docs/UI_GUIDELINES.md`, incorporando el consentimiento obligatorio de la Política de Privacidad y Tratamiento de Datos Personales para postulantes y colaboradores internos y externos (se encuentra en docs/legal/POLITICAS_PRIVACIDAD.md)

## 2. Pautas Visuales y Layout (`guest.blade.php`)
- **Pantalla dividida (por defecto, `dividida = true`)** para login, registro y recuperación de contraseña:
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
| **GET** | `/register` | `register` | Invitado | `RegisteredUserController@create` | Formulario de registro de usuario. |
| **POST** | `/register` | `register` | Invitado | `RegisteredUserController@store` | Validación, consentimiento y alta. |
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
  - Enlace inferior de navegación: "¿No tienes una cuenta? Regístrate aquí" (`route('register')`).

### B. Vista de Registro (`resources/views/auth/register.blade.php`)
- **Encabezado:** Título "Crear cuenta" orientado a nuevos reclutadores y candidatos.
- **Campos del Formulario:**
  - Nombre completo (`name`, string, max 255).
  - Correo electrónico (`email`, email único en `users`).
  - Contraseña (`password`, min 8 caracteres, confirmación obligatoria).
  - Confirmar contraseña (`password_confirmation`).
- **Cláusula de Consentimiento Obligatorio:**
  - Checkbox con identificador `politica_privacidad`.
  - Etiqueta textual: "He leído y acepto la [Política de Privacidad] para la evaluación de candidatos internos y externos."
  - El texto "[Política de Privacidad]" debe ser un hipervínculo que abra `route('politicas.privacidad')` en una nueva pestaña (`target="_blank"`).
- **Botón de Envío:** `<x-button variant="primary" class="w-full justify-center">Crear cuenta</x-button>`.
- **Enlace inferior:** "¿Ya tienes una cuenta? Inicia sesión" (`route('login')`).

### C. Vista Pública de Política de Privacidad (`resources/views/legal/privacidad.blade.php`)
- Vista con diseño de lectura limpia bajo el mismo fondo beige.
- Contenido estructurado:
  1. Identificación del responsable del tratamiento de datos.
  2. Finalidad del tratamiento (evaluación de convocatorias internas y externas, perfiles de competencias).
  3. Integridad documental y auditoría mediante hashes SHA-256.
  4. Distinción del tratamiento para personal interno (legajo laboral) y postulantes externos.
  5. Derechos ARCO y política de no cesión a terceros.
- Enlace de retorno visible para volver a la pantalla de registro o login.

---

## 5. Reglas de Negocio y Validación Backend

1. **Validación de Registro (`RegisteredUserController` / `RegisterRequest`):**
   ```php
   'name' => ['required', 'string', 'max:255'],
   'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
   'password' => ['required', 'confirmed', Rules\Password::defaults()],
   'politica_privacidad' => ['accepted'],
   ```

## 6. Roles de Usuario y Permisos

- La tabla `users` incluye el campo `rol` (`string(30)`, valor por defecto `reclutador`).
- Roles soportados: `admin` y `reclutador`.
- Los usuarios creados mediante el registro público reciben el rol `reclutador` por defecto.
- El modelo `User` expone los helpers de autorización:
  - `esAdmin(): bool`: verdadero cuando `rol === 'admin'`.
  - `esReclutador(): bool`: verdadero cuando `rol === 'reclutador'`.
  - `puedeFirmar(): bool`: verdadero solo para `admin` (firma de requerimientos, actas y eliminación de requerimientos).
  - `puedeGestionarPostulaciones(): bool`: verdadero para `admin` y `reclutador` (operación del pipeline de postulaciones).
- `UserFactory` genera usuarios con rol `reclutador` por defecto y ofrece los estados `admin()` y `reclutador()`.
- `DatabaseSeeder` crea un usuario administrador (`admin@example.com`) y un usuario reclutador (`test@example.com`).