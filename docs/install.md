---
title: Install and deploy
nav_order: 2
---

# Install and deploy
{: .no_toc }

1. TOC
{:toc}

The relay is a Laravel 13 application (PHP 8.4). It needs HTTPS (passkeys only work over it), a database (SQLite is
enough; MySQL and PostgreSQL work too) and a mailer, because people set their password through an e-mailed link.

## Run it locally

```bash
composer setup
```

This installs the packages, makes `.env` from `.env.example`, generates the app key, migrates and builds the
frontend. Serve the folder with [Laravel Herd](https://herd.laravel.com) (HTTPS out of the box; the project uses
`https://aibus-relay.test`) or run `composer dev`.

With `APP_ENV=local`:

- two-factor and passkeys are not required for tokens and the admin pages;
- the first-run setup screen needs no setup code;
- mail goes to `storage/logs/laravel.log`, where you find password links.

For test data (it wipes the database; refused in production):

```bash
php artisan migrate:fresh --seed
```

### A relay to try something with

With only Docker, `docker/local-relay.sh` starts a relay at a released version, or from the code here, with people, a bus and a
connect line for each of them:

```bash
docker/local-relay.sh start current
```

It listens on this computer only and says how to connect an aibus. `docker/local-relay.sh help` has the rest: other versions,
upgrading one, and `stop`, which removes it with its data.

## Docker image

Every release publishes an image for amd64 and arm64 to the repository's container registry:

```bash
docker pull ghcr.io/thevoscache/ai-bus-relay-server:0.7.1
```

Up to 0.7.0 the image was called `ghcr.io/thevoscache/ai-bus-mcp-relay-server`. Those versions are still there, but new
ones only come under the new name: also change it where you use `latest`. 0.7.0 and older have a critical leak that
0.7.1 closes.

It is built from the repository's `Dockerfile` (`docker build -t aibus-relay .` builds it yourself) and contains
PHP 8.4 with the extensions the relay uses, the Composer packages without the dev ones and the built frontend.

- It runs **php-fpm only, on port 9000**, as `www-data`. Put a web server in front of it (nginx, Caddy, ...) that
  passes PHP requests to `/var/www/html/public/index.php` and serves the static files from `public/`.
- It defaults to `APP_ENV=production`, `APP_DEBUG=false` and logs on stderr.
- It has a healthcheck on php-fpm's `/ping`.
- It does **not** migrate by itself. After the first start, and at every upgrade (see [Upgrade a relay](upgrade.html)):

  ```bash
  docker exec <container> php artisan migrate --force
  ```

- With SQLite, mount a volume on `/var/www/html/storage/app` and set
  `DB_DATABASE=/var/www/html/storage/app/database.sqlite`, so the data outlives the container. **Not on
  `/var/www/html/database`**, as this page said before 0.4.1: the migrations are in that folder too, and the volume hides those
  of a new version. [Upgrade a relay](upgrade.html) says how to move it.

A release is made by pushing a tag on `master`; the workflow refuses a tag from another branch.

## Settings

Give these as environment variables (or in `.env`):

| Setting | What |
|---|---|
| `APP_KEY` | `base64:` plus 32 random bytes (`php artisan key:generate --show`) |
| `APP_URL` | The relay's address, such as `https://relay.example.com` |
| `DB_CONNECTION`, `DB_*` | `sqlite`, `mysql` or `pgsql` and its connection |
| `MAIL_*` | A real mailer: people set their password through an e-mailed link |
| `RELAY_SETUP_CODE` | A long random code for the one-time setup screen (see [Accounts](accounts.html#the-first-admin)) |
| `RELAY_REGISTRATION` | `false` turns off making an account yourself on `/register` (default on; always the user role) |
| `RELAY_API_PER_MINUTE` | API requests a minute per token (default 120) |
| `RELAY_TOKEN_DAYS` | How long a new API token is valid (default 90) |

## Checklist for production

- HTTPS, `APP_ENV=production`, `APP_DEBUG=false`.
- A real mailer.
- `RELAY_SETUP_CODE` set **before** the first visit, or make the first admin with `php artisan relay:user`.
- `RELAY_REGISTRATION=false` if only admins should add people.
- At every new version: a backup, then migrate. See [Upgrade a relay](upgrade.html).
