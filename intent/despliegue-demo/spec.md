# Spec: despliegue de la demo

Estado: **aprobado** (2026-12-20), con la opción A: subir el código con Railway CLI, sin GitHub. Parte de `intent.md`, aprobado el 2026-12-20.

## Diseño

```
Docente ──HTTPS──> Railway: app (Laravel) ──red privada──> Railway: MySQL
                        │
                        └──red privada──> Railway: n8n (3 flujos) ──HTTPS──> Cohere / Tavily
```

| Pieza | Decisión |
|---|---|
| Proyecto | Se reutiliza `thorough-bravery`, incluido su MySQL si enciende bien. Se usa una base nueva dentro de él; no se borra lo anterior salvo que falte espacio. |
| App | Un servicio con un `Dockerfile` (PHP 8.3 + FrankenPHP). Los estilos se compilan al construir la imagen. |
| Colas | `QUEUE_CONNECTION=deferred`: el escaneo corre en el mismo servidor después de responder al navegador. Sin worker, que consultaría MySQL sin parar e impediría que los servicios duerman. |
| MySQL | Memoria reducida para caber en 512 MB. |
| Archivos | Disco del contenedor. Se pierden al reiniciar (aceptado en el intent). |
| n8n | Se importan `chat_requerimiento`, `agente_cv` y `Agente linkedin  prueba`. Servicio propio en Railway, sin dirección pública ni disco: en cada arranque importa los flujos y arma las credenciales con las variables `COHERE_API_KEY` y `TAVILY_API_KEY`, que pone el usuario. |

## Requisitos
1. El enlace abre con HTTPS, y los estilos, formularios y redirecciones usan `https://`. Requiere confiar en el proxy de Railway (`bootstrap/app.php`), con su prueba.
2. Las migraciones corren al desplegar. Los datos de ejemplo se cargan una sola vez.
3. Funcionan el asistente, la lectura de un CV y el escaneo de LinkedIn.
4. `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` nueva y registros hacia la consola de Railway.
5. Tras dormir, la app y MySQL despiertan con una visita.

## Áreas de preocupación
- **Clave de Tavily expuesta en git.** Estaba en `respaldos-n8n/flujos.json`, que se movió fuera del repositorio, pero sigue en el historial. Con la opción A no sale de la laptop, así que no bloquea la demo. Hay que anularla antes de subir o compartir el repositorio.
- **Contraseñas por defecto.** El seeder crea `admin@example.com` / `password` y `dinamite@example.com` / `1234`. En una dirección pública cualquiera podría entrar: se cambian antes de compartir el enlace.
- **Webhooks de n8n públicos.** Quien conozca la dirección puede gastar las 1000 ejecuciones y la cuota de IA. Se acepta para la demo y no se publican las direcciones.
- **Memoria de 512 MB.** MySQL es el punto más ajustado. Se mide antes de seguir.
- **Primera visita tras dormir.** Puede tardar o dar un error 502 una vez; se recarga. Conviene avisar al docente.
- **Colas `deferred`.** Si el contenedor se reinicia durante un escaneo, ese escaneo se pierde y hay que repetirlo. Hay que permitir más de 120 segundos de ejecución.
- **Lectura de CV.** La app espera 20 segundos; se mide con n8n Cloud.

## Cómo se sube el código
- **A) Railway CLI, directo desde la laptop (recomendada).** Sube solo los archivos, sin historial, y excluye `docs/` y `.env`. No necesita GitHub.
- **B) Repositorio privado en GitHub.** Ya autorizado, pero llevaría el historial con la clave. Solo después de anularla.

## Verificación
1. En local: pruebas, Pint y compilación de estilos.
2. En Railway, antes de activar n8n Cloud: inicio de sesión, datos de ejemplo, memoria, salida a internet, dormir y despertar.
3. Con n8n Cloud: los 3 recorridos de IA con un CV ficticio.
4. A las 24 horas: consumo del crédito, para confirmar que alcanza las 2 semanas.

## Pendiente del usuario
1. Fecha de inicio de las 2 semanas.

## Cambios
- 2026-12-20, aprobado por el usuario: n8n corre en Railway como tercer servicio y reemplaza a n8n Cloud, porque su prueba de 14 días ya estaba usada. Desaparecen el límite de 14 días y la preocupación por los webhooks públicos. Aparecen dos: la memoria de n8n (411 MB de 512 en el ensayo local) y su arranque, porque el plan Free lo obliga a dormir: despierta en unos 16 segundos y la app lo llama apenas alguien abre el login.
- 2026-12-20, decidido por el usuario: n8n vuelve a n8n Cloud. En Railway agotaba los 512 MB en la primera consulta con IA; ese servicio se eliminó.
