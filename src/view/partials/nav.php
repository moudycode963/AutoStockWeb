<?php
$aktuelleSeite = $_GET['seite'] ?? 'fahrzeuge';
?>
<div class="topbar">
    <nav class="container">
        <ul>
            <li>
                <a href="index.php?seite=fahrzeuge" class="brand">AutoStockWeb</a>
            </li>
            <li>
                <a href="index.php?seite=fahrzeuge" class="nav-link <?= $aktuelleSeite === 'fahrzeuge' ? 'active' : '' ?>">Bestand</a>
            </li>
            <?php if (hatRolle(['gf'])): ?>
                <li>
                    <a href="index.php?seite=archiv" class="nav-link <?= $aktuelleSeite === 'archiv' ? 'active' : '' ?>">Archiv</a>
                </li>
                <li>
                    <a href="index.php?seite=benutzer" class="nav-link <?= $aktuelleSeite === 'benutzer' ? 'active' : '' ?>">Benutzer</a>
                </li>
            <?php endif; ?>
        </ul>

        <ul>
            <li>
                <small style="color: #64748b;">
                    <?= e($_SESSION['benutzername']) ?> (<?= e(strtoupper($_SESSION['rolle'])) ?>)
                </small>
            </li>
            <li>
                <form action="index.php?aktion=logout" method="POST" style="margin: 0;">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <button type="submit" class="secondary outline" style="margin: 0; padding: 0.35rem 0.85rem; font-size: 0.875rem;">
                        Abmelden
                    </button>
                </form>
            </li>
        </ul>
    </nav>
</div>