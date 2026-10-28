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

    /*
     *  ANforderung /LA10/ mit SQL-Injection schutzt
     *  FahrzeugeAnlegen
     */
    public function fahrzeugAnlegen($marke, $modell, $erstzulassung, $kilometer, $kraftstoff, $ankaufspreis) {
        // Wir setzen den Status standardmäßig hart auf 'Angekauft' - das ist der Start des Workflows!
        $sql = "INSERT INTO fahrzeug (marke, modell, erstzulassung, kilometerstand, kraftstoff, ankaufspreis, status,ankaufsdatum) 
                VALUES (:marke, :modell, :erstzulassung, :kilometer, :kraftstoff, :ankaufspreis, 'Angekauft', CURRENT_DATE())";

        // Prepare Statement
        $stmt = $this->db->prepare($sql);

        // Die Werte sicher an die Platzhalter binden und ausführen
        return $stmt->execute([
            ':marke'         => $marke,
            ':modell'        => $modell,
            ':erstzulassung' => $erstzulassung,
            ':kilometer'     => $kilometer,
            ':kraftstoff'    => $kraftstoff,
            ':ankaufspreis'  => $ankaufspreis
        ]);
    }

}