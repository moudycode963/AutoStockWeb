<?php
// src/controller/FahrzeugController.php

require_once __DIR__ . '/../model/FahrzeugModel.php';

class FahrzeugController {
    private $fahrzeugModel;

    public function __construct() {
        // Sobald der Controller aufgerufen wird, binden wir das Model an
        $this->fahrzeugModel = new FahrzeugModel();
    }

    /**
     * Holt alle Fahrzeuge und lädt die Übersichtsseite.
     */
    public function listeAnzeigen() {
        // 1. Daten aus der Datenbank holen
        $fahrzeuge = $this->fahrzeugModel->alleAbrufen();

        // 2. Die View laden.
        // Da wir die View hier per 'require' einbinden, steht die Variable $fahrzeuge
        // in der HTML-Datei automatisch zur Verfügung!
        require __DIR__ . '/../view/fahrzeuge.php';
    }
}