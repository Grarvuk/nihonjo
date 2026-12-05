<?php
declare(strict_types=1);

// Restauration d'essai d'une sauvegarde automatique (BL-032), SUR UNE COPIE.
//
//   php outils/verifier_sauvegarde.php <sauvegarde.sqlite>
//
// Recopie la sauvegarde dans un fichier temporaire, l'ouvre comme le ferait
// le serveur (Base::ouvrir : clés étrangères, migrations jusqu'au schéma
// actuel), contrôle son intégrité et compte ce qu'elle contient. Le fichier
// donné n'est jamais modifié, data/ jamais touché (CLAUDE.md, règle 2).
// Code de retour 0 si la sauvegarde est saine, 1 sinon.
// Appelé par outils/sauvegarder_production.ps1 -Verifier (dans Docker,
// image php:8.3-cli : le poste n'a pas PHP).

require __DIR__ . '/../api/lib/Base.php';

$source = $argv[1] ?? '';
if ($source === '' || !is_file($source)) {
    fwrite(STDERR, "Usage : php outils/verifier_sauvegarde.php <sauvegarde.sqlite>\n");
    exit(1);
}

$copie = sys_get_temp_dir() . '/nihonjo_restauration_' . bin2hex(random_bytes(4)) . '.sqlite';
try {
    if (!copy($source, $copie)) {
        throw new RuntimeException("Copie impossible vers $copie");
    }
    $pdo = Base::ouvrir($copie);
    $integrite = $pdo->query('PRAGMA integrity_check')->fetchColumn();
    if ($integrite !== 'ok') {
        throw new RuntimeException("integrity_check : $integrite");
    }
    $orphelins = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
    if ($orphelins) {
        throw new RuntimeException(count($orphelins) . ' ligne(s) violent une clé étrangère.');
    }
    $tables = ['utilisateur', 'mot', 'chapitre', 'mot_chapitre', 'progression', 'kana_progression'];
    $comptes = [];
    foreach ($tables as $t) {
        $comptes[] = $t . ' ' . (int) $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM mot')->fetchColumn() === 0) {
        throw new RuntimeException('Aucun mot : ce n\'est pas une base en service.');
    }
    echo 'Restauration d\'essai réussie : ' . basename($source) . "\n";
    echo '  schéma v' . Base::versionSchema($pdo) . " (migrations jouées), intégrité ok, clés étrangères ok\n";
    echo '  ' . implode(', ', $comptes) . "\n";
    $pdo = null;
    $code = 0;
} catch (Throwable $e) {
    fwrite(STDERR, 'ÉCHEC de la restauration d\'essai (' . basename($source) . ') : ' . $e->getMessage() . "\n");
    $code = 1;
} finally {
    @unlink($copie);
    @unlink($copie . '-journal');
}
exit($code);
