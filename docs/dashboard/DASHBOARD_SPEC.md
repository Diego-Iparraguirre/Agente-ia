# Especificación Funcional: Dashboard

## 1. Propósito
Mostrar de un vistazo el estado del reclutamiento de la organización y lo que requiere atención, adaptado al rol del usuario.

## 2. Organización
- **Ruta:** `GET /dashboard` (`dashboard`, `auth` + `verified`) → `App\Http\Controllers\Dashboard\DashboardController`.
- **Cálculos:** `App\Services\Dashboard\MetricasDashboard`.
- **Vista:** `resources/views/dashboard/index.blade.php`.
- **Pruebas:** `tests/Feature/Dashboard/DashboardTest.php`.

## 3. Periodo
- **Selector segmentado:** "Últimos 30 días" (por defecto), "Últimos 90 días" y "Este año" (`?periodo=30|90|anio`). Los valores inválidos vuelven a 30.
- **Actualización:** se cambia sin recargar la página con `filtrosDinamicos`, que reemplaza las zonas `data-dinamico="indicadores"` y `data-dinamico="analitica"`.
- **Qué afecta:** solo las cifras de **actividad** (contrataciones, embudo, origen y tiempo de contratación). Las cifras de **estado actual** no dependen del periodo.

## 4. Bloques
| Bloque | Contenido | Quién lo ve |
| --- | --- | --- |
| Saludo | "Buenos días / tardes / noches, {nombre}" y la fecha en español. | Todos |
| Primeros pasos | Checklist que se marca sola: datos de la empresa, catálogos (departamentos y modalidades), un reclutador activo y un requerimiento firmado. Muestra el avance "N de 4" y desaparece al completarse. | Todos (los enlaces de configuración, solo el admin) |
| Indicadores clave | Requerimientos abiertos (firmados), pendientes de firma, vacantes por cubrir ("X de Y ya cubiertas") y contrataciones del periodo con su variación frente al periodo anterior de igual duración (flecha e ícono, nunca solo color). | Todos |
| Requiere tu atención | Avisos con enlace: requerimientos con la fecha límite vencida o que vencen en 7 días, requerimientos por firmar (solo admin), empleados con datos incompletos, contratos que terminan en 15 días o ya pasaron su fin y siguen activos (admin y reclutador, enlazan a Contrataciones), escaneos de LinkedIn en curso, y plan por vencer o vencido (solo admin). Si no hay avisos: "Todo al día". | Todos |
| Próximos a vencer | Hasta 5 requerimientos firmados con fecha límite, de la más cercana a la más lejana (los vencidos primero), con barra de avance de vacantes e insignia "Venció hace N días", "Vence hoy" o "En N días". | Todos |
| Embudo del reclutamiento | Postulaciones recibidas en el periodo: Postulantes → Evaluados (incluye contratados) → Contratados, con su porcentaje sobre los postulantes. Barras horizontales de un solo color. | Todos |
| Efectividad por origen | Internos, CV y LinkedIn: postulantes (tono claro) y contratados (tono oscuro superpuesto, porque son un subconjunto), con leyenda y etiquetas directas. | Todos |
| Tiempo de contratación | Promedio de días entre la primera firma del requerimiento y `completado_at`, para los requerimientos completados en el periodo (incluidos los que después se finalizaron), con el mínimo, el máximo y la cantidad de cerrados. | Todos |
| Actividad reciente | Las últimas 8 entradas de la auditoría, con el enlace "Ver todo". | Solo admin (`puedeAdministrarSistema()`) |

## 5. Reglas
- Una contratación se fecha con `postulacion.contratado_at`. Las liberadas después siguen contando como contrataciones de su periodo, y en el embudo y la efectividad por origen `contratado` + `liberado` cuentan como contratados.
- El embudo y el origen cuentan las postulaciones **creadas** en el periodo.
- Los empleados incompletos se calculan con `Empleado::idsActivosIncompletos()`, el mismo criterio que usa el módulo de Empleados.
- **Gráficos:** barras HTML/CSS servidas desde el servidor, sin librerías. Usan un solo color (café ámbar), con un `title` que describe cada barra y sus números a la vista (nunca solo color).
- **Estados vacíos:** cada bloque sin datos muestra un mensaje en vez de un gráfico en cero.
