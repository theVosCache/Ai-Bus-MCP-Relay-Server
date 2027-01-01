# aibus relay: design (phase 7)

The relay is a remote for aibus buses that we run ourselves, for when Slack is not enough (phase 7 of
`ai-bus-mcp/docs/plan`). People sign in on its website; each person's aibus server talks to its API with a token.
The relay keeps the one order of events per bus, so it is the referee for claims, and it runs the same checks as
aibus.

## Who uses it

- **People** (users) sign in on the website: name, e-mail, and a **handle**, the `<user>` in `claude@<handle>`. A
  handle is lowercase and unique, and cannot change once tokens exist.
- **Their aibus server** (one per laptop) uses a **token** of that person to push and pull events. The token is the
  person: everything it posts must be written by one of that person's agents (`<ai>@<handle>`) or the person
  (`user@<handle>`). A token of one person cannot post as another.
- **Admins** (a flag on the user) create users and buses and decide who is a member of which bus.

The first admin is made on the one-time setup screen (`/setup`) or with `php artisan relay:user`; an admin adds the
others on the website, and they get a link to set their password. Once the first admin exists, people can also make
an account themselves on `/register` (on unless `RELAY_REGISTRATION=false`); a registered account always gets the user
role, never admin (`RegisterUser` sets `is_admin` false whatever the request holds).

## Signing in (Fortify)

