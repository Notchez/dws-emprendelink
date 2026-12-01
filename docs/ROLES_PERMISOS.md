# Roles y permisos

Las comprobaciones se realizan en servidor mediante middleware, Form Requests, Policies y consultas restringidas. Ocultar un botón no concede ni revoca permisos.

| Acción | Visitante | Cliente | Emprendedor | Admin |
| --- | :---: | :---: | :---: | :---: |
| Consultar catálogo y detalle público | Sí | Sí | Sí | Sí |
| Registrarse como cliente / iniciar sesión | Sí | No | No | No |
| Usar carrito y checkout | No | Sí | No | No |
| Editar perfil de cliente | No | Propio | No | No |
| Consultar pedidos de cliente | No | Propios | No | Todos |
| Editar datos del negocio | No | No | Perfil de su negocio | Datos administrativos y plan |
| Administrar categorías y productos | No | No | De su negocio | No hay rutas admin para esta operación |
| Cambiar estado de pedido | No | No | De su negocio | Consulta global |
| Consultar ventas y comisiones | No | No | Propias | Todas |
| Consultar y exportar reportes | No | No | Solo su negocio | Globales y filtrados |
| Consultar la cuenta mensual | No | No | Propia | Todas |
| Marcar un mes cerrado como pagado | No | No | No | Sí, pago mensual completo |
| Gestionar usuarios y planes | No | No | No | Sí |

Reglas relevantes:

- `auth` exige sesión, `active` expulsa cuentas suspendidas y `role:*` restringe el área.
- El registro público ignora campos ajenos al contrato y siempre crea un cliente activo.
- Un cliente solo puede abrir pedidos asociados a su `cliente_id`.
- Un emprendedor solo puede modificar recursos cuyo emprendimiento le pertenece.
- El nombre, slug, plan y estado administrativo del emprendimiento son controlados por el admin; el emprendedor edita descripción, contacto y logo.
- El admin no puede suspender su propia cuenta desde el endpoint administrativo.
- Las comisiones individuales son detalles contables por pedido y no tienen acciones de pago.
- El emprendedor solo consulta sus estados de cuenta mensuales.
- El admin puede pagar un `EstadoCuenta` completo cuando el período ya cerró. No hay pagos parciales, anulaciones ni reapertura.
