# Spec: diagramas de secuencia por vista

Estado: **aprobado** (2026-12-16). Por indicación del usuario no se escribe `plan.md`: se pasa directo a construir.
Intent: `intent.md` (aprobado).

## 1. Requisitos
- **R1. Cobertura:** 12 diagramas de secuencia, uno por cada caja del DCU, con el flujo principal de la vista y las variantes en fragmentos `alt`/`opt`/`loop`.
- **R2. Nombres:**
  - Cada mensaje que ejecuta un agente lleva el texto exacto de su caso de uso azul del DCU, que también es el nombre de su nodo en n8n.
  - Cada mensaje de una persona lleva el texto de su caso de uso blanco.
  - Los participantes agente llevan el nombre de su actor del DCU.
- **R3. Participantes técnicos:** `Laravel` (la app) y `MySQL` (la base de datos) aparecen como líneas de vida. Los servicios externos (`Servicio de correo`, `Tavily`) solo se agregan en las vistas donde intervienen.
- **R4. Fuentes:** las vistas sin agente siguen el código real; las vistas con agente siguen la arquitectura de n8n "como si funcionara".
- **R5. Estilo:** igual que el DCU. Actores y casos de las personas en blanco y gris; agentes y sus mensajes en azul (`#DCEBFF` / `#2F6FD0`); fuente y grosor de línea del DCU.
- **R6. Presentación:**
  - Las 9 vistas con agente se muestran paso a paso, sumando un mensaje en cada diapositiva.
  - Las 3 vistas sin agente se muestran en una sola diapositiva con la imagen completa.
  - Todas se abren con un botón "Ver secuencia" desde la diapositiva del caso de uso.

## 2. Diseño

### 2.1 Archivos
| Archivo | Contenido |
|---|---|
| `docs/secuencias/secuencias.drawio` | Un archivo con 12 páginas (pestañas), una por vista y con su nombre. |
| `docs/secuencias/exportar.py` | Script que exporta cada página a PNG (completa y por pasos) con el visor de draw.io en Chromium sin ventana. Descarga el visor a una carpeta temporal en cada ejecución, así que no lo guarda en el repositorio. También deja documentado el pendiente de regenerar imágenes. |
| `docs/presentacion/secuencias/*.png` | Imágenes exportadas: `<vista>.png` y `<vista>_paso_NN.png`. |
| `docs/presentacion/generar_presentacion.py` | Diapositivas de secuencia y botones de navegación. |

### 2.2 Cómo se marcan los pasos
- Cada mensaje (flecha) lleva en draw.io la propiedad `paso="N"`, que se ve en *Editar datos*. Las barras de activación, las respuestas y los fragmentos llevan el `paso` en que aparecen.
- Para exportar el paso *k*, el script oculta todo lo que tenga `paso > k`. Los participantes y las líneas de vida no llevan `paso`, así que se ven siempre.
- Así el equipo puede reordenar o agregar pasos en draw.io cambiando solo un número.

### 2.3 Fragmentos `ref` (reutilización)
Varios pasos se repiten en las 9 vistas con agente. Cada uno se dibuja completo una sola vez y en las demás vistas se cita con un recuadro `ref`:
- **`ref Integraciones de IA`:** Recibir evento de la aplicación → Verificar plan y usos de IA → Usar memoria de sesión → Planificar pasos → Planificar y delegar tarea.
- **`ref Planes y pagos`:** Consultar plan y usos de IA → Verificar plan y usos de IA → `alt` Bloquear IA (plan Básico o límite demo).
- **`ref Auditoría`:** Registrar auditoría → Registrar uso de IA.
- **`ref Postulaciones · Internos`:** la evaluación completa del Agente Evaluador. CV y LinkedIn la citan así en lugar de repetirla.

### 2.4 Secuencias
Notación: `A → B: mensaje` es un mensaje síncrono, `A ⇢ B` es asíncrono, `A ⇠ B` es una respuesta y `A ↺` es un mensaje a sí mismo. En **negrita** van los mensajes del agente, con el mismo nombre que en el DCU y en n8n.

