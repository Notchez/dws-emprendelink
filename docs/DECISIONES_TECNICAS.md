# Decisiones técnicas · Fases 2 a 4

Este documento registra acuerdos y asuntos pendientes que afectan contratos compartidos.

Las decisiones históricas conservan su numeración. Consulte el
[modelo vigente](MODELO_NEGOCIO.md) y la [guía de transferencia](FASE_4_HANDOFF.md)
para el estado operativo y la asignación actual.

Una propuesta no debe implementarse como si ya estuviera aprobada.

## DT-01 — Plantilla visual

Estado: acordado.

Usar AdminLTE 4 con Blade y Vite.

Mantener un layout compartido y componentes reutilizables para formularios, tablas, navegación, mensajes y estados vacíos.

## DT-02 — Paleta y tipografía

Estado: confirmado en el Documento Maestro.

Referencia visual: páginas 44 a 61.

Paleta de la página 44:

| Uso              | Valor     |
| ---------------- | --------- |
| Primario         | `#2563EB` |
| Primario claro   | `#EFF6FF` |
| Texto principal  | `#111827` |
| Texto secundario | `#6B7280` |
| Bordes           | `#D1D5DB` |
| Fondo            | `#F8FAFC` |
| Superficies      | `#FFFFFF` |

Tipografía: Inter.

Centralizar los estilos en `resources/css/adminlte.css`.

## DT-03 — Usuarios, roles y suspensión

Estado: resuelto por DT-12.

El Diccionario referencia usuarios, pero no define completamente su tabla.

Laravel incluye la tabla `users`.

Decisión implementada:

- Mantener `users`.
- Agregar el campo `rol` con Enum para `admin`, `emprendedor` y `cliente`.
- Agregar un campo de estado de cuenta.
- Conectar `emprendimientos.usuario_id` con la tabla de usuarios adoptada.
- Restringir a un emprendimiento por usuario.

Responsables: integrantes 1, 2 y 3.

El acuerdo debe reflejarse en migraciones, modelos, middleware, Policies, seeders y documentación.

## DT-04 — Transiciones de pedidos

Estado: resuelto por DT-12.

Estados presentes en el Diccionario:

- Pendiente.
- Confirmado.
- En preparación.
- Listo.
- Entregado.
- Cancelado.

La matriz aprobada define:

- Qué transiciones están permitidas.
- Desde qué estados puede cancelarse.
- Si Entregado es un estado terminal.
- Qué debe ocurrir ante un reintento del mismo cambio.
- Qué información se registra en el historial.

No asumir que todas las combinaciones son válidas.

Responsables: integrantes 1 y 5.

## DT-05 — Generación de comisiones y cierre mensual

Estado: resuelto por DT-12.

El Diccionario indica:

- `comision_plataforma` se calcula al entregar.
- La comisión se registra cuando el pedido pasa a Entregado.

Reglas confirmadas para la implementación:

- Generar una sola comisión por pedido.
- Conservar monto base y porcentaje aplicado.
- Conservar el resultado histórico.
- Evitar recalcular una comisión pasada usando un porcentaje nuevo.

Decisión aplicada:

- Solo se cancela antes de Entregado.
- Entregado es terminal y genera una comisión pendiente.
- La comisión individual es un detalle contable del pedido, no una unidad de pago.
- `EstadoCuenta` consolida la suma de las comisiones de un emprendimiento por mes.
- El admin paga el período mensual completo una vez que está cerrado; no existen pagos parciales ni anulaciones.
- El pago mensual es terminal y actualiza el estado de cuenta y todas sus comisiones en una sola transacción.

No inventar ese comportamiento a partir del nombre de un estado.

Responsables: integrantes 1, 2 y 5.

## DT-06 — Datos del cliente

Estado: resuelto por DT-12.

El Diccionario establece:

- Nombre del cliente.
- Teléfono del cliente.
- Modalidad de entrega.
- Dirección cuando corresponda.

Se conservan correo y notas como snapshots del pedido, según DT-12.

Responsables: integrantes 2 y 5.

## DT-07 — Identificación pública y reintentos de pedidos

Estado: resuelto por DT-12.

Los requerimientos exigen:

- Identificador único de pedido.
- Confirmación.
- Consulta de estado.
- Prevención de duplicados ante reenvíos.

Contrato implementado:

- Formato del identificador público.
- Información que puede exponerse en la consulta pública.
- Mecanismo para evitar enumeración de pedidos.
- Campo o mecanismo de idempotencia.
- Restricciones e índices necesarios.

Responsables: integrantes 2, 3 y 5.

## DT-08 — Restricciones adicionales

Estado: resuelto por DT-12.

Revisar restricciones para:

- Unicidad de comisión por pedido.
- Relación usuario-emprendimiento.
- Suscripción activa aplicable.
- Identificador público del pedido.
- Prevención de solicitudes duplicadas.

Las restricciones deben responder a reglas del proyecto y quedar documentadas.

Responsables: integrantes 1 y 2, con el dueño de cada módulo.

## DT-09 — Script SQL y recuperación

Estado histórico: acordado como entregable de Fase 2. Para la Fase 4 rigen DT-14,
el [procedimiento de respaldo](RESTAURACION_BD.md) y la asignación de la
[transferencia final](FASE_4_HANDOFF.md).

El Integrante 2 entregará:

- Script de creación o respaldo MySQL.
- Datos de demostración sintéticos.
- Instrucciones de importación.
- Verificación de correspondencia con las migraciones.

El respaldo no debe contener información personal real ni secretos.

## DT-10 — Indicadores y gráficos

