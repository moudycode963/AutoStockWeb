<?php
// src/FahrzeugRegeln.php

/**
 * Fachliche Regeln für Fahrzeuge: Eingabeprüfung und Status-Workflow.
 * Bewusst ohne Datenbank- und Session-Zugriff, damit die Regeln einzeln testbar sind.
 */
final class FahrzeugRegeln
{
    public const KRAFTSTOFFE = ['Benzin', 'Diesel', 'Elektro', 'Hybrid', 'Gas'];

    private const MAX_KILOMETER = 9999999;
    private const MAX_PREIS = 99999999.99; // entspricht DECIMAL(10,2) im Schema

    /**
     * Prüft eine Fahrgestellnummer: 17 Zeichen, ohne die Buchstaben I, O und Q (ISO 3779).
     * Gibt eine Fehlermeldung zurück oder null, wenn die FIN gültig ist.
     */
    public static function pruefeFin(string $fin): ?string
    {
        if (preg_match('/\A[A-HJ-NPR-Z0-9]{17}\z/', $fin) !== 1) {
            return 'Die FIN muss genau 17 Zeichen lang sein (Buchstaben und Ziffern, ohne I, O und Q).';
        }
        return null;
    }

    /**
     * Prüft die Stammdaten aus dem Anlege- und Bearbeiten-Formular.
     * Gibt die erste Fehlermeldung zurück oder null, wenn alles gültig ist.
     */
    public static function pruefeStammdaten(array $daten): ?string
    {
        foreach (['marke' => 'Marke', 'modell' => 'Modell'] as $feld => $name) {
            if ($daten[$feld] === '') {
                return "Bitte fülle das Pflichtfeld {$name} aus.";
            }
            if (mb_strlen($daten[$feld]) > 50) {
                return "{$name} darf höchstens 50 Zeichen lang sein.";
            }
        }

        if (!self::istGueltigesDatum($daten['erstzulassung'])) {
            return 'Bitte gib eine gültige Erstzulassung an, die nicht in der Zukunft liegt.';
        }
        if (!in_array($daten['kraftstoff'], self::KRAFTSTOFFE, true)) {
            return 'Bitte wähle einen gültigen Kraftstoff aus.';
        }
        if (!ctype_digit($daten['kilometerstand']) || (int) $daten['kilometerstand'] > self::MAX_KILOMETER) {
            return 'Der Kilometerstand muss eine ganze Zahl ab 0 sein.';
        }
        if (!self::istGueltigerPreis($daten['ankaufspreis'])) {
            return 'Der Ankaufspreis muss eine Zahl ab 0 sein.';
        }
        // Der Verkaufspreis darf fehlen, solange er noch nicht festgelegt ist
        $verkaufspreis = $daten['verkaufspreis'] ?? '';
        if ($verkaufspreis !== '' && !self::istGueltigerPreis($verkaufspreis)) {
            return 'Der Verkaufspreis muss eine Zahl ab 0 sein.';
        }

        return null;
    }

    /**
     * Definiert die erlaubten Status-Übergänge (/LA20/).
     * Ausnahme: Verkauft -> Verfügbar ist nur der Geschäftsführung erlaubt.
     */
    public static function erlaubteStatusUebergaenge(string $aktuellerStatus, bool $istGeschaeftsfuehrung): array
    {
        $uebergaenge = [
            'Angekauft'       => ['Angekauft', 'In Aufbereitung'],
            'In Aufbereitung' => ['In Aufbereitung', 'Verfügbar'],
            'Verfügbar'       => ['Verfügbar', 'In Aufbereitung', 'Reserviert', 'Verkauft'],
            'Reserviert'      => ['Reserviert', 'Verfügbar', 'Verkauft'],
            'Verkauft'        => $istGeschaeftsfuehrung ? ['Verkauft', 'Verfügbar'] : ['Verkauft'],
        ];

        return $uebergaenge[$aktuellerStatus] ?? [$aktuellerStatus];
    }

    private static function istGueltigesDatum(string $wert): bool
    {
        $datum = DateTimeImmutable::createFromFormat('!Y-m-d', $wert);

        return $datum !== false
            && $datum->format('Y-m-d') === $wert
            && $datum->format('Y') >= '1886'
            && $datum <= new DateTimeImmutable('today');
    }

    private static function istGueltigerPreis(string $wert): bool
    {
        return preg_match('/\A\d+(\.\d{1,2})?\z/', $wert) === 1 && (float) $wert <= self::MAX_PREIS;
    }
}
