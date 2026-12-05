<?php
declare(strict_types=1);

// Sauvegarde automatique (BL-032) : rend une copie du fichier SQLite de la
// base à qui présente la clé de sauvegarde. Un fichier à part
// d'api/index.php : la réponse est un fichier binaire, pas du JSON.
//
//   GET api/sauvegarde_auto.php
//   en-tête  X-Nihonjo-Cle-Sauvegarde: <clé de api/config.local.php>
//   réponse  200, le fichier .sqlite ; en-tête X-Nihonjo-Sha256 (son empreinte)
//            404 si la sauvegarde automatique n'est pas réglée,
//            403 si la clé est fausse.
//
// L'appelant : outils/sauvegarder_production.ps1. Le détail et la
// restauration : doc_pour_agents/sauvegarde.md.

require __DIR__ . '/lib/Base.php';
require __DIR__ . '/lib/SauvegardeAuto.php';

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function nihonjo_refus(int $statut, string $message): void
{
    http_response_code($statut);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message . "\n";
}

$config = require __DIR__ . '/config.php';
if (SauvegardeAuto::cleDuServeur($config) === null) {
    nihonjo_refus(404, 'Introuvable.');
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    nihonjo_refus(405, 'GET seulement.');
    exit;
}
if (!SauvegardeAuto::cleValide($config, (string) ($_SERVER['HTTP_X_NIHONJO_CLE_SAUVEGARDE'] ?? ''))) {
    // Une seconde de plus à chaque essai raté : deviner une clé de 64
    // caractères est déjà sans espoir, inutile de le rendre rapide.
    sleep(1);
    error_log('[nihonjo] sauvegarde_auto.php : clé refusée (' . ($_SERVER['REMOTE_ADDR'] ?? '?') . ')');
    nihonjo_refus(403, 'Clé refusée.');
    exit;
}

$copie = null;
try {
    $chemin = $config['chemin_base'];
    // Base::ouvrir, jamais un PDO à la main (CLAUDE.md, règle 3) ; il crée
    // aussi la base si elle n'existe pas encore, ce qui ne gêne pas ici.
    $copie = SauvegardeAuto::instantane(Base::ouvrir($chemin), $chemin);
    // ⚠️ Un client qui coupe pendant l'envoi ARRÊTE le script : le « finally »
    // ne s'exécute pas, la copie (toute la base) resterait dans data/. Une
    // fonction d'arrêt, elle, s'exécute toujours (vu à l'essai, 30/11).
    $aEffacer = $copie;
    register_shutdown_function(function () use ($aEffacer) { @unlink($aEffacer); });
    header('Content-Type: application/vnd.sqlite3');
    header('Content-Disposition: attachment; filename="nihonjo_' . gmdate('Y-m-d_Hi') . '.sqlite"');
    header('Content-Length: ' . filesize($copie));
    header('X-Nihonjo-Sha256: ' . hash_file('sha256', $copie));
    readfile($copie);
} catch (Throwable $e) {
    error_log('[nihonjo] sauvegarde_auto.php : ' . $e);
    if (!headers_sent()) {
        nihonjo_refus(500, 'La copie de la base a échoué (journal du serveur).');
    }
} finally {
    if ($copie !== null) {
        @unlink($copie);
    }
}
