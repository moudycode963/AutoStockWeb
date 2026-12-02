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
        $filter = [
            'status'    => trim($_GET['status'] ?? ''),
            'marke'     => trim($_GET['marke'] ?? ''),
            'max_preis' => trim($_GET['max_preis'] ?? '')
        ];

        $fahrzeuge = $this->fahrzeugModel->alleAbrufen($filter);
        $csrfToken = csrfToken();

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

    /**
     * Definiert die erlaubten Status-Übergänge (Geschäftslogik /LA11/).
     * Ein Fahrzeug darf immer in seinem aktuellen Status bleiben oder den nächsten logischen Schritt gehen.
     */
    private function erlaubteStatusErmitteln($aktuellerStatus) {
        $workflow = [
            'Angekauft'       => ['Angekauft', 'In Aufbereitung'],
            'In Aufbereitung' => ['In Aufbereitung', 'Verfügbar'],
            'Verfügbar'       => ['Verfügbar', 'Reserviert', 'Verkauft'],
            'Reserviert'      => ['Reserviert', 'Verfügbar', 'Verkauft'],
            'Verkauft'        => ['Verkauft'] // Endstatus: Verkauft ist final
        ];

        return $workflow[$aktuellerStatus] ?? [$aktuellerStatus];
    }

    /**
     * Zeigt das vorausgefüllte Formular zum Bearbeiten eines Fahrzeugs an.
     */
    public function bearbeitenAnzeigen($id = null, $fehler = '') {
        // 1. ID aus Parameter oder URL holen und als Integer absichern
        $id = (int) ($id ?? $_GET['id'] ?? 0);

        // 2. Fahrzeug aus der Datenbank laden
        $fahrzeug = $this->fahrzeugModel->fahrzeugAbrufen($id);

        // 3. Sicherheitscheck: Existiert das Auto überhaupt (und ist nicht gelöscht)?
        if (!$fahrzeug) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        }

        // 4. Erlaubte nächste Status für das Dropdown berechnen
        $erlaubteStatus = $this->erlaubteStatusErmitteln($fahrzeug['status']);

        // 5. CSRF-Token generieren und View laden
        $csrfToken = csrfToken();
        require __DIR__ . '/../view/fahrzeug_bearbeiten.php';
    }

    /**
     * Validiert und speichert die Änderungen aus dem Bearbeiten-Formular.
     */
    public function bearbeitenSpeichern() {
        // 1. Sicherheit: CSRF-Token prüfen
        checkCsrf();

        // 2. Daten aus dem Formular auslesen
        $id            = (int) ($_POST['id'] ?? 0);
        $marke         = trim($_POST['marke'] ?? '');
        $modell        = trim($_POST['modell'] ?? '');
        $erstzulassung = $_POST['erstzulassung'] ?? '';
        $kilometer     = $_POST['kilometerstand'] ?? 0;
        $kraftstoff    = $_POST['kraftstoff'] ?? '';
        $ankaufspreis  = $_POST['ankaufspreis'] ?? 0;
        $verkaufspreis = $_POST['verkaufspreis'] ?? null;
        $neuerStatus   = $_POST['status'] ?? '';

        // 3. Aktuellen Stand aus der DB holen (um Manipulationen zu verhindern)
        $aktuellesFahrzeug = $this->fahrzeugModel->fahrzeugAbrufen($id);
        if (!$aktuellesFahrzeug) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        }

        // 4. Pflichtfelder prüfen
        if (empty($marke) || empty($modell) || empty($erstzulassung) || empty($kraftstoff)) {
            $this->bearbeitenAnzeigen($id, 'Bitte fülle alle Pflichtfelder (Marke, Modell, Erstzulassung, Kraftstoff) aus.');
            return;
        }

        // 5. IHK-Highlight: Serverseitige Workflow-Prüfung!
        $erlaubteStatus = $this->erlaubteStatusErmitteln($aktuellesFahrzeug['status']);
        if (!in_array($neuerStatus, $erlaubteStatus, true)) {
            $this->bearbeitenAnzeigen($id, 'Ungültiger Statuswechsel! Dieser Übergang ist im Workflow nicht erlaubt.');
            return;
        }

        // 6. Daten im Model aktualisieren
        $erfolg = $this->fahrzeugModel->fahrzeugAktualisieren(
            $id,
            $marke,
            $modell,
            $erstzulassung,
            $kilometer,
            $kraftstoff,
            $ankaufspreis,
            $verkaufspreis,
            $neuerStatus
        );

        if ($erfolg) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        } else {
            $this->bearbeitenAnzeigen($id, 'Fehler beim Speichern der Änderungen.');
        }
    }

    /**
     * Führt den Soft-Delete für ein Fahrzeug aus (/LA11/).
     */
    public function loeschen() {
        checkCsrf();

        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $this->fahrzeugModel->fahrzeugLoeschen($id);
        }

        header('Location: index.php?seite=fahrzeuge');
        exit;
    }
    /**
     * Zeigt das Fahrzeugarchiv mit allen archivierten Fahrzeugen an (/LA11/).
     */
    public function archivAnzeigen() {
        $fahrzeuge = $this->fahrzeugModel->archivierteAbrufen();
        $csrfToken = csrfToken();

        require __DIR__ . '/../view/archiv.php';
    }

    /**
     * Stellt ein Fahrzeug aus dem Archiv wieder her (/LA11/).
     */
    public function wiederherstellen() {
        checkCsrf();

        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $this->fahrzeugModel->fahrzeugWiederherstellen($id);
        }

        header('Location: index.php?seite=archiv');
        exit;
    }

}