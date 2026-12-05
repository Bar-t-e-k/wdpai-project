## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 |
| Serwer HTTP | Nginx |
| Konteneryzacja | Docker Compose |

## Szybki start

```bash
git clone https://github.com/Bar-t-e-k/wdpai-project.git
cd wdpai-project
cp .env.example .env
# Replace POSTGRES_PASSWORD and PGADMIN_DEFAULT_PASSWORD in .env.
docker compose up --build -d
```

Aplikacja: http://localhost:8080

The local `.env` file contains configuration and must not be committed. User
accounts registered through the application are stored in PostgreSQL's `users`
table. The optional `APP_TEST_LOGIN_*` and `APP_MODERATOR_*` values are disabled
when left blank; set them only in your ignored local `.env` if you need local
test accounts.
`docker/db/01-create-places.sql` creates the places, measurements, and reviews
tables and seeds sample places. `docker/db/02-create-users.sql` creates the
users table. PostgreSQL runs both scripts when initializing an empty volume.

For an existing database volume, apply the users script after starting the
database:

```bash
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/02-create-users.sql'
```

## 🛠️ Architektura i Komponenty

Aplikacja charakteryzuje się czystym podziałem odpowiedzialności (*Separation of Concerns*):

1. **Front Controller (`public/index.php`)**
   - Jedyny punkt wejścia do aplikacji.
   - Inicjalizuje autoloader Composera (`PSR-4`).
   - Przekazuje żądanie do systemu routingu.

2. **Warstwa Logiki (`src/`)**
   - **`Routing.php`**: Autorski system mapowania adresów URL z obsługą parametrów dynamicznych (np. `{id}`).
   - **`AppController.php`**: Abstrakcyjna klasa bazowa zapewniająca metodę `render()` do wstrzykiwania zmiennych i renderowania widoków.
   - **Kontrolery (`src/controllers/`)**: Klasy biznesowe (np. `PlaceController`, `DefaultController`) przetwarzające zapytania.
   - **Modele (`src/models/`)**: Obiekty `Place`, `PlaceReview` i `User` reprezentujące dane przekazywane między repozytoriami i kontrolerami.
   - **Repozytoria**: `PlaceRepository.php` i `UserRepository.php` obsługują zapytania SQL i mapowanie rekordów PostgreSQL na modele.
   - **`Database.php`**: Tworzenie połączenia PDO z konfiguracją przekazywaną przez zmienne środowiskowe.

3. **Warstwa Prezentacji (`public/views/`)**
   - Szablony widoków z rozszerzeniem `.html.php`.
   - Odseparowana struktura HTML korzystająca ze stylów z `public/css/`.

4. **Infrastruktura Docker (`docker/`, `docker-compose.yaml`)**
   - **Nginx**: Serwer WWW przekazujący żądania HTTP do PHP-FPM.
   - **PHP-FPM**: Kontener wykonawczy z interpreterem PHP.
   - **Database**: Kontener bazodanowy.

## 📁 Struktura Projektu

```text
.
├── docker/              # Konfiguracja kontenerów (Dockerfile, nginx.conf)
├── public/              # Pliki publicznie dostępne
│   ├── css/             # Arkusze stylów CSS
│   ├── views/           # Szablony widoków (.html.php)
│   └── index.php        # Front Controller
├── src/                 # Kod źródłowy aplikacji (App\)
│   ├── controllers/     # Kontrolery MVC
│   ├── models/          # Modele domenowe
│   ├── UserRepository.php # Dostęp do danych użytkowników
│   ├── Database.php     # Połączenie PDO
│   ├── PlaceRepository.php # Dostęp do danych miejsc
│   ├── AppController.php# Bazowy kontroler
│   └── Routing.php      # Engine routingu
├── AGENTS.md            # Instrukcje i wytyczne dla agentów AI
├── docker-compose.yaml  # Definicja usług Docker
└── composer.json        # Zarządzanie zależnościami i autoloading PSR-4
```

## Zasady developmentu

- Sekrety wyłącznie w .env.

## Autor

- Bartłomiej Zięcina