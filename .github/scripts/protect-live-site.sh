#!/usr/bin/env bash
# Runs on the server before anything there changes. It stops the deploy when
# the server cannot run the app, and saves the database and the files that are
# about to be replaced.
#
# Usage: protect-live-site.sh <folder of the site> <folder for the backups>
set -euo pipefail

site=$1
backups=$2

stop() {
    echo "$1 Nothing on the server was changed." >&2
    exit 1
}

php -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);' ||
    stop "The server runs PHP $(php -r 'echo PHP_VERSION;'), and the app needs 8.4.1 or newer."
[ -f "$site/.env" ] || stop "There is no .env in $site."

umask 077
mkdir -p "$backups"
name="$backups/$(date +%Y%m%d-%H%M%S)"
login=$(mktemp)
trap 'rm -f "$login"' EXIT

cd "$site"

# Reads the .env as the app does. The password goes through a file that only
# this user can read, never through the command line.
database=$(php -r '
    require "vendor/autoload.php";
    $env = Dotenv\Dotenv::createArrayBacked(getcwd())->load();
    $driver = $env["DB_CONNECTION"] ?? "";
    if ($driver === "sqlite") {
        echo "sqlite:", $env["DB_DATABASE"] ?? "database/database.sqlite";
        exit;
    }
    if (! in_array($driver, ["mysql", "mariadb"], true)) {
        exit(1);
    }
    $lines = "[client]\n";
    foreach (["host" => "DB_HOST", "port" => "DB_PORT", "user" => "DB_USERNAME", "password" => "DB_PASSWORD"] as $key => $name) {
        if (($env[$name] ?? "") !== "") {
            $lines .= $key."=\"".addcslashes($env[$name], "\\\"")."\"\n";
        }
    }
    file_put_contents($argv[1], $lines);
    echo "mysql:", $env["DB_DATABASE"];
' -- "$login") || stop "The database settings could not be read."

case $database in
    sqlite:*)
        gzip -c "${database#sqlite:}" > "$name-database.gz" || stop "The database could not be saved."
        ;;
    *)
        mysqldump --defaults-extra-file="$login" --single-transaction --no-tablespaces "${database#mysql:}" |
            gzip > "$name-database.gz" || stop "The database could not be saved."
        # mysqldump ends with this line only when it saved everything.
        gzip -dc "$name-database.gz" | tail -n 1 | grep -q 'Dump completed' || stop "The database was not saved in full."
        ;;
esac

# What is in storage stays on the server, so it is left out.
tar -czf "$name-files.tar.gz" --exclude=./storage --exclude=./node_modules . || stop "The files could not be saved."

echo "Saved the database and the files as $name-*"
