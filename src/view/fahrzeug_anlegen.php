<!DOCTYPE html>
<html lang="de" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fahrzeug anlegen - AutoStockWeb</title>
    <link rel="stylesheet" href="css/pico.min.css">
    <link rel="stylesheet" href="css/custom.css">
</head>
<body>
<?php require __DIR__ . '/partials/nav.php'; ?>

<main class="container">
    <a href="index.php?seite=fahrzeuge">&larr; Zurück zur Übersicht</a>

    <article style="margin-top: 1rem;">
        <header>
            <h2>Neues Fahrzeug anlegen</h2>
            <p>Fülle die Stammdaten aus. Der Status wird automatisch auf <strong>"Angekauft"</strong> gesetzt.</p>
        </header>

        <!-- Fehlermeldung aus dem Controller anzeigen (z.B. wenn Felder leer sind) -->
        <?php if (!empty($fehler)): ?>
            <div style="background-color: #ffcdd2; color: #b71c1c; padding: 1rem; margin-bottom: 1rem; border-radius: 4px;">
                <strong>Achtung:</strong> <?= e($fehler) ?>
            </div>
        <?php endif; ?>

        <!-- Das Formular schickt die Daten an unsere Aktion 'fahrzeugSpeichern' -->
        <form action="index.php?aktion=fahrzeugSpeichern" method="POST">
            <div>
                <label for="fin">FIN (Fahrgestellnummer, 17 Zeichen) *</label>
                <input type="text" id="fin" name="fin" required minlength="17" maxlength="17"
                       value="<?= e($eingaben['fin'] ?? '') ?>" placeholder="z.B. WVWZZZ1JZXW000001" style="text-transform: uppercase;">
            </div>
            <!-- Unser CSRF-Sicherheits-Token (Pflicht für die IHK!) -->
            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

            <!-- grid macht automatisch zwei Spalten nebeneinander in Pico CSS -->
            <div class="grid">
                <div>
                    <label for="marke">Marke *</label>
                    <input type="text" id="marke" name="marke" value="<?= e($eingaben['marke'] ?? '') ?>" placeholder="z.B. Volkswagen" required autofocus>
                </div>
                <div>
                    <label for="modell">Modell *</label>
                    <input type="text" id="modell" name="modell" value="<?= e($eingaben['modell'] ?? '') ?>" placeholder="z.B. Golf VIII" required>
                </div>
            </div>

            <div class="grid">
                <div>
                    <label for="erstzulassung">Erstzulassung *</label>
                    <input type="date" id="erstzulassung" name="erstzulassung" value="<?= e($eingaben['erstzulassung'] ?? '') ?>" required>
                </div>
                <div>
                    <label for="kilometerstand">Kilometerstand</label>
                    <!-- type="number" verhindert die Eingabe von Buchstaben -->
                    <input type="number" id="kilometerstand" name="kilometerstand" min="0" value="<?= e($eingaben['kilometerstand'] ?? '0') ?>">
                </div>
            </div>

            <div class="grid">
                <div>
                    <label for="kraftstoff">Kraftstoff *</label>
                    <select id="kraftstoff" name="kraftstoff" required>
                        <option value="" <?= empty($eingaben['kraftstoff']) ? 'selected' : '' ?> disabled>Bitte wählen...</option>
                        <?php foreach (FahrzeugRegeln::KRAFTSTOFFE as $art): ?>
                            <option value="<?= e($art) ?>" <?= ($eingaben['kraftstoff'] ?? '') === $art ? 'selected' : '' ?>><?= e($art) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="ankaufspreis">Ankaufspreis (€)</label>
                    <!-- step="0.01" erlaubt Cent-Beträge -->
                    <input type="number" id="ankaufspreis" name="ankaufspreis" step="0.01" min="0" value="<?= e($eingaben['ankaufspreis'] ?? '0.00') ?>">
                </div>
            </div>

            <button type="submit" style="margin-top: 1rem;">Fahrzeug speichern</button>
        </form>
    </article>
</main>
</body>
</html>