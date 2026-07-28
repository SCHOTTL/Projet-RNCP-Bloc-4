<?php

/**
 * Vérifie que le coverage de la suite de tests dépasse un seuil minimal.
 * Usage : php bin/coverage-check.php <clover.xml> <seuil>
 * Exemple : php bin/coverage-check.php var/coverage.xml 80
 */

$cloverFile = $argv[1] ?? 'var/coverage.xml';
$threshold  = (int) ($argv[2] ?? 75);

if (!file_exists($cloverFile)) {
    echo "Fichier de coverage introuvable : $cloverFile\n";
    echo "Lancez d'abord les tests avec --coverage-clover.\n";
    exit(1);
}

$xml     = simplexml_load_file($cloverFile);
$metrics = $xml->project->metrics;

$covered = (int) $metrics['coveredstatements'];
$total   = (int) $metrics['statements'];

if ($total === 0) {
    echo "Aucun statement trouvé dans le rapport de coverage.\n";
    exit(1);
}

$percentage = round($covered / $total * 100, 2);

if ($percentage < $threshold) {
    echo sprintf(
        "[ÉCHEC] Coverage %.2f%% est en dessous du seuil requis de %d%%\n",
        $percentage,
        $threshold
    );
    exit(1);
}

echo sprintf(
    "[OK] Coverage %.2f%% (seuil : %d%%)\n",
    $percentage,
    $threshold
);
exit(0);
