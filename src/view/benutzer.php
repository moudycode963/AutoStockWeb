<?php
/** @var array $benutzerListe */
/** @var string $csrfToken */
/** @var string $meldung */
/** @var string $fehler */
?>
<!DOCTYPE html>
<html lang="de" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benutzerverwaltung - AutoStockWeb</title>
    <link rel="stylesheet" href="css/pico.min.css">
    <link rel="stylesheet" href="css/custom.css">
</head>
<body>
<main class="container">
    <?php require __DIR__ . '/partials/nav.php'; ?>

    <header style="margin-top: 2rem; margin-bottom: 2rem;">
        <hgroup>
            <h2>Benutzerverwaltung</h2>
            <p>Mitarbeiterkonten anlegen, Rollen vergeben und Passwörter zurücksetzen</p>
        </hgroup>
    </header>

    <?php if (!empty($meldung)): ?>
        <article style="background-color: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7;">
            <?= e($meldung) ?>
        </article>
    <?php endif; ?>

    <?php if (!empty($fehler)): ?>
        <article style="background-color: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a;">
            <?= e($fehler) ?>
        </article>
    <?php endif; ?>

    <!-- Neues Benutzerkonto anlegen -->
    <article>
        <h3>Neues Benutzerkonto anlegen</h3>
        <form action="index.php?aktion=benutzerAnlegen" method="POST">
            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
            <div class="grid">
                <div>
                    <label for="benutzername">Benutzername *</label>
                    <input type="text" id="benutzername" name="benutzername" required placeholder="z.B. max.mustermann">
                </div>
                <div>
                    <label for="passwort">Startpasswort (min. 6 Zeichen) *</label>
                    <input type="password" id="passwort" name="passwort" required minlength="6">
                </div>
                <div>
                    <label for="rolle">Rolle *</label>
                    <select id="rolle" name="rolle" required>
                        <option value="verkaeufer">Verkäufer (Mitarbeiter)</option>
                        <option value="gf">Geschäftsführung (GF)</option>
                    </select>
                </div>
            </div>
            <button type="submit">Benutzer anlegen</button>
        </form>
    </article>

    <!-- Übersicht & Passwort zurücksetzen -->
    <figure>
        <table class="striped">
            <thead>
            <tr>
                <th>ID</th>
                <th>Benutzername</th>
                <th>Rolle</th>
                <th>Erstellt am</th>
                <th>Passwort zurücksetzen</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($benutzerListe as $user): ?>
                <tr>
                    <td><?= e($user['id']) ?></td>
                    <td><strong><?= e($user['benutzername']) ?></strong></td>
                    <td><kbd><?= e($user['rolle']) ?></kbd></td>
                    <td><?= date('d.m.Y', strtotime($user['erstellt_am'])) ?></td>
                    <td>
                        <form action="index.php?aktion=passwortZuruecksetzen" method="POST" style="display: flex; gap: 0.5rem; margin: 0;">
                            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                            <input type="password" name="neues_passwort" placeholder="Neues Passwort" required minlength="6" style="margin-bottom: 0; padding: 0.25rem 0.5rem; font-size: 0.875rem;">
                            <button type="submit" class="outline" style="margin-bottom: 0; padding: 0.25rem 0.75rem; font-size: 0.875rem; white-space: nowrap;">
                                Zurücksetzen
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </figure>
</main>
</body>
</html>