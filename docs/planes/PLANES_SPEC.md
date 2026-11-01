# Especificación Funcional: Módulo de Planes y Pagos

## 1. Propósito y Alcance
Administrar el plan de la organización y simular su pago. El plan determina si los **agentes de IA** están disponibles:

| Plan | Precio | Duración | Agentes de IA |
| --- | --- | --- | --- |
| Gratuito | S/ 0.00 | Sin vencimiento | No |
| Premium Mensual | S/ 49.90 por mes | 30 días | Sí |
| Premium Anual | S/ 538.90 por año (10 % menos que 12 pagos mensuales) | 365 días | Sí |

- **Vencimiento automático:** `Suscripcion::vigente()` ignora las suscripciones con `vence_at` pasado. Al vencer, la organización vuelve sola a Gratuito y los agentes se bloquean para todos los usuarios, sin tareas programadas.
- **Renovación y cambio de plan:** pagar mientras hay un periodo vigente (renovar el mismo plan o pasar de Mensual a Anual) suma el nuevo periodo **después** del vencimiento actual, así que no se pierden días pagados (`PlanOrganizacion::calcularVencimiento()`).
- **Avisos:**
  - **5 días o menos antes de vencer** (`Suscripcion::DIAS_AVISO_VENCIMIENTO`): `/planes` muestra "Tu plan … vence en N días" con el botón "Renovar ahora", y el sidebar muestra "Vence en N días".
  - **Plan vencido:** `/planes` muestra "Tu plan … venció el …" con el botón "Renovar plan".

- **Suscripción global:** existe una única suscripción vigente para toda la organización. Si es Premium, todos los usuarios (admin y reclutadores) acceden a los agentes. Sin suscripción, la organización está en Gratuito.
- **Pago simulado (prototipo académico):** no hay pasarela real (ni Stripe, ni Culqi, ni validaciones bancarias). Al confirmar, el sistema activa el plan directamente en la base de datos.
- **Solo el rol `admin`** (`User::puedeGestionarPlan()`) contrata Premium o vuelve a Gratuito. Los reclutadores ven el plan actual y un aviso para solicitar la mejora.

## 2. Funciones bloqueadas en el plan gratuito
| Función | Ruta protegida (middleware `agentes`) | Interfaz |
| --- | --- | --- |
| Asistente de perfil (chat n8n) | `POST /requerimientos/asistente` (`requerimientos.asistente`) | El panel del asistente muestra `planes.partials.bloqueo-premium`. |
| Subida de CV con extracción IA | `POST /postulaciones/{requerimiento}/cv` (`postulaciones.cv.store`) | "Subir CV" se reemplaza por el bloqueo compacto. Los CV existentes siguen descargables. |
| Escaneo de LinkedIn (n8n + Tavily) | `POST /postulaciones/{requerimiento}/linkedin/escanear` (`postulaciones.linkedin.escanear`) | "Escanear candidatos" se reemplaza por el bloqueo compacto. |

- `App\Http\Middleware\AsegurarAgentesDisponibles` (alias `agentes` en `bootstrap/app.php`): para peticiones JSON responde 403 con `{message}`; para el resto redirige atrás con el aviso `warning` "Esta función usa agentes de IA y requiere el plan Premium.".
- `EscanearLinkedinJob` vuelve a comprobar el plan al ejecutarse: si la organización pasó a Gratuito mientras el escaneo estaba en cola, lo cierra como `fallido` sin llamar a n8n.
- **Proxy del asistente:** el navegador ya no llama a n8n directamente; `RequerimientoController::asistente` reenvía `{action, sessionId, chatInput}` al webhook (`N8N_REQUERIMIENTOS_WEBHOOK_URL`) y devuelve su respuesta tal cual. La URL de n8n deja de exponerse en el HTML.
- Las rutas de consulta y cancelación del escaneo no se bloquean.

