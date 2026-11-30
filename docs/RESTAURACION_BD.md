# Respaldo y restauración de base de datos

Las migraciones de Laravel son la fuente vigente del esquema. El dump histórico
`database/script/dump-emprendelink-202610022221.sql` corresponde a una versión anterior
y se conserva solo como evidencia histórica; no debe instalarse ni restaurarse como
respaldo actual.

## Procedimiento sintético reproducible

Requisitos: MySQL 8 con `mysql` y `mysqldump` en `PATH`, PHP del proyecto, dependencias
Composer instaladas y una conexión local con permiso para crear las dos bases
desechables. Ejecute desde la raíz del repositorio después de comprobar que
`DB_HOST` y las credenciales del proceso o `.env` apuntan a MySQL local.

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

## Obtener el SQL entregable

El archivo se obtiene de `storage/app/backups/emprendelink-synthetic.sql`. Si falta
en otro equipo, ese equipo puede generarlo con el script anterior, que incluye la
restauración de comprobación. Si PHP no está en `PATH`, indique el ejecutable con
`-PhpExecutable 'C:\ruta\a\php.exe'`.

Durante la transferencia se verificó que el archivo local existe (49 323 bytes) y
está excluido por Git. El SHA-256 de esa copia se puede contrastar con
`A47299B21C8F7DE39D47906B2D26079C61A8AA727B57FD50B3D083ECBB49C6E2`. Una nueva
generación puede producir un hash distinto. Los correos encontrados pertenecían al
dominio sintético `emprendelink.test`. El dump incluye hashes de cuentas demo y debe
usarse en entornos desechables. Antes de incluirlo en el paquete académico,
compruebe su procedencia, revise que no contenga datos reales ni secretos y ajústese
al canal de entrega acordado.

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

Desde la raíz del repositorio, use MySQL local y un nombre nuevo y desechable que
termine en `_restore_testing`. Si `CREATE DATABASE` falla porque ya existe, el
procedimiento se detiene antes de importar.

```powershell
mysql --host=127.0.0.1 --port=3306 --user=TU_USUARIO_LOCAL --password --execute="CREATE DATABASE emprendelink_handoff_restore_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if ($LASTEXITCODE -ne 0) { throw 'No se creó una base nueva. Se canceló la importación.' }
mysql --host=127.0.0.1 --port=3306 --user=TU_USUARIO_LOCAL --password --database=emprendelink_handoff_restore_testing --execute="source storage/app/backups/emprendelink-synthetic.sql"
if ($LASTEXITCODE -ne 0) { throw 'Falló la importación. No utilice esta copia.' }
```

La opción `--password` sin valor pide la contraseña en el cliente. Verifique
los conteos antes de usar el resultado. El script automatizado es la opción
preferida porque compara el origen y el destino y limpia las bases que creó.

Durante la transferencia se comprobó `source` desde PowerShell con el archivo
existente y una base local nueva. Se recuperaron 18 migraciones, 21 pedidos y 15
comisiones. Ningún detalle quedó sin pedido. El destino desechable fue eliminado.

## Producción

El dump sintético valida el procedimiento, no sustituye un respaldo de producción. Para
datos reales use backups cifrados del proveedor o `mysqldump --single-transaction`, con
retención, acceso restringido y una restauración periódica en otro servidor o base
aislada. Verifique el respaldo antes de `php artisan migrate --force`.

Nunca ejecute `migrate:fresh`, `migrate:refresh`, `db:wipe`, el script sintético ni una
restauración sobre una base con información que deba conservarse.
