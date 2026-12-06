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
require_once __DIR__ . '/../src/controller/FahrzeugController.php';
require_once __DIR__ . '/../src/controller/BenutzerController.php';


// 4. URL-Parameter auslesen (mit Null-Koaleszenz-Operator '??' für Standardwerte)
$seite  = $_GET['seite'] ?? 'login';
$aktion = $_GET['aktion'] ?? '';

// 5. Controller bereitstellen
$authController = new AuthController();
$fahrzeugController = new FahrzeugController();
$benutzerController = new BenutzerController();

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

        case 'fahrzeugSpeichern':
            requireLogin(); // Nur eingeloggte Nutzer dürfen Autos anlegen
            $fahrzeugController->anlegenSpeichern();
            break;

        case 'fahrzeugAktualisieren':
            requireLogin();
            $fahrzeugController->bearbeitenSpeichern();
            break;

        case 'fahrzeugLoeschen':
            requireRolle(['gf', 'admin']);
            $fahrzeugController->loeschen();
            break;

        case 'fahrzeugWiederherstellen':
            requireRolle(['gf', 'admin']);
            $fahrzeugController->wiederherstellen();
            break;
        case 'benutzerAnlegen':
            requireRolle(['gf']);
            $benutzerController->anlegen();
            break;

        case 'passwortZuruecksetzen':
            requireRolle(['gf']);
            $benutzerController->passwortZuruecksetzen();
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
            // 1. Sicherheitscheck: Ist der Nutzer eingeloggt?
            requireLogin();

            // 2. Controller aufrufen
          //  $fahrzeugController = new FahrzeugController(); wurde global difiniert
            $fahrzeugController->listeAnzeigen();
            break;

        case 'fahrzeug_anlegen':

            requireLogin();
            $fahrzeugController->anlegenAnzeigen();
            break;

        case 'fahrzeug_bearbeiten':
            requireLogin();
            $fahrzeugController->bearbeitenAnzeigen();
            break;

        case 'archiv':
            requireRolle(['gf', 'admin']);
            $fahrzeugController->archivAnzeigen();
            break;

        case 'benutzer':
            requireRolle(['gf']);
            $benutzerController->listeAnzeigen();
            break;

        default:
            http_response_code(404);
            die("Seite nicht gefunden.");
    }
}