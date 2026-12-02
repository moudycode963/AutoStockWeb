<?php
/** @var array $fahrzeuge */
/** @var string $csrfToken */
?>
<!DOCTYPE html>
<html lang="de" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fahrzeugarchiv - AutoStock</title>
    <link rel="stylesheet" href="css/pico.min.css">
</head>
<body>
<main class="container">
    <nav>
        <ul>
            <li><a href="index.php?seite=fahrzeuge" class="contrast"><strong>AutoStock</strong></a></li>
        </ul>
        <ul>
            <li><a href="index.php?seite=fahrzeuge" role="button" class="secondary outline">Zurück zum Bestand</a></li>
        </ul>
    </nav>

    <header style="margin-top: 2rem; margin-bottom: 2rem;">
        <hgroup>
            <h2>Fahrzeugarchiv</h2>
            <p>Archivierte Fahrzeuge können hier jederzeit wiederhergestellt werden</p>
        </hgroup>
    </header>

    <figure>
        <table class="striped">
            <thead>
            <tr>
                <th>Marke & Modell</th>
                <th>EZ</th>
                <th>Status</th>
                <th>Archiviert am</th>
                <th>Aktion</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($fahrzeuge as $auto): ?>
                <tr>
                    <td><strong><?= e($auto['marke']) ?> <?= e($auto['modell']) ?></strong></td>
                    <td><?= date('d.m.Y', strtotime($auto['erstzulassung'])) ?></td>
                    <td><kbd><?= e($auto['status']) ?></kbd></td>
                    <td><?= date('d.m.Y H:i', strtotime($auto['geloescht_am'])) ?> Uhr</td>
                    <td>
                        <form action="index.php?aktion=fahrzeugWiederherstellen" method="POST" style="margin: 0;">
                            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($auto['id']) ?>">
                            <button type="submit" class="outline" style="padding: 0.25rem 0.75rem; font-size: 0.875rem; margin-bottom: 0;">
                                Wiederherstellen
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($fahrzeuge)): ?>
                <tr>
                    <td colspan="5" style="text-align: center;">Das Archiv ist aktuell leer.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </figure>
</main>
</body>
</html>