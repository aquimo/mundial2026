# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Environment

- **Local stack:** WAMP (Windows) — Apache + PHP 8+ + MySQL/MariaDB
- **Dev URL:** `http://localhost/mundial2026/`
- **Admin URL:** `http://localhost/mundial2026/admin/`
- **DB name:** `mundial26`
- No Composer, no npm — zero external dependencies.

## Database Setup

Import schema via phpMyAdmin or CLI:

```bash
mysql -u root -p mundial26 < database/mundial26.sql
```

Seed scripts (optional, for dev data):

```bash
mysql -u root -p mundial26 < database/seed_teams_2026.sql
mysql -u root -p mundial26 < database/seed_stadiums_2026.sql
mysql -u root -p mundial26 < database/seed_demo_users.sql
```

## Configuration

All runtime config is in `.env` at the project root. Key variables:

```env
USE_DATABASE=true     # true = MySQL (production), false = JSON fallback
DB_HOST=localhost
DB_NAME=mundial26
DB_USER=root
DB_PASS=
APP_ENV=development
APP_DEBUG=true
CACHE_ENABLED=false
```

`Database` class (`backend/config/database.php`) parses `.env` manually — no dotenv library. It populates `$_ENV` and `$_SERVER`.

## Architecture

Data always flows in one direction:

```
Frontend PHP / Admin pages
    ↓
DataProvider  (backend/models/DataProvider.php)
    ↓
Repositories  (backend/repositories/)
    ↓
MySQL
```

**JSON fallback** (`backend/providers/JsonProvider.php` + `data/*.json`) is only used when `USE_DATABASE=false`. MySQL is the authoritative source.

### DataProvider

Central entry point for all data reads. Instantiated directly in page files:

```php
$dataProvider = new DataProvider();
$dataProvider->getTeams();
$dataProvider->getMatches();
$dataProvider->getLiveMatches();
$dataProvider->getTodayMatches();
$dataProvider->getGroups();
$dataProvider->getNews();
$dataProvider->getStadiums();
$dataProvider->getPlayers();
```

It loads repositories internally. Frontend pages must never access repositories or the `Database` class directly.

### Repositories

`BaseRepository` (`backend/repositories/BaseRepository.php`) provides `all()`, `find()`, `create()`, `update()`, `delete()`, `query()`. All repositories extend it.

Available repositories: `TeamRepository`, `PlayerRepository`, `MatchRepository`, `GroupRepository`, `StadiumRepository`, `NewsRepository`, `UserRepository`, `FavoriteRepository`, `NotificationRepository`, `AdRepository`.

### Services

Used for business logic beyond simple queries. Instantiated by admin pages or controllers — not by DataProvider.

- `MatchService` — live match status logic
- `GroupService` — standings calculations
- `NewsService` — editorial management
- `UserService` — registration, auth, sessions
- `FavoriteService` — multi-type favorites (teams, matches, news, players, stadiums)

### API (`backend/api/index.php`)

REST gateway used by JS and admin for auth, favorites, and live data. Routes are defined via `backend/config/router.php` using `AuthController`, `FavoritesController`, and `AdminController`.

### Tournament constants

`backend/config/TournamentConfig.php` holds the FIFA 2026 format constants: 48 teams, 12 groups (A–L), phase names, and knockout bracket slots. Use this class instead of hardcoding these values.

## i18n

Only `lang/pt.php` exists. The system has i18n infrastructure but is currently single-language (Portuguese).

## Admin Panel

Admin pages live in `admin/`. Authentication is enforced via `admin/auth.php` → `requireAdmin()`. All admin pages call `requireAdmin()` at the top before any output.

New admin pages should follow the pattern in `admin/index.php`: call `requireAdmin()`, then instantiate `DataProvider`.

## Known Issues (validate before changing)

- `DataProvider::getGroups()` may still read JSON directly even with `USE_DATABASE=true`.
- `frontend/js/main.js` and `frontend/js/match-engine.js` fetch `/data/*.json` directly — conflicts with MySQL-first architecture.
- `UserService` references `APP_URL` constant, which is not guaranteed to be loaded.
- Two competing favorites implementations: simple per-team (old controllers) vs. multi-type via `FavoriteService`/`FavoriteRepository`.
- Some pages reference routes that don't have corresponding PHP files yet (`favorites.php`, `notifications.php`, `settings.php`, `team.php`, `player.php`, `stadium.php`).
- `backend/api/index.php` has public data endpoints marked as temporarily disabled.

## Development Rules

- New data access must follow `Frontend → DataProvider → Repositories → MySQL`.
- Do not access `Database` or repositories directly from frontend page files.
- Do not read `data/*.json` from frontend JS as a primary data source.
- Do not introduce Composer packages or npm without explicit need.
- Preserve compatibility with WAMP and shared hosting (no CLI-only PHP features).
