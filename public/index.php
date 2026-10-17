<?php
// public/index.php

// 1. Session starten (MUSS immer als Allererstes passieren, vor jeglicher HTML-Ausgabe!)
session_start();

// 2. Fehleranzeige für die Entwicklung aktivieren
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 3. Unsere globalen Helfer und Controller einbinden
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/controller/AuthController.php';

// 4. URL-Parameter auslesen (mit Null-Koaleszenz-Operator '??' für Standardwerte)
$seite  = $_GET['seite'] ?? 'login';
$aktion = $_GET['aktion'] ?? '';

// 5. Controller bereitstellen
$authController = new AuthController();

// ==============================================================================
// DER ROUTER (Front-Controller Pattern)
// ==============================================================================

if ($aktion !== '') {
    // ---- BEREICH A: Aktionen verarbeiten (Logik, POST, Redirects) ----
    switch ($aktion) {
        case 'loginPruefen':
            $authController->loginPruefen();
            break;

        case 'logout':
            $authController->logout();
            break;

        default:
            http_response_code(404);
            die("Unbekannte Aktion.");
    }
} else {
    // ---- BEREICH B: Seiten anzeigen (HTML-Views) ----
    switch ($seite) {
        case 'login':
            // Wenn der Nutzer schon eingeloggt ist, braucht er das Login-Formular nicht mehr
            if (!empty($_SESSION['benutzer_id'])) {
                header('Location: index.php?seite=fahrzeuge');
                exit;
            }
            $authController->loginAnzeigen();
            break;

        case 'fahrzeuge':
            // Hier greift unsere Sicherheitsfunktion aus helpers.php!
            // Wer nicht eingeloggt ist, wird gnadenlos zum Login zurückgeschickt.
            requireLogin();

            // Temporärer Platzhalter, bis wir den FahrzeugController haben
            echo "<!DOCTYPE html><html lang='de' data-theme='light'><head><meta charset='UTF-8'><link rel='stylesheet' href='css/pico.min.css'><title>Fahrzeuge</title></head><body class='container' style='margin-top: 5vh;'>";
            echo "<article>";
            echo "<h2>Willkommen im System, " . e($_SESSION['benutzername']) . "!</h2>";
            echo "<p>Deine Rolle: <strong>" . e($_SESSION['rolle']) . "</strong></p>";
            echo "<p>Hier bauen wir im nächsten Schritt die Fahrzeugliste.</p>";
            echo "<a href='index.php?aktion=logout' role='button' class='secondary'>Sicher abmelden</a>";
            echo "</article></body></html>";
            break;

        default:
            http_response_code(404);
            die("Seite nicht gefunden.");
    }
}