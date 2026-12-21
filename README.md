<div align="center">

# URL Shortener API

**A small, clean REST API for shortening URLs, built on Laravel 12 with a repository–service architecture.**

[![Tests](https://github.com/abhinand-codes/url-shortener-api/actions/workflows/tests.yml/badge.svg)](https://github.com/abhinand-codes/url-shortener-api/actions/workflows/tests.yml)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-ready-4479A1?style=flat-square&logo=mysql&logoColor=white)
![REST](https://img.shields.io/badge/API-REST-2C5364?style=flat-square)

</div>

## Highlights

- **Collision-free short codes.** The code is the row's auto-increment ID encoded in Base62 (`app/Helpers/Base62.php`), so there are no retries and no random-string collisions.
- **Layered design.** `Controller → Service → Repository → Model`. Controllers stay thin, business logic lives in `ShortUrlService`, and data access is isolated in `ShortUrlRepository`.
- **Validated input.** Form Requests (`StoreShortUrlRequest`, `UpdateShortUrlRequest`) and an API Resource for the stats payload.
- **Click tracking.** Every redirect increments a counter exposed by the stats endpoint.

## API

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/short-urls` | Create a short URL from `original_url` |
| `GET` | `/api/short-urls/{code}/stats` | Original URL and click count |
| `PUT` | `/api/short-urls/{code}` | Change the destination URL |
| `DELETE` | `/api/short-urls/{code}` | Delete a short URL |
| `GET` | `/{code}` | Redirect to the original URL and record the click |

```bash
curl -X POST http://localhost:8000/api/short-urls \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"original_url": "https://laravel.com/docs"}'
```

## Run locally

```bash
git clone https://github.com/abhinand-codes/url-shortener-api.git
cd url-shortener-api
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan serve
```

The default `.env.example` uses SQLite; set `DB_CONNECTION=mysql` and the `DB_*` values to use MySQL.

## Tests

```bash
php artisan test
```

13 tests cover creating, validating, redirecting (with click counting), stats, updating and deleting short URLs, plus the Base62 encoder. CI runs them on PHP 8.2, 8.3 and 8.4 for every push and pull request.

## Project layout

```
app/
├── Helpers/Base62.php            # ID → short code
├── Http/Controllers/             # Api/ShortUrlController, RedirectController
├── Http/Requests/                # Validation
├── Http/Resources/               # ShortUrlStatsResource
├── Repositories/ShortUrlRepository.php
└── Services/ShortUrlService.php
```

## Roadmap

- Rate limiting and optional link expiry
- Redis caching for hot redirects
