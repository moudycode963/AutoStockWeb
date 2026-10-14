<?php
// src/model/BenutzerModel.php

require_once __DIR__ . '/../db.php';

class BenutzerModel {
    private $db;

    public function __construct() {
        // Holt die Singleton-Datenbankverbindung
        $this->db = Datenbank::getInstanz()->getVerbindung();
    }

    /**
     * Sucht einen Benutzer anhand des Benutzernamens.
     * Wird für den Login-Prozess benötigt.
     */

    public function holeNachBenutzername($benutzername) {
        $sql = "SELECT * FROM benutzer WHERE benutzername = :benutzername AND aktiv = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['benutzername' => $benutzername]);

        // Gibt ein assoziatives Array mit den Benutzerdaten zurück oder false, wenn nicht gefunden
        return $stmt->fetch();
    }
}