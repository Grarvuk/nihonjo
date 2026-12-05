<?php
declare(strict_types=1);

// « Défi du jour » Discord (BL-050) : envoie cinq mots du cours à traduire
// aux webhooks de api/config.local.php ('defi_discord' => ['webhooks' => …]).
// En LIGNE DE COMMANDE seulement : la tâche planifiée d'OVH (Hébergement →
// Tâches planifiées - Cron, langage PHP, chaque jour) l'appelle ; par le web,
// 404 (et api/.htaccess le refuse déjà).
//
//   php api/defi_discord.php            envoie le défi du jour
//   php api/defi_discord.php --essai    l'affiche sans rien envoyer
//   php api/defi_discord.php --jour=2026-12-24 --essai
//
// Code de sortie : 0 tout envoyé (ou --essai), 1 au moins un échec, 2 rien à
// faire (aucun webhook, aucun mot). Le détail : doc_pour_agents/defi_discord.md.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Introuvable.\n";
    exit;
}

require __DIR__ . '/lib/Base.php';
require __DIR__ . '/lib/Depot.php';
require __DIR__ . '/lib/DefiDiscord.php';

$options = getopt('', ['essai', 'jour:']);
$essai = isset($options['essai']);
$jour = isset($options['jour']) ? (string) $options['jour'] : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $jour)) {
    fwrite(STDERR, "--jour attend une date AAAA-MM-JJ.\n");
    exit(2);
}

$config = require __DIR__ . '/config.php';
$reglages = DefiDiscord::reglages($config);
if (!$reglages['webhooks'] && !$essai) {
    fwrite(STDERR, "Aucun webhook réglé (defi_discord.webhooks dans api/config.local.php) : rien n'est envoyé.\n");
    exit(2);
}

// Base::ouvrir, jamais un PDO à la main (CLAUDE.md, règle 3).
$defi = DefiDiscord::preparer(Base::ouvrir($config['chemin_base']), $reglages, $jour);
if (!$defi['mots']) {
    fwrite(STDERR, "Aucun mot du cours dans la base : rien n'est envoyé.\n");
    exit(2);
}
if ($essai) {
    echo $defi['message']['content'], "\n\n(essai : rien n'est envoyé ; ", count($reglages['webhooks']), " webhook(s) réglé(s))\n";
    exit(0);
}

$echecs = 0;
foreach ($reglages['webhooks'] as $n => $url) {
    [$code, $reponse] = DefiDiscord::envoyer($url, $defi['message']);
    // Discord répond 204 (sans corps) ou 200 ; l'adresse n'est jamais écrite (secret).
    if ($code >= 200 && $code < 300) {
        echo "webhook n° $n : envoyé ($code)\n";
    } else {
        $echecs++;
        $ligne = "webhook n° $n : échec ($code) $reponse";
        fwrite(STDERR, $ligne . "\n");
        error_log('[nihonjo] defi_discord.php : ' . $ligne);
    }
}
exit($echecs ? 1 : 0);
