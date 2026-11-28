<?php
/**
 * php scripts/verify-signature.php chemin/du/site fichier
 * Verifie {fichier}.sig avec la cle publique des extensions du site (config/nova.php, « public_key » de « plugins ») :
 * empeche de publier une archive ou un catalogue signes avec une cle que les sites refuseraient.
 */
$site = $argv[1] ?? '';
$file = $argv[2] ?? '';
require $site . '/scripts/release/lib.php';

if (! is_file($file) || ! release_verify($file, release_config_string($site, 'public_key'))) {
    fwrite(STDERR, basename($file) . " : signature invalide, la cle secrete ne correspond pas a la cle publique des extensions du site.\n");
    exit(1);
}
echo basename($file) . " : signature valide.\n";
