# Plan: despliegue de la demo

Estado: **aprobado** (2026-12-20). Parte de `spec.md`, aprobado el 2026-12-20 (código subido con Railway CLI, opción A).

Rama nueva: `feat/despliegue-demo`. Punto de partida: 245 pruebas en verde.

## Archivos que cambian
| Archivo | Cambio |
|---|---|
| `config/trustedproxy.php` | Nuevo. Confiar en el proxy de Railway para generar enlaces `https://`, solo si existe la variable `TRUSTED_PROXIES`. |
| `tests/Feature/ProxyHttpsTest.php` | Nuevo. Primero falla, después pasa con el cambio anterior. |
| `Dockerfile` | Nuevo. Compila los estilos y arma la imagen con PHP 8.3 y FrankenPHP. Incluye las dependencias de desarrollo porque los seeders usan Faker. |
| `docker/inicio.sh` | Nuevo. Ejecuta las migraciones y arranca el servidor. |
| `docker/datos.php` | Nuevo. Carga los datos de ejemplo y reemplaza las contraseñas por defecto antes de que arranque el servidor. |
| `docker/n8n/` | Nuevo. Imagen de n8n 2.48.4 con los 3 flujos, sin claves. |
| `app/Http/Middleware/DespertarN8n.php`, `bootstrap/app.php`, `config/services.php` | La app despierta a n8n al abrir el login o navegar con sesión. Solo con `N8N_DESPERTAR=true`. |
| `tests/Feature/DespertarN8nTest.php` | Nuevo. 4 pruebas. |
| `docker/php.ini` | Nuevo. Tamaño de subida de CV y 150 segundos de ejecución para el escaneo. |
| `.dockerignore` y `.railwayignore` | Nuevos. Excluyen `.env`, `.git`, `docs/`, `.claude/`, `public/hot`, `storage` local y `vendor`. |

No se agregan dependencias a `composer.json` ni a `package.json`.

## Orden
1. **Código:** rama, prueba, cambio del proxy y archivos de Docker. Pruebas, Pint y `npm run build`.
2. **Railway CLI:** se usa con `npx @railway/cli`, sin instalarla en el proyecto. El usuario inicia sesión en su navegador.
3. **MySQL:** encender el de `thorough-bravery`, reducir su memoria, crear una base nueva y medir.
4. **App:** crear el servicio, cargar las variables (claves nuevas, `QUEUE_CONNECTION=deferred`), subir con `railway up` y generar el dominio.
5. **Datos:** cargar los seeders una vez y cambiar las contraseñas de los 2 administradores.
6. **Comprobación sin IA:** HTTPS, inicio de sesión, pantallas, PDF, memoria, salida a internet, dormir y despertar.
7. **n8n Cloud:** solo cuando lo anterior funcione y cerca de la fecha de revisión. El usuario crea la cuenta y las credenciales de Cohere y Tavily; se importan y activan los 3 flujos, previa confirmación.
8. **Comprobación con IA:** asistente, lectura de un CV ficticio y escaneo de LinkedIn.
9. **A las 24 horas:** revisar el consumo.

## Riesgos y respuesta
| Riesgo | Respuesta |
|---|---|
| MySQL no arranca en 512 MB | Probar con MariaDB en el mismo proyecto. Si tampoco, VPS. |
| Salida a internet bloqueada | No hay arreglo en el plan Free: VPS. |
| El escaneo `deferred` se corta | Ajustar tiempos. Como último recurso, un worker permanente, midiendo el crédito. |
| La lectura de CV supera 20 segundos | Proponer un tiempo mayor, con su prueba. |
| El MySQL anterior tiene datos | Avisar al usuario antes de borrar cualquier cosa. |

## Pruebas
- Automáticas: la nueva de HTTPS y toda la suite.
- Docker no está activo en la laptop, así que la imagen se comprueba al construirla en Railway.
- Manuales en el enlace público: pasos 6 y 8.

## Para deshacer
Eliminar el servicio de la app en Railway. El proyecto local no depende de él.

## Al terminar los 14 días
Eliminar el proyecto de Railway. n8n Cloud vence solo.

## Desvíos
- 2026-12-20: se usa `config/trustedproxy.php` en lugar de cambiar `bootstrap/app.php`, para que las instalaciones sin proxy sigan ignorando esos encabezados.
- 2026-12-20: los datos se cargan con `docker/datos.php` al arrancar, en lugar de hacerlo a mano. Así no se abre MySQL a internet, las contraseñas por defecto nunca quedan activas y los PDF de ejemplo se regeneran si el contenedor se reinicia.
- 2026-12-20, aprobado por el usuario: el paso 7 usa un servicio `n8n` en Railway en lugar de n8n Cloud.
- 2026-12-20: el plan Free obliga a que n8n duerma. La imagen lleva la base y los flujos preparados (arranca en 16 segundos en vez de 34) y la app lo despierta con anticipación.
- 2026-12-20, decidido por el usuario: n8n vuelve a n8n Cloud. En Railway agotaba los 512 MB en la primera consulta con IA; ese servicio se eliminó.

## Avance (2026-12-20)
- Pasos 1 a 5 hechos. App publicada en https://app-production-deff1f10.up.railway.app
- Ensayo local con MySQL limitado a 512 MB: datos, inicio de sesión, pantallas y escaneo `deferred` de 35 segundos contra un n8n simulado.
- En Railway: HTTPS, inicio de sesión, pantallas, PDF, cuenta demo y salida a internet hacia n8n Cloud.
- Memoria medida: app 391 MB y MySQL 218 MB, de 524 MB.
- Dormir y despertar: la app y MySQL duermen tras 12 a 14 minutos; la primera visita tardó 13 segundos, sin error.
- n8n publicado y accesible desde la app por la red privada. Memoria: 456 MB de 524.
- n8n Cloud conectado (reemplaza al servicio de Railway). Recorridos con IA en la demo: asistente, CV ficticio y LinkedIn funcionan.
- Verificación final: 251 pruebas, build y Pint en verde.
- Falta: consumo de Railway a las 24 horas.