Estado: alcance visual acordado.

Preparar la estructura de AdminLTE durante Fase 2.

Los indicadores funcionales deben consultar datos reales.

Los gráficos, reportes y exportaciones se implementarán cuando estén priorizados y sus fuentes de datos estén disponibles.

## DT-11 — Registro de cambios

Cada nuevo acuerdo debe incluir:

- Identificador.
- Tema.
- Estado.
- Decisión.
- Motivo.
- Responsables.
- Archivos o módulos afectados.
- Fecha de confirmación.

Mantener trazabilidad cuando una decisión cambie.

## DT-12 — Contratos funcionales de la reconstrucción

Estado: contrato vigente. Se aprobó durante la reconstrucción funcional.

Decisión confirmada el 16 de octubre de 2026:

- Mantener la tabla `users` y los roles `admin`, `emprendedor` y `cliente` mediante un backed Enum.
- Usar `estado` para bloquear cuentas suspendidas, incluso cuando ya exista una sesión.
- Permitir como máximo un emprendimiento por usuario emprendedor mediante la restricción única de `emprendimientos.usuario_id`.
- El registro público crea solamente clientes; los emprendedores son creados por administración junto con su negocio y plan dentro de una transacción.
- Asociar cada pedido al cliente autenticado y conservar snapshots de sus datos de contacto.
- Un carrito con varios negocios produce un pedido por emprendimiento dentro de una sola transacción.
- Aplicar la matriz `Pendiente -> Confirmado/Cancelado`, `Confirmado -> En preparación/Cancelado`, `En preparación -> Listo/Cancelado`, `Listo -> Entregado/Cancelado`; Entregado y Cancelado son terminales.
- Generar una sola comisión al llegar a Entregado y recalcular su estado de cuenta mensual. Al ser Entregado terminal, no existe una anulación posterior de la comisión.
- Exigir el snapshot de plan y porcentaje creado en checkout antes de entregar; nunca reconstruirlo con el plan actual.
- Conservar en el pedido el plan, nombre y porcentaje aplicados para evitar recálculos retroactivos.
- Mantener UUID y tokens para garantías técnicas e idempotencia; mostrar `Pedido #ID` como referencia visible y proteger cada consulta mediante autenticación y Policies.

Motivo: estas reglas fueron autorizadas expresamente para completar el flujo de los cuatro actores y cerrar los contratos que figuraban como pendientes en DT-03 a DT-08.

Módulos afectados: usuarios, autenticación, emprendimientos, carrito, pedidos, historial, comisiones, migraciones, middleware, Policies y seeders.

## DT-13 — Exportaciones de reportes en PDF y Excel

Estado: vigente desde Fase 3.

Decisión confirmada el 29 de octubre de 2026:

- Incorporar `barryvdh/laravel-dompdf` (`^3.1`, licencia MIT sobre `dompdf/dompdf` LGPL-2.1) para la generación de reportes en PDF y `phpoffice/phpspreadsheet` (`^5.10`, licencia MIT) para la exportación tabular en formato XLSX.
- Exigir y declarar explícitamente en el entorno local y en Integración Continua las extensiones PHP requeridas por ambas librerías: `gd`, `zip`, `dom`, `xml`, `xmlreader`, `xmlwriter`, `simplexml`, `libxml`, `iconv`, `zlib`, `ctype`, `filter` y `mbstring`.
- Construir las exportaciones del emprendedor a partir del mismo resultado de `EntrepreneurReportService::report()` utilizado en pantalla, sin recalcular totales por separado ni incluir gráficos embebidos dentro de los archivos descargables.
- Escribir explícitamente como texto (`DataType::TYPE_STRING`) cualquier cadena controlada por usuarios en celdas de Excel para impedir la inyección de fórmulas (`=`, `+`, `-`, `@`), conservando importes y cantidades como valores numéricos.
- El requisito de plataforma se alineó en `composer.json` a PHP `^8.4.1`, mínimo efectivo del lockfile; CI y el entorno de cierre usan PHP 8.5.

Motivo: cubrir las exportaciones PDF y Excel requeridas en Fase 3 (DWS-F3-06, INT-15) con paquetes compatibles con PHP 8.4/8.5, verificables automáticamente en PHPUnit y reutilizables sin duplicar consultas de negocio.

Responsables: responsable de Base de Datos y Reportes del Emprendedor, en coordinación con mantenimiento de dependencias compartidas.

Archivos o módulos afectados: `composer.json`, `composer.lock`, `.github/workflows/pruebas-laravel.yml`, `docs/INSTALACION_LOCAL.md`, `docs/RUTAS.md`, `app/Services/Reports/`, `app/Http/Controllers/Emprendedor/ReportController.php`, `routes/entrepreneur.php` y `resources/views/entrepreneur/reports/`.

## DT-14 — Seeders y datos de evaluación para producción

Estado: acordado para Fase 4.

Decisión confirmada el 30 de noviembre de 2026:

- `DatabaseSeeder` solo crea cuentas y datos demo en `local/testing`.
- Los seeders con contraseña conocida rechazan ejecución directa fuera de esos entornos.
- `EvaluationSeeder` exige habilitación explícita y contraseñas externas diferentes de
  al menos 12 caracteres; su conjunto sintético es idempotente.
- No se cambia `APP_ENV` a `local` para desplegar datos.
- El respaldo sintético se genera y restaura en bases desechables y no se versiona.

Motivo: impedir credenciales conocidas en producción y ofrecer un procedimiento de
evaluación y recuperación reproducible sin secretos en el repositorio.
