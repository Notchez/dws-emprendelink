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

## Propuesta para Railway

### Imagen por preparar

- Añadir un `Dockerfile` multietapa y un `.dockerignore` antes del primer despliegue.
  Usar una imagen oficial PHP 8.5 con Apache y un parche vigente como 8.5.13 o
  posterior. Fijar la versión o el digest aprobado. Excluir del contexto credenciales,
  `.env*`, volúmenes, dumps, cachés, logs, `vendor/` y `node_modules/`.
- Instalar Composer 2 en la etapa de dependencias. Ejecutar
  `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` y
  `composer check-platform-reqs --no-dev` sobre la misma base PHP de la imagen final.
  Comprobar también `pdo_mysql`, GD, Zip y las extensiones del apartado de requisitos.
- En una etapa Node 24, ejecutar `npm ci --include=dev` y `npm run build`, y copiar
  `public/build` a la imagen final. Mantener la configuración y secretos de Laravel
  fuera del build. Generar las cachés de aplicación al iniciar con el entorno real.
- Usar `/var/www/html/public` como raíz web, habilitar las reescrituras de Laravel
  y servir por el puerto 80. En el arranque, preparar permisos del volumen para
  `www-data`, ejecutar `php artisan storage:link` si falta el enlace, optimizar Laravel
  y lanzar `apache2-foreground`. Deshabilitar la ejecución de scripts en `/storage`.
- Configurar los proxies confiables en el servidor web o en Laravel para reconocer
  `X-Forwarded-Proto` solo en el tráfico del proxy de Railway. Verificar primero
  qué direcciones llegan al contenedor y mantener una lista de proxies confiables.
  Comprobar redirecciones, URLs generadas, cookies y HSTS desde el dominio público.

Fuentes: [Dockerfiles en Railway](https://docs.railway.com/builds/dockerfiles),
[imagen oficial de PHP](https://hub.docker.com/_/php) y
[cabeceras del proxy de Railway](https://docs.railway.com/networking/public-networking/specs-and-limits).

### Pasos en Railway

1. Tras aprobar el despliegue, vincular el repositorio y seleccionar el commit o
   rama aprobada. Usar el directorio raíz y el Dockerfile preparado. Crear un servicio
   MySQL 8.4 en el mismo entorno, con almacenamiento y backups propios. Mantener MySQL
   en la red privada y crear un usuario de app con permisos sobre su base.
2. En el servicio web, establecer `PORT=80` y los valores de producción del apartado
   anterior. Generar una `APP_KEY` única y guardarla como secreto. Vincular
   `DB_HOST=${{MySQL.MYSQLHOST}}`, `DB_PORT=${{MySQL.MYSQLPORT}}` y
   `DB_DATABASE=${{MySQL.MYSQLDATABASE}}` si el servicio se llama `MySQL`.
   Guardar `DB_USERNAME` y `DB_PASSWORD` del usuario de app como secretos. Usar
   `LOG_CHANNEL=stderr`, `LOG_LEVEL=warning`, `CACHE_STORE=database`,
   `QUEUE_CONNECTION=sync` y `EVALUATION_DATA_ENABLED=false`.
3. Adjuntar un volumen web a `/var/www/html/storage/app/public`, con una réplica.
   Configurar `/up` como health check. Ese endpoint comprueba que Laravel arrancó.
   Usar también el catálogo para verificar MySQL y una imagen para probar el volumen.
4. Configurar `php artisan migrate --force` como Pre-Deploy Command. Mantener las
   migraciones fuera del arranque y respaldar la base antes de migrar datos existentes.
   El volumen solo está disponible durante la ejecución del servicio web.
5. Generar un dominio HTTPS y configurar `APP_URL` con la URL asignada. Tras el
   arranque, usar Railway SSH para ejecutar `php artisan migrate:status` y
   `php artisan db:seed --class=PlanSeeder --force` si faltan los planes iniciales.
6. Para evaluación, abrir una sesión SSH autorizada en el contenedor. Cargar las
   variables `EVALUATION_*` solo para el proceso de aprovisionamiento y suministrar
   las contraseñas mediante entrada oculta. Si el arranque dejó configuración
   cacheada, prefijar el comando con
   `APP_CONFIG_CACHE="/tmp/emprendelink-evaluation-$$.php"` para que Artisan lea esas
   variables sin alterar la caché web. Ejecutar el seeder indicado arriba, retirar
   los secretos de la sesión y entregar las credenciales por un canal privado.

Fuentes: [MySQL](https://docs.railway.com/databases/mysql),
[pre-deploy](https://docs.railway.com/deployments/pre-deploy-command),
[volúmenes](https://docs.railway.com/volumes),
[health checks](https://docs.railway.com/deployments/healthchecks) y
[Railway SSH](https://docs.railway.com/cli/ssh).

Antes de abrir la URL a evaluadores, probar login y logout, roles, carga y persistencia
de imágenes tras un redespliegue, checkout, reportes PDF/XLSX y restauración desde el
backup del entorno. La imagen, los proxies, los volúmenes y el entorno de Railway
quedan pendientes de implementación y validación.
