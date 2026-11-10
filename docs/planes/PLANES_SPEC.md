# Especificación Funcional: Módulo de Planes y Pagos

## 1. Propósito y Alcance
Administrar el plan de la organización y simular su pago. **No hay plan gratuito**: hay dos niveles de pago, cada uno mensual o anual, y el nivel determina si los **agentes de IA** están disponibles:

| Plan | Precio | Duración | Agentes de IA |
| --- | --- | --- | --- |
| Básico Mensual | S/ 29.90 por mes | 30 días | No |
| Básico Anual | S/ 322.90 por año (10 % menos que 12 pagos mensuales) | 365 días | No |
| Superior Mensual | S/ 49.90 por mes | 30 días | Sí |
| Superior Anual | S/ 538.90 por año (10 % menos que 12 pagos mensuales) | 365 días | Sí |

- **Básico** incluye todo el flujo (requerimientos, firmas, pipeline manual, contrataciones, dashboard, configuración). **Superior** agrega el asistente de perfil, la lectura de CV y el escaneo de LinkedIn.
- **Sin plan activo** (nunca contratado o vencido): `PlanOrganizacion::planActual()` devuelve `null`; el sistema funciona sin agentes y `/planes` muestra un aviso para contratar. Para probar los agentes sin plan existe la cuenta demo (`docs/demo/DEMO_SPEC.md`).
- **Vencimiento automático:** `Suscripcion::vigente()` ignora las suscripciones con `vence_at` pasado. Al vencer, la organización queda sin plan activo y los agentes se bloquean para todos los usuarios, sin tareas programadas.
- **Renovación y cambio de plan:** pagar mientras hay un periodo vigente (renovar, pasar de Mensual a Anual o de Básico a Superior) suma el nuevo periodo **después** del vencimiento actual, así que no se pierden días pagados (`PlanOrganizacion::calcularVencimiento()`).
- **Avisos:**
  - **5 días o menos antes de vencer** (`Suscripcion::DIAS_AVISO_VENCIMIENTO`): `/planes` muestra "Tu plan … vence en N días" con el botón "Renovar ahora", y el sidebar muestra "Vence en N días".
  - **Plan vencido:** `/planes` muestra "Tu plan … venció el …" con el botón "Renovar plan".

- **Suscripción global:** existe una única suscripción vigente para toda la organización. Si es Superior, todos los usuarios (admin y reclutadores) acceden a los agentes. Sin suscripción, la organización no tiene plan activo.
- **Pago simulado (prototipo académico):** no hay pasarela real (ni Stripe, ni Culqi, ni validaciones bancarias). Al confirmar, el sistema activa el plan directamente en la base de datos.
- **Solo el rol `admin`** (`User::puedeGestionarPlan()`) contrata o cambia el plan. Los reclutadores ven el plan actual y un aviso para solicitar la mejora.

## 2. Funciones bloqueadas sin el plan Superior
| Función | Ruta protegida (middleware `agentes:{agente}`) | Interfaz |
| --- | --- | --- |
| Asistente de perfil (chat n8n) | `POST /requerimientos/asistente` (`requerimientos.asistente`) | El panel del asistente muestra `planes.partials.bloqueo-premium`. |
| Subida de CV con extracción IA | `POST /postulaciones/{requerimiento}/cv` (`postulaciones.cv.store`) | "Subir CV" se reemplaza por el bloqueo compacto. Los CV existentes siguen descargables. |
| Escaneo de LinkedIn (n8n + Tavily) | `POST /postulaciones/{requerimiento}/linkedin/escanear` (`postulaciones.linkedin.escanear`) | "Escanear candidatos" se reemplaza por el bloqueo compacto. |

- `App\Http\Middleware\AsegurarAgentesDisponibles` (alias `agentes` en `bootstrap/app.php`): para peticiones JSON responde 403 con `{message}`; para el resto redirige atrás con el aviso `warning` "Esta función usa agentes de IA y requiere el plan Superior.". El parámetro (`asistente`, `cv`, `linkedin`) identifica el agente para el cupo diario de la cuenta demo.
- `EscanearLinkedinJob` vuelve a comprobar el plan al ejecutarse: si el plan venció mientras el escaneo estaba en cola (salvo los escaneos lanzados por la cuenta demo, que ya consumieron su cupo), lo cierra como `fallido` sin llamar a n8n.
- **Proxy del asistente:** el navegador ya no llama a n8n directamente; `RequerimientoController::asistente` reenvía `{action, sessionId, chatInput}` al webhook (`N8N_REQUERIMIENTOS_WEBHOOK_URL`) y devuelve su respuesta tal cual. La URL de n8n deja de exponerse en el HTML.
- Las rutas de consulta y cancelación del escaneo no se bloquean.

