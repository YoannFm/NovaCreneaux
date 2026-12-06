<?php
/** php scripts/release/installer.php [--output=dist] : installateur en un fichier, joint a chaque release. */
require __DIR__ . '/lib.php';

$options = getopt('', ['output::']);
echo 'Installateur : ' . release_build_installer(realpath(__DIR__ . '/../..'), $options['output'] ?? 'dist') . "\n";
