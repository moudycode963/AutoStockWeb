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
    /**
     * Holt Fahrzeuge aus der Datenbank, optional gefiltert nach Marke, Status oder Preis (/LA30/).
     */
    public function alleAbrufen($filter = []) {
        $sql = "SELECT * FROM fahrzeug WHERE geloescht_am IS NULL";
        $params = [];

        // 1. Filter: Marke (Teilsuche)
        if (!empty($filter['marke'])) {
            $sql .= " AND marke LIKE :marke";
            $params[':marke'] = '%' . $filter['marke'] . '%';
        }

        // 2. Filter: Status (exakte Übereinstimmung)
        if (!empty($filter['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filter['status'];
        }

        // 3. Filter: Maximaler Preis (Fallback auf Ankaufspreis, falls Verkaufspreis NULL ist)
        if (!empty($filter['max_preis']) && $filter['max_preis'] > 0) {
            $sql .= " AND (verkaufspreis <= :preis_vk OR (verkaufspreis IS NULL AND ankaufspreis <= :preis_ak))";
            $params[':preis_vk'] = $filter['max_preis'];
            $params[':preis_ak'] = $filter['max_preis'];
        }

        $sql .= " ORDER BY ankaufsdatum DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
    /*
     *  ANforderung /LA10/ mit SQL-Injection schutzt
     *  FahrzeugeAnlegen
     */
    public function fahrzeugAnlegen($fin, $marke, $modell, $erstzulassung, $kilometer, $kraftstoff, $ankaufspreis) {
        $sql = "INSERT INTO fahrzeug (fin, marke, modell, erstzulassung, kilometerstand, kraftstoff, ankaufspreis, ankaufsdatum, status)
                VALUES (:fin, :marke, :modell, :erstzulassung, :kilometerstand, :kraftstoff, :ankaufspreis, CURDATE(), 'Angekauft')";

        $stmt = $this->db->prepare($sql);

        try {
            return $stmt->execute([
                ':fin'            => $fin,
                ':marke'          => $marke,
                ':modell'         => $modell,
                ':erstzulassung'  => $erstzulassung,
                ':kilometerstand' => $kilometer,
                ':kraftstoff'     => $kraftstoff,
                ':ankaufspreis'   => $ankaufspreis
            ]);
        } catch (PDOException $e) {
            return false; // z. B. bei doppelter FIN (UNIQUE Constraint)
        }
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

    /**
     * Holt alle archivierten Fahrzeuge (Soft-Delete /LA11/).
     */
    public function archivierteAbrufen() {
        $sql = "SELECT * FROM fahrzeug WHERE geloescht_am IS NOT NULL ORDER BY geloescht_am DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Stellt ein archiviertes Fahrzeug wieder her (Soft-Delete rückgängig machen).
     */
    public function fahrzeugWiederherstellen($id) {
        $sql = "UPDATE fahrzeug 
                SET geloescht_am = NULL 
                WHERE id = :id AND geloescht_am IS NOT NULL";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Protokolliert einen Statuswechsel in der Tabelle statuswechsel (/LA23/).
     */
    public function statusWechselProtokollieren(int $fahrzeugId, ?string $vonStatus, string $nachStatus, int $benutzerId): bool {
        $sql = "INSERT INTO statuswechsel (fahrzeug_id, benutzer_id, von_status, nach_status)
                VALUES (:fahrzeug_id, :benutzer_id, :von_status, :nach_status)";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':fahrzeug_id' => $fahrzeugId,
            ':benutzer_id' => $benutzerId,
            ':von_status'  => $vonStatus,
            ':nach_status' => $nachStatus
        ]);
    }

    /**
     * Ruft die Status-Historie eines Fahrzeugs inkl. Benutzername ab (/LA23/).
     */
    public function historieAbrufen(int $fahrzeugId): array {
        $sql = "SELECT s.von_status, s.nach_status, s.zeitpunkt, b.benutzername
                FROM statuswechsel s
                JOIN benutzer b ON s.benutzer_id = b.id
                WHERE s.fahrzeug_id = :fahrzeug_id
                ORDER BY s.zeitpunkt DESC, s.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':fahrzeug_id' => $fahrzeugId]);

        return $stmt->fetchAll();
    }

}