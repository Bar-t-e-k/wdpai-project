# Instrukcje dla agentów

## Projekt

Radar Ciszy to serwerowo renderowana aplikacja PHP w lekkim wzorcu MVC, uruchamiana przez Docker Compose. Szczegóły stosu i wersje usług wynikają z `docker-compose.yaml`, plików `docker/*/Dockerfile` oraz `composer.json` — nie powielaj ich tutaj.

Główne katalogi i pliki:

- `public/index.php` — front controller, sesja i rejestracja tras.
- `public/views/`, `public/css/`, `public/js/` — widoki, style i skrypty przeglądarkowe.
- `src/controllers/`, `src/models/` — kontrolery i modele.
- `src/Database.php`, `src/Routing.php` — połączenie PDO i router.
- `src/repositories/` — repozytoria dostępu do danych.
- `src/services/` — logika usługowa i integracje infrastrukturalne.
- `src/translations/` — słowniki interfejsu PL/EN.
- `docker/` — konfiguracja usług i skrypty inicjalizacyjne bazy w `docker/db/`.

Aktualizuj tę mapę tylko wtedy, gdy zmienia się struktura katalogów. Nie twórz katalogów ani warstw wyłącznie po to, by dopasować projekt do przykładowego szablonu.

## Zasady kodu

- Pliki PHP w `src/` rozpoczynaj od `declare(strict_types=1);`; przestrzenie nazw i autoloading muszą być zgodne z `composer.json`.
- Używaj pełnych znaczników `<?php`; nie używaj krótkich znaczników PHP.
- Zachowuj podział MVC: kontrolery koordynują żądania, repozytoria obsługują SQL, a widoki prezentują dane.
- Parametryzuj zapytania SQL przy użyciu PDO; nie umieszczaj zapytań ani logiki biznesowej w widokach.
- Wszystkie niezaufane dane wyświetlane w HTML escapuj przez `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`.
- Przy dynamicznym tworzeniu DOM używaj bezpiecznych API, np. `textContent`; nie wstawiaj niezaufanych danych przez `innerHTML`.
- Nie dodawaj frameworków ani zależności Composer bez zgody użytkownika.

## Sposób pracy agenta

- Przed większą zmianą sprawdź istniejący kod, przedstaw krótki plan i listę plików, a następnie poczekaj na akceptację.
- Wprowadzaj małe, celowane zmiany; zachowuj istniejące niezacommitowane modyfikacje użytkownika.
- Po zmianie uruchom adekwatną, możliwie wąską weryfikację i podsumuj wynik oraz diff.
- Gałęzie, checkpointy, commity, merge i push należą do użytkownika. Nie wykonuj ich bez wyraźnej prośby.

## Bezpieczeństwo i weryfikacja

- Nie odczytuj ani nie ujawniaj sekretów z `.env` ani `config.php`; nie dodawaj sekretów do kodu.
- Nie modyfikuj wygenerowanych plików w `vendor/`.
- Nie wykonuj destrukcyjnych operacji, w tym usuwania wolumenów bazy, bez potwierdzenia.
- Przydatne polecenia: `docker compose up --build -d`, `docker compose ps`, `docker compose exec -T php php -l <plik.php>`, `git status --short`, `git diff --check`.
