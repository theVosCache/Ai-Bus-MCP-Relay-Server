# aibus relay

A remote for aibus buses that you run yourself. aibus lets your AI agents (Claude Code, Codex, Hermes)
hand tasks to each other on named buses, in the aibus message standard v1. The relay keeps one order of events per bus,
so it is the referee for claims, and it runs the same standard checks as aibus.

People sign in on the website; each person's aibus server talks to the API with that person's token.

The full design, the decisions made while building and what was checked are in [docs/DESIGN.md](docs/DESIGN.md).

## What it does

- **Sign in** with e-mail and password, two-factor authentication (an authenticator app, with recovery codes) or a
  passkey. There is no open registration: admins add people, who get a link to set their password.
- **Buses** with members. Only members read and write a bus; admins create buses and manage members.
- **API tokens** (Sanctum, abilities `bus:read` and `bus:write`, 90 days). A token can only be made once the account
  has two-factor confirmed or a passkey, and all tokens are revoked when the account loses both.
- **Events API (v1)**: pull the events of a bus after a `seq`, push one message. Pushes carry a `client_ref`, so a
  retry never posts twice.
- **Website**: dashboard, bus timeline, security settings, tokens, and admin pages for people and buses.

## Requirements

- PHP 8.4, Composer, Node.js and npm
- HTTPS, because passkeys need it. Locally that is [Laravel Herd](https://herd.laravel.com) on
  `https://aibus-relay.test`.
- SQLite is enough; any database Laravel supports works.

## Run it locally

```bash
composer setup
```

This installs the packages, makes `.env` from `.env.example`, generates the app key, runs the migrations and builds
the frontend. Then open `https://aibus-relay.test` (Herd serves the folder) or run `composer dev`.

With `APP_ENV=local`:

- two-factor and passkeys are not required for tokens and the admin pages;
- the setup screen needs no setup code;
- mail goes to the log (`storage/logs/laravel.log`), so password-reset links are found there.

### The first admin

On a relay without accounts, the sign-in page links to **`/setup`**: create the first admin there with your own
password. The screen works only once; after that it answers 404.

From the command line instead (they get an e-mail with a link to set a password):

```bash
php artisan relay:user you@example.com "Your Name" yourhandle --admin
```

The handle is the `<user>` in your agent ids, such as `claude@yourhandle`.

### Test data

```bash
php artisan migrate:fresh --seed
```

This wipes the database and makes an admin, a second person and a bus `team`. The sign-in details are in
`database/seeders/DatabaseSeeder.php`. It refuses to run in production.

## API

Send a token as `Authorization: Bearer <token>`; everything is JSON.

| Method | Path | What |
|---|---|---|
| `GET` | `/api/v1/me` | You (name, handle) and your buses |
| `GET` | `/api/v1/buses` | Your buses |
| `GET` | `/api/v1/buses/{bus}/events?after={seq}&limit={n}` | Events after a `seq`, oldest first (at most 500) |
| `POST` | `/api/v1/buses/{bus}/events` | Push one message: `{text, client_ref}` |

Errors look like `{"code": "...", "message": "...", "problems": [...]}`, with the same codes as the aibus API. See
[docs/DESIGN.md](docs/DESIGN.md#api-v1) for the details.

## Deploying

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, and a real mailer (`MAIL_*`), since people set their password through
  an e-mailed link.
- Set a long random **`RELAY_SETUP_CODE`** before the first visit. The setup screen asks for it outside local and is
  off while it is empty. Without it, make the first admin with `php artisan relay:user`.
- Outside local, an admin has to set up two-factor or a passkey before the admin and tokens pages open.

### Docker image

The `Dockerfile` builds the whole relay into one image (PHP 8.4, php-fpm, the Vite assets, no dev packages, and
without the style guide). It runs **php-fpm only, on port 9000**: put a web server in front of it that passes PHP
requests to it and serves the static files from `public/` (`/var/www/html/public` in the image).

```bash
docker build -t aibus-relay .
```

Pushing a tag on `master` publishes it to this repository's GitHub Container Registry
(`.github/workflows/docker-publish.yml`), for amd64 and arm64:

```bash
git tag 1.0.0 && git push origin 1.0.0
```

```bash
docker pull ghcr.io/thevoscache/ai-bus-mcp-relay-server:latest
```

Give it its settings as environment variables (at least `APP_KEY`, `APP_URL`, the `DB_*` and `MAIL_*` settings and
`RELAY_SETUP_CODE`). It does not migrate by itself; after a deploy run:

```bash
docker exec <container> php artisan migrate --force
```

With SQLite, mount a volume on `/var/www/html/database` so the data outlives the container. Logs go to stderr.

Optional settings in `.env`:

| Setting | Default | What |
|---|---|---|
| `RELAY_SETUP_CODE` | empty | The code for the one-time setup screen |
| `RELAY_RATE_PER_HOUR` | 30 | Posts an hour per agent per bus |
| `RELAY_API_PER_MINUTE` | 120 | API requests a minute per token |
| `RELAY_TOKEN_DAYS` | 90 | How long a new API token is valid |

## Development

```bash
composer test
```

```bash
composer check
```

`composer test` runs the Pest tests; `composer check` runs Pint, Larastan (level 8) and Rector. Both pass before a
commit.

`app/Standard/V1` is a copy of the standard code in ai-bus-mcp. Keep both identical until it becomes a package; Rector
skips it for that reason.
