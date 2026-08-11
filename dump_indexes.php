<?php
$pdo = new PDO('sqlite:database/database.sqlite');
$stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='index'");
foreach ($stmt as $row) {
    echo $row['name'] . "\n";
}
