# Radar Ciszy

Radar Ciszy (Quiet Radar) is a web application for people looking for quieter
places amid urban noise. It supports finding and sharing those places, and is
built with PHP and PostgreSQL using a lightweight Model-View-Controller
structure.

## Features

| Area | Functionality |
| --- | --- |
| Places | Browse and filter by category and maximum noise level; view details, measurements, history, and reviews. |
| Accounts | Register, sign in, and submit places; passwords are stored as hashes. |
| Login protection | Limit sign-in attempts to five per remote IP in a rolling 15-minute window. |
| Languages | Switch the interface between Polish and English; the selection is stored in the session. |
| Community and moderation | Read public forum posts and knowledge-base articles; signed-in users can post, comment, report comments, and apply to become a knowledge author. |
| Request protection | Protect form submissions with session-based CSRF tokens. |
| Live sound meter | Measure an approximate dBFS audio signal locally in a compatible browser; microphone access is requested only after the user starts listening. |
| Privacy notice | Provide a bilingual mock privacy page and an informational, dismissible cookie/storage notice. |

### Live sound meter

The microphone meter uses the browser's MediaDevices and Web Audio APIs; it
does not require an API key or an additional service. It reports an approximate
dBFS signal level, not calibrated sound pressure in dB SPL. Microphone
sensitivity and device processing vary, so this reading is not comparable to
the dB values submitted for places and is never copied into the place form.
Audio is analyzed in the browser only; the application does not record, store,
or upload it. Microphone access requires HTTPS, except on `localhost`.

### Privacy notice and data retention

The public `/privacy` page and cookie notice contain **demonstration data only**.
The sample controller identity and `privacy@example.invalid` address are not
real contact details; replace them, confirm the applicable legal requirements,
and verify hosting/mail-provider details before using the app with real users.
The banner is informational, not a marketing-consent mechanism. It reports the
PHP session cookie and browser `localStorage` values used for theme and banner
dismissal. The app does not implement analytics or advertising cookies.

The `retention-cleanup` Compose service starts the cleanup script immediately
and repeats it every 15 minutes. It deletes expired login-attempt rows,
rejected places/posts/author requests and reviewed reports after 12 months,
and moderation audit entries after 24 months. It retains comments/posts while
linked reports remain in retention and does not automatically delete accounts,
pending content, or approved content. The first run may permanently remove
records that already exceed these periods. Review the mock policy and database
backup before deploying this service against a database containing real data.
Inspect its counts and errors with `docker compose logs retention-cleanup`.
Application/server and external-provider logs are outside this cleanup job and
retain according to their deployment configuration.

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

Configuration is read from `.env`. Start with `.env.example`, replace its
password placeholders with unique local values, and never commit `.env`.

| Variables | Purpose |
| --- | --- |
| `APP_PORT` | Host port for the application. |
| `POSTGRES_PORT`, `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | Host port and database connection settings. |
| `PGADMIN_CONTAINER_NAME`, `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD`, `PGADMIN_PORT` | Local pgAdmin container and access settings. |
| `MAILPIT_PORT`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM`, `MAIL_FROM_NAME` | Local email capture and sender settings. |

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

- `01-create-places.sql` creates places, measurements, and reviews. It does not
  insert example places.
- `02-create-users.sql` creates the users table and a case-insensitive unique
  index for email addresses.
- `03-normalize-user-email.sql` safely migrates existing user tables to the same
  email uniqueness rule. It stops without changing the schema if addresses
  differing only by case already exist.
- `04-create-login-attempts.sql` creates the table and indexes used by the
  persistent login-attempt limiter.
- `05-remove-demo-places-add-coordinates.sql` removes only the three known
  sample rows from an existing places table and adds validated optional
  coordinates for map locations.
- `06-place-submissions.sql` adds place descriptions and the pending/approved/
  rejected workflow, preserving existing places as approved.
- `07-create-community.sql` creates localized forum categories, posts,
  comments, and comment reports. It requires the `users` table from migration
  02; new posts are pending moderation by default.
- `08-create-knowledge-base.sql` adds the separate approved-author permission,
  author applications, localized knowledge categories, and published articles.
  It requires the `users` table from migration 02.
