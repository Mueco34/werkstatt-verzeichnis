# Werkstatt-VZ (MVP)

Webanwendung zur Suche und Kontaktaufnahme von freien Kfz-Werkstätten im Umkreis.

## Features (MVP)
- Startseite mit Umkreissuche (PLZ/Ort + Radius) und Status-Filter
- Ergebnisliste + interaktive Karte (Marker, Popups)
- Werkstatt-Detailseite /w/{id}
- Kontaktformular (Einzel & Multi-Send, Anhänge, Rate-Limit)
- Registrierung/Freigabe: Werkstatt wird im Admin veröffentlicht und erst dann login-fähig
- „Mein Bereich“ für Werkstätten: Status pflegen, Profil (Stammdaten, Leistungen, Öffnungszeiten, Hinweise)
- Admin: Werkstätten und Leistungen verwalten
- API: `GET /api/workshops`, `GET /api/workshops/{id}`, `GET /api/workshops/near`, `GET /api/workshops/search`

## Tech
Symfony, Doctrine, Twig, Leaflet, Mailer, RateLimiter, Docker Compose.

## Setup
```bash
cp .env.local.dist .env.local   # falls vorhanden, ENV anpassen
composer install
bin/console doctrine:database:create --if-not-exists
bin/console doctrine:migrations:migrate -n
symfony server:start   # oder: docker compose up -d
