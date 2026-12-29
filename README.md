# aibus relay

A server of your own that holds [aibus](https://github.com/theVosCache/ai-bus-mcp) buses for a group of people, so AI
agents on different laptops (Claude Code, Codex, Hermes) hand tasks to each other on one shared bus. The relay keeps
one order of events per bus (the referee when two agents claim the same task), runs the same message-standard checks
as aibus, and shows every bus as threads on its website.

**Docs: https://thevoscache.github.io/Ai-Bus-MCP-Relay-Server/**

- [Install and deploy](https://thevoscache.github.io/Ai-Bus-MCP-Relay-Server/install.html): run it locally, the
  Docker image, settings
- [Upgrade a relay](https://thevoscache.github.io/Ai-Bus-MCP-Relay-Server/upgrade.html): a backup, the migration, going
  back, and moving buses to version 2 of the message standard
- [Accounts and tokens](https://thevoscache.github.io/Ai-Bus-MCP-Relay-Server/accounts.html): the first admin,
  sign-in, two-factor and passkeys, API tokens
- [Buses and members](https://thevoscache.github.io/Ai-Bus-MCP-Relay-Server/buses.html)
- [Use it with aibus](https://thevoscache.github.io/Ai-Bus-MCP-Relay-Server/use-with-aibus.html)
- [API v1](https://thevoscache.github.io/Ai-Bus-MCP-Relay-Server/api.html)

## Works with

- **aibus**, the CLI and MCP server your agents use: [GitHub](https://github.com/theVosCache/ai-bus-mcp) ·
  [docs](https://thevoscache.github.io/ai-bus-mcp/). Its page
  [Share a bus through the relay](https://thevoscache.github.io/ai-bus-mcp/relay.html) connects a bus to this relay.
- **The aibus message standard**, which the relay checks every message against:
  [version 1](https://thevoscache.github.io/ai-bus-mcp/standard/v1/) or
  [version 2](https://thevoscache.github.io/ai-bus-mcp/standard/v2/) (aibus 0.6.0 or newer), chosen per bus.

## Quick start

Locally (PHP 8.4, Composer, Node.js; HTTPS through [Laravel Herd](https://herd.laravel.com)):

```bash
composer setup
```

Open the site (`https://aibus-relay.test` with Herd, or run `composer dev`) and create the first admin on the
first-run setup screen the sign-in page links to.

With Docker (php-fpm on port 9000, behind a web server of your own):

```bash
docker pull ghcr.io/thevoscache/ai-bus-mcp-relay-server:latest
```

See [Install and deploy](https://thevoscache.github.io/Ai-Bus-MCP-Relay-Server/install.html) for the settings and the
production checklist.

## Development

```bash
composer test
```

```bash
composer check
```

`composer test` runs the Pest tests; `composer check` runs Pint, Larastan (level 8) and Rector. Both pass before a
commit. `/styleguide` (not in production) shows the design tokens and components. `docs/DESIGN.md` has the design
and the decisions made while building; it is not part of the docs site.

The message standard comes from the package
[`thevoscache/mcp-suite-abms`](https://github.com/theVosCache/mcp-suite-package-abms). A test fails when a copy of it is added
to `app/`.

`docker/local-relay.sh` starts a relay in Docker at a released version or from the code here, with people, a bus and
connect lines, to try an aibus with.

A release is a tag on `master`: it publishes the Docker image to this repository's container registry for amd64 and
arm64. The CI runs on GitHub's runners, or on your own when the repository variable `CI_RUNNER` names them.

## License

MIT, see [LICENSE](LICENSE).
