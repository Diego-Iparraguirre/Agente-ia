# Especificación Funcional: Módulo de Configuración

## 1. Propósito
Centralizar la configuración de la organización como una **lista de opciones** (menú lateral `configuracion/partials/menu.blade.php`, con el mismo estilo de ítem activo e inactivo que el sidebar):

| Opción | Ruta | Visible para |
| --- | --- | --- |
| Datos de la empresa | `/configuracion` | Todos (el reclutador solo puede leer) |
| Usuarios y permisos | `/configuracion/usuarios` | Solo admin (`puedeGestionarUsuarios()`) |
| Catálogos | `/configuracion/catalogos/{tipo?}` | Solo admin (`puedeAdministrarSistema()`) |
| Integraciones de IA | `/configuracion/integraciones` | Solo admin |
| Seguridad y sesiones | `/configuracion/seguridad` | Solo admin |
| Retención de datos | `/configuracion/retencion` | Solo admin |
| Auditoría | `/configuracion/auditoria` | Solo admin |

Todas las opciones usan el componente `x-configuracion-layout` (`activa`, `titulo`), que pinta el encabezado y el menú.

Las opciones que el usuario no puede usar no aparecen en el menú. Para agregar una opción nueva: sumar una entrada al arreglo `$opciones` del parcial e incluir el menú con `['activa' => 'clave']` en su vista.

**Datos de la empresa:** registra el **perfil de la empresa** (organización usuaria del sistema), que actúa como **receptor** de los comprobantes electrónicos de los pagos de planes.

## 2. Datos (`empresa`, una sola fila)
| Campo | Tipo | Regla |
| --- | --- | --- |
| `tipo_documento` | enum('RUC','DNI') | Requerido. |
| `numero_documento` | varchar(11) | RUC: 11 dígitos que empiezan con 10, 15, 17 o 20. DNI: 8 dígitos. Se eliminan los espacios antes de validar. |
| `razon_social` | varchar(150) | Requerido (razón social, o nombre completo si es DNI). |
| `direccion` | varchar(255) | Requerido. |
| `correo` | varchar(100) | Requerido, email. |

- `Empresa::actual()` devuelve el perfil y `Empresa::guardarPerfil()` lo crea o actualiza.
- Las reglas se comparten con el checkout de planes en `App\Http\Requests\Configuracion\ReglasEmpresa`.
- **RUC** → se emite **Factura electrónica** (serie F001). **DNI** → **Boleta de venta electrónica** (serie B001).

## 3. Emisor (fijo, `config/facturacion.php`)
- **Emisor:** Dinamite Team S.A.C. · RUC 20601234567 · Psj. Pelícanos 333, Barrio Shancayán, Huaraz, Áncash, Perú · dinamiteam@gmail.com.
- **Otros valores:** IGV 18 %, moneda PEN y series F001 / B001.

## 4. Vista y rutas
- `GET /configuracion` (`configuracion.index`):
  - Tarjeta "Datos de la empresa": formulario para el admin y solo lectura para el reclutador.
  - Aviso si el perfil aún no está registrado.
  - Tarjeta "Emisor de los comprobantes".
- `PUT /configuracion/empresa` (`configuracion.empresa.update`): solo admin (`ActualizarEmpresaRequest`, `puedeGestionarPlan()`).
- El checkout de planes también actualiza este perfil con los datos de facturación confirmados.

## 5. Usuarios y permisos (`UsuarioController`, solo admin)
- **Listado** de todas las cuentas **sin datos sensibles**. La consulta selecciona solo `id`, `name`, `email`, `rol`, `activo`, `email_verified_at` y `created_at`; nunca `password` ni `remember_token`. Muestra:
  - Nombre, o **"Desconocido"** si la cuenta no tiene (`User::nombreVisible()`).
  - Correo.
  - Rol.
  - Acceso: habilitado / deshabilitado, y si el correo está verificado.
  - Fecha de registro.
  - **Último acceso** (máximo `last_activity` de la tabla `sessions`).
- **Búsqueda dinámica** por nombre o correo, con filtros de rol y acceso (`filtrosDinamicos`).
- **Permisos = rol.** Se cambia con `PATCH /configuracion/usuarios/{usuario}/rol` (`CambiarRolRequest`, roles de `User::ROLES`: admin / reclutador).
  - La tarjeta **"Permisos por rol"** muestra una matriz calculada con los helpers reales de autorización (`User::matrizPermisos()`), así que nunca se desalinea de lo que el sistema aplica.
- **Habilitar / deshabilitar acceso** (baja lógica, columna `users.activo`, default `true`) con `PATCH /configuracion/usuarios/{usuario}/estado`.
  - Al deshabilitar se eliminan las sesiones abiertas del usuario.
  - `LoginRequest` rechaza el inicio de sesión con el mensaje "Tu cuenta está deshabilitada. Contacta al administrador."
  - El middleware `CerrarSesionDeshabilitada` (grupo `web`) cierra cualquier sesión que siga activa.
- **Protecciones:**
  - Nadie puede cambiar su propio rol ni deshabilitar su propia cuenta ("Tu propia cuenta" en la tabla).
  - Además, en una transacción con `lockForUpdate`, nunca se deja el sistema sin un administrador activo.
- Todas las acciones usan `x-confirm-modal` y `x-notification`.

## 6. Catálogos (`CatalogoController`, servicio `App\Services\Configuracion\Catalogos`)
- **Catálogos administrados:** departamentos, modalidades y roles de empleado. Se puede agregar, renombrar (modal) y eliminar.
- **Nombres:** obligatorios, de 50 caracteres como máximo, con los espacios normalizados y únicos sin distinguir mayúsculas (bolsa de errores `catalogo`).
- **Restricciones:**
  - No se elimina un ítem **en uso**: se muestra "En uso por N requerimiento(s)/empleado(s)".
  - Los roles **del sistema** (id `Rol::RECLUTADOR` y nombre `Rol::COLABORADOR`) no se renombran ni se eliminan.
