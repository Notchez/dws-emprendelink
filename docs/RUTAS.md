# Rutas

Las rutas se cargan desde `routes/web.php` y se separan por módulo.

## Públicas y autenticación

| Método | URI | Nombre | Uso |
| --- | --- | --- | --- |
| GET | `/` | `home` | Redirección al catálogo |
| GET | `/up` | — | Health check de Laravel configurado en `bootstrap/app.php` |
| GET | `/catalogo` | `catalog.index` | Catálogo general y filtros |
| GET | `/catalogo/negocio/{emprendimiento:slug}` | `catalog.business` | Catálogo de un negocio por slug |
| GET | `/catalogo/productos/{producto}` | `catalog.show` | Detalle público |
| GET/POST | `/login` | `login`, `login.store` | Inicio de sesión |
| GET/POST | `/registro` | `register`, `register.store` | Registro de cliente |
| POST | `/logout` | `logout` | Cierre de sesión |

## Cliente

El grupo exige `auth`, `active` y `role:cliente`.

- `/carrito`: consulta, alta, cantidad, eliminación y vaciado.
- `/checkout`: formulario, creación y confirmación.
- `/pedidos` y `/pedidos/{pedido}`: pedidos propios.
- `/perfil`: consulta y actualización de nombre, teléfono y dirección.

## Emprendedor

Prefijo `/emprendedor`, nombre `entrepreneur.*`, middleware `auth`, `active` y `role:emprendedor`.

- Panel y negocio: `/emprendedor`, `/emprendedor/negocio`.
- Categorías: listado, creación, actualización y baja lógica.
- Productos: listado, alta, edición, activación/desactivación y baja lógica (`DELETE /emprendedor/productos/{producto}`).
- Pedidos: listado, detalle y transición de estado.
- Ventas y cuenta mensual: consultas del emprendimiento autenticado. `/emprendedor/comisiones` usa un selector `YYYY-MM` y no permite modificaciones.
- Reportes: `GET /emprendedor/reportes` (`entrepreneur.reports.index`) consulta indicadores, gráficos, pedidos por estado, ventas por período y ranking de productos del emprendimiento autenticado con filtros `desde`, `hasta` y `estado`; las rutas `/exportar/pdf` y `/exportar/excel` reutilizan los mismos filtros.

## Administración

Prefijo `/admin`, nombre `admin.*`, middleware `auth`, `active` y `role:admin`.

- Dashboard, usuarios y creación de emprendedor.
- Emprendimientos y asignación de plan.
- CRUD de planes sin borrado físico y endpoint dedicado de activación/desactivación.
- Consulta global de pedidos.
- `/admin/comisiones`: cargos mensuales consolidados por emprendimiento.
- `/admin/reportes`: indicadores, gráficos y filtros globales; `/admin/reportes/exportar/pdf` y `/admin/reportes/exportar/excel` generan los archivos con el mismo resultado filtrado.
- `PATCH /admin/estados-cuenta/{estadoCuenta}/pagar`: pago atómico de un mes cerrado completo.

No existe un endpoint para pagar o anular una comisión individual.

Ejecute `php artisan route:list` para el inventario exacto y sus middlewares.
