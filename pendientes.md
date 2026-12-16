# Pendientes

## Abiertos

- [ ] (2026-12-16) [DECISIÓN] ¿La vista Integraciones de IA vuelve a mostrar la nota "Eventos de la aplicación"?
      Contexto: `arquitectura/Eventos de la aplicación.png` se borró y no se reemplazó; la anterior mostraba el nombre viejo "Evento desde Laravel". La presentación quedó solo con `Integraciones de IA.png` (cambio en `CAPTURAS` de `generar_presentacion.py`).
      Opciones: A) dejarla así, porque "Recibir evento de la aplicación" ya figura en la nota de Integraciones / B) capturar de nuevo la nota "Vista: Eventos de la aplicación" y volver a ponerla al lado. Recomendación: B, porque esa nota muestra los 4 disparadores del flujo (Laravel, chat, revisión diaria y prueba manual).

- [ ] (2026-12-16) [TRABAJO] Push y PR de la rama `docs/dcu-n8n-sincronizar`.
      Contexto: el commit ya está hecho en la rama. Falta autorización del usuario para el push y el PR hacia `main`.

- [ ] (2026-12-16) [TRABAJO] Dejar documentado cómo regenerar las imágenes del DCU y la presentación.
      Contexto: en el equipo no hay CLI de draw.io ni python-pptx. Esta sesión usó el visor de draw.io en Chromium headless y un venv temporal, ambos en el scratchpad, que se pierden. Si se quiere reproducir, conviene guardar el script en `docs/presentacion/`.

## Resueltos

- [x] (2026-12-16) [DECISIÓN] Copia del workflow en git.
      Decisión del usuario: opción A, versionarla. Quedan en `docs/n8n/` el respaldo previo (`arquitectura_agente_backup_2026-12-16.json`, 67 nodos) y el estado nuevo (`arquitectura_agente_2026-12-16.json`, 82 nodos); ambos tienen las credenciales solo como referencias.

- [x] (2026-12-16) [TRABAJO] Corregir nodos MySQL con ícono roto o alerta, retomar capturas y regenerar la presentación.
      Hecho: los 6 nodos MySQL usados como herramienta pasaron de typeVersion 2.6 (no existe en n8n 2.48.4) a 2.5, con su consulta SQL y la credencial `MySQL account`; el workflow valida sin errores. El usuario volvió a tomar las 9 capturas (sin íconos rotos, alertas ni tooltips); "Acta" e "Internos" se renombraron a minúscula. Presentación regenerada: 28 diapositivas.

- [x] (2026-12-16) [TRABAJO] Capturas de n8n y presentación regeneradas.
      Hecho: el usuario tomó 9 capturas nuevas (incluida Auditoría). Se devolvieron a sus nombres anteriores `DAshboard.png`, `Postulaciones Acta…` y `Postulaciones Internos.png` y se regeneró la presentación (28 diapositivas). Quedan abiertos la captura de Requerimientos y la decisión sobre "Eventos de la aplicación".

- [x] (2026-12-16) [TRABAJO] Regenerar las imágenes del DCU tras agregar "Guardar evaluación".
      Hecho: se exportaron `docs/D.C.U.png` y `docs/presentacion/casos_de_uso/dcu_postulaciones_internos.png` (este último ahora incluye al Agente Orquestador). El «include» hacia "Guardar evaluación" se desvió para no cruzar "Recomendar avanzar candidato". La presentación se regeneró (28 diapositivas) y la vista Internos ahora lista al Orquestador como actor.
