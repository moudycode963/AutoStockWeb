<?php
// public/index.php

// Fehleranzeige für die Entwicklung aktivieren (später in Produktion deaktivieren)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Model einbinden (das bindet automatisch auch die db.php ein)
require_once __DIR__ . '/../src/model/BenutzerModel.php';

echo "<h1>AutoStock MVC - Systemtest</h1>";

try {
    // 1. Model instanziieren (das baut die DB-Verbindung auf)
    $benutzerModel = new BenutzerModel();

    // 2. Einen bekannten Nutzer aus unseren Testdaten abfragen
    $testUser = 'gf_meier';
    $ergebnis = $benutzerModel->holeNachBenutzername($testUser);


    if ($ergebnis) {
        echo "<p style='color: green;'>✅ <strong>Erfolg:</strong> Datenbankverbindung steht und Benutzer wurde gefunden!</p>";
        echo "<pre>";
        print_r($ergebnis);
        echo "</pre>";
    } else {
        echo "<p style='color: orange;'>⚠️ <strong>Verbindung steht, aber Benutzer nicht gefunden:</strong> Hast du die 02_testdaten.sql in MariaDB importiert?</p>";
    }

} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ <strong>Datenbank-Fehler:</strong> " . $e->getMessage() . "</p>";
    echo "<ul>
            <li>Läuft der MariaDB-Container?</li>
            <li>Stimmt der Hostname ('mariadb' oder 'localhost')?</li>
            <li>Stimmen Benutzername und Passwort in der db.php mit der docker-compose.yml überein?</li>
          </ul>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ <strong>Allgemeiner Fehler:</strong> " . $e->getMessage() . "</p>";
}