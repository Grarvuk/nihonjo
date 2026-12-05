---
title: "Le « défi du jour » Discord, par webhook"
domain: "Exploitation, acquisition"
related_files:
  - "api/defi_discord.php"
  - "api/lib/DefiDiscord.php"
  - "api/lib/Depot.php"
  - "api/config.php"
  - "api/.htaccess"
  - "tests/api_test.php"
version: "1.0 (BL-050) — 03/12/2026"
---

# Le « défi du jour » Discord

Chaque jour, un message dans les serveurs Discord qui l'ont installé : cinq
mots du cours en japonais, leur sens en français caché sous spoiler, et un
lien vers Nihonjo (où l'on peut essayer sans compte, BL-046). But : faire
connaître Nihonjo là où les apprenants francophones se retrouvent.

## Comment ça marche

- **Un webhook Discord** : une adresse que l'administrateur d'un serveur crée
  dans un salon (Paramètres du salon → Intégrations → Webhooks) et nous
  confie. Un POST JSON sur cette adresse écrit dans le salon. Entrant
  seulement : ni bot, ni processus permanent — compatible avec le
  mutualisé OVH.
- **`api/defi_discord.php`**, en **ligne de commande seulement** (`PHP_SAPI`
  ≠ `cli` → 404, et `api/.htaccess` le refuse au web). Lancé chaque jour par
  la tâche planifiée d'OVH. Codes de sortie : 0 envoyé, 1 au moins un échec
  (le journal PHP en garde la ligne), 2 rien à faire.
  - `php api/defi_discord.php --essai` affiche le message sans l'envoyer ;
    `--jour=AAAA-MM-JJ` en choisit la date.
- **`DefiDiscord`** (`api/lib/DefiDiscord.php`) : réglages, filtre des
  adresses, tirage, message, envoi (cURL, repli `file_get_contents`).
- **Les mots** : `Depot::motsPourDefi` — mots **du cours** seulement
  (`proprietaire_id IS NULL` sur le mot ET le chapitre), avec un sens et une
  lecture en kana ; ceux du chapitre réglé (`JLPT_N5` par défaut, BL-045) s'il
  en a, **sinon tout le cours** (le JLPT N5 n'est pas encore importé en ligne,
  BL-064). Aucun mot d'un compte ne peut partir sur Discord.
- **Le tirage dépend de la date seule** (`DefiDiscord::tirer` : empreinte
  sha256 de « date|id ») : relancer le script le même jour renvoie les mêmes
  mots, dans tous les serveurs.

## Le message

```
**Défi Nihonjo du 24/12/2026** : traduisez ces 5 mots en français.

1. 天気 (てんき) → ||temps météo||
…
Révisez-les sur Nihonjo, sans compte pour essayer : <https://nihonjo.odyvresse.com/>
```

- La réponse est sous `||spoiler||` ; tout texte venu de la base est échappé
  (`\*`, `\|`…) pour ne pas casser la mise en forme ni sortir du spoiler.
- `allowed_mentions: {parse: []}` : le message ne peut mentionner personne
  (pas de `@everyone` par un mot mal saisi).
- Le lien est entre `<…>` : Discord n'en affiche pas d'aperçu.

## Les réglages (`api/config.php`, clé `defi_discord`)

| clé | défaut | rôle |
|---|---|---|
| `webhooks` | `[]` | les adresses ; **SECRET** — dans `api/config.local.php` du serveur seulement |
| `lien` | `https://nihonjo.odyvresse.com/` | le lien sous les mots (vide : pas de lien) |
| `nombre` | 5 | de 1 à 10 |
| `chapitre` | `JLPT_N5` | la clé du chapitre du cours où piocher, repli sur tout le cours |

`api/config.local.php` peut ne donner que les webhooks : la clé est fusionnée
avec les défauts (comme `discord`).

```php
<?php return [
    'defi_discord' => ['webhooks' => [
        'https://discord.com/api/webhooks/<id>/<jeton>',
    ]],
];
```

⚠️ **Une adresse de webhook est un secret** : qui la connaît écrit dans le
salon. Jamais dans git, jamais dans le navigateur, jamais dans un journal
(le script ne l'écrit pas : « webhook n° 0 »). Seules les adresses
`https://(ptb.|canary.)discord(app).com/api/webhooks/<id>/<jeton>` sont
acceptées ; une autre est écartée (une ligne au journal, sans l'adresse).
Si une adresse fuit, le serveur concerné supprime le webhook et en crée un
autre.

## Mettre en route (José)

1. Obtenir d'un serveur l'adresse d'un webhook (proposition aux serveurs :
   BL-015, point 5).
2. L'ajouter dans `api/config.local.php` sur OVH (par FTP, ce fichier n'est
   jamais dans `version_prod\`).
3. OVH → Hébergement → **Tâches planifiées - Cron** → Ajouter : commande
   `www/nihonjo/api/defi_discord.php`, langage PHP (la même version que le
   site), fréquence quotidienne (le matin), journal par e-mail en cas
   d'erreur.
4. Vérifier : le lendemain, le message est dans le salon ; sinon, le journal
   de la tâche (Cron → journaux) donne le code HTTP de Discord.

## Vérifié / pas vérifié (03/12/2026)

- Vérifié : tirage, message, filtre des adresses, mots du cours seulement
  (`tests/api_test.php`, essai « défi du jour ») ; `--essai` sur une base
  amorcée ; 404 par le web (`php -S`).
- **Pas vérifié** : un vrai envoi à Discord (aucun webhook disponible), la
  tâche planifiée d'OVH (chemin, version de PHP) — `carnet_agent/en_suspens.md`.
