# Seguridad para producción

Los controles de aplicación y del contenedor fueron verificados en
[CI Laravel](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769324)
y [CI Docker](https://github.com/Notchez/dws-emprendelink/actions/runs/46533769412).
El checklist siguiente corresponde al entorno real de Railway y se completa al desplegar.

## Controles implementados

- Middleware `auth`, `active` y `role:*` en áreas privadas.
- Policies, Form Requests y consultas por propietario para pedidos y recursos del
  emprendimiento.
- CSRF en rutas web mutables y regeneración de sesión en login/logout.
- Rate limiting de intentos de login.
- Contraseñas con el cast `hashed` de Laravel.
- Checkout transaccional e idempotente; cálculos y snapshots en servidor.
- Validación de imágenes por tipo, extensión y tamaño; nombres de almacenamiento
  generados por Laravel.
- Disco privado sin rutas temporales públicas por defecto.
- Cabeceras `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` y
  `Permissions-Policy`; HSTS solo en producción sobre HTTPS.
- PHPUnit forzado a una base cuyo nombre termina en `_test` o `_testing`.

## Seeders y cuentas

`UserSeeder`, `DemoDataSeeder` y `DemoShowcaseSeeder` solo admiten `local/testing`.
`DatabaseSeeder` no los llama en producción. Las cuentas de evaluación usan
`EvaluationSeeder`, requieren habilitación explícita y secretos externos distintos; no
hay contraseñas de evaluación codificadas.

Nunca cambie `APP_ENV` a `local` para cargar datos en un despliegue. Nunca copie las
credenciales `*.test` a un entorno accesible públicamente.

## Checklist previo al despliegue

- [ ] PHP usa 8.4.28/8.5.13 o un parche posterior compatible; no basta cumplir el
  mínimo de `composer.json`.
- [ ] `APP_ENV=production` y `APP_DEBUG=false`.
- [ ] `APP_KEY` única, respaldada de forma segura y no expuesta.
- [ ] `APP_URL` usa HTTPS y el certificado es válido.
- [ ] Cookies de sesión cifradas, `Secure`, `HttpOnly` y SameSite adecuado.
- [ ] Usuario MySQL sin privilegios globales; permisos limitados a la base de la app.
- [ ] Credenciales de base, correo y servicios solo en secretos del proveedor.
- [ ] `storage/app/public` persistente y `storage/app/private` no expuesto por el webroot.
- [ ] Escritura limitada a `storage` y `bootstrap/cache`.
- [ ] `composer audit` y `npm audit` sin avisos conocidos.
- [ ] Respaldo real verificado antes de migrar.
- [ ] Logs sin datos personales, tokens ni contraseñas y con acceso restringido.
- [ ] Smoke test de visitante, cliente, emprendedor y admin sobre la URL final.

## Controles del perímetro

La imagen Apache sirve exclusivamente `public/` y permite solo archivos de
imagen en `/storage`. El arranque exige entorno de producción, depuración
desactivada, una `APP_KEY` válida, origen HTTPS y cookie segura. Conservar la
misma clave por entorno entre despliegues y rollback.

Laravel solo confía en `X-Forwarded-Proto` de los peers configurados en
`TRUSTED_PROXY_CIDRS`. La lista empieza vacía y se rechazan los comodines y
las redes /0. Confirmar con Railway qué peers son exclusivos del proxy antes
de añadirlos. El origen HTTPS configurado en `APP_URL` se usa para los enlaces
cuando el edge termina TLS. Verificar HSTS en `/login` desde el dominio real.

Configure en el servidor web límites de carga, timeouts, redirección HTTP→HTTPS,
cabeceras HSTS y protección de archivos ocultos. La Content Security Policy debe
introducirse después de inventariar y eliminar scripts inline; no se añadió una política
improvisada que pudiera romper Chart.js o las vistas existentes.

## Respuesta a incidentes

Ante exposición de un secreto: retire el acceso, rote la credencial, invalide sesiones
cuando corresponda, revise logs, documente el alcance y despliegue la configuración
corregida. Cambiar solamente el valor en Git no elimina un secreto ya publicado del
historial.
