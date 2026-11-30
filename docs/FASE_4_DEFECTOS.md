# Fase 4 — Defectos confirmados

P0 identifica un riesgo crítico de seguridad, datos o entrega; P1 un defecto funcional
o de seguridad importante; P2 una mejora de calidad, rendimiento u operación.

| ID | Prioridad | Problema confirmado | Corrección o decisión | Estado y evidencia |
| --- | --- | --- | --- | --- |
| F4-001 | P0 | `composer audit` reportó 6 avisos en Laravel y Symfony. | Lockfile actualizado a Laravel 12.74.0 y parches Symfony compatibles. | Resuelto; `composer audit` sin avisos. |
| F4-002 | P0 | `DatabaseSeeder` invocaba cuentas con contraseña conocida incluso si se ejecutaba en producción. | Datos demo condicionados a `local/testing`; `UserSeeder` y `DemoDataSeeder` rechazan ejecución directa fuera de esos entornos. | Resuelto; `ProductionSeederSafetyTest`. |
| F4-003 | P0 | El guard de PHPUnit comprobaba la base después de `parent::setUp()`, demasiado tarde para `RefreshDatabase`. | Comprobar la conexión efectiva antes de `RefreshDatabase` y alinear el nombre de la base en PHPUnit y CI. | Resuelto. Suite local ejecutada sobre `dws_emprendelink_test`. |
| F4-004 | P1 | El disco privado local publicaba rutas temporales GET/PUT aunque la aplicación no las usa. | `FILESYSTEM_LOCAL_SERVE=false` por defecto. | Resuelto; inventario final bajó de 69 a 67 rutas. |
| F4-005 | P1 | La pantalla de ventas aceptaba fechas sin Form Request y no mostraba errores. | `FilterSalesRequest` y mensajes visibles añadidos. | Resuelto; caso negativo automatizado. |
| F4-006 | P2 | Consultas de reportes no tenían índices compuestos por negocio/estado y fecha. | Tres índices acotados para pedidos y comisiones. | Resuelto; `DatabaseIntegrityTest`. |
| F4-007 | P2 | Las respuestas web no declaraban cabeceras defensivas básicas. | Middleware con `nosniff`, `DENY`, Referrer-Policy, Permissions-Policy y HSTS condicional. | Resuelto; `SecurityHeadersTest`. |
| F4-008 | P2 | El respaldo SQL histórico no incluía todas las migraciones vigentes ni tenía restauración demostrada. | Script reproducible genera y valida un dump sintético fuera de Git. | Resuelto; restauración con 18 migraciones y conteos coincidentes. |
| F4-009 | P2 | `pint --test` global detecta deuda de formato heredada en numerosos archivos. | Los archivos tocados sí quedaron conformes; se evitó un reformateo masivo sin relación funcional. | Pendiente no bloqueante. |
| F4-010 | P2 | No fue posible ejecutar revisión visual responsive/E2E. | Se intentó conectar el navegador integrado, pero no había instancias disponibles. | Pendiente manual; no aprobado. |
| F4-011 | P1 | GitHub Actions no ejecutaba `npm audit` explícito ni comprobaba requisitos de plataforma después de instalar Composer. | Se añadieron ambos pasos al workflow. | Resuelto; YAML revisado y comandos equivalentes aprobados localmente. |
| F4-012 | P1 | El runtime PHP usado localmente no alcanza el parche de seguridad recomendado para desplegar. | La revisión final usó PHP 8.5.12 de Herd. Producción debe usar 8.4.28, 8.5.13 o un parche posterior compatible. | Pendiente de infraestructura. |

No se registraron defectos inventados ni observaciones atribuidas al docente.
