# Universal Link Service

Ein **minimaler URL‑Shortener** und eine Basis für **Universal Links**.
Du kannst einen kurzen Link erstellen (z.B. `http://shorter.asindex.org/abc123`) und später das Ziel ändern, ohne den kurzen Link zu ändern.

## Features

- **Kurze Links erstellen**
- **Weiterleitung** über den Code in der URL (z.B. `/abc123`)
- **MySQL Datenbank** für gespeicherte Links
- **Einfaches Setup**: nur `index.php` + `config.php` + `schema.sql`

## Installation (kurz)

1. Dateien auf den Webserver hochladen:
   - `index.php`
   - `.htaccess`
   - `schema.sql`
   - `config.example.php` (als Vorlage)
2. In phpMyAdmin eine Datenbank auswählen und `schema.sql` importieren.
3. `config.example.php` kopieren zu `config.php` und Werte anpassen:
   - `db_host`, `db_name`, `db_user`, `db_pass`
   - `site_url` (z.B. `http://shorter.asindex.org`)
   - `site_host` (z.B. `shorter.asindex.org`)
4. Seite öffnen und testen.

## Datenbank

Dieses Projekt nutzt eine Tabelle `links`:
- `link`: die lange URL (Ziel)
- `code`: der kurze Code (Pfad)
- `short_link`: kompletter kurzer Link (z.B. `http://shorter.asindex.org/abc123`)

## Debug

Wenn du **HTTP 500** bekommst:
- In `config.php` `debug => true` setzen
- Seite neu laden und die Fehlermeldung lesen
- Danach `debug => false` setzen

## Zukunftsplan

- **Universal Links (Edit‑UI)**: Ziel‑URL für einen bestehenden Code im Browser ändern
- **Eigene Codes**: Nutzer kann seinen Code selber wählen (z.B. `/mein-link`)
- **Analytics**: Klick‑Zähler und Datum der Klicks
- **Admin‑Login** für Verwaltung
- **API** (optional) für Apps/Tools