- El aviso "Faltan datos maestros" del formulario de requerimientos enlaza a Catálogos para el admin.

## 7. Integraciones de IA (`IntegracionController`)
- **Ajustes del sistema:** tabla `ajuste` (`clave`, `valor`) y servicio `App\Services\Configuracion\Ajustes` (singleton).
  - Al iniciar la aplicación, `Ajustes::aplicar()` reemplaza las claves de `config` mapeadas en `Ajustes::CONFIG`. Guardar un valor vacío borra el ajuste y vuelve al valor del `.env`.
  - Los valores se cachean (`ajustes.sistema`) y la caché se invalida al guardar.
- **Campos:** URL del webhook del asistente de perfil, de la extracción de CV y del escaneo de LinkedIn (http/https, 255 caracteres como máximo) y el tiempo de espera de LinkedIn (de 10 a 300 s).
  - Cada uno muestra su origen: "Configurado aquí", "Desde .env" o "Sin configurar".
- **"Probar conexión"** (`POST /configuracion/integraciones/probar`, JSON): consulta solo `GET {esquema}://{host}:{puerto}/healthz` del servidor n8n, con 5 s de espera. **No ejecuta el webhook**, así que no consume créditos de Tavily ni del modelo.
- **Workers de colas:** el worker de `composer dev` (`queue:listen`) toma los cambios en cada job. Un `queue:work` permanente necesita reiniciarse.

## 8. Seguridad y sesiones (`SeguridadController`)
- **Duración de sesión inactiva:** de 15 a 1440 minutos, en el ajuste `sesion.duracion_minutos`, que reemplaza a `session.lifetime`.
- **Sesiones activas** (driver `database`), con usuario, dispositivo (navegador y sistema operativo según el user agent), IP y última actividad. La sesión propia se marca "Esta sesión".
- **Cierre de sesiones:**
  - Se puede cerrar una sesión concreta, salvo la propia.
  - "Cerrar todas las demás" conserva solo la sesión actual.
  - Ambas acciones quedan auditadas.

## 9. Retención de datos (`RetencionController`, servicio `RetencionDatos`)
- **Plazo:** de 30 a 3650 días, 180 por defecto (ajuste `retencion.dias`). Se cuenta desde el cierre del requerimiento: `finalizado_at` si fue finalizado, o si no `completado_at` (se fija al cubrir las vacantes; la migración lo rellenó para los requerimientos ya completos).
- **Candidatos elegibles:** candidatos externos **nunca contratados** (`fk_persona_contratada` nulo) cuyas postulaciones están todas en requerimientos `completo` o `finalizado` cerrados antes del plazo, sin ninguna contratada ni liberada. Los empleados nunca se eliminan.
- **Vista previa:** candidatos, postulaciones, archivos de CV y requerimientos afectados.
- **Depuración manual:** se confirma con la contraseña (`current_password`). En una transacción elimina las postulaciones y los candidatos; después borra los CV (`cv_ruta` y `doc_solicitud`) de los discos `local` y `public`. Queda auditada (`datos.depuracion`).

## 10. Auditoría (`AuditoriaController`)
- **Tabla `auditoria`** (solo se agregan registros, sin `updated_at`): `fk_user`, `accion` (con el formato `categoria.evento`), `descripcion`, `entidad`, `entidad_id`, `ip`, `user_agent` y `created_at`.
- **Registro:** helper global `auditar($accion, $descripcion, $entidad = null, $usuario = null)` (`app/Support/auditoria.php`, servicio `RegistroAuditoria`). Nunca interrumpe la operación auditada.
- **Eventos registrados:**
  - **Accesos:** inicio, cierre, fallido, sesión cerrada por el admin e ingreso a la demo (`acceso.demo`).
  - **Requerimientos:** firmado y eliminado.
  - **Postulaciones:** contratación y acta emitida.
  - **Planes:** pago y comprobante emitido.
  - **Solicitudes de contacto:** solicitud marcada como atendida (`contacto.atendido`).
  - **Usuarios:** cambio de rol, habilitado y deshabilitado.
  - **Configuración:** empresa, catálogos, integraciones, seguridad y retención.
  - **Datos:** depuración.
- **Vista:** búsqueda dinámica por descripción, usuario o correo, con filtros por categoría (`Auditoria::CATEGORIAS`) y rango de fechas. Es de solo lectura.

## 11. Solicitudes de contacto (`ContactoController`, solo `puedeAdministrarSistema()`)
- Lista las solicitudes de **Contáctanos** de la página principal, con pestañas Pendientes (con su cantidad) y Atendidas, y el botón "Marcar atendida". El menú muestra un badge con las pendientes.
- Especificación completa: `docs/contacto/CONTACTO_SPEC.md`.

## 12. Pruebas
- `tests/Feature/Configuracion/ConfiguracionTest.php`: el admin registra y actualiza el perfil (con normalización del documento) y el reclutador solo lee (403 al guardar).
- `tests/Feature/Configuracion/CatalogosTest.php`, `IntegracionesTest.php`, `SeguridadTest.php`, `RetencionTest.php` y `AuditoriaTest.php`: una por opción.
- `tests/Feature/Configuracion/UsuariosTest.php`: listado sin datos sensibles (contraseñas), nombre "Desconocido", último acceso, matriz de permisos, filtros, cambio de rol, protección de la propia cuenta, bloqueo de inicio de sesión y cierre de sesiones al deshabilitar, y acceso denegado al reclutador.