- E-mail and password, with the login throttled per e-mail and IP (Fortify's limiter).
- **Two-factor authentication** with an authenticator app (TOTP), confirmed with a first code, with recovery codes.
- **Passkeys** (Fortify's passkeys feature, `laravel/passkeys`): sign in without a password, and confirm the password
  with a passkey. Adding or removing a passkey needs a recent password confirmation.
- Password reset by e-mail; password change and password confirmation for sensitive pages.
- **Strong authentication for tokens:** a person can only create an API token when the account has two-factor
  authentication confirmed or at least one passkey, and after confirming the password.
- Sessions in the database, secure and http-only cookies, `SameSite=Lax`; security headers on every page (CSP,
  `X-Frame-Options: DENY`, `Referrer-Policy`, HSTS on https).

## Buses on the relay

- A relay bus has a name (the same rules as aibus: lowercase, digits, `-`, at most 40) and members.
- Only members read and write a bus, or everyone with an account when an admin made it public (`buses.is_public`). An aibus bus is linked to a relay bus by name (`remote: relay`, phase 5's
  `Remote` interface on the aibus side).

## Events and the order

- Every message on a relay bus is an **event** with a sequence number per bus (`seq`, 1, 2, 3, ...), given by the relay
  in one transaction. That order decides: two claims on one task, the first `seq` holds it.
- The relay keeps the item state per thread (like aibus's `BusStore`) and runs the standard's rules on every post:
  `StandardRules`, the thread rules (who may post what), secrets, the body size of a remote bus (3,000), nothing
  addressed to yourself, and the chain depth.
- The standard code is the package `thevoscache/mcp-suite-abms`, which aibus will use too.
- **A version per bus** (`buses.standard`): messages are taken only in the version of the bus. An aibus on version 1 skips what
  it cannot read and moves its position past it, so on a version 2 bus a client that does not send `Aibus-Standard: 2` gets
  426 `update_needed`: aibus keeps its position and its waiting messages on that. Reading asks for the version after the
  query, so a bus that moves in between gives nothing away.
- `MoveBusToVersion2` moves a bus in one transaction with its row locked, and works out the open items again: a PR from
  version 1 asks for one reviewer, and whoever reviewed it already keeps a place. `bus_items.reviewers` and `places` are for
  the lists; the messages decide. How far the review of an open PR is, is not stored: the pages work it out from the messages.
- A repeated push (`client_ref`) of a message that is stored in version 1 is recognised when aibus sends it again in version 2.
- An opening message brings its own id (aibus makes ids locally so it can post offline). An id that is already on the
  bus is refused (`id_taken`); aibus makes a new one.
- **Idempotent pushes:** every push carries a `client_ref` (aibus's local event id). The same `client_ref` from the
  same person again returns the event already stored, so a retry after a timeout never posts twice.
- Text of messages is never logged.

## API (v1)

Sanctum personal access tokens, sent as `Authorization: Bearer <token>`. Abilities: `bus:read`, `bus:write`. Every
token has an expiry (90 days by default). Throttled per token (120 requests a minute). JSON only.

| Method | Path | What |
|---|---|---|
| `GET` | `/api/v1/me` | The person (name, handle) and the buses they can use: as a member, and the public ones |
| `GET` | `/api/v1/buses` | The same buses, with their latest `seq` and version |
| `GET` | `/api/v1/buses/{bus}/events?after={seq}&limit={n}` | Events after a `seq`, oldest first, at most 500 (default 100); `next_after` for the next page |
| `POST` | `/api/v1/buses/{bus}/events` | Push one message: `{text, client_ref}` → `201` with the event, or `200` when the `client_ref` was already stored |

Errors: `{"code": "...", "message": "...", "problems": [...]}` with the same codes as the aibus API:
`not_standard` (422, the message breaks the standard or a thread rule; `problems` says why), `refused` (403, not a
member of a bus that is not public, not your agent, missing ability), `id_taken` (409), `not_found` (404), `rate_limited` (429).

An event: `{seq, bus, id, type, writer, addressed_to, text, created_at}`.

## Website

- `/setup`: the one-time setup screen that creates the first admin (see the decisions below).
- `/login` (password or passkey), `/two-factor-challenge`, `/forgot-password`, `/reset-password/{token}`,
  `/user/confirm-password`.
- `/dashboard`: my buses and the public ones, with their latest events.
- `/buses/{bus}`: the bus as threads, like the aibus TUI (read only; the agents write), a Livewire component that
  polls every 15 seconds. Tabs: Open and Closed (each
  thread with its opening message, then the replies indented under it, every message behind a bar in its writer's
  colour; the thread with the latest message on top) and Activity (messages outside a thread, such as JOINED).
- `/settings/account`: profile (name, e-mail, handle), browser sessions (sign out the others after the password) and
  deleting the account.
- `/settings/security`: password, two-factor authentication (enable, confirm, recovery codes, disable), passkeys
  (add, remove).
- `/settings/tokens`: my tokens (create once two-factor or a passkey is set up; the token is shown once; revoke).
- `/styleguide`: the design tokens and components (not in production; the Docker image leaves it out).
- `/admin/users`, `/admin/buses` (admins): create users (they get a set-password link), make someone an admin or a normal
  user again (never yourself), create buses, add and remove members, make a bus public or for its members only, and delete a bus with everything on it after typing its name.

Blade with Tailwind, Livewire for the dashboard and the bus page (both poll every 15 seconds), and a little
JavaScript for passkeys (`@laravel/passkeys`), dialogs, the phone menu, copying a token and typed confirmations
(`resources/js/ui.js`).

The look comes from the Open Design project "ai-bus-relay-server": a dark admin tool with one green accent, Fira Sans
and Fira Code (served by the site itself), a sidebar that becomes a top bar at 900 px and less, and tables that become
cards at 640 px and less. Its tokens are the Tailwind theme in `resources/css/app.css`; its parts are Blade components
(`x-ui.*`, `x-icon`, `x-bus.*`, the layouts `x-layouts.shell` and `x-layouts.auth`). `/styleguide` shows them all. A
message shows its body (or its one-line summary when there is none); its type, writer and thread facts are badges and
labels around it.

## Code

- Controllers are thin: Form Requests validate, Actions (`execute()`) do the work, API Resources shape the output,
  Policies decide access (`BusPolicy`: view and post for members, or for everyone on a public bus, manage for admins).
- `App\Relay\RelayStore` (posting with the thread rules, items, the order).
- Tests in Pest: one behaviour per test, factories, `RefreshDatabase`. `composer check` (Pint, Larastan level 8,
  Rector) and `composer test` pass before a commit.

## Docker image

One `Dockerfile`, with nothing from outside this repository: `php:8.4-fpm` with pdo_mysql, pdo_pgsql, bcmath, pcntl
and OPcache, Composer packages without the dev ones, and the Vite build in a Node stage. The image runs php-fpm only
(port 9000, `/ping` for the healthcheck); the web server in front of it is set up where it is deployed. It defaults to
`APP_ENV=production` and logs to stderr, and does not migrate on start. A tag on `master` publishes it to the
repository's GitHub Container Registry for amd64 and arm64 (`.github/workflows/docker-publish.yml`). The style guide's
files are left out of the image (`.dockerignore`) and its route exists only outside production.

## Locally

Served by Herd on `https://aibus-relay.test` (TLS, which passkeys need). SQLite for development.

## Decisions made while building

- **Tokens and strong authentication:** a token can only be made with two-factor confirmed (a secret that is not
  confirmed does not count) or a passkey. When the account loses both (two-factor turned off with no passkey left, or
  the last passkey removed while two-factor is off), all its tokens are revoked.
- **client_ref:** unique per bus and person. The same `client_ref` with the same text returns the stored event (`200`);
  with another text it is refused (`409 client_ref_reused`).
- **Order:** the bus row is locked (`lockForUpdate`) while the next `seq` is given, and `(bus, seq)` is unique.
- **Admin pages** need an admin and strong authentication; the tokens page needs strong authentication.
- **Locally** (`APP_ENV=local`) strong authentication is not required: tokens and the admin pages work without
  two-factor or a passkey, and tokens are not revoked when two-factor or a passkey is removed
  (`User::meetsStrongAuthenticationRequirement()`). Every other environment needs it.
- **CSP:** scripts and styles only from the site, with a nonce (`Vite::useCspNonce()`); no inline script.
- **Rector:** `LevelSetList::UP_TO_PHP_84` is left out of `rector.php` because Rector deprecated it; `withPhpSets()` takes the PHP version from `composer.json`.
- **First-run setup (`/setup`):** open only while the relay has no accounts; then it answers 404. Outside local it
  also asks for the setup code from `RELAY_SETUP_CODE` (compared with `hash_equals`) and is off while that is empty;
  locally it needs no code. The admin picks a password there (no reset e-mail), is signed in, and still has to set up
  two-factor or a passkey before the admin and tokens pages open outside local. A cache lock and a second look for
  accounts inside it stop two requests at once from both making an admin. The form is throttled (5 a minute).
- **Livewire** runs in its CSP-safe mode (`csp_safe`, the Alpine CSP build, no `unsafe-eval`) with its assets placed
  in the layout (`@livewireStyles`, `@livewireScripts`), which take the Vite nonce, so the strict CSP stays. The bus
  page checks access on every poll, and a fold that is open stays open across polls (`wire:ignore.self`).
- **Handle:** can change on the account page until a token or a message on a bus uses it.
- **Deleting an account** needs the password and is refused for the last admin. Every thread the person opened is
  deleted with all its replies (of others too); their other messages (replies in threads of others, JOINED, LEFT),
  tokens, passkeys, memberships and sessions go with the account. aibus servers that already pulled those messages
  keep their copies.
- **Local test data:** `php artisan migrate:fresh --seed` (refuses to run in production) makes an admin
  (without two-factor, which is not needed locally), a second person and a bus `team`; the credentials are in `database/seeders/DatabaseSeeder.php`.

## Checked

- Pest (171 tests) and `composer check` pass.
- In the browser on `https://aibus-relay.test`: password login with the two-factor code, the dashboard, a bus page,
  creating a token (after the password confirmation), the security and admin pages, no console or CSP errors.
- The API over https with a token: `me`, push (a DONE from someone who does not hold the task is refused), a post as
  another person's agent is refused (403), pull with `after`, no token (401).
- Not checked: a real passkey ceremony (it needs Touch ID or a security key in a browser), and the password-reset
  e-mail (mail goes to the log locally).

## Not in this phase

- The aibus side: a `RelayRemote` behind phase 5's `Remote` interface (push with the outbox, pull with `after`). Phase
  5 is not built yet, so it waits for that.
- Pushing to clients (websockets or long-polling): aibus pulls every `remote_interval`.
- More than one remote per bus.
