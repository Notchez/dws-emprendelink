# Fase 4 — Plan de cierre y preparación para producción

- **Proyecto** EmprendeLink DWS901
- **Fecha objetivo** 5 de diciembre de 2026
- **Rama de trabajo** `feature/fase4-cierre-produccion`
- **Base** `develop` en `cade87ae171b6242618ed1fee87d492ba7be2a05`

## Objetivo

Cerrar los riesgos técnicos y operativos de la Release Candidate sin reconstruir la
aplicación, ampliar su alcance ni publicar todavía un entorno final.

## Estado inicial verificado

- El árbol de trabajo estaba limpio en `docs/limpieza-documentacion-rc1`.
- `develop` y `origin/develop` coincidían; `main` remoto estaba en `3ed0623`.
- `git fetch origin --prune` eliminó únicamente la referencia remota antigua
  `origin/feature/fase3-cierre-integracion`.
- La rama documental contiene una simplificación útil de README y evidencia de Fase 3,
  pero también afirmaciones superadas por Fase 4. Se revisó manualmente y no se integró.
- La referencia histórica era 109 pruebas y 910 aserciones; se volvió a ejecutar.

## Líneas de trabajo

| Línea | Resultado de esta etapa |
| --- | --- |
| Seguridad | Dependencias parcheadas, seeders demo bloqueados fuera de local/testing, aprovisionamiento de evaluación con secretos externos, cabeceras HTTP y disco privado sin rutas públicas por defecto. |
| Integridad de pruebas | Conexión MySQL efectiva comprobada antes de `RefreshDatabase`. Pasaron 118 pruebas y 951 aserciones. |
| Calidad funcional | Validación de fechas añadida a ventas; contratos críticos y ownership conservados. |
| Rendimiento | Índices compuestos añadidos para consultas de pedidos y comisiones por fecha. |
| Producción | Guía reproducible, variables y checklist preparados sin elegir proveedor ni publicar. |
| Respaldo | Dump sintético generado, restaurado y comparado en dos bases desechables. |
| Documentación | Plan, matriz, defectos, despliegue, seguridad, restauración y changelog actualizados. |

## Criterios de salida

- [x] Ningún P0 o P1 conocido queda abierto en el código auditado.
- [x] Auditorías Composer y npm sin avisos conocidos al 30 de noviembre de 2026.
- [x] Suite completa, build y rutas verificados.
- [x] Procedimiento de respaldo/restauración ejecutado con datos sintéticos.
- [x] Mecanismo de cuentas de evaluación sin contraseñas versionadas.
- [x] Estrategia de despliegue documentada y neutral respecto del proveedor.
- [ ] Revisión visual responsive en navegador disponible.
- [ ] Validación manual del entorno HTTPS real, correo, permisos y almacenamiento persistente.
- [x] Railway definido como destino de staging.
- [ ] Crear y configurar el proyecto Railway tras revisión del PR de infraestructura.
- [x] Push y Pull Request autorizados para revisión.
- [ ] Merge y release final, sujetos a autorización posterior.

## Límites de esta etapa

El PR #23 se integró con el commit `b57b4be` y conserva los cinco commits originales.
La rama `feature/fase4-railway-deployment` implementa Docker, Apache, la configuración
IaC de staging y un workflow de pruebas con MySQL 8.4. El nuevo PR queda para revisión.
El despliegue y la validación visual en un navegador permanecen pendientes.
