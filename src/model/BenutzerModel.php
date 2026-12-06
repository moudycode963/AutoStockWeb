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

        return $stmt->fetch();
    }

    /**
     * Gibt alle Benutzer ohne Passwort-Hash zurück (/LA41/).
     */
    public function alleAbrufen(): array {
        $sql = "SELECT id, benutzername, rolle, aktiv, erstellt_am
                FROM benutzer
                ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Legt ein neues Benutzerkonto mit gehashtem Passwort an.
     */
    public function benutzerAnlegen(string $benutzername, string $passwort, string $rolle): bool {
        $hash = password_hash($passwort, PASSWORD_DEFAULT);

        $sql = "INSERT INTO benutzer (benutzername, passwort_hash, rolle)
                VALUES (:benutzername, :passwort_hash, :rolle)";
        $stmt = $this->db->prepare($sql);

        try {
            return $stmt->execute([
                ':benutzername'  => $benutzername,
                ':passwort_hash' => $hash,
                ':rolle'         => $rolle
            ]);
        } catch (PDOException $e) {
            return false; // z. B. bei doppeltem Benutzernamen (UNIQUE)
        }
    }

    /**
     * Setzt das Passwort eines Benutzers neu (nur Hash wird gespeichert).
     */
    public function passwortZuruecksetzen(int $id, string $neuesPasswort): bool {
        $hash = password_hash($neuesPasswort, PASSWORD_DEFAULT);

        $sql = "UPDATE benutzer SET passwort_hash = :hash WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':hash' => $hash,
            ':id'   => $id
        ]);
    }
}