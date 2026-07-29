# CouchPotato

A movie and series browser built on [TMDB](https://www.themoviedb.org), using Laravel 13, Livewire 4,
Alpine and Tailwind v4.

## Requirements

- Docker and Docker Compose
- A TMDB API account — a free key from <https://www.themoviedb.org/settings/api>

Everything else (PHP, Composer, Node, MariaDB) runs in containers. Nothing needs to be installed on
the host.

## Setup

```bash
git clone https://github.com/Kahoiz/movie-website.git
cd movie-website
cp .env.example .env
```

Add your TMDB credentials to `.env`. Either one works on its own; the read access token is preferred
and is used when both are present.

```
TMDB_API_KEY=your-api-key
TMDB_READ_ACCESS_TOKEN=your-read-access-token
```

Then bring the stack up and initialise the app.

```bash
docker compose up -d --build

docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

The `node` container installs its own dependencies and compiles assets on start, so there is no
separate build step. It stays running and recompiles on change.

The site is at <http://localhost:8000>.

## Services

| Service      | Purpose                                  | Address                                    |
| ------------ | ---------------------------------------- | ------------------------------------------ |
| `app`        | PHP dev server                           | <http://localhost:8000>                    |
| `node`       | Vite, compiling assets on change         | —                                          |
| `db`         | MariaDB                                  | `localhost:3306` (`movie_db`, user `root`) |
| `phpmyadmin` | Database browser                         | <http://localhost:8080>                    |
| `tailscale`  | Optional HTTPS tunnel for device testing | needs `TS_AUTHKEY` in `.env`               |
| `playwright` | Optional, for screenshots                | start with `--profile tools`               |

`tailscale` and `playwright` are only needed for testing on a real device and for automated
screenshots respectively. The app runs without either.

## Development

```bash
docker compose exec app php artisan test
docker compose exec app ./vendor/bin/pint
docker compose exec app ./vendor/bin/phpstan analyse --memory-limit=1G
```

PHPStan needs the raised memory limit; it exceeds PHP's 128M default and the failure reads as a
crash rather than a configuration problem.

Changes to `.env` need `docker compose restart app`. The dev server runs with `--no-reload` so that
it forks workers, and the trade-off is that it no longer watches `.env` for changes.

## Deployment

Set `SESSION_SECURE_COOKIE=true` when serving over HTTPS.

The service worker must never cache HTML. Livewire embeds a component snapshot and checksum in the
document and Blade embeds a per-session CSRF token, so a stale cached page breaks `wire:click` and
returns 419 on every POST. Navigation requests stay network-only.

## Attribution

This product uses the TMDB API but is not endorsed or certified by TMDB.
