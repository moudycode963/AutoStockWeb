-- =====================================================================
-- Fahrzeugbestandsverwaltung – Datenbankschema
-- Datei: sql/schema.sql
-- Wird beim ersten Start des MariaDB-Containers automatisch ausgeführt
-- (in der Datenbank aus MARIADB_DATABASE, daher kein CREATE DATABASE).
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Benutzer (Anmeldung und Rollen)        → /LA40/, /LA41/, /LN14/
-- ---------------------------------------------------------------------
CREATE TABLE benutzer (
                          id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
                          benutzername   VARCHAR(50)   NOT NULL,
                          passwort_hash  VARCHAR(255)  NOT NULL,  -- Ergebnis von password_hash(), nie Klartext
                          rolle          ENUM('gf', 'verkaeufer') NOT NULL DEFAULT 'verkaeufer',
                          aktiv          TINYINT(1)    NOT NULL DEFAULT 1,  -- Konto sperren statt löschen
                          erstellt_am    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

                          PRIMARY KEY (id),
                          UNIQUE KEY uq_benutzer_name (benutzername)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Fahrzeuge (Stammdaten und aktueller Status)  → /LA10/, /LA11/, /LA20/
-- ---------------------------------------------------------------------
CREATE TABLE fahrzeug (
                          id               INT UNSIGNED   NOT NULL AUTO_INCREMENT,
                          fin              CHAR(17)       NULL,              -- Fahrgestellnummer, verhindert Doppelerfassung
                          marke            VARCHAR(50)    NOT NULL,
                          modell           VARCHAR(50)    NOT NULL,
                          erstzulassung    DATE           NOT NULL,
                          kilometerstand   INT UNSIGNED   NOT NULL,
                          kraftstoff       ENUM('Benzin', 'Diesel', 'Elektro', 'Hybrid', 'Gas') NOT NULL,
                          ankaufspreis     DECIMAL(10,2)  NOT NULL,
                          verkaufspreis    DECIMAL(10,2)  NULL,              -- Angebotspreis, kann anfangs fehlen
                          ankaufsdatum     DATE           NOT NULL,
                          status           ENUM('Angekauft', 'In Aufbereitung', 'Verfügbar', 'Reserviert', 'Verkauft')
                                    NOT NULL DEFAULT 'Angekauft',
                          erstellt_am      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
                          geaendert_am     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                          geloescht_am     DATETIME       NULL,              -- Soft Delete: NULL = aktiv

                          PRIMARY KEY (id),
                          UNIQUE KEY uq_fahrzeug_fin (fin),
                          KEY idx_fahrzeug_status (status),                  -- für Filter nach Status
                          KEY idx_fahrzeug_marke (marke),                    -- für Filter nach Marke

                          CONSTRAINT chk_ankaufspreis  CHECK (ankaufspreis >= 0),
                          CONSTRAINT chk_verkaufspreis CHECK (verkaufspreis IS NULL OR verkaufspreis >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Statuswechsel (Protokoll: wer, wann, von, nach)   → /LA23/
-- ---------------------------------------------------------------------
CREATE TABLE statuswechsel (
                               id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
                               fahrzeug_id   INT UNSIGNED  NOT NULL,
                               benutzer_id   INT UNSIGNED  NOT NULL,
                               von_status    ENUM('Angekauft', 'In Aufbereitung', 'Verfügbar', 'Reserviert', 'Verkauft')
                                NULL,                  -- NULL beim Anlegen des Fahrzeugs
                               nach_status   ENUM('Angekauft', 'In Aufbereitung', 'Verfügbar', 'Reserviert', 'Verkauft')
                                NOT NULL,
                               zeitpunkt     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

                               PRIMARY KEY (id),
                               KEY idx_statuswechsel_fahrzeug (fahrzeug_id),

    -- RESTRICT: Fahrzeuge und Benutzer werden nie hart gelöscht,
    -- das Protokoll bleibt dadurch immer vollständig
                               CONSTRAINT fk_statuswechsel_fahrzeug FOREIGN KEY (fahrzeug_id)
                                   REFERENCES fahrzeug (id) ON DELETE RESTRICT ON UPDATE CASCADE,
                               CONSTRAINT fk_statuswechsel_benutzer FOREIGN KEY (benutzer_id)
                                   REFERENCES benutzer (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
