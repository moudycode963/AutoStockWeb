<?php

// src/controller/AuthController.php

require_once __DIR__ . '/../model/BenutzerModel.php';


class AuthController {
    private $benutzerModel;

    public function __construct() {
        $this->benutzerModel = new BenutzerModel();
    }

    /**
     * Zeigt das Login-Formular an.
     * @param string $fehler Optionale Fehlermeldung
     */
    public function loginAnzeigen($fehler = '') {
        // Generiert das CSRF-Token aus deiner helpers.php für das Formular
        $csrfToken = csrfToken();

        // Lädt die View (das HTML-Formular)
        require __DIR__ . '/../view/login.php';
    }

    /**
     * Verarbeitet den POST-Request, wenn das Formular abgesendet wird.
     */
    public function loginPruefen() {
        // 1. CSRF-Schutz aufrufen (aus helpers.php)
        checkCsrf();

        $benutzername = eingabe($_POST, 'benutzername');
        $passwort = is_string($_POST['passwort'] ?? null) ? $_POST['passwort'] : '';

        // 2. Grundlegende Validierung
        if (empty($benutzername) || empty($passwort)) {
            $this->loginAnzeigen('Bitte füllen Sie beide Felder aus.');
            return;
        }

        // 3. Benutzer anhand des Namens aus der Datenbank holen
        $benutzer = $this->benutzerModel->holeNachBenutzername($benutzername);

        // 4. Passwort prüfen
        // password_verify gleicht das Klartext-Passwort mit dem Hash aus der DB ab.
        if ($benutzer && password_verify($passwort, $benutzer['passwort_hash'])) {

            // 5. Wichtig für die Sicherheit: Session Fixation verhindern!
            session_regenerate_id(true);

            // 6. Session-Variablen für helpers.php (requireLogin, requireRole) setzen
            $_SESSION['benutzer_id'] = $benutzer['id'];
            $_SESSION['benutzername'] = $benutzer['benutzername'];
            $_SESSION['rolle'] = $benutzer['rolle'];

            // 7. Erfolgreich eingeloggt -> Weiterleitung zur Fahrzeugliste
            header('Location: index.php?seite=fahrzeuge');
            exit;
        } else {
            // Wichtig für IHK: Absichtlich generische Fehlermeldung!
            // Wir verraten nicht, ob der Name oder das Passwort falsch war (User Enumeration).
            $this->loginAnzeigen('Benutzername oder Passwort ist falsch.');
        }
    }

    /**
     * Meldet den Benutzer ab und zerstört die Session.
     */
    public function logout() {
        checkCsrf();

        // Session-Array leeren
        $_SESSION = [];

        // Session-Cookie im Browser löschen
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        // Session serverseitig endgültig zerstören
        session_destroy();

        // Zurück zur Login-Seite
        header('Location: index.php?seite=login');
        exit;
    }
}