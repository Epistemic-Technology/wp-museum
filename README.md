# Museum for WordPress

A WordPress plugin for running an online museum. Define your own kinds of
objects with custom fields and image galleries, group them into collections, and
show and search them with blocks that follow your theme.

**[User documentation](https://epistemic-technology.github.io/wp-museum/)**

## Installation

Upload the [latest release](https://github.com/Epistemic-Technology/wp-museum/releases/latest)
under **Plugins → Add New → Upload Plugin**, then activate it.

## Requirements

- WordPress 6.9+
- PHP 8.2+

## Development

The local environment runs on Docker Compose, orchestrated through `npm run`
scripts. Lando is still supported as an alternative; both share config via
symlinks from `.lando/` into `docker/`.

### Setup

1. `cp .env.example .env` and set `WP_HOME` to the URL your browser will hit
   (e.g. `http://localhost:8080`, or `http://<host>.<tailnet>.ts.net:8080` for
   remote development over Tailscale).
2. `npm run setup` — generates self-signed certs, builds the container image,
   starts services, installs dependencies, builds assets, downloads WordPress,
   and bootstraps both dev and test sites.

### Common commands

- `npm run up` / `npm run down` — start/stop services
- `npm run shell` — bash inside the dev container
- `npm run wp -- <args>` — WP-CLI
- `npm run test` — PHPUnit with automatic test-site reset
- `npm run test:e2e` — Playwright end-to-end tests
- `npm run lint` / `npm run lint:fix` — PHP coding standards

See [CLAUDE.md](CLAUDE.md) for the full command reference.

### Building a release

`./release.sh --package-only` builds `release/wp-museum.zip` from the working
tree. `./release.sh --minor` (or `--major`, `--patch`, `--current`) also tags the
version and drafts a GitHub release. Add the version to the changelog in
`readme.txt` first.

The icon, banner and screenshots for the WordPress.org listing are in
`.wordpress-org/`. They go in the plugin's SVN `assets` folder, not in the zip.

### Lando (alternative)

All existing `lando <cmd>` tooling continues to work against the same config.

## Authors

Museum for WordPress is developed by [Mike Thicke](https://www.mikethicke.com/).

## Support

Development is partially supported by the [University of Toronto Scientific
Instrument Collection (UTSIC)](https://utsic.utoronto.ca/) and the [Dunlap
Institute for Astronomy and Astrophysics](https://www.dunlap.utoronto.ca).

## License

This project is licensed under the [GNU General Public License, version 2 or later](LICENSE.md).