- `09-moderation-audit.sql` enables hidden forum-post status and creates the
  moderator action history. It requires the users, forum, and knowledge-base
  tables from migrations 02, 07, and 08.
- `10-place-photos.sql` creates the place-photo metadata and moderation table.
  Existing database volumes need this schema applied separately; initialization
  scripts run automatically only on an empty volume.
- `11-community-reports-and-role-audit.sql` creates moderated noise-incident
  reports and extends the moderation audit for report decisions and user-role
  changes. It requires the users and moderation audit tables from migrations 02
  and 09.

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

To add the login-attempt table to an already initialized database volume, run:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/04-create-login-attempts.sql'
```

To remove the old sample places and add map coordinates to an existing database
volume, run:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/05-remove-demo-places-add-coordinates.sql'
```

After migration 05, add the place submission workflow to an existing volume.
The users table from migration 02 must exist first because submitters and
moderators are linked to it:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/06-place-submissions.sql'
```

New places remain private until a moderator or admin approves them. Rejections
are retained with the reviewer and decision time; they are not publicly listed.

To add the forum and its moderation queues to an existing database volume,
ensure migration 02 has created `users`, then run:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/07-create-community.sql'
```

The migration seeds the four forum categories but no example posts. Forum posts
remain private until approved. Comments on published posts are visible
immediately; signed-in users can report them for moderator review.

To add the knowledge base and author-application workflow to an existing
database volume, ensure migration 02 has created `users`, then run:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/08-create-knowledge-base.sql'
```

The migration seeds article categories but no example articles. Author
applications are reviewed by a moderator or admin; only approved authors can
publish, and their articles are public immediately after saving.

To enable unified moderation and its audit history on an existing volume,
apply the prior schema migrations first (including 07 and 08), then run:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/09-moderation-audit.sql'
```

Moderators can hide already published forum posts and comments without deleting
them; pending comment reports for hidden content are resolved as part of the
action. The moderation page shows a unified pending queue and the 50 most
recent decisions with moderator, action, target type, and target ID.
The new audit log records decisions made after migration 09; it does not
backfill earlier decisions from the existing per-record review fields.

