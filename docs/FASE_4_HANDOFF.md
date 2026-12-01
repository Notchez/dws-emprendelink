# Transferencia final de Fase 4 · EmprendeLink DWS901

## Estado del proyecto

La preparación técnica está completa en `develop`, con base verificada en
`acffcea`. Los PR #23 y #24 integraron el cierre de producción y la infraestructura
de Railway. `main` conserva la Release Candidate histórica de Fase 3 en `3ed0623`.
El equipo aún debe publicar la aplicación, generar evidencias del entorno real y
completar la entrega académica.

EmprendeLink incluye catálogo público, registro y roles, administración de
usuarios, negocios y planes, gestión de productos e imágenes, carrito y checkout
por negocio, seguimiento de pedidos, comisiones mensuales y reportes con PDF/XLSX.
Usa Laravel 12.74.0, MySQL 8, Blade, AdminLTE 4, Bootstrap, Chart.js y Vite.
La imagen combina PHP 8.5.13, Apache, Composer 2 y activos compilados con Node 24.

La regresión local del 30 de noviembre de 2026 aprobó **120 pruebas y 961
aserciones** sobre MySQL aislado. Composer y npm no reportaron avisos en esa
ejecución. CI aprobó Laravel y la imagen Docker sobre el commit integrado. Las
pruebas cubren aislamiento por rol, CSRF, seeders, persistencia y validación del
proxy simulado. La configuración del dominio, las cookies, HSTS y los permisos
del servidor real se comprueban después de desplegar.

## Evidencias de referencia

