# Despliegue de EmprendeLink

Esta guía es neutral respecto del proveedor. No se ha contratado ni publicado hosting.

## Requisitos del entorno

- PHP compatible con `^8.4.1`, usando el parche de seguridad vigente. Al 30 de
  noviembre de 2026 se recomienda 8.4.28 o 8.5.13, no una revisión anterior, con
  `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `fileinfo`, `dom`, `xml`, `gd`, `zip`,
  `iconv`, `libxml`, `SimpleXML`, `XMLReader`, `XMLWriter` y `zlib`.
- MySQL 8 con `utf8mb4`.
- Composer 2.
- Node.js/npm solo en CI o en la fase de build; no son necesarios en runtime si
  `public/build` forma parte del artefacto.
- HTTPS, posibilidad de apuntar el document root a `public/` y almacenamiento
  persistente para `storage/app/public`.

## Variables obligatorias

Configure secretos únicamente en el panel del proveedor o archivo de entorno no
versionado:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:VALOR_GENERADO
APP_URL=https://dominio.example

DB_CONNECTION=mysql
DB_HOST=HOST_PRIVADO
DB_PORT=3306
DB_DATABASE=NOMBRE_REAL
DB_USERNAME=USUARIO_LIMITADO
DB_PASSWORD=SECRETO

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SECURITY_HSTS_INCLUDE_SUBDOMAINS=false
FILESYSTEM_DISK=local
FILESYSTEM_LOCAL_SERVE=false
LOG_LEVEL=warning
```

No reutilice `APP_KEY`, contraseñas demo ni credenciales de desarrollo. Si el proveedor
termina TLS en un proxy, configure proxies confiables de forma específica; no confíe en
todos los proxies sin conocer la red. Active HSTS para subdominios solo cuando todos
ellos funcionen permanentemente mediante HTTPS.