To add noise-incident reporting and audited role management to an existing
database volume, ensure migrations 02 and 09 are present, then run:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/11-community-reports-and-role-audit.sql'
```

Incident reports are private until approved by a moderator or admin. Only an
administrator can change user roles; changes are audited, self-role changes are
blocked, and the final administrator cannot be demoted.

The retention cleanup uses the existing schemas and requires migrations 04,
06, 07, 08, 09, and 11. Existing database volumes are not migrated automatically;
apply any missing prerequisite migrations before starting the cleanup service.
The service runs a transaction and reports deleted row counts, but it does not
provide a restore mechanism.

### Updating an existing local database

Do not delete Docker volumes to apply these changes. Back up the local database,
build the images, and start only `db` before applying any missing SQL migrations.
Apply required migrations in numeric order and confirm each one has not already
been applied; migration 05 removes three specifically identified sample places.
Start the remaining services only after migrations 04, 06, 07, 08, 09, 10, and
11 are present, because the retention worker starts automatically when the
database is healthy. There is no separate schema migration for the retention
worker.

On a new, empty volume, the database initialization scripts run automatically;
`docker compose up --build -d` starts the full stack after initialization.

The map uses Leaflet and OpenStreetMap tiles with visible attribution. Navigation
opens Google Maps; its provider may process the destination and current location.

The limiter allows five attempts per remote IP within 15 minutes and clears
that IP's attempts after a successful login. Do not remove the table while the
application is running.

## Accounts and access

Register through `/register`. Normal accounts are stored in the `users` table;
passwords are stored as hashes. All accounts, including moderators and admins,
sign in through `/login` and are authenticated against the stored password
hash. Sign out using the **Log out** button.

Successful account creation sends a plain-text welcome email through PHPMailer
to the local Mailpit service. View captured messages at <http://localhost:8025>.
If SMTP is unavailable, the account remains created and the failure is logged
server-side; the browser receives the same generic registration response used
for an already-registered address.

Places, published community posts, comments, and knowledge-base articles are
public. Adding a place, creating a forum post, commenting, or reporting a
comment or noise incident requires a signed-in account. Forum posts and noise
reports are not public until approved. Knowledge articles can only be published
by users whose separate author application was approved. Moderation requires
the `moderator` or `admin` role. There are no built-in administrator
credentials; an initial admin role must be assigned through the `users.role`
column before the in-app user-role manager can be used.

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
| `/privacy` | Public | Mock privacy and cookie notice |
| `/places` | Public | Search, filter, sort, and compare places |
| `/places/mine` | Signed-in users | View own place submissions and their review status |
| `/places/{id}` | Public | View place details |
| `/places/add` | Signed-in users | Submit a place |
| `/places/{id}/photos` (POST) | Signed-in users | Upload up to five JPG/PNG/WebP photos (1.5 MB each); place owners publish immediately, community uploads require review |
| `/community` | Public | Community page |
| `/community/new` | Signed-in users | Open the new-post form |
| `/community/posts` (POST) | Signed-in users | Submit a forum post for review |
| `/community/posts/{id}` | Public | Read a published post and comments |
| `/community/posts/{id}/comments` (POST) | Signed-in users | Add a comment |
| `/community/posts/{id}/comments/{commentId}/report` (POST) | Signed-in users | Report a comment |
| `/community/reports/new` | Signed-in users | Open the noise-incident report form |
| `/community/reports` (POST) | Signed-in users | Submit a private report for moderation |
| `/knowledge` | Public | Browse and search published articles |
| `/knowledge/articles/{id}` | Public | Read a published article |
| `/knowledge/author-request` | Signed-in users | Apply for author status |
| `/knowledge/new` | Approved authors | Open the article form |
| `/knowledge/articles` (POST) | Approved authors | Publish an article |
| `/moderation` | Moderators and admins | Moderation page |
| `/moderation/place-photos/{id}/approve` or `/reject` (POST) | Moderators and admins | Review community-submitted place photos |
| `/moderation/posts/{id}/approve` or `/reject` (POST) | Moderators and admins | Decide on a pending post |
| `/moderation/comment-reports/{id}/hide` or `/safe` (POST) | Moderators and admins | Hide a reported comment or dismiss its report |
| `/moderation/incident-reports/{id}/approve` or `/reject` (POST) | Moderators and admins | Review a noise-incident report |
| `/moderation/knowledge-author-requests/{id}/approve` or `/reject` (POST) | Moderators and admins | Decide on an author application |
| `/moderation/posts/{id}/hide` (POST) | Moderators and admins | Hide a published forum post |
| `/moderation/comments/{id}/hide` (POST) | Moderators and admins | Hide a comment without requiring a report |
| `/moderation/users/{id}/role` (POST) | Admins | Change another user's role with an audit entry |
| `/register` | Signed-out users | Create an account |
| `/login` | Signed-out users | Sign in |
| `/logout` | POST with a valid CSRF token | Sign out |

The language switch accepts `?lang=pl` or `?lang=en` and stores a supported
selection in the session. It preserves the current path and other query
parameters. Interface labels and application messages are translated; user
submissions and other stored content are not automatically translated.

## Project structure

```text
.
├── docker/
│   ├── cleanup-retained-data.php  # Scheduled data-retention cleanup entry point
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
│   ├── services/           # Application and infrastructure services
│   ├── translations/       # Polish and English message catalogs
│   ├── Database.php        # PDO connection setup
│   └── Routing.php         # HTTP router
├── .env.example            # Safe local configuration template
├── composer.json           # Composer dependencies and PSR-4 autoload configuration
├── composer.lock           # Locked PHP dependency versions
└── docker-compose.yaml     # Local service definitions
```

The PHP image installs locked Composer dependencies during build. The
`php-vendor` Docker volume keeps generated dependencies separate from the
workspace bind mount. After changing Composer dependencies, refresh that volume
with:

```bash
docker compose run --rm --no-deps php composer install --no-dev --prefer-dist --no-interaction
```

The front controller starts the session and dispatches requests. Controllers
coordinate application behavior, repositories handle database queries, models
represent domain data, and templates render HTML. The current application
serves server-rendered HTML routes; it does not expose a REST API or use
Fetch-based workflows.

## Data model

The diagram reflects the tables created by the SQL initialization files.
`login_attempts` is keyed by remote IP and has no user foreign key; place
reviews store an author string rather than a user relation.

```mermaid
erDiagram
  places ||--o{ place_measurements : records
  places ||--o{ place_reviews : has
  community_categories ||--o{ community_posts : groups
  users ||--o{ community_posts : authors
  community_posts ||--o{ community_comments : has
  users ||--o{ community_comments : authors
  community_comments ||--o{ community_comment_reports : receives
  users ||--o{ community_comment_reports : reports
  users ||--o{ community_incident_reports : submits
  users ||--o{ community_incident_reports : reviews
  users ||--o{ moderation_audit_log : acts
  users ||--o{ knowledge_author_requests : applies
  users ||--o{ knowledge_author_requests : reviews
  knowledge_categories ||--o{ knowledge_articles : groups
  users ||--o{ knowledge_articles : authors

  places {
    BIGINT id PK
    VARCHAR name
    VARCHAR category
    VARCHAR category_key
    SMALLINT noise_db
    VARCHAR light
    VARCHAR crowd
    VARCHAR location
    VARCHAR sensory_score
    VARCHAR scent
    VARCHAR quiet_hours
    TIMESTAMPTZ created_at
    TIMESTAMPTZ updated_at
  }
  place_measurements {
    BIGINT id PK
    BIGINT place_id FK
    SMALLINT noise_db
    TIMESTAMPTZ measured_at
  }
  place_reviews {
    BIGINT id PK
    BIGINT place_id FK
    VARCHAR author
    TEXT review_text
    TIMESTAMPTZ created_at
  }
  users {
    BIGINT id PK
    VARCHAR username
    VARCHAR email
    VARCHAR password_hash
    VARCHAR full_name
    VARCHAR role
    BOOLEAN is_knowledge_author
  }
  login_attempts {
    BIGINT id PK
    INET remote_address
    TIMESTAMPTZ attempted_at
  }
  community_categories {
    BIGINT id PK
    VARCHAR slug
    VARCHAR label_pl
    VARCHAR label_en
    BOOLEAN is_active
  }
  community_posts {
    BIGINT id PK
    BIGINT category_id FK
    BIGINT author_id FK
    VARCHAR title
    TEXT body
    VARCHAR status
    BIGINT reviewed_by FK
    TIMESTAMPTZ reviewed_at
  }
  community_comments {
    BIGINT id PK
    BIGINT post_id FK
    BIGINT author_id FK
    TEXT body
    BOOLEAN is_hidden
    BIGINT hidden_by FK
  }
  community_comment_reports {
    BIGINT id PK
    BIGINT comment_id FK
    BIGINT reporter_id FK
    VARCHAR reason
    VARCHAR status
    BIGINT reviewed_by FK
  }
  community_incident_reports {
    BIGINT id PK
    BIGINT reporter_id FK
    VARCHAR category
    VARCHAR location
    VARCHAR description
    VARCHAR status
    TIMESTAMPTZ created_at
    BIGINT reviewed_by FK
    TIMESTAMPTZ reviewed_at
  }
  moderation_audit_log {
    BIGINT id PK
    BIGINT moderator_id FK
    VARCHAR action
    VARCHAR entity_type
    BIGINT entity_id
    VARCHAR previous_role
    VARCHAR new_role
    TIMESTAMPTZ created_at
  }
  knowledge_author_requests {
    BIGINT id PK
    BIGINT user_id FK
    VARCHAR status
    BIGINT reviewed_by FK
    TIMESTAMPTZ reviewed_at
  }
  knowledge_categories {
    BIGINT id PK
    VARCHAR slug
    VARCHAR label_pl
    VARCHAR label_en
    BOOLEAN is_active
  }
  knowledge_articles {
    BIGINT id PK
    BIGINT category_id FK
    BIGINT author_id FK
    VARCHAR title
    VARCHAR summary
    TEXT body
    TIMESTAMPTZ published_at
  }
```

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
moderation, the community remains readable while signed out, signed-out
submissions are blocked, new posts remain hidden until approval, comments
appear immediately, reports can be dismissed or hide comments, and switching
`lang` preserves the current route and filters. Also submit an author
application, verify that it remains pending until moderation, approve it, and
confirm that the approved author can publish an article that appears publicly
without entering the forum-post queue. Submit a noise report and confirm it is
private until approval. As an administrator, search users, change another
account's role, verify the audit entry, and confirm the last administrator
cannot be demoted. Check mobile navigation, the theme toggle, and the
five-attempt login limit in a disposable local environment before release. As
a moderator, verify all review item types appear in the queue, that a
published post and comment can be hidden without deleting their records, and
that each new decision appears in the audit history.

## Development workflow

- Keep changes focused and use a feature branch for work.
- Do not commit `.env`, generated dependencies, or credentials.
- Before merging, review the diff, run the available PHP syntax checks, and
  complete the manual smoke test above. The repository currently has no
  automated test runner.

## Accessibility status

Review date: **2026-12-29**.

- **Result:** static source review only; this is not a WCAG conformance result.
- **Changes:** named groups for status/view-mode content, an accessible name
  for the noise meter, a text alternative listing chart measurements, stronger
  accent/control-border tokens, fully opaque placeholders, and a visible
  link-hover treatment.
- **Not tested:** browser and screen-reader operation, rendered contrast
  ratios, and responsive behavior in a running application. The app was not
  available for testing, so no real screenshots could be captured.

## Security notes

- Keep database and optional test credentials in `.env`; never commit that
  file.
- Form submissions use CSRF tokens, and session cookies use `HttpOnly`,
  `SameSite=Lax`, and `Secure` when the request uses HTTPS.
- Login attempts are limited to five per remote IP within a rolling 15-minute
  window; successful login clears the attempts for that IP. This is an
  IP-based control, not an account lockout.
- PHP-FPM does not display errors to users, logs errors, and excludes function
  arguments from exception traces.
- Use HTTPS in production.

### Security Bingo evidence

The selected completed set is row 3, column B, and diagonal A1–E5. The table
lists each distinct cell in that set; it does not claim that the other cells in
the 5×5 matrix are implemented.

| Cell | Evidence |
| --- | --- |
| A1 | `src/repositories/UserRepository.php` uses prepared statements and bound values in `findByEmail()` and `create()`; place queries are parameterized in `src/repositories/PlaceRepository.php`. |
| A3 | `AuthController::auditFailedLogin()` logs the email and remote IP, not the password. |
| B1 | `AuthController::login()` uses one generic credential error; `register()` redirects successful and duplicate-email submissions to the same `/login?registered=1` response. |
| B2 | `AppController::isCsrfTokenValid()` uses `hash_equals()`; login and registration forms submit `csrf_token`. |
| B3 | `AuthController::login()` calls `session_regenerate_id(true)` after successful password verification. |
| B4 | `AuthController::register()` enforces a 12-character minimum and requires a letter, number, and special character. |
| B5 | The registration password is not included in the variables passed to `render()` and is not written to logs. |
| C3 | `public/index.php` sets the session cookie's `httponly` option to `true`. |
| D3 | `public/index.php` sets the session cookie's `secure` option when the request is HTTPS, including HTTPS terminated by the trusted reverse proxy. |
| D4 | Dynamic values are escaped with `htmlspecialchars()` in templates including `place.html.php`, `places.html.php`, `register.html.php`, and `shared/form-error.html.php`. |
| E3 | `public/index.php` sets the session cookie's `samesite` option to `Lax`. |
| E5 | `AuthController::auditFailedLogin()` records failed logins with the email and remote IP, without recording the password. |

## Known gaps

- PHPUnit is not configured and no automated test suite is present.
- No CRON job or scheduler is implemented.
- This repository has no production Compose file or VPS deployment runbook.
- Real screenshots and runtime smoke-test results still require a running
  application.

## Author

Bartłomiej Zięcina
