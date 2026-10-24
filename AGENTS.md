# Contexto del Proyecto

Sistema de gestión de requerimientos de personal con firmas electrónicas (SHA-256), pagos por Yape y módulos de IA.

## Stack Técnico
- **Framework:** Laravel 13 (PHP 8.3+)
- **Base de Datos:** MySQL (`aplicacion`, 127.0.0.1:3306)
- **Frontend:** Blade, Tailwind CSS, Alpine.js (Laravel Breeze)

## Modelos y Tablas

### Personas y acceso
- `User` (`users`): id, name, email (unique), email_verified_at, password, remember_token, timestamps.
- `Persona` (`persona`): id, nombres varchar(150), apellidos varchar(150), celular varchar(20), correo varchar(100) nullable, habilidades json nullable.
- `Rol` (`rol`): id, nombre_rol varchar(50).
- `Departamento` (`departamento`): id, nombre_departamento varchar(50).
- `Modalidad` (`modalidad`): id, nombre_modalidad varchar(50).
- `Empleado` (`empleado`): id, fk_persona, fk_rol, activo boolean, timestamps. `belongsTo` Persona, Rol; `hasMany` Requerimiento.

### Requerimientos
- `Requerimiento` (`requerimiento`): id, titulo varchar(255), fecha_limite date nullable, ruta_documento varchar(255) nullable, fk_empleado, detalles json nullable, estado enum(pendiente, firmado, completo) default 'pendiente', cantidad_vacantes int, fk_departamento, fk_modalidad. `belongsTo` Empleado, Departamento, Modalidad; `hasMany` Postulacion, FirmaRequerimiento.
- `OrigenCandidato` (`origen_candidato`): id, nombre_origen varchar(50).
- `Postulacion` (`postulacion`): id, fk_persona, fk_requerimiento, fk_origen, enlace_perfil varchar(255) nullable, doc_solicitud varchar(255) nullable, estado enum(inicial, evaluado, descartado, selecionado), timestamps. `belongsTo` Persona, Requerimiento, OrigenCandidato.

### Firmas
- `FirmaRequerimiento` (`firma_requerimiento`): id, fk_requerimiento, fk_user, hash varchar(64) nullable, ip_origen varchar(45) nullable, timestamps. `belongsTo` Requerimiento, User.

### Planes y pagos
- `Plan` (`plan`): id, nombre_plan varchar(50), precio decimal(10,2), permite_agentes boolean nullable. `hasMany` Suscripcion.
- `Suscripcion` (`suscripcion`): id, fk_user, fk_plan, estado boolean nullable, timestamps. `belongsTo` User, Plan; `hasMany` Pago.
- `Pago` (`pago`): id, fk_suscripcion, monto decimal(10,2), metodo varchar(50) default 'yape', telefono_yape varchar(20) nullable, transaccion_id varchar(100) unique nullable, estado boolean nullable, timestamps. `belongsTo` Suscripcion.

## Reglas de Desarrollo
- Usar migraciones nativas respetando tipos de datos y llaves foráneas.
- Poblar en orden: maestras -> users/persona -> empleado -> requerimiento -> transaccionales.
- Declarar relaciones Eloquent explícitas (`hasOne`, `hasMany`, `belongsTo`).
- Código limpio y sin dependencias no solicitadas.
