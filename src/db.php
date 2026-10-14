<?php
// src/db.php

class Datenbank {
    // Statische Variable speichert die einzige Instanz dieser Klasse
    private static $instanz = null;

    // Das eigentliche PDO-Objekt für die Datenbankverbindung
    private $pdo;

    // Privater Konstruktor: Verhindert, dass die Klasse mit "new" aufgerufen wird
    private function __construct() {
        // Verbindungsdaten (Ideal für Docker-Umgebungen)
        $host = getenv('DB_HOST') ?: 'mariadb'; // Name des Datenbank-Containers in docker-compose
        $db_name = getenv('DB_NAME') ?: 'fahrzeugbestand';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: 'root';

        $dsn = "mysql:host={$host};dbname={$db_name};charset=utf8mb4";

        $optionen = [
            // Fehler als Exceptions werfen (leichter zu debuggen)
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Ergebnisse als assoziatives Array zurückgeben (['marke' => 'VW'])
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Echte Prepared Statements nutzen (Schutz vor SQL-Injection / /LN14/)
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $user, $pass, $optionen);
        } catch (PDOException $e) {
            // Im IHK-Projekt: Fehler abfangen, damit nicht das ganze Skript abstürzt
            die("Datenbankverbindung fehlgeschlagen: " . $e->getMessage());
        }
    }

    // Verhindert das Klonen der Instanz (Singleton-Regel)
    private function __clone() {}

    // Der einzige Weg, um an die Datenbank zu kommen
    public static function getInstanz() {
        if (self::$instanz === null) {
            self::$instanz = new Datenbank();
        }
        return self::$instanz;
    }

    // Gibt das PDO-Objekt für unsere Models zurück
    public function getVerbindung() {
        return $this->pdo;
    }
}