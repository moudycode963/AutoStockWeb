<?php
/** @var array $fahrzeuge */
/** @var array $filter */
/** @var string $csrfToken */

function statusBadgeKlasse(string $status): string {
    return match ($status) {
        'Angekauft'       => 'badge-angekauft',
        'In Aufbereitung' => 'badge-aufbereitung',
        'Verfügbar'       => 'badge-verfuegbar',
        'Reserviert'      => 'badge-reserviert',
        'Verkauft'        => 'badge-verkauft',
        default           => 'badge-angekauft',
    };
}
?>
<!DOCTYPE html>
<html lang="de" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fahrzeugbestand - AutoStockWeb</title>
    <link rel="stylesheet" href="css/pico.min.css">
    <link rel="stylesheet" href="css/custom.css">
</head>
<body>

<?php require __DIR__ . '/partials/nav.php'; ?>

<main class="container">
    <div class="page-header">
        <h1>Fahrzeugbestand</h1>
        <a href="index.php?seite=fahrzeug_anlegen" role="button">+ Fahrzeug anlegen</a>
    </div>

    <div class="content-card">
        <!-- Such- und Filterleiste (/LA30/) -->
        <form action="index.php" method="GET" class="filter-bar">
            <input type="hidden" name="seite" value="fahrzeuge">

            <input type="text" name="marke" placeholder="Marke (z.B. Volkswagen)" aria-label="Marke"
                   value="<?= e($filter['marke'] ?? '') ?>">

            <select name="status" aria-label="Status">
                <option value="">Alle Status</option>
                <option value="Angekauft" <?= ($filter['status'] ?? '') === 'Angekauft' ? 'selected' : '' ?>>Angekauft</option>
                <option value="In Aufbereitung" <?= ($filter['status'] ?? '') === 'In Aufbereitung' ? 'selected' : '' ?>>In Aufbereitung</option>
                <option value="Verfügbar" <?= ($filter['status'] ?? '') === 'Verfügbar' ? 'selected' : '' ?>>Verfügbar</option>
                <option value="Reserviert" <?= ($filter['status'] ?? '') === 'Reserviert' ? 'selected' : '' ?>>Reserviert</option>
                <option value="Verkauft" <?= ($filter['status'] ?? '') === 'Verkauft' ? 'selected' : '' ?>>Verkauft</option>
            </select>

            <input type="number" name="max_preis" placeholder="Max. Preis (€)" aria-label="Maximalpreis"
                   step="500" min="0" value="<?= e($filter['max_preis'] ?? '') ?>">

            <button type="submit">Filtern</button>
            <a href="index.php?seite=fahrzeuge" role="button" class="secondary outline">Reset</a>
        </form>

        <!-- Fahrzeugtabelle -->
        <figure style="margin-bottom: 0;">
            <table class="striped data-table">
                <thead>
                <tr>
                    <th>Marke & Modell</th>
                    <th>EZ</th>
                    <th class="num">Kilometer</th>
                    <th>Kraftstoff</th>
                    <th>Status</th>
                    <th class="num">Ankaufspreis</th>
                    <th class="num">Verkaufspreis</th>
                    <th>Aktionen</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($fahrzeuge as $auto): ?>
                    <tr>
                        <td><strong><?= e($auto['marke']) ?> <?= e($auto['modell']) ?></strong></td>
                        <td><?= date('d.m.Y', strtotime($auto['erstzulassung'])) ?></td>
                        <td class="num"><?= number_format($auto['kilometerstand'], 0, ',', '.') ?> km</td>
                        <td><?= e($auto['kraftstoff']) ?></td>
                        <td>
                            <span class="badge <?= statusBadgeKlasse($auto['status']) ?>">
                                <?= e($auto['status']) ?>
                            </span>
                        </td>
                        <td class="num"><?= number_format($auto['ankaufspreis'], 2, ',', '.') ?> €</td>
                        <td class="num">
                            <?php if ($auto['verkaufspreis']): ?>
                                <?= number_format($auto['verkaufspreis'], 2, ',', '.') ?> €
                            <?php else: ?>
                                <em style="color: #94a3b8;">Noch offen</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-links">
                                <a href="index.php?seite=fahrzeug_bearbeiten&id=<?= e($auto['id']) ?>" class="action-link">
                                    Bearbeiten
                                </a>

                                <?php if (hatRolle(['gf'])): ?>
                                    <form action="index.php?aktion=fahrzeugLoeschen" method="POST" style="margin: 0;"
                                          onsubmit="return confirm('Soll dieses Fahrzeug wirklich archiviert werden?');">
                                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= e($auto['id']) ?>">
                                        <button type="submit" class="action-link danger">Archivieren</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($fahrzeuge)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #64748b;">Keine Fahrzeuge im Bestand gefunden.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </figure>
    </div>
</main>
</body>
</html>