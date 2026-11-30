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
- La suite creció de 109 pruebas/910 aserciones a 118 pruebas/951 aserciones.

### Operación y documentación

- Se añadió un procedimiento reproducible de backup y restauración sintética.
- GitHub Actions ahora comprueba plataforma y ejecuta `npm audit` explícitamente.
- Se documentaron despliegue, seguridad, matriz, defectos y plan de Fase 4.
- Se añadió una imagen de producción con PHP 8.5.13, Apache, Composer 2 y Vite
  compilado con Node 24, junto con pruebas de contenedor y un plan IaC de Railway.
- El proxy admite únicamente IP y CIDR explícitos para reconocer HTTPS. La suite
  local de esta etapa suma 120 pruebas y 961 aserciones.

## [1.0.0-rc.1] — 2026-11-08

- Release Candidate de Fase 3 con autenticación, catálogo, checkout, pedidos,
  comisiones, administración, reportes y exportaciones.