## 3. Esquema de Base de Datos
- **`plan`:** `id`, `nombre_plan` varchar(50), `precio` decimal(10,2), `permite_agentes` boolean, `duracion_dias` smallint nullable (`null` = sin vencimiento). Se siembran en las migraciones `2026_11_01_100000_seed_planes.php` y `2026_11_01_110000_add_periodicidad_to_planes.php` (que renombra Premium a Premium Mensual y crea Premium Anual) y en `PlanSeeder`.
- **`suscripcion`:** `id`, `fk_user` (admin que la contrató), `fk_plan`, `estado` boolean, `vence_at` timestamp nullable, `timestamps`. La vigente es la última con `estado = true` y `vence_at` nulo o futuro (`Suscripcion::vigente()`); al cambiar de plan, las anteriores pasan a `estado = false` (historial).
- **`pago`:** `id`, `fk_suscripcion`, `monto`, `metodo` (`yape`, `plin`, `tarjeta`), `telefono_yape` (celular en Yape/Plin), `transaccion_id` único (`SIM-XXXXXXXXXXXX`), `referencia` varchar(40) nullable (migración `2026_11_01_100100`), `estado` boolean (aprobado), `timestamps`.
  - **Nunca** se guarda el número de tarjeta, el titular ni el CVV: solo `referencia` enmascarada (`Visa •••• 4242`, `Yape •••• 678 · Op. 123456`).

## 4. Lógica
- `App\Services\Plan\PlanOrganizacion` (registrado como `scoped`, una instancia por petición o job):
  - `planActual()`: plan vigente o Gratuito.
  - `permiteAgentes()`.
  - `activarPlan(Plan, User $admin, array $datosPago)`: en transacción desactiva las suscripciones previas, crea la suscripción y el `Pago` aprobado.
  - `volverAGratuito(User $admin)`.
- Helpers de `User`:
  - `tieneAgentes()`: delega en el servicio; igual para todos los usuarios.
  - `puedeGestionarPlan()`: solo admin.
- No comparar nombres de plan en vistas ni controladores: usar `tieneAgentes()` y los métodos de `Plan` (`esGratuito()`, `permiteAgentes()`, `precioFormateado()`).

## 5. Vistas (`resources/views/planes/`)
- **`index.blade.php`:**
  - Encabezado con el plan actual.
  - Tarjetas de Gratuito, Premium Mensual y Premium Anual: precio, periodo ("por mes" / "por año"), badge "Plan actual", badge "Ahorra 10%" en el anual y funciones con ✓ o candado.
  - Acciones "Mejorar a …" / "Cambiar a …" / "Renovar" (admin) o aviso para el reclutador.
  - Vencimiento del plan actual ("Vence el … · N días") y avisos de "por vencer" o "vencido".
  - Historial de pagos con la columna "Periodo".
  - "Volver al plan gratuito" con `x-confirm-modal` danger.
  - Historial de pagos (`x-table`, solo admin).
- **`pago.blade.php`:**
  - Banner "Pago simulado".
  - Resumen del pedido (`x-card`) con la modalidad (Mensual/Anual), "Activo hasta" o "Nuevo vencimiento" y, en las renovaciones, el aviso de que los días se suman.
  - Pestañas Alpine **Yape · Plin · Tarjeta de prueba**:
    - **Yape / Plin:** QR ficticio en SVG base64 con `SimpleSoftwareIO\QrCode`, celular y código de operación, con el botón "Generar código de prueba".
    - **Tarjeta:** formulario con el botón "Usar tarjeta de prueba" (`4242 4242 4242 4242`).
  - "Confirmar pago" muestra "Procesando pago…" durante 1,2 s simulados y redirige a `/planes` con `success`.
- **`partials/bloqueo-premium.blade.php`:** estado bloqueado reutilizable.
  - Parámetros: `funcion`, `descripcion` y `compacto` (variante en línea para cabeceras de pestañas).
  - Muestra "Ver planes" / "Mejorar plan" al admin y, al reclutador, un aviso para pedir la mejora.
- **Sidebar:** badge del plan de la organización sobre los datos del usuario, con enlace a `/planes`.

## 6. Rutas (`routes/planes.php`, grupo `auth`)
| Método | Ruta | Nombre | Propósito |
| --- | --- | --- | --- |
| GET | `/planes` | `planes.index` | Planes, plan actual e historial de pagos. |
| POST | `/planes/gratuito` | `planes.gratuito` | Vuelve la organización al plan gratuito (admin). |
| GET | `/planes/{plan}/pago` | `planes.pago` | Checkout simulado (admin). No aplica a Gratuito; el plan actual recurrente se puede renovar. |
| POST | `/planes/{plan}/pago` | `planes.pago.confirmar` | Valida y confirma el pago simulado; activa el plan. |

