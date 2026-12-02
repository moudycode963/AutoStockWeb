<?php

function e($text) {                       // gegen XSS
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function requireLogin() {                 // nur angemeldete Nutzer
    if (empty($_SESSION['benutzer_id'])) { header('Location: index.php?seite=login'); exit; }
}

function requireRole($rolle) {            // z. B. nur Geschäftsführung darf löschen
    requireLogin();
    if ($_SESSION['rolle'] !== $rolle) { http_response_code(403); exit('Keine Berechtigung'); }
}

function csrfToken() {                    // gegen CSRF
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function checkCsrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) exit('Ungültige Anfrage');
}

/**
 * Prüft, ob der aktuell eingeloggte Benutzer eine der erlaubten Rollen hat.
 */
function hatRolle(array $erlaubteRollen): bool {
    $aktuelleRolle = $_SESSION['rolle'] ?? '';
    return in_array($aktuelleRolle, $erlaubteRollen, true);
}

/**
 * Erzwingt eine bestimmte Rolle (serverseitiger Schutz).
 * Bei fehlender Berechtigung wird der Zugriff mit HTTP 403 blockiert.
 */
function requireRolle(array $erlaubteRollen): void {
    requireLogin();

    if (!hatRolle($erlaubteRollen)) {
        http_response_code(403);
        echo '<h1>403 - Zugriff verweigert</h1>';
        echo '<p>Du hast nicht die erforderlichen Rechte für diese Aktion.</p>';
        echo '<a href="index.php?seite=fahrzeuge">Zurück zur Übersicht</a>';
        exit;
    }
}