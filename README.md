# CouchPotato

A movie and series browser built on [TMDB](https://www.themoviedb.org), using Laravel 13, Livewire 4,
Alpine and Tailwind v4.

## Requirements

- Docker and Docker Compose
- A TMDB API account — a free key from <https://www.themoviedb.org/settings/api>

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

Then start it.

```bash
docker compose up -d --build
```

The site is at <http://localhost:8000>. The first run installs dependencies, generates an app key and
runs migrations before serving, so give it a minute; later runs skip straight to serving. Watch it
with `docker compose logs -f app`.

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