## 7. Validación del pago (`ConfirmarPagoRequest`)
- `metodo`: `yape`, `plin` o `tarjeta`.
- **Yape / Plin:** `celular` de 9 dígitos que empieza con 9 y `codigo_operacion` de 6 a 8 dígitos.
- **Tarjeta:** `numero_tarjeta` de 16 dígitos, `nombre_titular`, `vencimiento` MM/AA no vencido y `cvv` de 3 dígitos.
- Solo se valida el formato; no hay verificación bancaria.

## Comprobantes electrónicos (factura / boleta)
- Cada pago aprobado emite un comprobante en la tabla `comprobante` (uno por pago) mediante `App\Services\Plan\EmisionComprobantes`:
  - **Factura electrónica** (serie F001) si el receptor tiene **RUC**; **Boleta de venta electrónica** (serie B001) si tiene **DNI**.
  - Correlativo por serie, sin huecos, obtenido con `lockForUpdate` (unique `serie` + `correlativo`). Número `F001-00000001`.
  - **Copia** de los datos del emisor (`config/facturacion.php`) y del receptor al momento de emitir: editar después la empresa no cambia los comprobantes emitidos.
- **Cálculo** (los precios incluyen IGV), en céntimos para que la suma sea exacta:
  - `op_gravada = round(total / 1.18, 2)` e `igv = total − op_gravada`.
  - Mensual: 42.29 + 7.61 = 49.90. Anual: 456.69 + 82.21 = 538.90.
  - El total en letras se obtiene con `NumberFormatter` (es): "SON: CUARENTA Y NUEVE CON 90/100 SOLES".
- **Datos de facturación en el checkout:** tipo y número de documento, razón social o nombre, dirección y correo. Se precargan desde el perfil de la empresa (Configuración), se pueden corregir, y al confirmar actualizan ese perfil. La validación se comparte con Configuración (`ReglasEmpresa`).
- **PDF** (`planes/pdf/comprobante.blade.php`, dompdf, disco privado `local`, carpeta `comprobantes/`):
  - **Encabezado:** emisor y recuadro con RUC, tipo y número.
  - **Datos del comprobante:** fecha, moneda, forma de pago y transacción.
  - **Receptor** y **detalle** de 1 ítem: "Suscripción Plan {plan} - Acceso Agentes IA", unidad ZZ, valor unitario sin IGV.
  - **Liquidación:** Op. Gravada, IGV 18 % e Importe Total, más el monto en letras.
  - **Pie:** QR con formato SUNAT (`RUC|tipo 01/03|serie|número|IGV|total|fecha|tipo doc 6/1|n.º doc|hash`), hash SHA-256 (con `hash_archivo` del PDF) y leyenda de comprobante simulado sin validez tributaria.
- **Descarga:** `GET /planes/pagos/{pago}/comprobante` (`planes.comprobante`), solo admin.
  - Los pagos anteriores a esta función emiten su comprobante en la primera descarga, con el perfil de empresa actual.
  - Si no hay perfil de empresa, redirige a Configuración con un aviso.
  - Si falta el PDF, se regenera para el mismo comprobante.
- **Historial de pagos:** columna "Comprobante" con número, tipo y botón "Descargar". Los pagos sin comprobante muestran "Emitir y descargar".
- **Pruebas:** `tests/Feature/Plan/ComprobanteTest.php` y `tests/Unit/Plan/EmisionComprobantesTest.php`.

## 8. Pruebas
- `tests/Feature/Plan/PlanTest.php`:
  - Plan inicial Gratuito.
  - Bloqueo de agentes para todos los usuarios.
  - Pago con Yape que habilita los agentes para la organización.
  - El pago con tarjeta solo guarda la referencia enmascarada.
  - Validaciones.
  - Autorización solo admin.
  - No se puede pagar el plan actual ni el gratuito.
  - Volver a Gratuito.
  - Proxy del asistente.
  - Job de LinkedIn tras bajar de plan.
  - Vencimiento del Mensual a los 30 días y del Anual a los 365 (`$this->travel()`).
  - La renovación acumula días.
  - Pasar de Mensual a Anual conserva los días.
  - Aviso 5 días antes del vencimiento.
  - Un usuario creado después de la compra también tiene los agentes.
  - Job de LinkedIn tras el vencimiento.
  - Badge del sidebar.
- `tests/Unit/Plan/PlanTest.php`: helpers de `Plan` y `Pago`.
- `tests/Concerns/ConPlanPremium.php`: trait `activarPlanPremium()` para los tests que ejercitan agentes (por ejemplo, `PostulacionTest`).
