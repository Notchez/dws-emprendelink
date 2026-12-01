# Fase 4 — Plan de cierre y preparación para producción

- **Proyecto** EmprendeLink DWS901
- **Fecha objetivo** 5 de diciembre de 2026
- **Base técnica verificada** `develop` en `acffcea2f86f6f4518ae3d0f735f1cba6390ed5f`

## Objetivo

Completar el cierre técnico de la Release Candidate y transferir al equipo el
despliegue, la validación en Railway y la entrega académica.

## Integración del cierre técnico

- El 30 de noviembre de 2026 se integró el [PR #23](https://github.com/Notchez/dws-emprendelink/pull/23)
  en `b57b4be`, con los cinco commits de producción y la regresión de 118 pruebas
  y 951 aserciones.
- Ese día se integró el [PR #24](https://github.com/Notchez/dws-emprendelink/pull/24)
  en `acffcea`, con Docker, Apache, IaC para Railway y cobertura adicional del proxy.
- [CI Laravel](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769324)
  y [CI Docker](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769412)
  pasaron en el commit integrado. La última suite local pasó con 120 pruebas y
  961 aserciones.
- Las ramas remotas de los dos PR ya no están activas. `develop` es la rama
  preparada para desplegar y `main` conserva la RC histórica de Fase 3.

## Líneas de trabajo

| Línea | Resultado de esta etapa |
| --- | --- |
| Seguridad | Dependencias parcheadas, seeders demo bloqueados fuera de local/testing, aprovisionamiento de evaluación con secretos externos, cabeceras HTTP y disco privado sin rutas públicas por defecto. |
| Integridad de pruebas | Conexión MySQL efectiva comprobada antes de `RefreshDatabase`. Resultados por etapa en la [matriz de Fase 4](FASE_4_MATRIZ_PRUEBAS.md). |
| Calidad funcional | Validación de fechas añadida a ventas; contratos críticos y ownership conservados. |
| Rendimiento | Índices compuestos añadidos para consultas de pedidos y comisiones por fecha. |
| Infraestructura | Imagen PHP 8.5.13 probada en CI, Apache, pre-deploy, volumen de imágenes y configuración IaC de staging. |
| Respaldo | Dump sintético generado, restaurado y comparado en dos bases desechables. |
| Documentación | Plan, matriz, defectos, despliegue, seguridad, restauración y changelog actualizados. |

## Preparación técnica completada

- [x] Ningún P0 o P1 conocido queda abierto en el código auditado.
- [x] Auditorías Composer y npm sin avisos conocidos al 30 de noviembre de 2026.
- [x] Suite completa, build y rutas verificados.
- [x] Procedimiento de respaldo/restauración ejecutado con datos sintéticos.
- [x] Mecanismo de cuentas de evaluación sin contraseñas versionadas.
- [x] Imagen Docker y smoke tests con MySQL 8.4 aprobados en CI.
- [x] Despliegue de Railway documentado con configuración IaC y lista de variables.
- [x] Transferencia de responsabilidades y criterios de aceptación documentados.

## Pendientes del equipo

- [ ] Integrar el PR documental después de su revisión y autorización.
- [ ] Configurar Railway, publicar, probar restauración de sus respaldos y verificar
  HTTPS, proxy, cookies y persistencia en el entorno real.
- [ ] Aprovisionar cuentas de evaluación y documentar pruebas por rol, reportes y
  responsive en navegador.
- [ ] Completar Trello, matrices, respaldo entregable, manuales, Release Notes y PDF.
- [ ] Publicar la release final con autorización, realizar la entrega académica y
  efectuar la defensa.

Las responsabilidades y la evidencia requerida están en la
[guía de transferencia](FASE_4_HANDOFF.md).
