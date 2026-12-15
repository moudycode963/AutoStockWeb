-- =====================================================================
-- Fahrzeugbestandsverwaltung – Testdaten
-- Datei: sql/testdaten.sql
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Benutzer (Alle haben das Passwort: 'passwort')
-- ---------------------------------------------------------------------
INSERT INTO benutzer (id, benutzername, passwort_hash, rolle, aktiv) VALUES
                                                                         (1, 'gf_meier', '$2y$12$/mganrJrwVmb6Dp7dXpBo.R7s2KafvkHtjIuIPiHP42kldlhvcJ4q', 'gf', 1),
                                                                         (2, 'vk_schmidt', '$2y$12$/mganrJrwVmb6Dp7dXpBo.R7s2KafvkHtjIuIPiHP42kldlhvcJ4q', 'verkaeufer', 1),
                                                                         (3, 'vk_weber', '$2y$12$/mganrJrwVmb6Dp7dXpBo.R7s2KafvkHtjIuIPiHP42kldlhvcJ4q', 'verkaeufer', 1),
                                                                         (4, 'azubi_jan', '$2y$12$/mganrJrwVmb6Dp7dXpBo.R7s2KafvkHtjIuIPiHP42kldlhvcJ4q', 'verkaeufer', 0); -- Inaktiver Account zum Testen

-- ---------------------------------------------------------------------
-- 2. Fahrzeuge (Decken alle Status und Filter-Szenarien ab)
-- ---------------------------------------------------------------------
INSERT INTO fahrzeug (id, fin, marke, modell, erstzulassung, kilometerstand, kraftstoff, ankaufspreis, verkaufspreis, ankaufsdatum, status) VALUES
-- Frisch angekauft (Noch kein Verkaufspreis festgelegt)
(1, 'WVWZZZ1JZ12345678', 'VW', 'Golf VIII', '2021-05-12', 45000, 'Benzin', 14500.00, NULL, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Angekauft'),

-- In Aufbereitung (Zeigt Standzeit von 10 Tagen)
(2, 'WBA320D9876543210', 'BMW', '320d Touring', '2019-11-20', 85000, 'Diesel', 18000.00, 22500.00, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'In Aufbereitung'),

-- Frei Verfügbar (Normaler Verkaufsbestand)
(3, 'WAUZZZ8E543210987', 'Audi', 'A4 Avant', '2020-03-15', 60000, 'Diesel', 19500.00, 24900.00, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'Verfügbar'),

-- Reserviert (Sollte nicht mehr frei kaufbar sein)
(4, '5YJ3E1EA5LF123456', 'Tesla', 'Model 3', '2022-08-01', 25000, 'Elektro', 28000.00, 31500.00, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Reserviert'),

-- Verkauft (Für die Margen-Auswertung der Geschäftsführung)
(5, 'WF0AXXWPMAG123456', 'Ford', 'Focus', '2018-07-10', 110000, 'Benzin', 8500.00, 10900.00, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'Verkauft');

-- ---------------------------------------------------------------------
-- 3. Statuswechsel (Die Historie für Nachvollziehbarkeit)
-- ---------------------------------------------------------------------
INSERT INTO statuswechsel (fahrzeug_id, benutzer_id, von_status, nach_status, zeitpunkt) VALUES
-- Historie für den Golf (Fahrzeug 1): frisch angekauft
(1, 2, NULL, 'Angekauft', DATE_SUB(CURDATE(), INTERVAL 2 DAY)),

-- Historie für den BMW (Fahrzeug 2): Angekauft -> In Aufbereitung
(2, 2, NULL, 'Angekauft', DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
(2, 2, 'Angekauft', 'In Aufbereitung', DATE_SUB(CURDATE(), INTERVAL 8 DAY)),

-- Historie für den Audi (Fahrzeug 3): Angekauft -> Aufbereitung -> Verfügbar
(3, 1, NULL, 'Angekauft', DATE_SUB(CURDATE(), INTERVAL 25 DAY)),
(3, 1, 'Angekauft', 'In Aufbereitung', DATE_SUB(CURDATE(), INTERVAL 24 DAY)),
(3, 3, 'In Aufbereitung', 'Verfügbar', DATE_SUB(CURDATE(), INTERVAL 20 DAY)),

-- Historie für den Tesla (Fahrzeug 4): Angekauft -> Aufbereitung -> Verfügbar -> Reserviert
(4, 3, NULL, 'Angekauft', DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
(4, 3, 'Angekauft', 'In Aufbereitung', DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
(4, 3, 'In Aufbereitung', 'Verfügbar', DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
(4, 2, 'Verfügbar', 'Reserviert', DATE_SUB(CURDATE(), INTERVAL 1 DAY)),

-- Historie für den Ford (Fahrzeug 5): Einmal durch den kompletten Prozess
(5, 2, NULL, 'Angekauft', DATE_SUB(CURDATE(), INTERVAL 40 DAY)),
(5, 2, 'Angekauft', 'In Aufbereitung', DATE_SUB(CURDATE(), INTERVAL 38 DAY)),
(5, 2, 'In Aufbereitung', 'Verfügbar', DATE_SUB(CURDATE(), INTERVAL 35 DAY)),
(5, 3, 'Verfügbar', 'Reserviert', DATE_SUB(CURDATE(), INTERVAL 15 DAY)),
(5, 3, 'Reserviert', 'Verkauft', DATE_SUB(CURDATE(), INTERVAL 12 DAY));