## 3. Esquema de Base de Datos
- **`plan`:** `id`, `nombre_plan` varchar(50), `precio` decimal(10,2), `permite_agentes` boolean, `duracion_dias` smallint nullable (`null` = sin vencimiento). Se siembran en las migraciones `2026_11_01_100000_seed_planes.php`, `2026_11_01_110000_add_periodicidad_to_planes.php` y `2026_11_10_021320_replace_gratuito_with_basico_superior_planes.php` (renombra Premium a Superior conservando ids y pagos, crea Básico Mensual/Anual y elimina Gratuito con sus suscripciones sin pagos) y en `PlanSeeder`.
- **`suscripcion`:** `id`, `fk_user` (admin que la contrató), `fk_plan`, `estado` boolean, `vence_at` timestamp nullable, `timestamps`. La vigente es la última con `estado = true` y `vence_at` nulo o futuro (`Suscripcion::vigente()`); al cambiar de plan, las anteriores pasan a `estado = false` (historial).
- **`pago`:** `id`, `fk_suscripcion`, `monto`, `metodo` (`yape`, `plin`, `tarjeta`), `telefono_yape` (celular en Yape/Plin), `transaccion_id` único (`SIM-XXXXXXXXXXXX`), `referencia` varchar(40) nullable (migración `2026_11_01_100100`), `estado` boolean (aprobado), `timestamps`.
  - **Nunca** se guarda el número de tarjeta, el titular ni el CVV: solo `referencia` enmascarada (`Visa •••• 4242`, `Yape •••• 678 · Op. 123456`).

## 4. Lógica
- `App\Services\Plan\PlanOrganizacion` (registrado como `scoped`, una instancia por petición o job):
  - `planActual(): ?Plan`: plan vigente o `null` si no hay plan activo.
  - `permiteAgentes()`.
  - `activarPlan(Plan, User $admin, array $datosPago)`: en transacción desactiva las suscripciones previas, crea la suscripción y el `Pago` aprobado.
  - `planMensual(string $nivel)`: plan mensual del nivel, para calcular el ahorro del anual.
- Helpers de `User`:
  - `tieneAgentes()`: delega en el servicio; igual para todos los usuarios (la cuenta demo usa su cupo diario).
  - `puedeGestionarPlan()`: solo admin (nunca la cuenta demo).
- No comparar nombres de plan en vistas ni controladores: usar `tieneAgentes()` y los métodos de `Plan` (`esSuperior()`, `nivel()`, `esAnual()`, `permiteAgentes()`, `precioFormateado()`, `Plan::niveles()`).

## 5. Vistas (`resources/views/planes/`)
- **`index.blade.php`:**
  - Encabezado con el plan actual ("Sin plan activo" si no hay) y aviso para contratar.
  - Selector Alpine **Mensual / Anual** y dos tarjetas (Básico y Superior) del periodo elegido: precio, periodo, badge "Plan actual", badge "Ahorra 10%" en el anual y funciones con ✓ o candado.
  - Acciones "Contratar …" (sin plan), "Mejorar a …" (Básico → Superior), "Cambiar a …" o "Renovar" (admin), o aviso para el reclutador.
  - Vencimiento del plan actual ("Vence el … · N días") y avisos de "por vencer" o "vencido".
  - Historial de pagos con la columna "Periodo".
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
| GET | `/planes/{plan}/pago` | `planes.pago` | Checkout simulado (admin). El plan actual recurrente se puede renovar. |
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
  - **Receptor** y **detalle** de 1 ítem: "Suscripción Plan {plan} - Acceso Agentes IA" (Superior) o "- Gestión de reclutamiento" (Básico), unidad ZZ, valor unitario sin IGV.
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
  - Sin plan activo al inicio y cuatro planes sembrados.
  - Bloqueo de agentes para todos los usuarios.
  - Pago con Yape que habilita los agentes para la organización.
  - El pago con tarjeta solo guarda la referencia enmascarada.
  - Validaciones.
  - Autorización solo admin.
  - Renovar el plan actual.
  - Básico no habilita agentes y mejorar a Superior conserva los días pagados.
  - Proxy del asistente.
  - Vencimiento del Mensual a los 30 días y del Anual a los 365 (`$this->travel()`).
  - La renovación acumula días.
  - Pasar de Mensual a Anual conserva los días.
  - Aviso 5 días antes del vencimiento.
  - Un usuario creado después de la compra también tiene los agentes.
  - Job de LinkedIn tras el vencimiento.
  - Badge del sidebar.
- `tests/Unit/Plan/PlanTest.php`: helpers de `Plan` y `Pago`.
- `tests/Concerns/ConPlanSuperior.php`: trait `activarPlanSuperior()` para los tests que ejercitan agentes (por ejemplo, `PostulacionTest`).
