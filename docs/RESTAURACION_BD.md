# Respaldo y restauración de base de datos

Las migraciones de Laravel son la fuente vigente del esquema. El dump histórico
`database/script/dump-emprendelink-202610022221.sql` corresponde a una versión anterior
y se conserva solo como evidencia histórica; no debe instalarse ni restaurarse como
respaldo actual.

## Procedimiento sintético reproducible

Requisitos: MySQL 8 con `mysql` y `mysqldump` en `PATH`, PHP del proyecto, dependencias
Composer instaladas y una conexión local con permiso para crear las dos bases
desechables.

```powershell
.\scripts\validate-synthetic-backup.ps1
```

El script:

1. solo acepta una base origen con sufijo `_backup_source` y una restauración con
   sufijo `_restore_testing`;
2. genera nombres únicos por defecto y aborta si alguna de las bases ya existe;
3. ejecuta todas las migraciones y seeders sintéticos en `APP_ENV=testing`;
4. genera `storage/app/backups/emprendelink-synthetic.sql` sin versionarlo;
5. restaura el archivo en la segunda base;
6. compara conteos de tablas críticas y comprueba referencias huérfanas;
7. elimina en `finally` únicamente las bases creadas por esta ejecución, salvo
   que se use `-KeepDatabases` para diagnóstico.

La contraseña MySQL se obtiene del proceso o `.env`, se entrega mediante `MYSQL_PWD` y
no se imprime ni se escribe en el dump.

## Resultado real del 30 de noviembre de 2026

La ejecución final incluyó 18 migraciones y produjo los mismos conteos tras restaurar:

| Tabla | Registros restaurados |
| --- | ---: |
| `users` | 9 |
| `planes` | 4 |
| `emprendimientos` | 4 |
| `productos` | 18 |
| `pedidos` | 21 |
| `detalle_pedidos` | 42 |
| `historial_estados` | 66 |
| `comisiones` | 15 |
| `estados_cuenta` | 15 |

Las referencias críticas verificadas no contenían huérfanos. Las bases temporales se
eliminaron y el dump quedó localmente bajo `storage/app/backups`.

## Restauración manual en una base aislada

Confirme primero que el destino es nuevo, vacío y desechable:

```powershell
mysql --host=HOST --port=3306 --user=USUARIO -e "CREATE DATABASE nombre_restore_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql --host=HOST --port=3306 --user=USUARIO nombre_restore_testing < storage/app/backups/emprendelink-synthetic.sql
```

No incluya la contraseña en la línea de comandos. Use un mecanismo seguro del cliente
MySQL o una variable temporal y elimínela al terminar.

## Producción

El dump sintético valida el procedimiento, no sustituye un respaldo de producción. Para
datos reales use backups cifrados del proveedor o `mysqldump --single-transaction`, con
retención, acceso restringido y una restauración periódica en otro servidor o base
aislada. Verifique el respaldo antes de `php artisan migrate --force`.

Nunca ejecute `migrate:fresh`, `migrate:refresh`, `db:wipe`, el script sintético ni una
restauración sobre una base con información que deba conservarse.
