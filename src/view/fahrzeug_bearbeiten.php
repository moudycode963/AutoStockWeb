<?php
/** @var array $fahrzeug */
/** @var array $erlaubteStatus */
/** @var string $csrfToken */
/** @var string $fehler */
?>
<!DOCTYPE html>
<html lang="de" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fahrzeug bearbeiten - AutoStockWeb</title>
    <link rel="stylesheet" href="css/pico.min.css">
</head>
<body>
<main class="container">
    <nav>
        <ul>
            <li><a href="index.php?seite=fahrzeuge" class="contrast"><strong>AutoStock</strong></a></li>
        </ul>
        <ul>
            <li><a href="index.php?seite=fahrzeuge" role="button" class="secondary outline">Zurück zur Übersicht</a></li>
        </ul>
    </nav>

    <article style="margin-top: 2rem;">
        <header>
            <h2>Fahrzeug bearbeiten: <?= e($fahrzeug['marke'] . ' ' . $fahrzeug['modell']) ?></h2>
            <p>Aktueller Status: <strong><?= e($fahrzeug['status']) ?></strong></p>
        </header>

        <?php if (!empty($fehler)): ?>
            <div style="background-color: #ffcdd2; color: #b71c1c; padding: 1rem; margin-bottom: 1rem; border-radius: 4px;">
                <strong>Achtung:</strong> <?= e($fehler) ?>
            </div>
        <?php endif; ?>

        <form action="index.php?aktion=fahrzeugAktualisieren" method="POST">
            <!-- Sicherheit & Zuordnung -->
            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= e($fahrzeug['id']) ?>">

            <div class="grid">
                <div>
                    <label for="marke">Marke *</label>
                    <input type="text" id="marke" name="marke" value="<?= e($fahrzeug['marke']) ?>" required>
                </div>
                <div>
                    <label for="modell">Modell *</label>
                    <input type="text" id="modell" name="modell" value="<?= e($fahrzeug['modell']) ?>" required>
                </div>
            </div>

            <div class="grid">
                <div>
                    <label for="erstzulassung">Erstzulassung *</label>
                    <input type="date" id="erstzulassung" name="erstzulassung" value="<?= e($fahrzeug['erstzulassung']) ?>" required>
                </div>
                <div>
                    <label for="kilometerstand">Kilometerstand</label>
                    <input type="number" id="kilometerstand" name="kilometerstand" min="0" value="<?= e($fahrzeug['kilometerstand']) ?>">
                </div>
            </div>

            <div class="grid">
                <div>
                    <label for="kraftstoff">Kraftstoff *</label>
                    <select id="kraftstoff" name="kraftstoff" required>
                        <?php foreach (['Benzin', 'Diesel', 'Elektro', 'Hybrid'] as $art): ?>
                            <option value="<?= e($art) ?>" <?= $fahrzeug['kraftstoff'] === $art ? 'selected' : '' ?>>
                                <?= e($art) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="status">Status (Workflow) *</label>
                    <select id="status" name="status" required>
                        <?php foreach ($erlaubteStatus as $statusOption): ?>
                            <option value="<?= e($statusOption) ?>" <?= $fahrzeug['status'] === $statusOption ? 'selected' : '' ?>>
                                <?= e($statusOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid">
                <div>
                    <label for="ankaufspreis">Ankaufspreis (€)</label>
                    <input type="number" id="ankaufspreis" name="ankaufspreis" step="0.01" min="0" value="<?= e($fahrzeug['ankaufspreis']) ?>">
                </div>
                <div>
                    <label for="verkaufspreis">Verkaufspreis (€)</label>
                    <input type="number" id="verkaufspreis" name="verkaufspreis" step="0.01" min="0" placeholder="Noch nicht festgelegt" value="<?= e($fahrzeug['verkaufspreis'] ?? '') ?>">
                </div>
            </div>

            <button type="submit" style="margin-top: 1rem;">Änderungen speichern</button>
        </form>
        <section style="margin-top: 3rem;">
            <h3>Status-Historie</h3>
            <figure>
                <table class="striped">
                    <thead>
                    <tr>
                        <th>Zeitpunkt</th>
                        <th>Von Status</th>
                        <th>Nach Status</th>
                        <th>Geändert von</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($historie as $eintrag): ?>
                        <tr>
                            <td><?= date('d.m.Y H:i', strtotime($eintrag['zeitpunkt'])) ?> Uhr</td>
                            <td><kbd><?= e($eintrag['von_status'] ?? 'Neuanlage') ?></kbd></td>
                            <td><kbd><?= e($eintrag['nach_status']) ?></kbd></td>
                            <td><?= e($eintrag['benutzername']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($historie)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">Bisher wurden keine Statuswechsel protokolliert.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </figure>
        </section>
    </article>
</main>
</body>
</html>