**1. Iniciar sesión** (sin agente). Participantes: Reclutador/Administrador, Laravel, MySQL, Servicio de correo.
1. Usuario → Laravel: Iniciar sesión (correo y contraseña)
2. Laravel → MySQL: buscar usuario y validar contraseña
3. `alt` credenciales válidas: Laravel ↺ regenerar sesión; Laravel ⇠ Usuario: ir al Dashboard. `else`: Laravel ⇠ Usuario: error de acceso
4. `opt` Recuperar contraseña: Usuario → Laravel: Recuperar contraseña (correo); Laravel → MySQL: guardar token; Laravel ⇢ Servicio de correo: enviar enlace; Laravel ⇠ Usuario: "enlace enviado"

**2. Dashboard** (agente). Participantes: Agente Orquestador Dinamite, MySQL, Laravel, Reclutador.
1. Orquestador ↺ **Revisar alertas diarias (08:00)**
2. `ref Integraciones de IA`
3. Orquestador → MySQL: **Detectar vacantes sin candidatos**
4. Orquestador → MySQL: **Detectar planes por vencer**
5. Orquestador → MySQL: **Detectar requerimientos sin firma**
6. Orquestador → Laravel: **Notificar alertas**
7. `ref Auditoría`
8. Reclutador → Laravel: Consultar indicadores; Laravel → MySQL; Laravel ⇠ Reclutador: indicadores del periodo
9. Reclutador → Laravel: Ver alertas del asistente; Laravel ⇠ Reclutador: alertas del día

**3. Planes y pagos** (agente). Participantes: Administrador, Laravel, MySQL, Agente Orquestador Dinamite.
1. Administrador → Laravel: Contratar plan Superior; Laravel → MySQL: registrar pago y plan; Laravel ⇠ Administrador: comprobante
2. Laravel ⇢ Orquestador: evento de cualquier vista con agente
3. Orquestador → MySQL: **Consultar plan y usos de IA**
4. Orquestador ↺ **Verificar plan y usos de IA**
5. `alt` plan Básico o límite demo: Orquestador ⇠ Laravel: **Bloquear IA (plan Básico o límite demo)** (402). `else`: continúa la delegación (`ref Integraciones de IA`)

**4. Requerimientos** (agente). Participantes: Reclutador, Administrador, Laravel, MySQL, Agente Orquestador Dinamite, Agente de Requerimientos.
1. Reclutador → Laravel: Consultar requerimientos; Laravel → MySQL
2. Reclutador → Laravel: Registrar requerimiento
3. `loop` mientras falten datos: Reclutador → Laravel: Conversar con el asistente; Laravel ⇢ Orquestador (`ref Integraciones de IA`); Orquestador → Ag. Requerimientos: delegar
   1. Ag. Requerimientos ↺ **Entender contexto del puesto**
   2. Ag. Requerimientos ↺ **Consultar catálogo de habilidades TI**
   3. Ag. Requerimientos → MySQL: **Buscar requerimientos similares**
   4. Ag. Requerimientos ↺ **Proponer título**
   5. Ag. Requerimientos ↺ **Proponer habilidades técnicas y blandas**
   6. Ag. Requerimientos ⇠ Orquestador: propuesta del perfil
4. Orquestador → Laravel: **Guardar borrador de requerimiento**; Laravel → MySQL
5. `opt` Reclutador → Laravel: Editar requerimiento
6. Administrador → Laravel: Firmar requerimiento (SHA-256); Laravel → MySQL: guardar hash
7. Reclutador → Laravel: Descargar PDF de requerimiento
8. `opt` Reclutador → Laravel: Verificar PDF de requerimiento (SHA-256); Laravel → MySQL: comparar hash; Laravel ⇠ Reclutador: válido / no válido

**5. Postulaciones** (sin agente). Participantes: Reclutador, Laravel, MySQL.
1. Reclutador → Laravel: Seleccionar requerimiento (filtro por estado y búsqueda)
2. Laravel → MySQL: requerimientos firmados con número de postulaciones y contratados
3. Laravel ⇠ Reclutador: listado paginado
4. Reclutador → Laravel: abrir requerimiento; Laravel ⇠ Reclutador: pestañas Internos, CV y LinkedIn

