# Changelog

Los cambios relevantes del proyecto se registran en este archivo.

## [Unreleased] — Fase 4

### Seguridad

- Se bloquearon los seeders con credenciales conocidas fuera de `local/testing`.
- Se añadió aprovisionamiento idempotente de evaluación con secretos externos.
- Se adelantó el guard de base de PHPUnit y se forzó su configuración aislada.
- Se desactivaron por defecto las rutas temporales del disco privado.
- Se añadieron cabeceras HTTP defensivas y HSTS condicional.
- Se actualizaron Laravel y Symfony a parches sin avisos conocidos en Composer.

### Calidad y rendimiento

- Se validaron los filtros de fecha de la pantalla de ventas.
- Se añadieron índices compuestos para reportes de pedidos y comisiones.
- La RC registró 109 pruebas y 910 aserciones. El cierre del PR #23 registró
  118 pruebas y 951 aserciones. El PR #24 añadió cobertura de proxy y alcanzó
  120 pruebas y 961 aserciones, confirmadas en la regresión documental.

### Operación y documentación

- Se añadió un procedimiento reproducible de backup y restauración sintética.
- GitHub Actions ahora comprueba plataforma y ejecuta `npm audit` explícitamente.
- Se documentaron despliegue, seguridad, matriz, defectos y plan de Fase 4.
- Se añadió una imagen de producción con PHP 8.5.13, Apache, Composer 2 y Vite
  compilado con Node 24, junto con pruebas de contenedor y un plan IaC de Railway.
- El proxy admite únicamente IP y CIDR explícitos para reconocer HTTPS. El
  aprovisionamiento de evaluación se mantiene separado del arranque.
- El 30 de noviembre de 2026 se integraron los PR [#23](https://github.com/Notchez/dws-emprendelink/pull/23)
  y [#24](https://github.com/Notchez/dws-emprendelink/pull/24). En `acffcea` pasaron
  [Laravel](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769324) y
  [Docker](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769412).
- Se documentó la [transferencia al equipo](docs/FASE_4_HANDOFF.md). El despliegue
  y la publicación de v1.0.0 siguen pendientes.

## [1.0.0-rc.1] — 2026-11-06

- Release Candidate de Fase 3 con autenticación, catálogo, checkout, pedidos,
  comisiones, administración, reportes y exportaciones.
  [Publicación oficial](https://github.com/Notchez/dws-emprendelink/releases/tag/v1.0.0-rc.1).