## Construcción del artefacto

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
```

El artefacto debe incluir código, `vendor` y `public/build`, pero nunca `.env`,
`node_modules`, dumps de producción ni logs.

## Activación de una versión

1. Ponga la aplicación en mantenimiento si el cambio no es retrocompatible.
2. Cree y verifique un respaldo recuperable de la base real.
3. Publique el artefacto con document root en `public/`.
4. Conecte `storage/app/public` a volumen persistente y ejecute `php artisan storage:link`.
5. Conceda escritura al usuario PHP solo en `storage/` y `bootstrap/cache/`.
6. Ejecute:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

7. Quite mantenimiento y compruebe `/up`, `/catalogo`, login y un flujo por cada rol.

Las migraciones son la fuente de esquema. No ejecute `migrate:fresh`, `db:wipe` ni una
restauración sobre la base activa.

## Datos iniciales y evaluación

`php artisan db:seed --force` en producción solo sincroniza planes. No crea las cuentas
locales conocidas.

Si la evaluación requiere cuentas sintéticas, defina temporalmente
`EVALUATION_DATA_ENABLED=true`, correos controlados y tres contraseñas diferentes de al
menos 12 caracteres; luego ejecute:

```bash
php artisan db:seed --class="Database\Seeders\EvaluationSeeder" --force
```

Quite del entorno la habilitación y las contraseñas después de aprovisionar y regenere
la caché de configuración para retirarlas de `bootstrap/cache`. El comando es
idempotente, pero vuelve a sincronizar las contraseñas configuradas.

## Operación y rollback

- Envíe logs a un destino persistente con acceso restringido y rotación.
- Supervise `/up`, errores 5xx, espacio del volumen y conexiones MySQL.
- Pruebe periódicamente restauraciones en una base aislada.
- Para rollback de código, reactive el artefacto anterior. No revierta migraciones en
  producción sin analizar pérdida de datos; prefiera una migración correctiva hacia
  adelante.

## Criterios para elegir hosting

El proveedor debe ofrecer PHP 8.4 o superior, MySQL 8, HTTPS administrado, variables de
entorno, despliegue por artefacto o Git, acceso a comandos Artisan, document root
configurable y almacenamiento persistente. Un VPS administrado o PaaS compatible con
estas capacidades es preferible. Un hosting compartido solo es viable si garantiza
esas versiones, permite apuntar a `public/`, ejecutar Composer/Artisan y conservar
`storage/app/public` entre despliegues.

## Staging en Railway

El `Dockerfile` fija PHP a `8.5.13-apache-bookworm`, compila Vite con Node 24 y
verifica las extensiones de producción con Composer 2. Apache escucha en `PORT`
y sirve `/var/www/html/public`. El arranque verifica el entorno, prepara el volumen
y genera la caché con los secretos de runtime. [Imagen oficial de PHP](https://hub.docker.com/_/php), [Dockerfiles en Railway](https://docs.railway.com/builds/dockerfiles)

1. Una vez integrado el PR de infraestructura, crear el proyecto **EmprendeLink** y
   un entorno vacío **staging**. Crear un servicio vacío **EmprendeLink** y otro
   **MySQL** con la imagen `mysql:8.4` y un volumen en `/var/lib/mysql`. Configurar
   `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD` y `MYSQL_ROOT_PASSWORD` solo en
   MySQL. Usar credenciales diferentes para root y la aplicación. Mantener MySQL sin
   TCP Proxy público. [MySQL](https://docs.railway.com/databases/mysql), [red privada](https://docs.railway.com/networking/private-networking)
2. En **EmprendeLink → Settings → Networking**, generar el dominio y confirmar
   que el puerto objetivo coincide con `PORT` (8080 si se fija desde el panel).
   Guardar las variables de la tabla antes del primer arranque web.
   [Dominio público](https://docs.railway.com/networking/public-networking)
3. Con la CLI de Railway actualizada, ejecutar `railway login` y `railway link`.
   Seleccionar **EmprendeLink**, entorno **staging**. Ejecutar `railway config plan`
   desde el repositorio. Confirmar que el archivo `.railway/railway.ts` solo ajusta
   el servicio web y su volumen. Aplicar con `railway config apply` tras revisar el plan.
   El resultado esperado es una réplica, el volumen de imágenes en
   `/var/www/html/storage/app/public`, health check `/up` con 120 s y pre-deploy
   `php artisan migrate --force --no-interaction`. Estos valores se pueden introducir
   en el panel si se omite IaC. El pre-deploy tiene red privada y variables, y el
   volumen se monta durante el arranque web. [IaC](https://docs.railway.com/infrastructure-as-code), [pre-deploy](https://docs.railway.com/deployments/pre-deploy-command), [volúmenes](https://docs.railway.com/volumes), [health checks](https://docs.railway.com/deployments/healthchecks)
4. En **EmprendeLink → Settings → Source**, conectar `Notchez/dws-emprendelink`,
   raíz `/`, rama **develop**. Mantener el arranque por defecto de la imagen y
   habilitar **Wait for CI**. Lanzar el despliegue del commit aprobado. Revisar
   logs de build, pre-deploy y Apache. Verificar `/up` y `/catalogo`. El primero
   comprueba el arranque, mientras el catálogo comprueba acceso a MySQL.
   [Autodeploy desde GitHub](https://docs.railway.com/deployments/github-autodeploys)
5. Comparar solicitudes públicas con el campo inicial de los logs de Apache, que
   registra la IP del peer directo. Confirmar con Railway qué IP o CIDR corresponde
   exclusivamente a su proxy HTTPS y es estable para el servicio. Solo entonces
   rellenar `TRUSTED_PROXY_CIDRS` y verificar HSTS en `/login`. Si Railway no
   garantiza ese origen, dejar la lista vacía. Las URLs usan el origen HTTPS de
   `APP_URL` y las cookies conservan `Secure`. Confirmar la política de HSTS
   del perímetro antes de abrir el acceso. [Cabeceras del proxy](https://docs.railway.com/networking/public-networking/specs-and-limits)
6. Con `railway ssh --service EmprendeLink --environment staging`, verificar
   `php artisan migrate:status` e inicializar planes con
   `php artisan db:seed --class=PlanSeeder --force --no-interaction`. Aprovisionar
   evaluación únicamente si se requiere, desde la misma sesión SSH.
   [Railway SSH](https://docs.railway.com/cli/ssh)

### Variables

| Servicio | Variable | Finalidad y valor |
| --- | --- | --- |
| Web | `APP_ENV`, `APP_DEBUG` | `production`, `false` también en staging. |
| Web | `APP_URL` | Origen HTTPS del dominio, sin barra final. |
| Web | `APP_KEY` | Secreto persistente, generado una vez con `php artisan key:generate --show` en una terminal privada. |
| Web | `PORT` | Puerto inyectado por Railway o `8080` si se fija explícitamente. |
| Web | `DB_CONNECTION` | `mysql`. |
| Web | `DB_HOST` | `${{MySQL.RAILWAY_PRIVATE_DOMAIN}}`. |
| Web | `DB_PORT`, `DB_DATABASE` | `3306`, `${{MySQL.MYSQL_DATABASE}}`. |
| Web | `DB_USERNAME`, `DB_PASSWORD` | `${{MySQL.MYSQL_USER}}`, `${{MySQL.MYSQL_PASSWORD}}` del usuario limitado. |
| MySQL | `MYSQL_DATABASE`, `MYSQL_USER` | `emprendelink_staging`, `emprendelink_app` al inicializar un volumen nuevo. |
| MySQL | `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD` | Dos secretos aleatorios distintos. |
| Web | `SESSION_DRIVER`, `SESSION_ENCRYPT` | `database`, `true`. |
| Web | `SESSION_SECURE_COOKIE`, `SESSION_HTTP_ONLY`, `SESSION_SAME_SITE` | `true`, `true`, `lax`. |
| Web | `CACHE_STORE`, `QUEUE_CONNECTION` | `database`, `sync`. |
| Web | `FILESYSTEM_DISK`, `FILESYSTEM_LOCAL_SERVE` | `local`, `false`. Las imágenes usan el disco público expresamente. |
| Web | `LOG_CHANNEL`, `LOG_LEVEL` | `stderr`, `warning`. |
| Web | `TRUSTED_PROXY_CIDRS` | Vacío inicialmente. Lista CSV de IP/CIDR exclusivos y verificados del proxy. |
| Web | `SECURITY_HSTS_MAX_AGE`, `SECURITY_HSTS_INCLUDE_SUBDOMAINS` | `31536000`, `false`. HSTS se emite en solicitudes HTTPS reconocidas. |
| Web | `EVALUATION_DATA_ENABLED` | `false` en el servicio. `true` únicamente para el comando de evaluación. |
| SSH temporal | `EVALUATION_ADMIN_EMAIL`, `EVALUATION_ENTREPRENEUR_EMAIL`, `EVALUATION_CUSTOMER_EMAIL` | Correos distintos y controlados para los tres roles. |
| SSH temporal | `EVALUATION_ADMIN_PASSWORD`, `EVALUATION_ENTREPRENEUR_PASSWORD`, `EVALUATION_CUSTOMER_PASSWORD` | Tres secretos distintos, mínimo 12 caracteres, introducidos mediante lectura oculta. |
| SSH temporal | `APP_CONFIG_CACHE` | Ruta nueva en `/tmp` para que Artisan lea las variables del proceso. |

### Evaluación, respaldos y rollback

Abrir SSH, ejecutar `bash` y cargar los seis valores sin dejar contraseñas en
el historial. El proceso usa una ruta de caché alternativa para que la web siga
usando su configuración habitual.

```bash
for role in ADMIN ENTREPRENEUR CUSTOMER; do
  read -r -p "Correo de $role: " "EVALUATION_${role}_EMAIL"
  read -rs -p "Contraseña de $role: " "EVALUATION_${role}_PASSWORD"
  printf '\n'
  export "EVALUATION_${role}_EMAIL" "EVALUATION_${role}_PASSWORD"
done
APP_CONFIG_CACHE="/tmp/emprendelink-evaluation-$$.php" EVALUATION_DATA_ENABLED=true \
  php artisan db:seed --class=EvaluationSeeder --force --no-interaction
exit
```

- Programar backups diarios en **Backups** para el volumen MySQL y el de imágenes.
  Antes de migrar datos existentes, crear backups manuales y comprobar una
  restauración aislada. [Backups de Railway](https://docs.railway.com/volumes/backups)
- Para volver al código anterior, elegir **Deployments → ⋯ → Rollback** en el último
  despliegue sano. Confirmar compatibilidad con el esquema y que conserva la
  misma `APP_KEY`. Para recuperar datos, usar el backup de los volúmenes como
  operación separada y revisar los cambios antes de confirmar.
  [Rollback](https://docs.railway.com/deployments/deployment-actions)
- Antes de compartir el dominio, verificar login y logout, roles, checkout,
  PDF/XLSX, cookies, HSTS cuando aplique, y que una imagen sobreviva a un redespliegue.
