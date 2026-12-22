# Intent: despliegue de la demo

Estado: **aprobado** (2026-12-20). El usuario aceptó el intent y reutilizar `thorough-bravery`. La fecha de inicio sigue pendiente.

## Problema
La entrega académica exige que el sistema esté publicado y funcione desde un enlace. Hoy la app, MySQL y n8n corren solo en la laptop. No hay presupuesto para un servidor.

## Resultado esperado
- Un enlace público con HTTPS que funcione durante 2 semanas, con costo 0.
- Que el docente pueda hacer al menos un recorrido completo, incluidas las funciones con IA: asistente de requerimientos, lectura de CV y escaneo de LinkedIn.
- Datos de ejemplo ya cargados y una cuenta para la revisión.

## Usuarios y sistemas afectados
- **Docente y equipo:** usan el enlace.
- **App Laravel, worker de colas y MySQL:** en Railway (plan Free: 5 USD de uso al mes, sin tarjeta).
- **n8n:** en n8n Cloud (prueba de 14 días, 1000 ejecuciones). Solo 3 flujos: `chat_requerimiento`, `agente_cv` y `Agente linkedin  prueba`. Ninguno usa MySQL.
- **Servicios externos que ya usan los flujos:** Cohere, Gemini y Tavily.

## Restricciones
- **Costo 0**, sin servicios que cobren al terminar una prueba.
- **Los archivos subidos pueden perderse** cuando la app se reinicia o se vuelve a desplegar. Aceptado por el usuario: es una demo. Los datos en MySQL sí se conservan.
- **Límites de Railway Free:** 1 proyecto, 3 servicios, 512 MB de RAM por servicio y 1 volumen de 0,5 GB. Los servicios se duermen tras 5 a 10 minutos sin tráfico de salida.
- **Los 5 USD deben alcanzar:** hay que medir el consumo y evitar que el worker de colas mantenga todo despierto. Si se acaban, los servicios se detienen hasta el siguiente ciclo.
- **La prueba de n8n dura 14 días exactos:** se activa al final, cuando la app ya esté publicada.
- La app espera 20 segundos como máximo al leer un CV.
- **Solo datos ficticios.** Nada de CV reales.
- **Credenciales fuera de git:** van en los paneles de Railway y n8n.
- `APP_DEBUG` desactivado y claves distintas a las de desarrollo.
- El workflow "Arquitectura Agente" no se despliega: es documentación. Solo se suben los flujos que la app usa.

## Por comprobar antes del diseño
1. Que el crédito se renueve: el panel muestra "0 days or $5.00 left" al pasar a Free (2026-12-20).
2. Que la app pueda llamar a n8n desde Railway (la salida a internet podría estar restringida si la cuenta no está verificada).
3. Que el proyecto existente `thorough-bravery` (un MySQL apagado) se pueda reutilizar.

Si falla, las alternativas son Render + otra base MySQL, o un VPS (Hostinger, 10,84 USD).

## Preguntas abiertas
1. ¿Qué día empiezan las 2 semanas?
2. ¿Dónde se sube el código? El repositorio no tiene remoto configurado. Propuesta: repositorio **privado** en GitHub.

## Cambios
- 2026-12-20: se reemplazó Render + 1Free.eu por Railway + n8n Cloud, porque 1Free no tenía cupo en ninguna ubicación.
- 2026-12-20: la prueba de Railway ya estaba usada; se pasó al plan Free.
