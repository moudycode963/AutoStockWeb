<?php

/**
 * Maskiert Ausgaben gegen Cross-Site Scripting (XSS).
 */
function e(?string $text): string {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Liest einen Textwert aus $_GET oder $_POST. Fehlende Werte und Arrays ergeben ''.
 */
function eingabe(array $quelle, string $feld): string {
    $wert = $quelle[$feld] ?? '';
    return is_string($wert) ? trim($wert) : '';
}

/**
 * Erzwingt eine aktive Benutzersitzung.
 */
function requireLogin(): void {
    if (empty($_SESSION['benutzer_id'])) {
        header('Location: index.php?seite=login');
        exit;
    }
}

/**
 * Erzeugt oder liefert das sitzungsgebundene CSRF-Token.
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/**
 * Prüft das übermittelte CSRF-Token bei POST-Anfragen.
 */
function checkCsrf(): void {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', eingabe($_POST, 'csrf'))) {
        http_response_code(403);
        exit('Ungültige Anfrage');
    }
}

/**
 * Prüft, ob der eingeloggte Benutzer eine der erlaubten Rollen besitzt.
 */
function hatRolle(array $erlaubteRollen): bool {
    $aktuelleRolle = $_SESSION['rolle'] ?? '';
    return in_array($aktuelleRolle, $erlaubteRollen, true);
}

/**
 * Erzwingt eine der angegebenen Rollen (RBAC) und blockiert sonst mit HTTP 403.
 */
function requireRolle(array $erlaubteRollen): void {
    requireLogin();

    if (!hatRolle($erlaubteRollen)) {
        http_response_code(403);
        echo '<h1>403 - Zugriff verweigert</h1>';
        echo '<p>Sie haben nicht die erforderlichen Rechte für diese Aktion.</p>';
        echo '<a href="index.php?seite=fahrzeuge">Zurück zur Übersicht</a>';
        exit;
    }
}