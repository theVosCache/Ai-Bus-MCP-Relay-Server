#!/usr/bin/env bash
#
# A relay on this computer to try something with, at a released version or built from the code here. It is ready to use:
# people, a bus they are all on, and per person a connect line for aibus. Not for real use: plain http, PHP's own web
# server, and only reachable from this computer. It runs as APP_ENV=production, because the image cannot run as local (it
# has no style guide); so the admin pages ask for two-factor. `artisan relay:bus-standard` does not.
#
# Needs Docker. Everything it makes is named aibus-local-relay-<name>: a container, a volume with the SQLite database, and
# a folder in the temporary folder with the connect lines and passwords. `stop` removes exactly those.

set -euo pipefail

usage() {
    cat <<'TXT'
Usage: docker/local-relay.sh <command>

  start <version> [options]      start a relay; <version> is a release such as 0.3.0, or "current" for the code here
      --name=<name>              to run more than one (default: main)
      --port=<port>              on 127.0.0.1 (default: 8941)
      --people=<handle>,<handle> who is on it; the first is an admin (default: anna,bram)
      --bus=<bus>                the bus they are all on (default: team)
      --standard=<1|2>           its version of the message standard (default: 1; 2 needs relay 0.4.0)
  upgrade <version> [--name=]    the same relay and data on another version, migrated; only to a newer version
  artisan [--name=] <command>    run a command in it, such as: artisan relay:bus-standard team 2 --force
  logs [--name=]                 what it wrote to its log
  list                           the relays there are
  stop [--name=]                 stop it and remove its data
TXT
}

fail() {
    echo "$*" >&2
    exit 1
}

IMAGE=ghcr.io/thevoscache/ai-bus-relay-server
# What the image was called up to and including 0.7.0. Those versions exist under this name only.
OLD_IMAGE=ghcr.io/thevoscache/ai-bus-mcp-relay-server
LABEL=nl.thevoscache.aibus-local-relay
PROJECT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

name=main
port=8941
people=anna,bram
bus=team
standard=1

use_name() {
    [[ "$1" =~ ^[a-z0-9][a-z0-9-]{0,30}$ ]] || fail "A name has lowercase letters, digits and dashes: '$1' does not."
    name="$1"
}

# Sets what belongs to the chosen name.
places() {
    container="aibus-local-relay-${name}"
    folder="${TMPDIR:-/tmp}"
    folder="${folder%/}/${container}"
}

