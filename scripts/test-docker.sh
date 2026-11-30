#!/usr/bin/env bash
set -euo pipefail

# Ejecutar en un host Linux con Docker, curl, OpenSSL y Python 3.
image=${1:-emprendelink:ci}
prefix="emprendelink-smoke-$$"
network="$prefix"
db="$prefix-mysql"
web="$prefix-web"
volume="$prefix-images"
port=18091
state=$(mktemp -d)
trap 'docker rm -f -v "$web" "$db" >/dev/null 2>&1 || true
      docker volume rm "$volume" >/dev/null 2>&1 || true
      docker network rm "$network" >/dev/null 2>&1 || true
      rm -f "$state/web.env" "$state/image-url"
      rmdir "$state"' EXIT

docker network create "$network" >/dev/null
docker volume create "$volume" >/dev/null
gateway=$(docker network inspect --format '{{(index .IPAM.Config 0).Gateway}}' "$network")
db_password=$(openssl rand -hex 24)
app_key="base64:$(openssl rand -base64 32)"
docker run -d --name "$db" --network "$network" \
    -e MYSQL_RANDOM_ROOT_PASSWORD=1 -e MYSQL_DATABASE=emprendelink_docker_testing \
    -e MYSQL_USER=emprendelink_ci -e MYSQL_PASSWORD="$db_password" mysql:8.4 >/dev/null

for attempt in {1..70}; do
    if docker exec -e MYSQL_PWD="$db_password" "$db" mysql -h 127.0.0.1 \
        -u emprendelink_ci emprendelink_docker_testing -N -e 'SELECT 1' 2>/dev/null | grep -qx '1'; then
        break
    fi
    if [[ $attempt == 70 ]]; then echo 'MySQL no está listo.' >&2; exit 1; fi
    sleep 2
done

cat > "$state/web.env" <<EOF
APP_URL=https://emprendelink.test
APP_KEY=$app_key
PORT=$port
DB_CONNECTION=mysql
DB_HOST=$db
DB_PORT=3306
DB_DATABASE=emprendelink_docker_testing
DB_USERNAME=emprendelink_ci
DB_PASSWORD=$db_password
TRUSTED_PROXY_CIDRS=$gateway
EOF

run_artisan() {
    docker run --rm --network "$network" --env-file "$state/web.env" "$image" php artisan "$@"
}

docker run --rm "$image" php -r '
    require "vendor/autoload.php";
    foreach (["pdo_mysql", "gd", "zip", "mbstring", "dom", "xmlreader", "xmlwriter"] as $extension) {
        if (!extension_loaded($extension)) { exit(1); }
    }
    if (PHP_VERSION_ID < 80513 || class_exists(PHPUnit\Framework\TestCase::class)
        || !class_exists(Dompdf\Dompdf::class) || !class_exists(PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
        exit(1);
    }
'
docker run --rm "$image" sh -ec '
    test ! -e .env
    test ! -e database/script
    test ! -d node_modules
    test ! -e bootstrap/cache/config.php
    test -s public/build/manifest.json
'
run_artisan migrate --force --no-interaction
if run_artisan db:seed --class=UserSeeder --force --no-interaction > /dev/null 2>&1; then
    echo 'UserSeeder se ejecutó en producción.' >&2
    exit 1
fi
export EVALUATION_ADMIN_PASSWORD EVALUATION_ENTREPRENEUR_PASSWORD EVALUATION_CUSTOMER_PASSWORD
EVALUATION_ADMIN_PASSWORD=$(openssl rand -hex 20)
EVALUATION_ENTREPRENEUR_PASSWORD=$(openssl rand -hex 20)
EVALUATION_CUSTOMER_PASSWORD=$(openssl rand -hex 20)
docker run --rm --network "$network" --env-file "$state/web.env" \
    -e EVALUATION_DATA_ENABLED=true -e EVALUATION_ADMIN_PASSWORD \
    -e EVALUATION_ENTREPRENEUR_PASSWORD -e EVALUATION_CUSTOMER_PASSWORD \
    "$image" php artisan db:seed --class=EvaluationSeeder --force --no-interaction

start_web() {
    docker run -d --name "$web" --network "$network" --env-file "$state/web.env" \
        --mount "type=volume,src=$volume,dst=/var/www/html/storage/app/public" "$image" >/dev/null
    ip=$(docker inspect --format '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' "$web")
    export SMOKE_BASE="http://$ip:$port"
    if ! curl -fsS --retry 30 --retry-delay 1 --retry-connrefused "$SMOKE_BASE/up" > /dev/null; then
        docker logs "$web"
        exit 1
    fi
}

start_web
python3 scripts/smoke-docker.py first "$state/image-url"
docker rm -f "$web" > /dev/null
start_web
python3 scripts/smoke-docker.py recreated "$state/image-url"
