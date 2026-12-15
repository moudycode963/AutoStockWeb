# AutoStockWeb

Eine webbasierte **Fahrzeugbestandsverwaltung** für Autohäuser auf Basis von **PHP 8.5**, **MariaDB 11.4** und **Pico CSS** – containerisiert mit Docker Compose.

![Fahrzeugbestand mit Filter und Status](docs/screenshots/bestand.png)

<details>
<summary>Weitere Screenshots</summary>

**Fahrzeug bearbeiten mit Status-Historie**
![Fahrzeug bearbeiten](docs/screenshots/bearbeiten.png)

**Benutzerverwaltung**
![Benutzerverwaltung](docs/screenshots/benutzer.png)

</details>

---

## Funktionsumfang

- **Authentifizierung & Sitzungsverwaltung**: Login/Logout mit `password_hash()` / `password_verify()` (`AuthController`).
- **Rollenbasierte Zugriffskontrolle (RBAC)**:
  - `gf` (Geschäftsführung): Vollzugriff inkl. Benutzerverwaltung, Archiv/Wiederherstellung, Soft-Delete und Status-Ausnahme (`Verkauft` → `Verfügbar`).
  - `verkaeufer` (Verkäufer): Fahrzeuge anlegen, bearbeiten, suchen/filtern und Status im regulären Workflow fortschreiben.
- **Fahrzeugverwaltung (CRUD)**:
  - Fahrzeugliste mit dynamischer Suche und Filterung.
  - Fahrzeuge anlegen und bearbeiten (inkl. eindeutiger 17-stelliger `FIN`).
  - Soft-Delete (`geloescht_am`) und **Fahrzeugarchiv** mit Wiederherstellung.
- **Status-Workflow & Historie**:
  - Status: `Angekauft` → `In Aufbereitung` → `Verfügbar` → `Reserviert` → `Verkauft`.
  - Lückenlose Protokollierung aller Statuswechsel in der Tabelle `statuswechsel` (wer, wann, von, nach). Status und Protokoll werden in einer Transaktion gespeichert.
- **Benutzerverwaltung** *(nur `gf`)*: Neue Benutzer anlegen und Passwörter zurücksetzen.
- **Sicherheit**: Prepared Statements (PDO), CSRF-Schutz für alle Aktionen, XSS-Maskierung (`htmlspecialchars`), serverseitige Eingabeprüfung, DocumentRoot auf `/public`. Fehlerdetails landen nur im Log.

---

## Tech-Stack

- **Backend**: PHP `8.5.12` (Apache + `pdo_mysql`), Front-Controller-Pattern (`public/index.php`) + MVC-Struktur (`src/controller`, `src/model`, `src/view`)
- **Datenbank**: MariaDB `11.4`
- **Frontend**: Pico CSS (`public/css/pico.min.css`) & eigenes Stylesheet (`public/css/custom.css`)
- **Tests**: PHPUnit, End-to-End-Skript mit `curl`
- **DB-Admin**: Adminer
- **Infrastruktur**: Docker & Docker Compose

---

## Projektstruktur

```text
AutoStockWeb/
├── public/                 # Web-Root (Apache DocumentRoot)
│   ├── index.php           # Front-Controller & Router
│   ├── css/                # pico.min.css, custom.css
│   └── img/                # logo.svg
├── src/
│   ├── db.php              # PDO-Datenbankverbindung (Singleton)
│   ├── FahrzeugRegeln.php  # Eingabeprüfung & Status-Workflow (ohne DB, testbar)
│   ├── helpers.php         # XSS-, Session-, RBAC- & CSRF-Helfer
│   ├── controller/         # AuthController, FahrzeugController, BenutzerController
│   ├── model/              # FahrzeugModel, BenutzerModel
│   └── view/               # HTML-Templates & Partials
├── sql/
│   ├── schema.sql          # Datenbankschema (benutzer, fahrzeug, statuswechsel)
│   └── testdaten.sql       # Beispiel-Benutzer, -Fahrzeuge & -Historie
├── tests/                  # PHPUnit-Tests & smoke.sh
├── Dockerfile
└── docker-compose.yaml
```

---

## Installation & Start (Docker)

### 1. Repository klonen
```bash
git clone https://github.com/moudycode963/AutoStockWeb.git
cd AutoStockWeb
```

### 2. `.env`-Datei anlegen
```bash
cp .env.example .env
```

Ersetze danach die Passwörter in `.env`. Mit `APP_ENV=development` werden PHP-Fehler im Browser angezeigt.

### 3. Container bauen und starten
```bash
docker compose up -d --build
```

Beim ersten Start (sofern das Docker-Volume `dbdata` noch leer ist) werden `sql/schema.sql` und `sql/testdaten.sql` automatisch in die MariaDB-Datenbank importiert.

Datenbank auf die Testdaten zurücksetzen (löscht alle Daten): `docker compose down -v`

### 4. Anwendung aufrufen
- **AutoStockWeb**: http://localhost:8080
- **Adminer (DB-Verwaltung)**: http://localhost:8081 (nur vom eigenen Rechner erreichbar)

---

## Test-Zugänge (`sql/testdaten.sql`)

Alle Testbenutzer verwenden das Passwort **`passwort`**:

| Benutzername | Rolle | Status | Hinweis |
| :--- | :--- | :--- | :--- |
| `gf_meier` | `gf` | Aktiv | Geschäftsführung (Vollzugriff) |
| `vk_schmidt` | `verkaeufer` | Aktiv | Verkäufer |
| `vk_weber` | `verkaeufer` | Aktiv | Verkäufer |
| `azubi_jan` | `verkaeufer` | Inaktiv (`aktiv = 0`) | Zum Testen gesperrter Konten |

Die Zugänge sind nur für die lokale Demo gedacht.

---

## Tests

```bash
# Unit-Tests (PHP ab 8.4 und Composer erforderlich)
composer install
composer test

# End-to-End-Test gegen die laufende Anwendung (legt ein Testfahrzeug an)
bash tests/smoke.sh
```

