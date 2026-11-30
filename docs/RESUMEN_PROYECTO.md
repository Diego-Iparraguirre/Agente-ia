# Resumen del proyecto: Sistema de Reclutamiento con Agentes de IA ("Dinamite Team")

## Problema que resuelve
En muchas empresas el reclutamiento se hace a mano. Los requerimientos de personal se piden por correo o en papel, los CV se leen uno por uno y los candidatos se buscan en LinkedIn sin ningún registro. Nadie sigue el avance de cada vacante ni deja constancia formal de quién aprobó qué. El resultado es un proceso lento y desordenado del que no queda trazabilidad.

## Qué resuelve
Es una plataforma web SaaS que cubre todo el ciclo de reclutamiento:

1. **Solicitud:** se crea un requerimiento con ayuda de un agente de IA y se firma digitalmente.
2. **Captación:** los candidatos llegan de tres fuentes (empleados internos, CV en PDF leídos por IA y perfiles de LinkedIn escaneados por IA).
3. **Evaluación:** un pipeline por estados (`inicial → evaluado → contratado → liberado`) controla las vacantes y compara las habilidades del candidato con las que pide el puesto.
4. **Cierre:** se genera un acta de contratación en PDF con firma digital.
5. **Seguimiento:** contratos activos, dashboard con métricas y auditoría de acciones.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.3, **Laravel 13** (colas para trabajos en segundo plano) |
| Base de datos | **MySQL** |
| Frontend | Blade, **Tailwind CSS**, **Alpine.js**, Vite |
| Autenticación | Laravel Breeze, sin registro público |
| IA / automatización | Agentes en **n8n** conectados por webhooks (requerimientos, lectura de CV, escaneo de LinkedIn) |
| Documentos | **DomPDF** (actas y comprobantes en PDF) y **Simple QrCode** (códigos QR) |
| Seguridad | Firma digital con hash **SHA-256** y confirmación de contraseña |
| Calidad | **PHPUnit** (~214 pruebas), Laravel Pint |

## Módulos

| Módulo | Para qué sirve |
|---|---|
| **Autenticación** | Login y recuperación de contraseña, con aceptación obligatoria de la Política de Privacidad. Hay dos roles: Administrador y Reclutador. |
| **Dashboard** | Indicadores por periodo (30 días, 90 días o el año): vacantes abiertas, contrataciones, embudo de selección, origen de los candidatos, tiempo de contratación y alertas. |
| **Empleados** | Alta, edición y baja lógica del personal (formulario por pasos, con habilidades técnicas y blandas). Es la fuente de candidatos internos. |
| **Requerimientos** | Solicitudes de personal creadas con un chat de IA que propone el perfil. Se firman con SHA-256 y, una vez firmadas, ya no se pueden modificar. |
| **Postulaciones (pipeline)** | Reúne candidatos internos, de CV y de LinkedIn. Evalúa a cada uno, controla las vacantes y cierra con el acta en PDF firmada. |
| **Contrataciones** | Lista a los contratados y permite "liberarlos" al terminar el contrato (fin, renuncia, despido…), conservando el historial. |
| **Planes y pagos** | Suscripción **Básico** (S/ 29.90 al mes, sin IA) o **Superior** (S/ 49.90 al mes, con IA), mensual o anual. El pago es simulado, se emite un comprobante electrónico en PDF y el plan vence solo. |
| **Configuración** | Datos de la empresa, usuarios y permisos, catálogos (departamentos, modalidades), integraciones de IA, seguridad, retención de datos y auditoría. |
| **Contáctanos** | Canal de venta en la página principal: las empresas interesadas dejan sus datos (con un campo oculto anti-spam). |
| **Demo** | Botón "Probar aplicación" que entra a una cuenta demo con un límite diario de usos de la IA y sin acceso a funciones sensibles. |

## Datos para el informe

- **Tipo:** aplicación web SaaS multiempresa. Se instala una vez por cliente y hay además un sitio de venta del proveedor.
- **Usuarios:** Administrador (control total) y Reclutador (gestiona requerimientos, postulaciones y contrataciones).
- **Arquitectura:** MVC de Laravel con capa de **Servicios** (`app/Services`), **Form Requests** para validar, **Jobs** en cola (escaneo de LinkedIn) y rutas separadas por módulo (`routes/*.php`).
- **Modelo de datos (principales):** `persona`, `empleado`, `candidato_externo`, `requerimiento`, `firma_requerimiento`, `postulacion`, `acta_contratacion`, `plan`, `suscripcion`, `pago`, `comprobante`, `empresa`, `auditoria`.
- **Seguridad y cumplimiento:** firmas SHA-256 con reautenticación, auditoría de acciones, política de retención de datos y consentimiento de tratamiento de datos personales. Los teléfonos se normalizan al formato de Perú (9 dígitos).
- **Contexto:** es un prototipo académico. Está localizado en español de Perú (soles, RUC/DNI, Yape/Plin).
- **Documentación:** cada módulo tiene su especificación funcional en `docs/<modulo>/*_SPEC.md`, que sirve de anexo técnico.
