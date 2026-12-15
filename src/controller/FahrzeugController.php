<?php
// src/controller/FahrzeugController.php

require_once __DIR__ . '/../model/FahrzeugModel.php';
require_once __DIR__ . '/../FahrzeugRegeln.php';

class FahrzeugController {
    private $fahrzeugModel;

    public function __construct() {
        $this->fahrzeugModel = new FahrzeugModel();
    }

    /**
     * Holt alle Fahrzeuge und lädt die Übersichtsseite.
     */
    public function listeAnzeigen() {
        $filter = [
            'status'    => eingabe($_GET, 'status'),
            'marke'     => eingabe($_GET, 'marke'),
            'max_preis' => eingabe($_GET, 'max_preis')
        ];

        $fahrzeuge = $this->fahrzeugModel->alleAbrufen($filter);
        $csrfToken = csrfToken();

        require __DIR__ . '/../view/fahrzeuge.php';
    }

    /**
     * Zeigt das leere Formular zum Anlegen eines neuen Fahrzeugs an.
     */
    public function anlegenAnzeigen(string $fehler = '', array $eingaben = []): void {
        $csrfToken = csrfToken();
        require __DIR__ . '/../view/fahrzeug_anlegen.php';
    }

    /**
     * Liest die Stammdaten aus dem Formular. Leere Zahlenfelder gelten als 0.
     */
    private function stammdatenAusFormular(): array {
        $kilometer = eingabe($_POST, 'kilometerstand');
        $ankauf    = eingabe($_POST, 'ankaufspreis');

        return [
            'marke'          => eingabe($_POST, 'marke'),
            'modell'         => eingabe($_POST, 'modell'),
            'erstzulassung'  => eingabe($_POST, 'erstzulassung'),
            'kilometerstand' => $kilometer === '' ? '0' : $kilometer,
            'kraftstoff'     => eingabe($_POST, 'kraftstoff'),
            'ankaufspreis'   => $ankauf === '' ? '0' : $ankauf,
            'verkaufspreis'  => eingabe($_POST, 'verkaufspreis'),
        ];
    }

    /**
     * Verarbeitet die POST-Daten aus dem Formular.
     */
    public function anlegenSpeichern() {
        checkCsrf();

        $fin   = strtoupper(eingabe($_POST, 'fin'));
        $daten = $this->stammdatenAusFormular();

        // Serverseitige Validierung
        $fehler = FahrzeugRegeln::pruefeFin($fin) ?? FahrzeugRegeln::pruefeStammdaten($daten);
        if ($fehler !== null) {
            $this->anlegenAnzeigen($fehler, ['fin' => $fin] + $daten);
            return;
        }

        $erfolg = $this->fahrzeugModel->fahrzeugAnlegen($fin, $daten, (int) $_SESSION['benutzer_id']);

        if ($erfolg) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        }

        $this->anlegenAnzeigen('Diese FIN existiert bereits im Bestand oder im Archiv.', ['fin' => $fin] + $daten);
    }

    /**
     * Zeigt das vorausgefüllte Formular zum Bearbeiten eines Fahrzeugs an.
     */
    public function bearbeitenAnzeigen($id = null, $fehler = '') {
        $id = (int) ($id ?? eingabe($_GET, 'id'));
        $fahrzeug = $this->fahrzeugModel->fahrzeugAbrufen($id);

        if (!$fahrzeug) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        }

        $csrfToken = csrfToken();
        $erlaubteStatus = FahrzeugRegeln::erlaubteStatusUebergaenge($fahrzeug['status'], hatRolle(['gf']));
        $historie = $this->fahrzeugModel->historieAbrufen((int) $fahrzeug['id']);

        require __DIR__ . '/../view/fahrzeug_bearbeiten.php';
    }

    /**
     * Validiert und speichert die Änderungen aus dem Bearbeiten-Formular.
     */
    public function bearbeitenSpeichern() {
        checkCsrf();

        $id          = (int) eingabe($_POST, 'id');
        $neuerStatus = eingabe($_POST, 'status');
        $daten       = $this->stammdatenAusFormular();

        $aktuellesFahrzeug = $this->fahrzeugModel->fahrzeugAbrufen($id);
        if (!$aktuellesFahrzeug) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        }

        $fehler = FahrzeugRegeln::pruefeStammdaten($daten);
        if ($fehler !== null) {
            $this->bearbeitenAnzeigen($id, $fehler);
            return;
        }

        // Serverseitige Workflow-Prüfung (/LA20/)
        $erlaubteStatus = FahrzeugRegeln::erlaubteStatusUebergaenge($aktuellesFahrzeug['status'], hatRolle(['gf']));
        if (!in_array($neuerStatus, $erlaubteStatus, true)) {
            $this->bearbeitenAnzeigen($id, 'Ungültiger Statuswechsel! Dieser Übergang ist im Workflow nicht erlaubt.');
            return;
        }

        // Speichert Stammdaten und Historien-Eintrag (/LA23/) gemeinsam
        $this->fahrzeugModel->fahrzeugAktualisieren(
            $id,
            $daten,
            $aktuellesFahrzeug['status'],
            $neuerStatus,
            (int) $_SESSION['benutzer_id']
        );

        header('Location: index.php?seite=fahrzeuge');
        exit;
    }

    /**
     * Führt den Soft-Delete für ein Fahrzeug aus (/LA11/).
     */
    public function loeschen() {
        checkCsrf();

        $id = (int) eingabe($_POST, 'id');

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

        $id = (int) eingabe($_POST, 'id');

        if ($id > 0) {
            $this->fahrzeugModel->fahrzeugWiederherstellen($id);
        }

        header('Location: index.php?seite=archiv');
        exit;
    }
}