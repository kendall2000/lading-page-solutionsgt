---
name: produccion-migraciones
description: Cómo se despliega y migra en producción (servidor nrl-light) y la reparación manual del 2026-11-25
metadata:
  node_type: memory
  type: project
  originSessionId: 335439f6-278b-45eb-bb65-c9cd11fd18fa
  modified: 2026-11-25T19:27:19.883Z
---

Producción: el usuario entra por SSH al servidor `nrl-light` (root), proyecto en `~/documentos/proyectos/php/lading-page-solutionsgt`, y corre `docker exec solutionsgt-php php artisan migrate --force` a mano (el entrypoint solo migra con RUN_MIGRATIONS=true, apagado).

El 2026-11-25 producción tenía tablas de 7 migraciones (cotizaciones, licencias Nexus, facturación FEL) creadas pero sin anotar en `migrations`; se anotaron a mano (batch 10) y lo que faltaba (`pagos_licencia`, 6 columnas de factura en `pagos`, plantillas `licencia_aviso`/`licencia_estado`) se creó con tinker. Verificado completo después.

**Why:** si una migración vieja vuelve a fallar en producción, la causa probable es este desfase.
**How to apply:** antes de anotar migraciones como hechas, verificar TODAS sus tablas/columnas/plantillas; en tinker no usar `use Schema/DB` (ya están como alias) y dar comandos en una sola línea (el usuario copia y a veces se corta la comilla final).