**6. Postulaciones · Internos** (agente). Participantes: Reclutador, Laravel, MySQL, Agente Orquestador Dinamite, Agente Evaluador.
1. Reclutador → Laravel: Consultar candidatos internos
2. Laravel ⇢ Orquestador (`ref Integraciones de IA`); Orquestador → Ag. Evaluador: **Evaluar candidatos**
3. Ag. Evaluador → MySQL: **Obtener habilidades del requerimiento**
4. Ag. Evaluador ↺ **Calcular % de coincidencia**
5. Ag. Evaluador ↺ **Ordenar candidatos por coincidencia**
6. `opt` coincidencia ≥ 60 %: Ag. Evaluador ↺ **Recomendar avanzar candidato**
7. Ag. Evaluador ⇠ Orquestador: evaluación
8. Orquestador → Laravel: **Guardar evaluación**; Laravel → MySQL
9. Laravel ⇠ Reclutador: candidatos con su %
10. `opt` Reclutador → Laravel: Avanzar candidato; Laravel → MySQL

**7. Postulaciones · CV** (agente). Participantes: Reclutador, Laravel, MySQL, Agente Orquestador Dinamite, Agente Lector de CV, Agente Evaluador.
1. Reclutador → Laravel: Subir CV en PDF; Laravel → MySQL: guardar archivos
2. Laravel ⇢ Orquestador (`ref Integraciones de IA`); Orquestador → Ag. Lector de CV: **Leer CV del candidato**
3. `loop` por cada CV:
   1. Ag. Lector → Laravel: **Descargar texto del CV**
   2. Ag. Lector ↺ **Extraer datos del candidato**
   3. Ag. Lector ↺ **Normalizar celular (Perú)**
   4. Ag. Lector → MySQL: **Detectar candidato duplicado**
4. Ag. Lector ⇠ Orquestador: candidatos y descartados
5. `ref Postulaciones · Internos` (**Evaluar candidatos**)
6. Orquestador → Laravel: **Registrar candidatos de CV**; Laravel → MySQL
7. `opt` Reclutador → Laravel: Avanzar candidato

**8. Postulaciones · LinkedIn** (agente). Participantes: Reclutador, Laravel, MySQL, Agente Orquestador Dinamite, Agente LinkedIn, Agente Resumidor de perfiles, Tavily.
1. Reclutador → Laravel: Escanear candidatos en LinkedIn; Laravel → MySQL: crear escaneo
2. Laravel ⇢ Orquestador (`ref Integraciones de IA`); Orquestador → Ag. LinkedIn: **Buscar perfiles en LinkedIn**
3. Ag. LinkedIn ↺ **Armar consulta site:linkedin**
4. Ag. LinkedIn → Tavily: **Buscar perfiles con Tavily**; Tavily ⇠ Ag. LinkedIn: resultados
5. Ag. LinkedIn → Ag. Resumidor: **Resumir hasta 5 perfiles**; Ag. Resumidor ⇠ Ag. LinkedIn: perfiles resumidos
6. Ag. LinkedIn ⇠ Orquestador: candidatos
7. `ref Postulaciones · Internos` (**Evaluar candidatos**)
8. Orquestador → Laravel: **Registrar candidatos de LinkedIn**; Laravel → MySQL
9. `opt` Reclutador → Laravel: Detener escaneo
10. `opt` Reclutador → Laravel: Avanzar candidato

**9. Postulaciones · Acta de contratación** (agente). Participantes: Administrador, Reclutador, Laravel, MySQL, Agente Orquestador Dinamite, Agente de Documentos.
1. Administrador → Laravel: Finalizar requerimiento; Laravel → MySQL
2. Administrador → Laravel: Generar y firmar acta
3. Laravel ⇢ Orquestador (`ref Integraciones de IA`); Orquestador → Ag. Documentos: **Generar acta de contratación**
4. Ag. Documentos ↺ **Firmar con SHA-256**
5. Ag. Documentos → Laravel: **Generar acta PDF**
6. Ag. Documentos ⇠ Orquestador: acta firmada
7. Orquestador → Laravel: **Adjuntar acta firmada**; Laravel → MySQL
8. Reclutador/Administrador → Laravel: Descargar acta
9. `opt` Reclutador → Laravel: Verificar acta (SHA-256); Laravel ⇠ Reclutador: válida / no válida

