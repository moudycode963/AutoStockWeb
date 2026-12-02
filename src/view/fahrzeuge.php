<?php
/** @var array $fahrzeuge */
/** @var array $filter */
/** @var string $csrfToken */
?>
<!DOCTYPE html>
<html lang="de" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fahrzeugbestand - AutoStock</title>
    <!-- Pico CSS laden -->
    <link rel="stylesheet" href="css/pico.min.css">
</head>
<body>
<main class="container">
    <!-- Kopfbereich mit Navigation -->
    <nav>
        <ul>
            <li><a href="index.php?seite=fahrzeuge" class="contrast" style="text-decoration: none;"><strong>AutoStock</strong></a></li>
        </ul>
        <ul>
            <li>Hallo, <?= e($_SESSION['benutzername']) ?> (<?= e($_SESSION['rolle']) ?>)</li>
            <li><a href="index.php?aktion=logout" role="button" class="secondary outline">Abmelden</a></li>
        </ul>
    </nav>

    <header style="margin-top: 2rem; margin-bottom: 2rem;">
        <hgroup>
            <h2>Aktueller Fahrzeugbestand</h2>
            <p>Übersicht aller aktiven Fahrzeuge</p>
        </hgroup>

        <div style="display: flex; gap: 0.75rem;">
            <a href="index.php?seite=fahrzeug_anlegen" role="button">Fahrzeug anlegen</a>
            <?php if (hatRolle(['gf', 'admin'])): ?>
                <a href="index.php?seite=archiv" role="button" class="secondary outline">Archiv</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Such- und Filterleiste (/LA30/) -->
    <form action="index.php" method="GET" style="margin-bottom: 2rem; padding: 1rem; background-color: var(--pico-card-background-color); border-radius: var(--pico-border-radius); box-shadow: var(--pico-box-shadow);">
        <input type="hidden" name="seite" value="fahrzeuge">

        <div class="grid">
            <div>
                <label for="marke">Marke</label>
                <input type="text" id="marke" name="marke" placeholder="z.B. Volkswagen" value="<?= e($filter['marke'] ?? '') ?>">
            </div>

            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Alle anzeigen</option>
                    <option value="Angekauft" <?= ($filter['status'] ?? '') === 'Angekauft' ? 'selected' : '' ?>>Angekauft</option>
                    <option value="In Aufbereitung" <?= ($filter['status'] ?? '') === 'In Aufbereitung' ? 'selected' : '' ?>>In Aufbereitung</option>
                    <option value="Verfügbar" <?= ($filter['status'] ?? '') === 'Verfügbar' ? 'selected' : '' ?>>Verfügbar</option>
                    <option value="Reserviert" <?= ($filter['status'] ?? '') === 'Reserviert' ? 'selected' : '' ?>>Reserviert</option>
                    <option value="Verkauft" <?= ($filter['status'] ?? '') === 'Verkauft' ? 'selected' : '' ?>>Verkauft</option>
                </select>
            </div>

            <div>
                <label for="max_preis">Max. Preis (€)</label>
                <input type="number" id="max_preis" name="max_preis" placeholder="Beliebig" step="500" min="0" value="<?= e($filter['max_preis'] ?? '') ?>">
            </div>

            <div style="display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit" style="margin-bottom: 0;">Filtern</button>
                <a href="index.php?seite=fahrzeuge" role="button" class="secondary outline" style="margin-bottom: 0;">Reset</a>
            </div>
        </div>
    </form>

    <!-- Die Tabelle für die Fahrzeuge -->
    <figure>
        <table class="striped">
            <thead>
            <tr>
                <th>Marke & Modell</th>
                <th>EZ</th>
                <th>Kilometer</th>
                <th>Kraftstoff</th>
                <th>Status</th>
                <th>Ankaufspreis</th>
                <th>Verkaufspreis</th>
                <th>Aktionen</th>
            </tr>
            </thead>
            <tbody>
            <!-- Wir durchlaufen das Array $fahrzeuge, das vom Controller kommt -->
            <?php foreach ($fahrzeuge as $auto): ?>
                <tr>
                    <!-- e() schützt uns vor XSS (Cross-Site-Scripting) -->
                    <td><strong><?= e($auto['marke']) ?> <?= e($auto['modell']) ?></strong></td>

                    <!-- Datum ins deutsche Format umwandeln (Tag.Monat.Jahr) -->
                    <td><?= date('d.m.Y', strtotime($auto['erstzulassung'])) ?></td>

                    <!-- Zahlen formatieren: Tausendertrennzeichen Punkt -->
                    <td><?= number_format($auto['kilometerstand'], 0, ',', '.') ?> km</td>

                    <td><?= e($auto['kraftstoff']) ?></td>

                    <td>
                        <!-- Kleines visuelles Highlight für den Status -->
                        <kbd><?= e($auto['status']) ?></kbd>
                    </td>

                    <!-- Anforderung /LN16/: Deutsches Währungsformat (12.500,00) -->
                    <td><?= number_format($auto['ankaufspreis'], 2, ',', '.') ?> €</td>

                    <td>
                        <?php if ($auto['verkaufspreis']): ?>
                            <?= number_format($auto['verkaufspreis'], 2, ',', '.') ?> €
                        <?php else: ?>
                            <em style="color: grey;">Noch offen</em>
                        <?php endif; ?>
                    </td>

                    <td style="display: flex; gap: 0.5rem; align-items: center;">
                        <a href="index.php?seite=fahrzeug_bearbeiten&id=<?= e($auto['id']) ?>" role="button" class="outline" style="padding: 0.25rem 0.75rem; font-size: 0.875rem; margin-bottom: 0;">
                            Bearbeiten
                        </a>

                        <?php if (hatRolle(['gf', 'admin'])): ?>
                            <form action="index.php?aktion=fahrzeugLoeschen" method="POST" style="margin: 0;" onsubmit="return confirm('Soll dieses Fahrzeug wirklich archiviert werden?');">
                                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= e($auto['id']) ?>">
                                <button type="submit" class="secondary outline" style="padding: 0.25rem 0.75rem; font-size: 0.875rem; margin-bottom: 0; color: #b71c1c; border-color: #b71c1c;">
                                    Archivieren
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($fahrzeuge)): ?>
                <tr>
                    <td colspan="8" style="text-align: center;">Keine Fahrzeuge im Bestand gefunden.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </figure>
</main>
</body>
</html>