import { defineRailway, preserve, project, service, volume } from "railway/iac";

// Administra únicamente el frontend y su volumen. MySQL se configura en el panel.
export const partial = "emprendelink-web";

export default defineRailway((ctx) => {
    if (!ctx.isEnvironment("staging")) {
        throw new Error("Selecciona el entorno staging antes de planificar EmprendeLink.");
    }

    const images = volume("emprendelink-images", { sizeMB: 1024 });
    const web = service("EmprendeLink", {
        preDeploy: "php artisan migrate --force --no-interaction",
        healthcheck: "/up",
        healthcheckTimeout: 120,
        replicas: 1,
        volumeMounts: { "/var/www/html/storage/app/public": images },
        env: {
            APP_ENV: "production",
            APP_DEBUG: "false",
            APP_KEY: preserve(),
            APP_URL: preserve(),
            DB_CONNECTION: "mysql",
            DB_HOST: preserve(),
            DB_PORT: preserve(),
            DB_DATABASE: preserve(),
            DB_USERNAME: preserve(),
            DB_PASSWORD: preserve(),
            TRUSTED_PROXY_CIDRS: preserve(),
            SESSION_DRIVER: "database",
            SESSION_ENCRYPT: "true",
            SESSION_SECURE_COOKIE: "true",
            SESSION_HTTP_ONLY: "true",
            SESSION_SAME_SITE: "lax",
            CACHE_STORE: "database",
            QUEUE_CONNECTION: "sync",
            FILESYSTEM_DISK: "local",
            FILESYSTEM_LOCAL_SERVE: "false",
            LOG_CHANNEL: "stderr",
            LOG_LEVEL: "warning",
            EVALUATION_DATA_ENABLED: "false",
        },
    });

    return project("EmprendeLink", { resources: [web, images] });
});
