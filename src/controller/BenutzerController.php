<?php
// src/controller/BenutzerController.php

require_once __DIR__ . '/../model/BenutzerModel.php';

class BenutzerController {
    private $benutzerModel;

    public function __construct() {
        $this->benutzerModel = new BenutzerModel();
    }

    public function listeAnzeigen(string $meldung = '', string $fehler = ''): void {
        $benutzerListe = $this->benutzerModel->alleAbrufen();
        $csrfToken = csrfToken();

        require __DIR__ . '/../view/benutzer.php';
    }

    public function anlegen(): void {
        checkCsrf();

        $benutzername = eingabe($_POST, 'benutzername');
        $passwort     = is_string($_POST['passwort'] ?? null) ? $_POST['passwort'] : '';
        $rolle        = eingabe($_POST, 'rolle');

        if (empty($benutzername) || strlen($passwort) < 6) {
            $this->listeAnzeigen('', 'Benutzername erforderlich und Passwort mindestens 6 Zeichen.');
            return;
        }

        if (!in_array($rolle, ['gf', 'verkaeufer'], true)) {
            $this->listeAnzeigen('', 'Ungültige Rolle ausgewählt.');
            return;
        }

        $erfolg = $this->benutzerModel->benutzerAnlegen($benutzername, $passwort, $rolle);

        if ($erfolg) {
            $this->listeAnzeigen('Benutzerkonto erfolgreich angelegt.');
        } else {
            $this->listeAnzeigen('', 'Benutzername existiert bereits oder Datenbankfehler.');
        }
    }

    public function passwortZuruecksetzen(): void {
        checkCsrf();

        $id            = (int) eingabe($_POST, 'id');
        $neuesPasswort = is_string($_POST['neues_passwort'] ?? null) ? $_POST['neues_passwort'] : '';

        if ($id <= 0 || strlen($neuesPasswort) < 6) {
            $this->listeAnzeigen('', 'Das neue Passwort muss mindestens 6 Zeichen lang sein.');
            return;
        }

        $this->benutzerModel->passwortZuruecksetzen($id, $neuesPasswort);
        $this->listeAnzeigen('Passwort wurde erfolgreich zurückgesetzt.');
    }
}