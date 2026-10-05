<?php

//session_start();

require __DIR__ . '/../src/db.php';
 //require __DIR__ . '/../src/helpers.php';

// Routing zu den Controllern

echo "Hello World!";
$tabellen = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

echo '<h1>Verbindung erfolgreich</h1>';
echo '<p>PHP-Version: ' . phpversion() . '</p>';
echo '<ul>';
foreach ($tabellen as $t) {
    echo '<li>' . htmlspecialchars($t) . '</li>';
}
echo '</ul>';