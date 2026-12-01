# EmprendeLink

EmprendeLink es una aplicación web académica de DWS901 para publicar catálogos,
gestionar pedidos y consultar ventas, planes y comisiones. El catálogo es público; el
carrito, checkout y seguimiento de pedidos requieren una cuenta activa con rol cliente.

## Estado del proyecto

**La preparación técnica de Fase 4 está completa.** El cierre de producción y la
infraestructura de Railway quedaron integrados en [develop](https://github.com/Notchez/dws-emprendelink/tree/develop)
mediante los [PR #23](https://github.com/Notchez/dws-emprendelink/pull/23) y
[#24](https://github.com/Notchez/dws-emprendelink/pull/24). Esa es la rama preparada
para desplegar. Railway, las pruebas sobre el dominio real y la entrega académica
siguen pendientes. `main` conserva la [Release Candidate histórica v1.0.0-rc.1](https://github.com/Notchez/dws-emprendelink/releases/tag/v1.0.0-rc.1).

La verificación local del 30 de noviembre de 2026 ejecutó 120 pruebas y 961 aserciones
satisfactorias sobre MySQL aislado. Composer y npm no reportaron avisos de seguridad y
Vite compiló 123 módulos.

En el commit de integración [`acffcea`](https://github.com/Notchez/dws-emprendelink/commit/acffcea2f86f6f4518ae3d0f735f1cba6390ed5f)
pasaron [CI Laravel](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769324)
y [CI Docker](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769412).

**Entrega al equipo.** Consulta la [guía de transferencia de Fase 4](docs/FASE_4_HANDOFF.md)
para continuar el despliegue, las validaciones y la entrega.

## Funcionalidad

- Autenticación con roles ADMIN, EMPRENDEDOR y CLIENTE.
- Administración de usuarios, emprendimientos, planes y estados de cuenta.
- Catálogo público, categorías, productos, imágenes y límites por plan.
- Carrito y checkout autenticado, transaccional e idempotente.
- Pedidos, historial de estados y comisiones históricas.
- Reportes de administrador y emprendedor con filtros, Chart.js, PDF y XLSX.
- Datos showcase reproducibles con pedidos históricos y SVG originales.

## Tecnología

- PHP `^8.4.1`, Laravel 12 y MySQL 8.
- Blade, Bootstrap 5, AdminLTE 4, Bootstrap Icons y Chart.js.
- Composer, Node.js, npm y Vite.
- PHPUnit 11 y GitHub Actions.

## Instalación local resumida

```powershell
composer install
npm ci
if (-not (Test-Path -LiteralPath '.env')) {
    Copy-Item -LiteralPath '.env.example' -Destination '.env'
    php artisan key:generate
}
```

Cree una base MySQL 8, configure sus variables `DB_*` en `.env` y ejecute:

```powershell
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run build
php artisan serve --no-reload
```

En `local` y `testing`, `DatabaseSeeder` instala planes, tres cuentas demo y datos
mínimos. En cualquier otro entorno solo instala planes; los seeders con contraseña
conocida rechazan además una invocación directa. La guía completa está en
[Instalación local](docs/INSTALACION_LOCAL.md).

## Datos locales de demostración

Las cuentas locales usan la contraseña conocida `password` y nunca deben utilizarse en
producción:

| Rol | Correo |
| --- | --- |
| Administrador | `admin@emprendelink.test` |
| Emprendedor | `emprendedor@emprendelink.test` |
| Cliente | `cliente@emprendelink.test` |

El escenario ampliado se carga manualmente solo en `local` o `testing`:

```powershell
php artisan db:seed --class="Database\Seeders\DemoShowcaseSeeder"
```

Para evaluación en otro entorno existe `EvaluationSeeder`. Requiere habilitación
explícita y tres contraseñas diferentes de al menos 12 caracteres suministradas mediante
variables de entorno; no contiene contraseñas de evaluación en el repositorio. Consulte
[Seguridad de producción](docs/SEGURIDAD_PRODUCCION.md).

## Pruebas y protección de datos

`phpunit.xml` fuerza MySQL y `dws_emprendelink_test`. `Tests\TestCase` comprueba el
entorno, el motor y el nombre efectivo de la conexión antes de habilitar
`RefreshDatabase`. GitHub Actions aprovisiona la misma base aislada.

```powershell
composer validate --strict
composer check-platform-reqs
composer audit
php artisan route:list
php artisan test
npm run build
npm audit
git diff --check
```

No ejecute `migrate:fresh`, `migrate:refresh`, `db:wipe` ni pruebas sobre una base que
contenga datos que deban conservarse.

## Respaldo sintético verificable

El procedimiento de Fase 4 crea dos bases desechables, genera un dump con datos
sintéticos, lo restaura, compara conteos y referencias y elimina ambas bases:

```powershell
.\scripts\validate-synthetic-backup.ps1
```

El dump resultante queda en `storage/app/backups` y no se versiona. Consulte
[Restauración de base de datos](docs/RESTAURACION_BD.md).

## Documentación

- [Plan de Fase 4](docs/FASE_4_PLAN.md)
- [Matriz de pruebas de Fase 4](docs/FASE_4_MATRIZ_PRUEBAS.md)
- [Defectos de Fase 4](docs/FASE_4_DEFECTOS.md)
- [Despliegue](docs/DEPLOYMENT.md)
- [Seguridad de producción](docs/SEGURIDAD_PRODUCCION.md)
- [Restauración de base de datos](docs/RESTAURACION_BD.md)
- [Arquitectura](docs/ARQUITECTURA.md)
- [Modelo de negocio](docs/MODELO_NEGOCIO.md)
- [Roles y permisos](docs/ROLES_PERMISOS.md)
- [Decisiones técnicas](docs/DECISIONES_TECNICAS.md)
- [Datos showcase](docs/DEMO_SHOWCASE.md)
- [Rutas](docs/RUTAS.md)
- [Plan histórico de Fase 3](docs/FASE_3_PLAN.md)
- [Matriz histórica de Fase 3](docs/FASE_3_MATRIZ_PRUEBAS.md)
- [Defectos históricos de Fase 3](docs/FASE_3_DEFECTOS.md)

## Docker y Railway

GitHub Actions construye la imagen de producción y prueba Apache y Laravel sobre
MySQL 8.4. Para repetir ese flujo en Linux con Docker, OpenSSL, curl y Python 3:

```bash
docker build -t emprendelink:ci .
bash scripts/test-docker.sh emprendelink:ci
```

La configuración de staging y el inventario de variables están en la
[guía de despliegue](docs/DEPLOYMENT.md#staging-en-railway).

## Exclusiones

El alcance no incluye pagos en línea, facturación fiscal, chat ni aplicación móvil
nativa.
