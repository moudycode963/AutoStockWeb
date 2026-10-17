<!DOCTYPE html>
<html lang="de" data-theme='light'>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-width=1.0">
    <title>Login - Fahrzeugbestand</title>
    <!-- Pico CSS wird aus dem public-Ordner geladen -->
    <link rel="stylesheet" href="css/pico.min.css">
    <style>
        /* Ein winziges bisschen eigenes CSS, damit das Login-Feld schön in der Mitte der Seite zentriert ist */
        .login-bereich {
            max-width: 500px;
            margin-top: 10vh;
        }
    </style>
</head>
<body>
<main class="container login-bereich">
    <!-- article ist in Pico CSS automatisch eine hübsche weiße Box mit Schatten -->
    <article>
        <header style="text-align: center;">
            <!-- Das Logo (wird später in der Navigation als Home-Link wiederverwendet) -->
            <img src="/public/img/logo.jpg" alt="AutoStock Logo" style="max-height: 80px; margin-bottom: 1rem;">

            <h2>Anmeldung</h2>
            <p>Bitte logge dich ein, um den Fahrzeugbestand zu verwalten.</p>
        </header>

        <!-- Fehlermeldungen (z.B. "Passwort falsch") anzeigen, falls der Controller eine schickt -->
        <?php if (!empty($fehler)): ?>
            <div style="background-color: #ffcdd2; color: #b71c1c; padding: 1rem; margin-bottom: 1rem; border-radius: 4px;">
                <!-- Wir nutzen deine Hilfsfunktion e() gegen XSS-Angriffe -->
                <strong>Achtung:</strong> <?= e($fehler) ?>
            </div>
        <?php endif; ?>

        <!-- Das Formular schickt die Daten per POST an unseren (noch zu bauenden) Router in der index.php -->
        <form action="index.php?aktion=loginPruefen" method="POST">

            <!-- Der unsichtbare CSRF-Token aus deiner helpers.php für die Sicherheit -->
            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

            <label for="benutzername">Benutzername</label>
            <input type="text" id="benutzername" name="benutzername" placeholder="z.B. gf_meier" required autofocus>

            <label for="passwort">Passwort</label>
            <input type="password" id="passwort" name="passwort" placeholder="Dein Passwort" required>

            <button type="submit">Einloggen</button>
        </form>
    </article>
</main>
</body>
</html>