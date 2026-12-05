<?php
declare(strict_types=1);

/**
 * Sauvegarde automatique de la base de production, hors d'OVH (BL-032).
 *
 * Un script du poste (outils/sauvegarder_production.ps1, tâche planifiée
 * quotidienne) télécharge api/sauvegarde_auto.php en présentant une CLÉ
 * secrète (en-tête X-Nihonjo-Cle-Sauvegarde) : pas de compte Google, dont le
 * jeton expire en une heure et ne se renouvelle pas sans navigateur.
 *
 * La clé vit dans api/config.local.php du serveur (`cle_sauvegarde`) et dans
 * %USERPROFILE%\.nihonjo\cle_sauvegarde.txt du poste — jamais dans git.
 * Absente ou trop courte : le point d'accès répond 404, comme s'il n'existait
 * pas. Qui la détient lit TOUTE la base (tous les comptes) : la traiter comme
 * un mot de passe d'administrateur.
 *
 * Ce qui part est le fichier SQLite lui-même (copie cohérente, VACUUM INTO),
 * pas la « Sauvegarde complète » JSON : il garde tout, préférences et
 * publications comprises, et se restaure en remplaçant data/nihonjo.sqlite.
 */
final class SauvegardeAuto
{
    /** En dessous, la clé est refusée : on la croit oubliée ou d'essai. */
    const LONGUEUR_MINIMALE = 32;

    /** La clé du serveur, ou null si la sauvegarde automatique est fermée. */
    public static function cleDuServeur(array $config): ?string
    {
        $cle = trim((string) ($config['cle_sauvegarde'] ?? ''));
        return strlen($cle) >= self::LONGUEUR_MINIMALE ? $cle : null;
    }

    /** Vrai si la clé fournie est celle du serveur (comparaison à temps constant). */
    public static function cleValide(array $config, string $fournie): bool
    {
        $cle = self::cleDuServeur($config);
        return $cle !== null && hash_equals($cle, trim($fournie));
    }

    /**
     * Fait une copie cohérente de la base dans un fichier temporaire, À CÔTÉ
     * de la base (dossier data/, fermé au web), et en rend le chemin. À
     * l'appelant de le supprimer.
     *
     * VACUUM INTO (SQLite ≥ 3.27) copie sous une transaction de lecture : une
     * écriture en cours attend (busy_timeout), rien n'est lu à moitié. Sur
     * une SQLite plus ancienne, repli : copie du fichier sous BEGIN IMMEDIATE,
     * qui bloque les écritures le temps de la copie (journal DELETE, pas de
     * WAL : Base::ouvrir — le fichier seul est alors complet).
     */
    public static function instantane(PDO $pdo, string $cheminBase): string
    {
        // Les restes d'une copie interrompue (serveur arrêté en pleine
        // copie) : on ne laisse pas traîner des doubles de la base.
        foreach ((array) glob(dirname($cheminBase) . '/sauvegarde_auto_*.sqlite') as $reste) {
            if (is_string($reste) && filemtime($reste) < time() - 3600) {
                @unlink($reste);
            }
        }
        $copie = dirname($cheminBase) . '/sauvegarde_auto_' . bin2hex(random_bytes(6)) . '.sqlite';
        try {
            $pdo->exec('VACUUM INTO ' . $pdo->quote($copie));
        } catch (PDOException $e) {
            @unlink($copie);
            $pdo->exec('BEGIN IMMEDIATE');
            try {
                if (!@copy($cheminBase, $copie)) {
                    throw new RuntimeException("Copie de la base impossible vers $copie");
                }
            } finally {
                $pdo->exec('COMMIT');
            }
        }
        if (!is_file($copie) || filesize($copie) === 0) {
            @unlink($copie);
            throw new RuntimeException('La copie de la base est vide.');
        }
        return $copie;
    }
}
