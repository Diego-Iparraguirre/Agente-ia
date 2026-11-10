# Especificación Funcional: Contáctanos (canal de venta)

## 1. Propósito
La página principal promociona el sistema. Como se implementa para cada empresa (con su base de datos o con la de la aplicación), no hay registro público: las empresas interesadas dejan sus datos en **Contáctanos** y el equipo de ventas las atiende.

## 2. Sitio de venta e instalaciones de clientes
- `config('app.sitio_venta')` (`SITIO_VENTA`, `true` por defecto) indica que esta instalación es el **sitio de venta del proveedor**: `/` muestra la página de venta (sin "Iniciar sesión"; el equipo del proveedor entra por `/login`).
- En la instalación de cada cliente (`SITIO_VENTA=false`): `/` redirige a `login` (o a `dashboard` con sesión), `/contacto` y `/demo` responden 404 (middleware `sitio-venta`) y el login no muestra "Contáctanos".

## 3. Formulario (`welcome.blade.php`, sección `#contacto`)
- Campos: nombre, empresa, correo, celular (opcional, se normaliza a 9 dígitos con `App\Support\Telefono`), plan de interés (opcional; "Solicitar plan …" en las tarjetas de planes lo preselecciona con Alpine), mensaje y aceptación de la Política de Privacidad.
- `sitio_web` es un **honeypot** oculto: si llega con valor, se responde igual que un envío correcto pero no se guarda nada.
- Validación en `App\Http\Requests\Contacto\SolicitudContactoRequest` con la bolsa de errores `contacto`. Los errores se muestran bajo cada campo.
- Al enviar se redirige a `/#contacto` con el aviso `success` "¡Gracias! Recibimos tu solicitud y te contactaremos pronto." (`x-notification`).

## 4. Datos (`solicitud_contacto`)
`id`, `nombres` varchar(150), `empresa` varchar(150), `correo` varchar(100), `celular` varchar(20) nullable, `fk_plan` nullable → `plan` (`nullOnDelete`), `mensaje` text, `atendido` boolean default false, `atendido_at` nullable, `ip` varchar(45) nullable, `timestamps`. Modelo `App\Models\SolicitudContacto` (scope `pendientes()`, `marcarAtendido()`).

## 5. Aviso por correo
- `App\Mail\Contacto\NuevaSolicitudContacto` (markdown `mail/contacto/nueva-solicitud`) se envía a `config('services.ventas.correo')` (`VENTAS_CORREO`), con `reply-to` del interesado.
- Si no hay correo configurado no se envía nada; si el envío falla se registra en el log. En ambos casos la solicitud queda guardada en el panel.
- En desarrollo `MAIL_MAILER=log` deja el correo en `storage/logs/laravel.log`.

## 6. Panel (Configuración › Solicitudes de contacto)
- `GET /configuracion/contacto` (`configuracion.contacto.index`), con `?estado=atendidas` para el historial.
- `PATCH /configuracion/contacto/{solicitud}/atendido` (`configuracion.contacto.atendido`): marca la solicitud y audita `contacto.atendido`.
- Solo `User::puedeAdministrarSistema()` (admin, nunca la cuenta demo); el resto recibe 403.

## 7. Rutas
| Método | Ruta | Nombre | Acceso |
| --- | --- | --- | --- |
| POST | `/contacto` | `contacto.store` | Público, solo sitio de venta, `throttle:5,1` (`routes/contacto.php`) |
| GET | `/configuracion/contacto` | `configuracion.contacto.index` | Admin |
| PATCH | `/configuracion/contacto/{solicitud}/atendido` | `configuracion.contacto.atendido` | Admin |

## 8. Pruebas
`tests/Feature/Contacto/ContactoTest.php`: envío válido con correo a ventas, envío sin correo configurado, validación, honeypot y panel solo para el admin.
