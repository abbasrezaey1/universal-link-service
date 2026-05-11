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
2. In phpMyAdmin eine Datenbank erstellen (oder auswählen) und `schema.sql` importieren.
3. `config.example.php` kopieren zu `config.php` und Werte anpassen:
   - `db_host`, `db_name`, `db_user`, `db_pass`
   - `site_url` (z.B. `http://shorter.asindex.org`)
   - `site_host` (z.B. `shorter.asindex.org`)
4. Seite öffnen und testen.

## SQL Import (phpMyAdmin)

1. phpMyAdmin öffnen
2. Deine Datenbank auswählen
3. Tab **SQL** öffnen
4. Inhalt von `schema.sql` einfügen und ausführen

Das ist der wichtige Teil (Tabelle `links`):

```sql
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `links` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `link` varchar(2048) NOT NULL,
  `code` varchar(16) NOT NULL,
  `short_link` varchar(512) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_code` (`code`),
  UNIQUE KEY `uq_link` (`link`(191)),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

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

- **Benutzer‑Konten**: Nutzer kann sich registrieren und einloggen
- **Meine Links**: Nutzer sieht seine eigenen Links und kann sie verwalten
- **Ziel ändern (DOI‑Style)**: Wenn die Ziel‑URL kaputt ist, kann der Nutzer das Ziel später auf eine neue URL ändern, aber der kurze Link bleibt gleich
- **Eigene Codes**: Nutzer kann seinen Code selber wählen (z.B. `/mein-link`)
- **Analytics**: Klick‑Zähler und Datum der Klicks
- **Admin‑Bereich**: Verwaltung, Missbrauch‑Schutz, Blockliste
- **API** (optional): Links per API erstellen/ändern