| Evidencia | Referencia |
| --- | --- |
| Código y rama de despliegue | [Repositorio](https://github.com/Notchez/dws-emprendelink) y [develop](https://github.com/Notchez/dws-emprendelink/tree/develop) |
| Cierre de producción | [PR #23](https://github.com/Notchez/dws-emprendelink/pull/23) y [merge `b57b4be`](https://github.com/Notchez/dws-emprendelink/commit/b57b4be8bcd020b11192140e24f33dd0c64d5d18) |
| Infraestructura de Railway | [PR #24](https://github.com/Notchez/dws-emprendelink/pull/24) y [merge `acffcea`](https://github.com/Notchez/dws-emprendelink/commit/acffcea2f86f6f4518ae3d0f735f1cba6390ed5f) |
| Regresión posterior a la integración | [GitHub Actions · Laravel](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769324) |
| Contenedor posterior a la integración | [GitHub Actions · Docker](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769412) |
| Versión estable histórica | [Release Candidate v1.0.0-rc.1](https://github.com/Notchez/dws-emprendelink/releases/tag/v1.0.0-rc.1) y [commit `3ed0623`](https://github.com/Notchez/dws-emprendelink/commit/3ed062322a023e246546ed9a5b6e733fd3954042) |
| Resultados y cambios | [Matriz de pruebas](FASE_4_MATRIZ_PRUEBAS.md), [defectos](FASE_4_DEFECTOS.md), [plan](FASE_4_PLAN.md) y [changelog](../CHANGELOG.md) |
| Contratos y operación | [Arquitectura](ARQUITECTURA.md), [modelo de negocio](MODELO_NEGOCIO.md), [roles](ROLES_PERMISOS.md), [seguridad](SEGURIDAD_PRODUCCION.md) y [respaldo y restauración](RESTAURACION_BD.md) |

## Orden de despliegue

Usar [DEPLOYMENT.md](DEPLOYMENT.md#staging-en-railway) como runbook, incluida su
tabla de variables, sus pasos de respaldo y su procedimiento de rollback.

1. Crear la cuenta y el proyecto EmprendeLink en Railway con acceso para el equipo responsable.
2. Crear y seleccionar el entorno `staging`.
3. Configurar MySQL 8.4 con red privada, credenciales distintas y su propio volumen.
4. Crear el servicio web **EmprendeLink**.
5. Generar el dominio HTTPS del servicio web y verificar su puerto objetivo.
6. Generar y guardar una `APP_KEY` única y persistente para el entorno.
7. Cargar las variables web y las referencias privadas a MySQL según la tabla del runbook.
8. Configurar el volumen en `/var/www/html/storage/app/public` con una réplica.
9. Configurar migraciones en pre-deploy y health check `/up`. Revisar el plan IaC antes de aplicarlo.
10. Vincular el repositorio, elegir `develop` y habilitar **Wait for CI**.
11. Desplegar el commit aprobado y verificar `/up`, catálogo, migraciones y logs.
12. Aprovisionar planes y, si corresponde, cuentas de evaluación mediante SSH y secretos temporales.
13. Verificar cliente, emprendedor y administrador, incluidos los límites de acceso de cada rol.
14. Ejecutar las pruebas finales, registrar evidencias reales y completar las matrices y manuales.

## Responsabilidades y aceptación

| Integrante | Trabajo | Criterio de aceptación |
| --- | --- | --- |
| 1 | **Cierre técnico completado.** Código, pruebas automatizadas, seguridad de aplicación, Docker, CI y documentación de transferencia. | Los merges y los workflows de la base técnica son trazables. Los documentos contienen los procedimientos y evidencias necesarios para continuar. |
| 2 | Railway, MySQL, almacenamiento, HTTPS y despliegue. | `develop` desplegado con MySQL privado, migraciones aplicadas y dominio HTTPS. El catálogo y `/up` responden, y una imagen sobrevive al redespliegue. Backups y procedimiento de recuperación comprobados en un destino aislado. |
| 3 | Seguridad del entorno, cuentas de evaluación, roles, permisos y matriz de credenciales. | Los tres roles funcionan y se rechazan accesos ajenos. Cookies y proxy se verifican en la URL real. Las cuentas se aprovisionan por el flujo explícito y la matriz apunta a un canal privado para los secretos. |
| 4 | Manual de usuario, capturas, responsive y validación visual. | Manual y capturas corresponden al despliegue real. INT-16 queda registrado con navegador, resoluciones y resultados de navegación. |
| 5 | Manual técnico final, matriz de pruebas, respaldo SQL, validación de reportes y Trello. | Manual reproducible con la configuración real sin secretos. Matriz con fecha, entorno y evidencia por caso. PDF/XLSX coinciden con filtros y totales. Respaldo sintético revisado y restaurado en una base desechable. Trello refleja el estado real. |
| 6 | Consolidación del PDF, release, entrega académica y coordinación de la defensa. | PDF consolidado con enlaces comprobados. Release Notes y release final autorizadas, entrega registrada y demostración coordinada con los flujos verificados. |

Dependencia para la entrega. El integrante 2 proporciona la URL al 3, 4 y 5. Estos
entregan sus evidencias al integrante 6 para consolidar el PDF, la entrega y la defensa.

## Inventario de la entrega académica

| Entregable | Estado al transferir |
| --- | --- |
| Aplicación publicada y funcional | Pendiente de Railway y de la validación real. |
| URL pública | Pendiente del dominio de Railway. |
| Repositorio actualizado | Código integrado en `develop`. Transferencia documental sujeta a revisión. |
| Product Backlog de Trello | El equipo debe compartir el enlace real y actualizar los ítems. |
| Matriz de credenciales | Pendiente del aprovisionamiento. Distribución privada. |
| Matriz de pruebas | Evidencia local y CI disponible. Completar navegador y Railway. |
| Registro de defectos y correcciones | [Disponible](FASE_4_DEFECTOS.md). Añadir hallazgos reales de staging. |
| Respaldo SQL actualizado | Sintético generado y restaurado. [Obtención y revisión](RESTAURACION_BD.md#obtener-el-sql-entregable). |
| Manual de usuario | Pendiente, con capturas reales tras el despliegue. |
| Manual técnico | Pendiente de consolidar usando las guías del repositorio. |
| Release Notes | Pendientes. Usar [Unreleased en el changelog](../CHANGELOG.md) como base. |
| PDF final | Pendiente de consolidar con evidencias y enlaces reales. |
| Defensa virtual y demostración | Pendientes de coordinación y ejecución. |

## Límites de la transferencia

- Railway aún no está configurado ni desplegado. Quedan pendientes la verificación
  del proxy real y las evidencias visuales del entorno publicado.
- Aún no se han creado cuentas de evaluación en producción. Compartir credenciales,
  tokens y claves mediante mecanismos privados. Usar referencias en Trello, Git,
  capturas y el PDF.
- La defensa y la entrega académica siguen pendientes. La Fase 4 continúa en
  `Unreleased` y la RC histórica es la última release publicada en GitHub.
- Las pruebas de CI y la restauración sintética respaldan el cierre técnico.
  Los documentos finales deben incorporar resultados observados en el entorno real.
