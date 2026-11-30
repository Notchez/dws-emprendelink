# Fase 4 — Matriz de pruebas y regresión

## Línea histórica del PR #23

Entorno local del 30 de noviembre de 2026: PHP 8.5.12, Laravel 12.74.0, MySQL 8,
Node.js 24.21.0 y npm 11.19.0.

| Verificación | Resultado real |
| --- | --- |
| `composer validate --strict` | Aprobado. |
| `composer check-platform-reqs` | Aprobado; extensiones requeridas disponibles. |
| `composer install --dry-run --no-interaction --no-scripts` | Aprobado; `vendor` coincide con `composer.lock`. |
| `composer audit` | Sin avisos de seguridad. |
| `npm ci` | 78 paquetes auditados; 0 vulnerabilidades. |
| `npm audit` | 0 vulnerabilidades. |
| `php artisan route:list` | 67 rutas; sin rutas de servicio del disco privado. |
| `php artisan test --compact` | 118 pruebas, 951 aserciones, 11.06 s. |
| `npm run build` | 123 módulos transformados en 761 ms. |
| `git diff --check` | Aprobado. |
| Pint en archivos modificados | Aprobado. |
| `pint --test` global | Fallido por formato heredado; P2 F4-009. |
| Respaldo y restauración | Aprobado con 18 migraciones y referencias críticas sin huérfanos. |

## Casos de integración

| ID | Módulo | Tipo | Evidencia automatizada | Estado |
| --- | --- | --- | --- | --- |
| INT-01 | Catálogo y filtros | Automatizada | `CatalogProfileOwnershipTest` | Aprobado |
| INT-02 | Registro, login y logout | Automatizada | `AuthenticationAuthorizationTest` | Aprobado |
| INT-03 | Perfil | Automatizada | `CatalogProfileOwnershipTest` | Aprobado |
| INT-04 | Carrito y checkout | Automatizada | `CartCheckoutTest` | Aprobado |
| INT-05 | Idempotencia de checkout | Automatizada | `CartCheckoutTest` | Aprobado |
| INT-06 | Pedidos propios y acceso cruzado | Automatizada | `AuthenticationAuthorizationTest` | Aprobado |
| INT-07 | Categorías | Automatizada | `CatalogProfileOwnershipTest` | Aprobado |
| INT-08 | Productos, imágenes y límites | Automatizada | `AdministrationAndMediaTest`, `CatalogProfileOwnershipTest` | Aprobado |
| INT-09 | Estados e historial | Automatizada | `OrderCommissionTest` | Aprobado |
| INT-10 | Ventas y comisiones | Automatizada | `OrderCommissionTest`, `EntrepreneurReportTest` | Aprobado |
| INT-11 | Administración | Automatizada | `AdministrationAndMediaTest` | Aprobado |
| INT-12 | Estados de cuenta | Automatizada | `OrderCommissionTest` | Aprobado |
| INT-13 | Roles, ownership y suspensión | Automatizada | `AuthenticationAuthorizationTest`, suites de reportes | Aprobado |
| INT-14 | Reportes y gráficos | Automatizada | `AdminReportTest`, `EntrepreneurReportTest` | Aprobado |
| INT-15 | PDF y XLSX | Automatizada | Suites de reportes; contenido, permisos y fórmula/HTML | Aprobado |
| INT-16 | Responsive y navegación visual | Manual/E2E | Navegador no disponible durante la ejecución | Pendiente |
| INT-17 | Integración, dependencias y build | Automatizada | Suite, Composer, npm, Vite y rutas | Aprobado |

## Casos de producción y operación

| ID | Comprobación | Tipo | Estado |
| --- | --- | --- | --- |
| PROD-01 | Seeders conocidos no crean cuentas en producción | Automatizada | Aprobado |
| PROD-02 | Aprovisionamiento de evaluación explícito, externo e idempotente | Automatizada | Aprobado |
| PROD-03 | Base PHPUnit aislada antes de migraciones | Configuración + suite | Aprobado |
| PROD-04 | Cabeceras HTTP defensivas | Automatizada | Aprobado |
| PROD-05 | Dump sintético, restauración y referencias críticas | Automatizada por script | Aprobado |
| PROD-06 | HTTPS, cookies seguras, permisos y almacenamiento del hosting real | Manual en producción | Pendiente |
| PROD-07 | Smoke test de los tres roles en URL final | Manual en producción | Pendiente |
| PROD-08 | CI audita Composer, plataforma y npm, compila Vite, ejecuta migraciones y PHPUnit, y prueba la imagen | Automatizada remota en `develop` | Aprobado en `acffcea`: [Laravel](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769324) y [Docker](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769412). |

Las pruebas manuales y de producción pendientes no se consideran aprobadas por la suite
local.

## Infraestructura Railway y última ejecución local

| Verificación | Evidencia y entorno |
| --- | --- |
| Regresión local del PR #24 | 120 pruebas, 961 aserciones, 11.27 s, PHP 8.5.12 y MySQL aislado. |
| Última regresión local, 30 de noviembre de 2026 | 120 pruebas, 961 aserciones, 11.24 s, sobre `acffcea` con cambios exclusivamente documentales, PHP 8.5.12 y `dws_emprendelink_test`. |
| Composer y npm en el cierre documental | Validación estricta y requisitos aprobados. Ambas auditorías sin avisos. Vite compiló 123 módulos en 845 ms. |
| Construcción de la imagen | Aprobada en [CI Docker sobre `acffcea`](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769412). Verificó extensiones, dependencias de producción, ausencia de `.env` y manifiesto Vite. Docker no estaba disponible localmente. |
| Pruebas HTTP Docker | Aprobadas en CI con MySQL 8.4 aislado. Incluyeron migraciones, Apache, `/up`, registro, login por rol, CSRF, HSTS con proxy simulado, cookies, protección de rutas internas y PDF/XLSX. Cuenta, producto e imagen persistieron al recrear el contenedor web. |
| Entorno Railway real | Pendientes el plan IaC con la cuenta de destino, el despliegue, la verificación de peer TLS, el dominio, los respaldos y la revisión visual. |
