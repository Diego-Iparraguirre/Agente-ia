# Especificación Funcional: Módulo de Contrataciones

## 1. Propósito
Ver a las personas contratadas en todos los requerimientos y **liberarlas** cuando su contratación termina (fin de contrato, no renovación, fin del requerimiento, renuncia, despido u otro). La contratación se conserva como historial; nunca se borra.

## 2. Organización
- **Rutas:** `routes/contrataciones.php` (grupo `auth`).
- **Controlador:** `App\Http\Controllers\Contratacion\ContratacionController` (`index`, `liberar`, `actualizarFin`).
- **Servicio:** `App\Services\Contratacion\LiberacionContratos` (transacción con `lockForUpdate`).
- **Requests:** `App\Http\Requests\Contratacion\LiberarContratacionRequest` (bolsa de errores `liberacion`) y `ActualizarFinContratoRequest` (bolsa `finContrato`).
- **Vistas:** `resources/views/contrataciones/index.blade.php` y `partials/modal-liberar.blade.php`. El modal parcial también se usa en el panel de evaluados del pipeline.
- **Pruebas:** `tests/Feature/Contratacion/ContratacionTest.php`.
- **Permisos:** admin y reclutador (`User::puedeGestionarPostulaciones()`); el resto recibe 403 y no ve el enlace del sidebar.

## 3. Datos (tabla `postulacion`)
| Campo | Uso |
| --- | --- |
| `estado` | `contratado` (activo) o `liberado` (historial). Solo `contratado` ocupa una vacante. |
| `contratado_at` | Fecha de contratación. El modelo la asigna al pasar a `contratado`. |
| `fin_contrato` | Fin pactado, opcional. Se elige al contratar o en "Definir/Editar fin". No puede ser anterior a hoy. |
| `liberado_at`, `motivo_liberacion`, `observacion_liberacion` | Datos de la liberación. Los motivos están en `Postulacion::MOTIVOS_LIBERACION`. |

## 4. Matriz de rutas
| Método | URI | Nombre | Acción |
| --- | --- | --- | --- |
| GET | `/contrataciones` | `contrataciones.index` | Listado con `?vista=activos|liberados`, `?q=` (persona o requerimiento, por palabras) y `?fin=proximo|vencido|sin_fecha` (solo activos). |
| POST | `/contrataciones/{postulacion}/liberar` | `contrataciones.liberar` | Libera una contratación activa. |
| PATCH | `/contrataciones/{postulacion}/fin-contrato` | `contrataciones.actualizarFin` | Define, cambia o quita (vacío) el fin de contrato. |

## 5. Listado
- **Pestañas:** "Activos (N)" y "Liberados (N)". La búsqueda y el filtro son dinámicos (`filtrosDinamicos`, zonas `resumen` y `resultados`).
- **Activos:** persona (enlace al perfil, origen y "Empleado deshabilitado" si aplica), requerimiento (enlace al pipeline), fecha de contratación, fin de contrato con insignia ("Vencido hace N días", "Termina hoy" o "Termina en N días" si faltan 15 o menos) y acciones "Definir/Editar fin" y "Liberar". El orden es el fin más cercano primero y los indefinidos al final.
- **Liberados:** persona, requerimiento, fecha de contratación, fecha de liberación, motivo y observación.

## 6. Liberar
- **Formulario (modal):**
  - **Motivo:** obligatorio.
  - **Fecha:** obligatoria, no futura; por defecto hoy.
  - **Observación:** opcional, máximo 255 caracteres.
  - **"Reabrir la vacante":** solo se habilita si el requerimiento está `completo`, y en ese caso viene marcada.
  - **"Deshabilitar al empleado":** se marca sola con "Renuncia" o "Despido".
- **Validación:** si falla, el modal de esa fila se reabre con los errores (campo oculto `liberar_id`).
- **Efectos:**
  1. La postulación pasa a `liberado` con sus datos. Si no estaba `contratado`, se responde con un aviso de error.
  2. **Reabrir:** el requerimiento `completo` vuelve a `firmado` y se limpia `completado_at`. En un requerimiento `firmado` la vacante queda libre sola, porque solo cuentan los `contratado`.
  3. **Deshabilitar:** el `empleado` de la persona pasa a `activo = false`, la baja lógica de siempre (se puede revertir desde Empleados).
  4. Se audita como `postulacion.liberacion`.
- **Qué no cambia:**
  - El acta de contratación emitida: guarda una copia de los contratados (`acta_contratacion.contratados`).
  - El PDF del acta.
  - La persona y el empleado (salvo que se marque "Deshabilitar").
- **Después:**
  - En el pipeline, el liberado se ve atenuado en su requerimiento ("Liberado · motivo · fecha", sin acciones) y no puede volver a avanzarse en ese requerimiento.
  - En los demás requerimientos deja de verse en gris como "Contratado".

## 7. Dashboard
- **Avisos** (admin y reclutador):
  - "N contratos terminan en los próximos 15 días": enlaza a `?fin=proximo`.
  - "N contratos ya pasaron su fecha de fin y siguen activos": enlaza a `?fin=vencido`.
- **Contrataciones del periodo:** se cuentan por `contratado_at`, incluidas las liberadas después.
- **Embudo y origen:** cuentan `contratado` + `liberado` como contratados.
- **Retención de datos:** un candidato externo con alguna postulación `contratado` o `liberado` nunca se purga.
