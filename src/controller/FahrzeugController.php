<?php
// src/controller/FahrzeugController.php

require_once __DIR__ . '/../model/FahrzeugModel.php';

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
        $csrfToken = csrfToken();
        require __DIR__ . '/../view/fahrzeug_anlegen.php';
    }

    /**
     * Verarbeitet die POST-Daten aus dem Formular.
     */
    public function anlegenSpeichern() {
        checkCsrf();

        $fin           = strtoupper(trim($_POST['fin'] ?? ''));
        $marke         = trim($_POST['marke'] ?? '');
        $modell        = trim($_POST['modell'] ?? '');
        $erstzulassung = $_POST['erstzulassung'] ?? '';
        $kilometer     = $_POST['kilometerstand'] ?? 0;
        $kraftstoff    = $_POST['kraftstoff'] ?? '';
        $ankaufspreis  = $_POST['ankaufspreis'] ?? 0;

        // Serverseitige Validierung
        if (empty($fin) || empty($marke) || empty($modell) || empty($erstzulassung) || empty($kraftstoff)) {
            $this->anlegenAnzeigen('Bitte fülle alle Pflichtfelder (FIN, Marke, Modell, Erstzulassung, Kraftstoff) aus.');
            return;
        }

        if (strlen($fin) !== 17) {
            $this->anlegenAnzeigen('Die FIN muss genau 17 Zeichen lang sein.');
            return;
        }

        $erfolg = $this->fahrzeugModel->fahrzeugAnlegen(
            $fin,
            $marke,
            $modell,
            $erstzulassung,
            $kilometer,
            $kraftstoff,
            $ankaufspreis
        );

        if ($erfolg) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        } else {
            $this->anlegenAnzeigen('Speichern fehlgeschlagen – diese FIN existiert möglicherweise bereits im Bestand.');
        }
    }

    /**
     * Definiert die erlaubten Status-Übergänge (Geschäftslogik /LA20/).
     * Ausnahme: Verkauft -> Verfügbar ist exklusiv für die Rolle 'gf' erlaubt.
     */
    private function erlaubteStatusUebergaenge(string $aktuellerStatus): array {
        $uebergaenge = [
            'Angekauft'       => ['Angekauft', 'In Aufbereitung'],
            'In Aufbereitung' => ['In Aufbereitung', 'Verfügbar'],
            'Verfügbar'       => ['Verfügbar', 'In Aufbereitung', 'Reserviert', 'Verkauft'],
            'Reserviert'      => ['Reserviert', 'Verfügbar', 'Verkauft'],
            'Verkauft'        => hatRolle(['gf']) ? ['Verkauft', 'Verfügbar'] : ['Verkauft'],
        ];

        return $uebergaenge[$aktuellerStatus] ?? [$aktuellerStatus];
    }

    /**
     * Zeigt das vorausgefüllte Formular zum Bearbeiten eines Fahrzeugs an.
     */
    public function bearbeitenAnzeigen($id = null, $fehler = '') {
        $id = (int) ($id ?? $_GET['id'] ?? 0);
        $fahrzeug = $this->fahrzeugModel->fahrzeugAbrufen($id);

        if (!$fahrzeug) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        }

        $csrfToken = csrfToken();
        $erlaubteStatus = $this->erlaubteStatusUebergaenge($fahrzeug['status']);
        $historie = $this->fahrzeugModel->historieAbrufen((int) $fahrzeug['id']);

        require __DIR__ . '/../view/fahrzeug_bearbeiten.php';
    }

    /**
     * Validiert und speichert die Änderungen aus dem Bearbeiten-Formular.
     */
    public function bearbeitenSpeichern() {
        checkCsrf();

        $id            = (int) ($_POST['id'] ?? 0);
        $marke         = trim($_POST['marke'] ?? '');
        $modell        = trim($_POST['modell'] ?? '');
        $erstzulassung = $_POST['erstzulassung'] ?? '';
        $kilometer     = $_POST['kilometerstand'] ?? 0;
        $kraftstoff    = $_POST['kraftstoff'] ?? '';
        $ankaufspreis  = $_POST['ankaufspreis'] ?? 0;
        $verkaufspreis = $_POST['verkaufspreis'] ?? null;
        $neuerStatus   = $_POST['status'] ?? '';

        $aktuellesFahrzeug = $this->fahrzeugModel->fahrzeugAbrufen($id);
        if (!$aktuellesFahrzeug) {
            header('Location: index.php?seite=fahrzeuge');
            exit;
        }

        if (empty($marke) || empty($modell) || empty($erstzulassung) || empty($kraftstoff)) {
            $this->bearbeitenAnzeigen($id, 'Bitte fülle alle Pflichtfelder (Marke, Modell, Erstzulassung, Kraftstoff) aus.');
            return;
        }

        // Serverseitige Workflow-Prüfung (/LA20/)
        $erlaubteStatus = $this->erlaubteStatusUebergaenge($aktuellesFahrzeug['status']);
        if (!in_array($neuerStatus, $erlaubteStatus, true)) {
            $this->bearbeitenAnzeigen($id, 'Ungültiger Statuswechsel! Dieser Übergang ist im Workflow nicht erlaubt.');
            return;
        }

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
            // Statuswechsel protokollieren (/LA23/)
            if ($neuerStatus !== $aktuellesFahrzeug['status']) {
                $benutzerId = (int) ($_SESSION['benutzer_id'] ?? 0);
                if ($benutzerId > 0) {
                    $this->fahrzeugModel->statusWechselProtokollieren(
                        (int) $id,
                        $aktuellesFahrzeug['status'],
                        $neuerStatus,
                        $benutzerId
                    );
                }
            }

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