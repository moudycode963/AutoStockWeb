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

    /**
     * Holt ein einzelnes, aktives Fahrzeug anhand seiner ID.
     * Erfüllt /LA11/ (Detailansicht / Bearbeiten).
     */
    public function fahrzeugAbrufen($id) {
        // Wichtig: Auch hier auf geloescht_am IS NULL prüfen, damit gelöschte Autos nicht per URL aufrufbar sind!
        $sql = "SELECT * FROM fahrzeug WHERE id = :id AND geloescht_am IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        // fetch() statt fetchAll(), da wir genau EINEN Datensatz erwarten
        return $stmt->fetch();
    }

    /**
     * Aktualisiert die Stammdaten, den Verkaufspreis und den Status eines Fahrzeugs.
     * Erfüllt /LA11/ (Bearbeiten & Status-Workflow).
     */
    public function fahrzeugAktualisieren($id, $marke, $modell, $erstzulassung, $kilometer, $kraftstoff, $ankaufspreis, $verkaufspreis, $status) {
        $sql = "UPDATE fahrzeug 
                SET marke = :marke,
                    modell = :modell,
                    erstzulassung = :erstzulassung,
                    kilometerstand = :kilometer,
                    kraftstoff = :kraftstoff,
                    ankaufspreis = :ankaufspreis,
                    verkaufspreis = :verkaufspreis,
                    status = :status
                WHERE id = :id AND geloescht_am IS NULL";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id'            => $id,
            ':marke'         => $marke,
            ':modell'        => $modell,
            ':erstzulassung' => $erstzulassung,
            ':kilometer'     => $kilometer,
            ':kraftstoff'    => $kraftstoff,
            ':ankaufspreis'  => $ankaufspreis,
            // Wenn kein Verkaufspreis angegeben wurde, speichern wir sauber NULL in der DB
            ':verkaufspreis' => ($verkaufspreis === '' || $verkaufspreis === null) ? null : $verkaufspreis,
            ':status'        => $status
        ]);
    }

    /**
     * Markiert ein Fahrzeug als gelöscht (Soft-Delete /LA11/).
     */
    public function fahrzeugLoeschen($id) {
        $sql = "UPDATE fahrzeug 
                SET geloescht_am = NOW() 
                WHERE id = :id AND geloescht_am IS NULL";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

}