<?php

// src/model/FahrzeugModel.php

require_once __DIR__ . '/../db.php';

class FahrzeugModel
{
    private $db;

    public function __construct()
    {
        

        // Holt die Singleton-Datenbankverbindung
        $this->db = Datenbank::getInstanz()->getVerbindung();
    }

    /**
     * Holt alle aktiven Fahrzeuge aus der Datenbank.
     * Erfüllt /LA10/ (Anzeigen) und /LA11/ (Löschen nur wiederherstellbar).
     */
    public function alleAbrufen()
    {
        // WICHTIG: Wir holen nur Fahrzeuge, bei denen geloescht_am NULL ist (Soft-Delete)
        // Wir sortieren sie nach dem Ankaufsdatum, die neuesten zuerst.
        $sql = "SELECT * FROM fahrzeug WHERE geloescht_am IS NULL ORDER BY ankaufsdatum DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        // fetchAll() gibt uns ein Array mit allen gefundenen Autos zurück
        return $stmt->fetchAll();
    }
}