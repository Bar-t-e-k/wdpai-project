# Radar Ciszy

Radar Ciszy (Quiet Radar) is a web application for finding and sharing quiet
places. It is built with PHP and PostgreSQL and follows a lightweight
Model-View-Controller structure.

## Features

- Browse and filter places by category and maximum noise level.
- View place details, noise measurements, measurement history, and reviews.
- Register and sign in with accounts stored in PostgreSQL.
- Submit a new place after signing in.
- Access the community page and a role-protected moderation page.
- Protect form submissions with session-based CSRF tokens.

## Technology

| Component | Technology |
| --- | --- |
| Backend | PHP 8.3 with PHP-FPM |
| Web server | Nginx |
| Database | PostgreSQL |
| Local environment | Docker Compose |
| Database access | PDO with prepared statements |
| Autoloading | Composer PSR-4 |

## Requirements

- Docker Desktop with Docker Compose v2.
- Git, if cloning the repository.

PHP and PostgreSQL do not need to be installed on the host.

## Getting started

Clone the repository and create a local environment file:

```bash
git clone https://github.com/Bar-t-e-k/wdpai-project.git
cd wdpai-project
cp .env.example .env
```

In Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`.
Edit `.env` and replace the placeholder values for `POSTGRES_PASSWORD` and
`PGADMIN_DEFAULT_PASSWORD`. Do not commit `.env`.

Build and start the services:

```bash
docker compose up --build -d
```

Open the application at <http://localhost:8080>.

### Local service URLs

| Service | Default address |
| --- | --- |
| Application | <http://localhost:8080> |
| pgAdmin | <http://localhost:5050> |
| Mailpit | <http://localhost:8025> |
| PostgreSQL | `localhost:5433` |

Ports can be changed in `.env`. PostgreSQL listens on port `5432` inside the
Docker network.

## Database setup

On an empty PostgreSQL volume, the database container runs the SQL files in
`docker/db/` during initialization:

- `01-create-places.sql` creates places, measurements, and reviews, then inserts
  sample places.
- `02-create-users.sql` creates the users table and a case-insensitive unique
  index for email addresses.
- `03-normalize-user-email.sql` safely migrates existing user tables to the same
  email uniqueness rule. It stops without changing the schema if addresses
  differing only by case already exist.

The initialization scripts are not rerun automatically when a database volume
already exists. To apply the email migration to an existing database, start the
services and run:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/03-normalize-user-email.sql'
```

The migration is transactional and can be safely rerun. If it reports
case-insensitive duplicates, resolve those accounts before rerunning it; the
migration does not delete or merge users. To add the users table to an older
database that does not have it, apply `02-create-users.sql` first. If the places
tables are missing, apply `01-create-places.sql` as well.

## Accounts and access

Register through `/register`. Normal accounts are stored in the `users` table;
passwords are stored as hashes. All accounts, including moderators and admins,
sign in through `/login` and are authenticated against the stored password
hash. Sign out using the **Log out** button.

Places and the community page are public. Adding a place requires a signed-in
account. The moderation page requires the `moderator` or `admin` role. There
are no built-in administrator credentials; assign elevated roles through the
`users.role` column in the database.

When HTTPS terminates at a reverse proxy, configure it to overwrite
`X-Forwarded-Proto` with the original request scheme (`https` for HTTPS).
Nginx forwards this header to PHP, which uses it to set the session cookie's
`Secure` flag. Keep the Nginx/PHP backend inaccessible to untrusted clients so
they cannot supply this header directly. For local HTTP, the `Secure` flag
remains disabled.

## Main routes

| Route | Access | Purpose |
| --- | --- | --- |
| `/` | Public | Home page |
| `/about` | Public | About the project |
| `/places` | Public | Browse and filter places |
| `/places/{id}` | Public | View place details |
| `/places/add` | Signed-in users | Submit a place |
| `/community` | Public | Community page |
| `/moderation` | Moderators and admins | Moderation page |
| `/register` | Signed-out users | Create an account |
| `/login` | Signed-out users | Sign in |
| `/logout` | POST with a valid CSRF token | Sign out |

## Project structure

```text
.
├── docker/
│   ├── db/                 # Database initialization scripts
│   ├── nginx/              # Nginx image and configuration
│   └── php/                # PHP-FPM image
├── public/
│   ├── css/                # Stylesheets
│   ├── js/                 # Browser-side scripts
│   ├── views/              # PHP presentation templates
│   └── index.php           # Front controller and route registration
├── src/
│   ├── controllers/        # Application controllers
│   ├── models/             # Place, review, and user models
│   ├── repositories/       # Database queries and row mapping
│   ├── Database.php        # PDO connection setup
│   └── Routing.php         # HTTP router
├── .env.example            # Safe local configuration template
├── composer.json           # PSR-4 autoload configuration
└── docker-compose.yaml     # Local service definitions
```

The front controller starts the session and dispatches requests. Controllers
coordinate application behavior, repositories handle database queries, models
represent domain data, and templates render HTML.

## Development and verification

Useful Docker Compose commands:

```bash
docker compose ps
docker compose logs -f php
docker compose logs -f db
docker compose exec php php -l src/controllers/AuthController.php
docker compose exec php php -l public/views/register.html.php
```

No automated test suite is configured in the repository. For a manual smoke
test, register an account, confirm that registration returns to the login
page, try an incorrect password, sign in with the correct password, and sign
out. Also check that missing or invalid CSRF tokens are rejected, signed-out
users cannot add places or open moderation, regular users cannot open
moderation, and the community page remains public.

## Security notes

- Keep database and optional test credentials in `.env`; never commit that
  file.
- Form submissions use CSRF tokens, and session cookies use `HttpOnly`,
  `SameSite=Lax`, and `Secure` when the request uses HTTPS.
- PHP-FPM does not display errors to users, logs errors, and excludes function
  arguments from exception traces.
- Use HTTPS in production.

## Author

Bartłomiej Zięcina