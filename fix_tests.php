<?php
$dir = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('tests/'));
foreach ($dir as $file) {
    if ($file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        $newContent = str_replace('createShipment($payload, $status->id, $admin->id)', 'createShipment($payload, $admin->id)', $content);
        if ($content !== $newContent) {
            file_put_contents($file->getPathname(), $newContent);
            echo 'Fixed: ' . $file->getPathname() . PHP_EOL;
        }
    }
}
