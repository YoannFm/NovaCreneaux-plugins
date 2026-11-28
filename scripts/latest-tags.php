<?php
/**
 * Lit des etiquettes de release (une par ligne, sur l'entree standard) et ecrit la plus recente de chaque extension.
 * Etiquette attendue : <id>-X.Y.Z ; les autres sont ignorees.
 */
$latest = [];
while (($line = fgets(STDIN)) !== false) {
    if (! preg_match('/^([a-z][a-z0-9-]{1,38}[a-z0-9])-(\d+\.\d+\.\d+)$/', trim($line), $match)) {
        continue;
    }
    [, $id, $version] = $match;
    if (! isset($latest[$id]) || version_compare($version, $latest[$id], '>')) {
        $latest[$id] = $version;
    }
}
ksort($latest);
foreach ($latest as $id => $version) {
    echo "{$id}-{$version}\n";
}
