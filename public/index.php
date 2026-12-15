<?php
// public/index.php

// 1. Fehleranzeige: Details nur in der Entwicklung, sonst ausschließlich ins Log
$entwicklung = getenv('APP_ENV') === 'development';
error_reporting(E_ALL);
ini_set('display_errors', $entwicklung ? '1' : '0');
ini_set('log_errors', '1');

if (!$entwicklung) {
    set_exception_handler(function (Throwable $e): void {
        error_log((string) $e);
        http_response_code(500);
        echo 'Es ist ein interner Fehler aufgetreten. Bitte versuche es später erneut.';
    });
}

// 2. Session starten (vor jeglicher HTML-Ausgabe!)
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

// 3. Unsere globalen Helfer und Controller einbinden
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/controller/AuthController.php';
require_once __DIR__ . '/../src/controller/FahrzeugController.php';
require_once __DIR__ . '/../src/controller/BenutzerController.php';


// 4. URL-Parameter auslesen
$seite  = eingabe($_GET, 'seite') ?: 'login';
$aktion = eingabe($_GET, 'aktion');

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
            requireRolle(['gf']);
            $fahrzeugController->loeschen();
            break;

        case 'fahrzeugWiederherstellen':
            requireRolle(['gf']);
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
            requireRolle(['gf']);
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