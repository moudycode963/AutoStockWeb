<?php
// src/controller/FahrzeugController.php

require_once __DIR__ . '/../model/FahrzeugModel.php';

class FahrzeugController {
    private $fahrzeugModel;

    public function __construct() {
        // Sobald der Controller aufgerufen wird, binden wir das Model an
        $this->fahrzeugModel = new FahrzeugModel();
    }

    /**
     * Holt alle Fahrzeuge und lädt die Übersichtsseite.
     */
    public function listeAnzeigen() {
        // 1. Daten aus der Datenbank holen
        $fahrzeuge = $this->fahrzeugModel->alleAbrufen();

        // 2. Die View laden.
        // Da wir die View hier per 'require' einbinden, steht die Variable $fahrzeuge
        // in der HTML-Datei automatisch zur Verfügung!
        require __DIR__ . '/../view/fahrzeuge.php';
    }

    /**
     * Zeigt das leere Formular zum Anlegen eines neuen Fahrzeugs an.
     */
    public function anlegenAnzeigen($fehler = '') {
        // 1. CSRF-Token für die Sicherheit des Formulars generieren
        $csrfToken = csrfToken();

        // 2. Die View (das HTML-Formular) laden
        require __DIR__ . '/../view/fahrzeug_anlegen.php';
    }

    /**
     * Verarbeitet die POST-Daten aus dem Formular.
     */
    public function anlegenSpeichern() {
        // 1. Sicherheit: Kommt die Anfrage wirklich aus unserem Formular?
        checkCsrf();

        // 2. Daten aus dem Formular auslesen (mit Standardwerten, falls leer)
        $marke         = trim($_POST['marke'] ?? '');
        $modell        = trim($_POST['modell'] ?? '');
        $erstzulassung = $_POST['erstzulassung'] ?? '';
        $kilometer     = $_POST['kilometerstand'] ?? 0;
        $kraftstoff    = $_POST['kraftstoff'] ?? '';
        $ankaufspreis  = $_POST['ankaufspreis'] ?? 0;

        // 3. Serverseitige Validierung (Pflichtfelder prüfen)
        if (empty($marke) || empty($modell) || empty($erstzulassung) || empty($kraftstoff)) {
            $this->anlegenAnzeigen('Bitte fülle alle Pflichtfelder (Marke, Modell, Erstzulassung, Kraftstoff) aus.');
            return; // Abbruch!
        }

        // 4. Model aufrufen und das Fahrzeug in der DB speichern
        $erfolg = $this->fahrzeugModel->fahrzeugAnlegen(
            $marke,
            $modell,
            $erstzulassung,
            $kilometer,
            $kraftstoff,
            $ankaufspreis
        );

        if ($erfolg) {
            // 5. Erfolgreich gespeichert -> Zurück zur Übersicht!
            header('Location: index.php?seite=fahrzeuge');
            exit;
        } else {
            $this->anlegenAnzeigen('Ein Datenbankfehler ist aufgetreten. Bitte versuche es erneut.');
        }
    }
}