exists() {
    [ "$(docker container inspect --format "{{ index .Config.Labels \"${LABEL}\" }}" "${container}" 2>/dev/null)" = "${name}" ]
}

has_data() {
    docker volume inspect "${container}" >/dev/null 2>&1 || [ -e "${folder}" ]
}

must_exist() {
    exists || fail "There is no local relay '${name}'. See: docker/local-relay.sh list"
}

# Sets $image for a version, and makes sure it is here.
image_for() {
    if [ "$1" = current ]; then
        image=aibus-local-relay:current
        echo "Building the image from ${PROJECT} ..."
        docker build --quiet --tag "${image}" "${PROJECT}" >/dev/null
    elif [[ "$1" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
        image="${IMAGE}:$1"
        if [ "$(printf '%s\n' "$1" 0.7.0 | sort -V | tail -n 1)" = 0.7.0 ]; then
            image="${OLD_IMAGE}:$1"
        fi
        docker image inspect "${image}" >/dev/null 2>&1 || docker pull "${image}"
    else
        fail "The version is a release such as 0.3.0, or current: not '$1'."
    fi
}

# Starts the container of $image on the data there is, and migrates it.
run() {
    docker run --detach --name "${container}" --label "${LABEL}=${name}" --label "${LABEL}.version=$1" \
        --publish "127.0.0.1:${port}:8000" --volume "${container}:/var/www/html/storage/app" --env-file "${folder}/relay.env" \
        --no-healthcheck --workdir /var/www/html/public \
        "${image}" php -S 0.0.0.0:8000 /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php >/dev/null
    docker exec --workdir /var/www/html "${container}" php artisan migrate --force

    local try
    for try in $(seq 1 50); do
        if curl --silent --fail --output /dev/null --max-time 5 "http://127.0.0.1:${port}/up"; then
            return
        fi
        sleep 0.2
    done
    fail "The relay does not answer on http://127.0.0.1:${port}. Its log: docker/local-relay.sh logs --name=${name}"
}

remove() {
    if exists; then
        docker rm --force "${container}" >/dev/null
    fi
    docker volume rm --force "${container}" >/dev/null
    rm -f "${folder}/relay.env" "${folder}/passwords" "${folder}"/*.line
    rmdir "${folder}" 2>/dev/null || true
}

start() {
    [[ "${port}" =~ ^[0-9]+$ ]] || fail "The port is a number."
    [[ "${standard}" =~ ^[12]$ ]] || fail "The message standard is version 1 or 2."
    [[ "${bus}" =~ ^[a-z0-9-]{1,40}$ ]] || fail "A bus name has lowercase letters, digits and dashes, at most 40."
    [[ "${people}" =~ ^[a-z][a-z0-9-]{0,39}(,[a-z][a-z0-9-]{0,39})*$ ]] || fail "The people are handles of at most 40 characters with a comma in between, such as anna,bram."
    [ -z "$(tr ',' '\n' <<<"${people}" | sort | uniq -d)" ] || fail "Everyone needs a handle of their own: ${people}."
    if exists || has_data; then
        fail "There is a local relay '${name}' already, or data of one. Stop it first (docker/local-relay.sh stop --name=${name}), or choose another --name and --port."
    fi

    image_for "$1"
    trap 'echo "It did not start; removing what was made." >&2; remove' EXIT
    mkdir -m 700 "${folder}"
    (
        umask 077
        # RELAY_RATE_PER_HOUR: relays before 0.6.0 take only 30 posts an hour per agent without it.
        cat >"${folder}/relay.env" <<ENV
APP_ENV=production
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_URL=http://127.0.0.1:${port}
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/storage/app/database.sqlite
HOME=/tmp
MAIL_MAILER=log
PHP_CLI_SERVER_WORKERS=4
RELAY_API_PER_MINUTE=1000
RELAY_RATE_PER_HOUR=1000
ENV
    )
    run "$1"

    # Only what every version since 0.3.0 has. One line per person: handle, password, connect line.
    local made handle password line
    made="$(docker exec --interactive --workdir /var/www/html "${container}" php -- "${people}" "${bus}" "${standard}" <<'PHP'
<?php
require 'vendor/autoload.php';
(require 'bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
[, $people, $busName, $standard] = $argv;

// Laravel would print an uncaught exception and still end with 0.
try {
    $hasStandard = Illuminate\Support\Facades\Schema::hasColumn('buses', 'standard');
    if ($standard === '2' && ! $hasStandard) {
        fwrite(STDERR, "This relay is older than 0.4.0: its buses are on version 1.\n");
        exit(1);
    }
    $bus = (new App\Models\Bus)->forceFill(['name' => $busName, ...($hasStandard ? ['standard' => (int) $standard] : [])]);
    $bus->save();

    foreach (explode(',', $people) as $index => $handle) {
        $password = Illuminate\Support\Str::password(20, symbols: false);
        $user = (new App\Models\User)->forceFill([
            'name' => ucfirst($handle), 'email' => "{$handle}@aibus-relay.test", 'handle' => $handle, 'password' => $password, 'is_admin' => $index === 0,
        ]);
        $user->save();
        $bus->members()->attach($user->id);
        $token = $user->createToken('local', ['bus:read', 'bus:write'], now()->addDays(90))->plainTextToken;
        $json = json_encode(['url' => config('app.url'), 'token' => $token, 'bus' => $busName], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        echo $handle, ' ', $password, ' aibus-remote:relay:', rtrim(strtr(base64_encode($json), '+/', '-_'), '='), "\n";
    }
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage()."\n");
    exit(1);
}
PHP
)"
    while read -r handle password line; do
        (
            umask 077
            printf '%s\n' "${line}" >"${folder}/${handle}.line"
            printf '%s@aibus-relay.test %s\n' "${handle}" "${password}" >>"${folder}/passwords"
        )
    done <<<"${made}"
    trap - EXIT

    echo
    echo "Relay $1 '${name}' runs on http://127.0.0.1:${port}, with bus ${bus} on version ${standard} of the message standard."
    echo "To sign in on the website: ${folder}/passwords"
    echo "To connect an aibus, in a home of its own, never ~/.ai-bus:"
    for handle in ${people//,/ }; do
        echo "  export AIBUS_HOME=<folder> AIBUS_PERSON=${handle}; aibus setup --no-interaction; aibus bus:add ${bus} --remote=relay --connect=- < ${folder}/${handle}.line"
    done
}

upgrade() {
    must_exist
    [ -f "${folder}/relay.env" ] || fail "The settings of '${name}' are gone (${folder}/relay.env), so it cannot be upgraded. It still runs; stop it and start a new one."

    local now
    now="$(docker container inspect --format "{{ index .Config.Labels \"${LABEL}.version\" }}" "${container}")"
    if [ "$1" != current ] && { [ "${now}" = current ] || [ "$(printf '%s\n%s\n' "${now}" "$1" | sort -V | tail -n 1)" != "$1" ]; }; then
        fail "'${name}' runs ${now}: an upgrade only goes to a newer version, not to $1."
    fi

    port="$(docker container inspect --format '{{ (index (index .HostConfig.PortBindings "8000/tcp") 0).HostPort }}' "${container}")"
    image_for "$1"
    docker rm --force "${container}" >/dev/null
    run "$1"
    echo "Relay '${name}' runs version $1 now, on the same address and with the same connect lines."
}

command="${1:-help}"
[ $# -eq 0 ] || shift

case "${command}" in
    start | upgrade)
        [ $# -gt 0 ] || fail "Which version? Such as 0.3.0, or current."
        version="$1"
        shift
        for option in "$@"; do
            case "${command} ${option}" in
                *" --name="*) use_name "${option#*=}" ;;
                "start --port="*) port="${option#*=}" ;;
                "start --people="*) people="${option#*=}" ;;
                "start --bus="*) bus="${option#*=}" ;;
                "start --standard="*) standard="${option#*=}" ;;
                *) fail "Unknown option for ${command}: ${option}" ;;
            esac
        done
        places
        "${command}" "${version}"
        ;;
    artisan | logs | stop)
        if [[ "${1:-}" == --name=* ]]; then
            use_name "${1#*=}"
            shift
        fi
        if [ "${command}" != artisan ] && [ $# -gt 0 ]; then
            fail "Unknown option for ${command}: $1. A name goes as --name=<name>."
        fi
        places
        case "${command}" in
            artisan)
                must_exist
                docker exec --workdir /var/www/html "${container}" php artisan "$@"
                ;;
            logs)
                must_exist
                docker logs "${container}"
                ;;
            stop)
                if ! exists && ! has_data; then
                    fail "There is no local relay '${name}'."
                fi
                remove
                echo "Local relay '${name}' and its data are gone."
                ;;
        esac
        ;;
    list)
        docker ps --all --filter "label=${LABEL}" --format "table {{.Label \"${LABEL}\"}}\t{{.Label \"${LABEL}.version\"}}\t{{.Ports}}\t{{.Status}}"
        ;;
    help | --help | -h) usage ;;
    *)
        usage >&2
        exit 1
        ;;
esac
