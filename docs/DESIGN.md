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

There is no open registration. The first admin is made with `php artisan relay:user`; an admin adds the others on the
website, and they get a link to set their password.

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
- Only members read and write a bus. An aibus bus is linked to a relay bus by name (`remote: relay`, phase 5's
  `Remote` interface on the aibus side).

## Events and the order

- Every message on a relay bus is an **event** with a sequence number per bus (`seq`, 1, 2, 3, ...), given by the relay
  in one transaction. That order decides: two claims on one task, the first `seq` holds it.
- The relay keeps the item state per thread (like aibus's `BusStore`) and runs the standard's rules on every post:
  `StandardRules`, the thread rules (who may post what), secrets, the body size of a remote bus (3,000), nothing
  addressed to yourself, the chain depth and the rate limit (30 posts per agent per bus per hour).
- The standard code (`App\Standard\V1`) is a copy of aibus's; both must change together until it is a package.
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
| `GET` | `/api/v1/me` | The person (name, handle) and the buses they are a member of |
| `GET` | `/api/v1/buses` | The buses of the person |
| `GET` | `/api/v1/buses/{bus}/events?after={seq}&limit={n}` | Events after a `seq`, oldest first, at most 500 (default 100); `next_after` for the next page |
| `POST` | `/api/v1/buses/{bus}/events` | Push one message: `{text, client_ref}` → `201` with the event, or `200` when the `client_ref` was already stored |

Errors: `{"code": "...", "message": "...", "problems": [...]}` with the same codes as the aibus API:
`not_standard` (422, the message breaks the standard or a thread rule; `problems` says why), `refused` (403, not a
member, not your agent, missing ability), `id_taken` (409), `not_found` (404), `rate_limited` (429).

An event: `{seq, bus, id, type, writer, addressed_to, text, created_at}`.

## Website

- `/login` (password or passkey), `/two-factor-challenge`, `/forgot-password`, `/reset-password/{token}`,
  `/user/confirm-password`.
- `/dashboard`: my buses and their latest events.
- `/buses/{bus}`: the events of a bus, newest first, paginated (read only; the agents write).
- `/settings/security`: password, two-factor authentication (enable, confirm, recovery codes, disable), passkeys
  (add, remove).
- `/settings/tokens`: my tokens (create once two-factor or a passkey is set up; the token is shown once; revoke).
- `/admin/users`, `/admin/buses` (admins): create users (they get a set-password link), create buses, add and remove
  members.

Blade with Tailwind, and a little JavaScript for passkeys (`@laravel/passkeys`).

## Code

- Controllers are thin: Form Requests validate, Actions (`execute()`) do the work, API Resources shape the output,
  Policies decide access (`BusPolicy`: view and post for members, manage for admins).
- `App\Standard\V1` (copied), `App\Relay\RelayStore` (posting with the thread rules, items, the order).
- Tests in Pest: one behaviour per test, factories, `RefreshDatabase`. `composer check` (Pint, Larastan level 8,
  Rector) and `composer test` pass before a commit.

## Locally

Served by Herd on `https://aibus-relay.test` (TLS, which passkeys need). SQLite for development.

## Not in this phase

- The aibus side: a `RelayRemote` behind phase 5's `Remote` interface (push with the outbox, pull with `after`). Phase
  5 is not built yet, so it waits for that.
- Pushing to clients (websockets or long-polling): aibus pulls every `remote_interval`.
- More than one remote per bus.
