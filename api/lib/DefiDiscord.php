<?php
declare(strict_types=1);

/**
 * Le « défi du jour » Discord (BL-050, doc_pour_agents/defi_discord.md) :
 * chaque jour, cinq mots du cours à traduire, envoyés par WEBHOOK dans les
 * serveurs Discord qui l'ont installé, avec un lien vers Nihonjo.
 *
 * Un webhook est entrant seulement : un POST HTTPS par serveur et par jour,
 * lancé par la tâche planifiée d'OVH (api/defi_discord.php, ligne de
 * commande). Aucun processus permanent, aucun bot.
 *
 * ⚠️ L'adresse d'un webhook est un SECRET (qui la connaît écrit dans le
 * salon) : dans api/config.local.php du serveur seulement
 * ('defi_discord' => ['webhooks' => ['https://discord.com/api/webhooks/…']]),
 * jamais dans git ni dans le navigateur. Sans webhook, rien ne part.
 *
 * Les mots : Depot::motsPourDefi (cours commun seulement, jamais un mot de
 * compte). Le tirage dépend de la date seule : relancé le même jour, il
 * retombe sur les mêmes mots.
 */
final class DefiDiscord
{
    /** Les adresses acceptées : un webhook Discord, rien d'autre (pas d'envoi ailleurs par erreur de config). */
    const MOTIF_WEBHOOK = '#^https://(?:(?:ptb|canary)\.)?discord(?:app)?\.com/api/(?:v\d+/)?webhooks/\d+/[A-Za-z0-9_-]+$#';

    /** Réglages par défaut, surchargés par $config['defi_discord']. */
    const PAR_DEFAUT = [
        'webhooks' => [],
        'lien'     => 'https://nihonjo.odyvresse.com/',
        'nombre'   => 5,
        'chapitre' => 'JLPT_N5',
    ];

    /** Les réglages du défi, complétés par défaut et bornés. */
    public static function reglages(array $config): array
    {
        $r = (isset($config['defi_discord']) && is_array($config['defi_discord']) ? $config['defi_discord'] : []) + self::PAR_DEFAUT;
        $r['nombre'] = max(1, min(10, (int) $r['nombre']));
        $r['lien'] = trim((string) $r['lien']);
        $r['chapitre'] = trim((string) $r['chapitre']);
        $r['webhooks'] = self::webhooks($r['webhooks']);
        return $r;
    }

    /**
     * Les adresses de webhook valides (une chaîne seule est acceptée comme
     * une liste d'un élément) ; une adresse invalide est écartée, avec une
     * ligne au journal sans l'adresse (c'est un secret).
     *
     * @param mixed $brut
     * @return string[]
     */
    public static function webhooks($brut): array
    {
        $valides = [];
        foreach (is_array($brut) ? $brut : [$brut] as $i => $url) {
            $url = trim((string) $url);
            if ($url === '') {
                continue;
            }
            if (preg_match(self::MOTIF_WEBHOOK, $url)) {
                $valides[] = $url;
            } else {
                error_log("[nihonjo] défi Discord : le webhook n° $i n'est pas une adresse https://discord.com/api/webhooks/…, écarté");
            }
        }
        return array_values(array_unique($valides));
    }

    /**
     * Les mots du jour : un tirage sans remise parmi les candidats, réglé par
     * la date (AAAA-MM-JJ). Ne touche pas au générateur aléatoire de PHP.
     *
     * @param array<int, array> $candidats
     * @return array<int, array>
     */
    public static function tirer(array $candidats, string $jour, int $nombre): array
    {
        $cles = [];
        foreach ($candidats as $i => $mot) {
            $cles[$i] = hash('sha256', $jour . '|' . ($mot['id'] ?? $i));
        }
        asort($cles, SORT_STRING);
        $choisis = [];
        foreach (array_slice(array_keys($cles), 0, max(0, $nombre)) as $i) {
            $choisis[] = $candidats[$i];
        }
        return $choisis;
    }

    /**
     * Le message Discord (corps JSON du webhook). Les réponses sont sous
     * spoiler (||…||) : on lit le mot, on cherche, puis on dévoile.
     * `allowed_mentions` vide : un texte de la base ne peut mentionner
     * personne (@everyone).
     */
    public static function message(array $mots, string $jour, string $lien): array
    {
        $date = DateTime::createFromFormat('!Y-m-d', $jour);
        $lignes = ['**Défi Nihonjo du ' . ($date ? $date->format('d/m/Y') : $jour) . '** : traduisez ces ' . count($mots) . ' mots en français.', ''];
        foreach ($mots as $n => $mot) {
            $kana = implode(' / ', $mot['jp_kana']);
            $kanji = $mot['jp_kanji'] ? implode(' / ', $mot['jp_kanji']) : '';
            $japonais = $kanji !== '' && $kanji !== $kana ? "$kanji ($kana)" : $kana;
            $lignes[] = ($n + 1) . '. ' . self::sansMarkdown($japonais) . ' → ||' . self::sansMarkdown(implode(', ', $mot['fr'])) . '||';
        }
        if ($lien !== '') {
            $lignes[] = '';
            $lignes[] = "Révisez-les sur Nihonjo, sans compte pour essayer : <$lien>";
        }
        return [
            'username'         => 'Nihonjo',
            'content'          => mb_substr(implode("\n", $lignes), 0, 2000),
            'allowed_mentions' => ['parse' => []],
        ];
    }

    /** Neutralise ce que Discord lirait comme mise en forme (spoiler, gras…). */
    private static function sansMarkdown(string $texte): string
    {
        return preg_replace('/([\\\\*_~`|>])/u', '\\\\$1', $texte);
    }

    /**
     * Envoie le message à un webhook. Rend le code HTTP (0 : pas de réponse)
     * et le début du corps de réponse, pour le journal.
     *
     * @return array{0: int, 1: string}
     */
    public static function envoyer(string $url, array $message): array
    {
        $json = json_encode($message, JSON_UNESCAPED_UNICODE);
        if (function_exists('curl_init')) {
            $c = curl_init($url);
            curl_setopt_array($c, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $json,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
            ]);
            $corps = curl_exec($c);
            $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
            curl_close($c);
        } else {
            $contexte = stream_context_create(['http' => [
                'method' => 'POST', 'header' => "Content-Type: application/json\r\n",
                'content' => $json, 'timeout' => 10, 'ignore_errors' => true,
            ]]);
            $corps = @file_get_contents($url, false, $contexte);
            $code = 0;
            foreach (isset($http_response_header) ? $http_response_header : [] as $ligne) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $ligne, $m)) {
                    $code = (int) $m[1];
                }
            }
        }
        return [$code, mb_substr((string) $corps, 0, 300)];
    }

    /**
     * Le défi du jour pour cette base : les mots tirés et le message. Ne
     * l'envoie pas (voir api/defi_discord.php).
     */
    public static function preparer(PDO $pdo, array $reglages, string $jour): array
    {
        $mots = self::tirer(Depot::motsPourDefi($pdo, $reglages['chapitre']), $jour, $reglages['nombre']);
        return ['mots' => $mots, 'message' => self::message($mots, $jour, $reglages['lien'])];
    }
}
