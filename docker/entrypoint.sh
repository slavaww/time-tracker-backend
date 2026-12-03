#!/bin/sh
set -eu

cd /app

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

php -r '
$host = getenv("DB_HOST") ?: "database";
$user = getenv("DB_USER") ?: "app";
$pass = getenv("DB_PASSWORD") ?: "app";
$dsn = "mysql:host=".$host.";dbname=time_tracker";
for ($i = 0; $i < 60; $i++) {
    try {
        new PDO($dsn, $user, $pass);
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, $e->getMessage()."\n");
        sleep(1);
    }
}
fwrite(STDERR, "Database is not reachable\n");
exit(1);
'

mkdir -p config/jwt var/cache var/log
if [ ! -f config/jwt/private.pem ]; then
    php bin/console lexik:jwt:generate-keypair --skip-if-exists
fi

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:ensure-superadmin

exec docker-php-entrypoint "$@"