**10. Contrataciones** (sin agente). Participantes: Reclutador, Laravel, MySQL.
1. Reclutador → Laravel: Consultar contratados (activos o liberados, búsqueda, filtro de fin de contrato)
2. Laravel → MySQL; Laravel ⇠ Reclutador: listado ordenado por fin de contrato
3. `opt` Liberar contratado: Reclutador → Laravel: motivo, fecha y opciones
   1. Laravel → MySQL: transacción, marcar la postulación como liberada
   2. `alt` reabrir vacante: requerimiento vuelve a "firmado". `else` era el último contratado: requerimiento "finalizado"
   3. `opt` deshabilitar empleado: Laravel → MySQL
   4. Laravel → MySQL: guardar el registro de auditoría de la liberación. Es auditoría de la app, no el caso del agente.
   5. Laravel ⇠ Reclutador: mensaje de resultado

**11. Auditoría** (agente). Participantes: Agente Orquestador Dinamite, Laravel, MySQL, Administrador.
1. Orquestador → Laravel: **Registrar auditoría** (acción y sub-agente usado); Laravel → MySQL
2. Orquestador → MySQL: **Registrar uso de IA**
3. Administrador → Laravel: Consultar auditoría; Laravel → MySQL; Laravel ⇠ Administrador: historial

**12. Integraciones de IA** (agente). Participantes: Administrador, Laravel, MySQL, Agente Orquestador Dinamite, Sub-agente (genérico).
1. Administrador → Laravel: Configurar integración de IA; Laravel → MySQL: guardar URL de n8n; Laravel ⇢ Orquestador: probar conexión
2. Laravel ⇢ Orquestador: **Recibir evento de la aplicación**
3. `ref Planes y pagos` (**Verificar plan y usos de IA**)
4. Orquestador ↺ **Usar memoria de sesión**
5. Orquestador ↺ **Planificar pasos**
6. Orquestador ↺ **Planificar y delegar tarea**; Orquestador → Sub-agente: delegar; Sub-agente ⇠ Orquestador: resultado
7. Orquestador ↺ **Validar salida del orquestador**
8. `alt` salida inválida o error: Orquestador ⇠ Laravel: **Responder error del agente**. `else`: Orquestador → Laravel: acción de la vista (guardar, registrar o notificar); Orquestador ⇠ Laravel: **Responder al origen**
9. `ref Auditoría`

## 3. Áreas de preocupación
- ⚠️ **Cantidad de diapositivas:** con la opción B serán unas 100 diapositivas de pasos (9 vistas × 9–14 pasos). Mitigación: los `ref` acortan cada vista, y cada diapositiva tiene botones Anterior / Siguiente / Caso de uso para saltarse pasos.
- ⚠️ **Fidelidad:** las vistas con agente describen la arquitectura de n8n, no lo que la app ejecuta hoy (la app usa su propio middleware `AsegurarAgentesDisponibles`). Hay que presentarlo como arquitectura del agente, igual que el workflow.
- ⚠️ **Nombres parecidos:** "Registrar auditoría" es un caso del agente; la auditoría que la app guarda en Contrataciones se nombra distinto para no confundirlas.
- ⚠️ **Legibilidad:** Requerimientos y LinkedIn tienen 6 y 7 participantes. Se dibujan en horizontal (16:9) con letra de 11 pt; si no entran, se divide en dos diapositivas.
- ⚠️ **Herramientas fuera del proyecto:** exportar requiere Chromium, y generar la presentación requiere python-pptx. Ninguna se agrega a las dependencias de la app; se documentan en `exportar.py`.

## 4. Fuera de alcance
- Cambios en la app o en el workflow de n8n.
- Diagramas de secuencia de vistas que no están en el DCU, como Empleados, Configuración general o el panel interno.
