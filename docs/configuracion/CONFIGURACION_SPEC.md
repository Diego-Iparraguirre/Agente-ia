# Especificación Funcional: Módulo de Configuración

## 1. Propósito
Registrar el **perfil de la empresa** (organización usuaria del sistema), que actúa como **receptor** de los comprobantes electrónicos de los pagos de planes. Reemplaza el enlace "Configuración" del sidebar, que antes no tenía página.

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

## 5. Pruebas
`tests/Feature/Configuracion/ConfiguracionTest.php`: el admin registra y actualiza el perfil (con normalización del documento) y el reclutador solo lee (403 al guardar).
