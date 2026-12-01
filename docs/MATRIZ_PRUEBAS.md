# Matriz de pruebas

Este índice describe la cobertura por archivo. Para resultados y estado de casos
manuales, consultar la [matriz de Fase 4](FASE_4_MATRIZ_PRUEBAS.md).

PHPUnit fuerza MySQL y `dws_emprendelink_test`, también en CI. Antes de
`RefreshDatabase`, la clase base verifica `APP_ENV=testing`, el motor y el nombre
efectivo de la conexión. Configure siempre un servidor MySQL de pruebas y revise
`DB_URL` y la caché de configuración al diagnosticar una conexión inesperada.

| Archivo | Cobertura real |
| --- | --- |
| `tests/Unit/BusinessRulesTest.php` | Cálculo y redondeo de comisión; matriz aprobada de estados |
| `tests/Feature/AuthenticationAuthorizationTest.php` | Registro de cliente, login válido/inválido, redirección por rol, cuenta suspendida, logout, middleware y acceso cruzado a pedidos |
| `tests/Feature/CatalogProfileOwnershipTest.php` | Visibilidad del catálogo, filtro por negocio, protección de perfil, CRUD/ownership de categorías y negocio, MIME inválido y acceso al carrito |
| `tests/Feature/CartCheckoutTest.php` | Operaciones del carrito, disponibilidad, varios negocios, snapshots del usuario, precio/subtotal servidor, detalles, dirección, idempotencia y rollback |
| `tests/Feature/OrderCommissionTest.php` | Flujo e historial, snapshot obligatorio, comisión idempotente, suma mensual exacta, separación por negocio/período, bloqueo del mes actual, pago atómico completo, terminalidad, cambio de año, rutas eliminadas y permisos |
| `tests/Feature/AdministrationAndMediaTest.php` | Separación cuenta/negocio, alta de emprendedor, estado y cambio de plan, slugs, límites, suspensión, consultas admin y reemplazo de archivos |
| `tests/Feature/DatabaseIntegrityTest.php` | Claves foráneas, negocio único por usuario, comisión única y FK de categoría |
| Suites `AdminReportTest`, `EntrepreneurReportTest` y `EntrepreneurReportStatusFilterTest` | Filtros, indicadores, exportaciones PDF/XLSX y aislamiento de negocio |
| Suites `DemoShowcaseSeederTest` y `ProductionSeederSafetyTest` | Datos sintéticos, idempotencia y restricción de seeders demo en producción |
| `tests/Feature/SecurityHeadersTest.php` | Cabeceras defensivas, HSTS y confianza acotada en el proxy |

Comando:

```bash
php artisan test
```

Si se usa `RefreshDatabase`, nunca se debe cambiar `DB_DATABASE` de PHPUnit a la base normal. Las pruebas de archivos emplean `Storage::fake('public')` y no escriben en el almacenamiento real.
