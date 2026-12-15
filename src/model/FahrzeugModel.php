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
    /**
     * Legt ein Fahrzeug an (/LA10/) und protokolliert den Startstatus (/LA23/).
     * Gibt false zurück, wenn die FIN bereits existiert.
     */
    public function fahrzeugAnlegen(string $fin, array $daten, int $benutzerId): bool {
        $sql = "INSERT INTO fahrzeug (fin, marke, modell, erstzulassung, kilometerstand, kraftstoff, ankaufspreis, ankaufsdatum, status)
                VALUES (:fin, :marke, :modell, :erstzulassung, :kilometerstand, :kraftstoff, :ankaufspreis, CURDATE(), 'Angekauft')";

        $this->db->beginTransaction();
        try {
            $this->db->prepare($sql)->execute([
                ':fin'            => $fin,
                ':marke'          => $daten['marke'],
                ':modell'         => $daten['modell'],
                ':erstzulassung'  => $daten['erstzulassung'],
                ':kilometerstand' => $daten['kilometerstand'],
                ':kraftstoff'     => $daten['kraftstoff'],
                ':ankaufspreis'   => $daten['ankaufspreis']
            ]);
            $this->statusWechselProtokollieren((int) $this->db->lastInsertId(), null, 'Angekauft', $benutzerId);
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            // 1062 = doppelter Wert in einer UNIQUE-Spalte, hier die FIN
            if (($e->errorInfo[1] ?? null) === 1062) {
                return false;
            }
            throw $e;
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
     * Aktualisiert Stammdaten, Verkaufspreis und Status eines Fahrzeugs (/LA11/).
     * Ein Statuswechsel wird in derselben Transaktion protokolliert (/LA23/),
     * damit Status und Historie nie auseinanderlaufen.
     */
    public function fahrzeugAktualisieren(int $id, array $daten, string $alterStatus, string $neuerStatus, int $benutzerId): void {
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

        $this->db->beginTransaction();
        try {
            $this->db->prepare($sql)->execute([
                ':id'            => $id,
                ':marke'         => $daten['marke'],
                ':modell'        => $daten['modell'],
                ':erstzulassung' => $daten['erstzulassung'],
                ':kilometer'     => $daten['kilometerstand'],
                ':kraftstoff'    => $daten['kraftstoff'],
                ':ankaufspreis'  => $daten['ankaufspreis'],
                // Ohne Verkaufspreis speichern wir sauber NULL in der DB
                ':verkaufspreis' => $daten['verkaufspreis'] === '' ? null : $daten['verkaufspreis'],
                ':status'        => $neuerStatus
            ]);
            if ($neuerStatus !== $alterStatus) {
                $this->statusWechselProtokollieren($id, $alterStatus, $neuerStatus, $benutzerId);
            }
            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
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