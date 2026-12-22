---
description: Deja el estado por escrito antes de terminar la sesión (no empieza nada nuevo)
---

Vamos a cerrar la sesión. No empieces trabajo nuevo; solo deja todo por escrito.

1. **`pendientes.md`**: agrega lo que quedó pendiente en esta sesión (decisiones mías y trabajos) con el formato de siempre. Marca `[x]` y pasa a "Resueltos" lo que se resolvió, con fecha y decisión tomada.
2. **`CLAUDE.md`, sección "Estado actual"**: reescríbela con rama, etapa del flujo (intent / spec / plan / build / test / deploy), decisiones tomadas y el próximo paso. Si el archivo supera las 900 palabras, compáctalo quitando lo desactualizado; no borres reglas vigentes.
3. **Artefactos del flujo**: si el trabajo cambió lo acordado, actualiza `plan.md` o `spec.md` del cambio en curso.
4. **Memoria del proyecto**: guarda solo lo que no esté ya en `CLAUDE.md` (por ejemplo, mis preferencias de trabajo).
5. **Git**: ejecuta `git status`.
   - Si todos los cambios sin commit son de documentación (`.md`), haz un commit: `docs: estado al cierre de sesión`.
   - Si hay código sin commit, avísame y no lo commitees.
   - Nunca hagas push.

Termina con un resumen de 5 líneas máximo: qué quedó hecho, qué quedó pendiente y el próximo paso.
