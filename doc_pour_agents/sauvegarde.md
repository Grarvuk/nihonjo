---
title: "Sauvegarde automatique de la base de production, hors d'OVH"
domain: "Exploitation"
related_files:
  - "api/sauvegarde_auto.php"
  - "api/lib/SauvegardeAuto.php"
  - "api/config.php"
  - "outils/sauvegarder_production.ps1"
  - "outils/verifier_sauvegarde.php"
  - "sauvegarder_production.bat"
  - "tests/api_test.php"
version: "1.0 (BL-032) — 30/11/2026"
---

# Sauvegarde automatique de la base de production

La base en ligne (`www/nihonjo/data/nihonjo.sqlite`) porte **tous les
comptes**. Perdre l'hébergement ou l'écraser par un mauvais envoi FTP
(`CLAUDE.md`, règle 2) ferait tout perdre. Depuis le 30/11/2026 (BL-032), le
poste de José en télécharge une copie chaque jour.

## Le principe

```
poste de José (tâche planifiée Windows, chaque jour à 12:30)
  outils/sauvegarder_production.ps1
        │ GET /api/sauvegarde_auto.php
        │ en-tête X-Nihonjo-Cle-Sauvegarde: <clé>
        ▼
OVH : api/sauvegarde_auto.php
        │ SauvegardeAuto::cleValide   (clé de api/config.local.php, temps constant)
        │ SauvegardeAuto::instantane  (VACUUM INTO une copie dans data/)
        ▼
le fichier .sqlite + X-Nihonjo-Sha256 ; la copie de data/ est effacée
        ▼
OneDrive\Sauvegardes\nihonjo\nihonjo_AAAA-MM-JJ_HHmm.sqlite   (30 gardées)
        + journal.txt (une ligne par sauvegarde, réussie ou non)
```

Pourquoi ces choix :

| choix | pourquoi | écarté |
|---|---|---|
| une **clé** dédiée, pas un compte | le jeton Google expire en une heure et ne se renouvelle pas sans navigateur | l'action `sauvegarde` de l'API (administrateur connecté) |
| le **fichier SQLite**, pas le JSON de « Sauvegarde complète » | il garde tout (préférences, publications, kanjis), sans dépendre du code de restauration | le JSON, qui reste le moyen manuel |
| **`VACUUM INTO`** | copie cohérente même si quelqu'un écrit pendant ce temps ; repli `BEGIN IMMEDIATE` + `copy` si la SQLite d'OVH est antérieure à 3.27 (non relevé) | copier le fichier tel quel |
| **le poste tire**, OVH ne pousse pas | une tâche planifiée OVH (mutualisé) devrait détenir un accès à un autre stockage ; le poste en a déjà un | cron OVH vers un stockage externe |
| **OneDrive** si présent | la copie quitte aussi le poste (disque mort, vol) | — |

## Les secrets

- La clé (64 caractères hexadécimaux) vit à deux endroits, **jamais dans git** :
  `%USERPROFILE%\.nihonjo\cle_sauvegarde.txt` sur le poste, et
  `'cle_sauvegarde' => '…'` dans `api/config.local.php` **du serveur**
  (que `construire_version_prod.bat` n'envoie jamais).
- Absente, ou de moins de 32 caractères : `sauvegarde_auto.php` répond **404**.
  Fausse : **403** après une seconde, et une ligne au journal d'erreurs PHP.
- Qui a la clé lit toute la base : la traiter comme un mot de passe
  d'administrateur. Pour en changer : supprimer le fichier du poste,
  `sauvegarder_production.bat cle`, remplacer la ligne du serveur.

## Mise en place (une fois, José)

1. `sauvegarder_production.bat cle` : crée la clé et affiche la ligne à mettre
   sur le serveur.
2. Sur le serveur, `www/nihonjo/api/config.local.php` : ajouter cette ligne au
   tableau renvoyé (le fichier existe s'il porte déjà `administrateurs` ou le
   secret Discord ; sinon le créer :
   `<?php return ['cle_sauvegarde' => '…'];`).
3. Mettre en ligne le code (`construire_version_prod.bat`, comme d'habitude) :
   il porte `api/sauvegarde_auto.php` et `api/lib/SauvegardeAuto.php`.
4. `sauvegarder_production.bat` : une sauvegarde tout de suite. Attendu :
   `Sauvegarde OK : nihonjo_….sqlite (… Ko)`.
5. `sauvegarder_production.bat verifier` : restauration d'essai (ci-dessous).
6. `sauvegarder_production.bat installer` : la tâche planifiée « Nihonjo -
   sauvegarde de la base », chaque jour à 12:30 ; poste éteint à l'heure dite,
   elle part au démarrage suivant (`StartWhenAvailable`), et réessaie trois
   fois si le réseau manque.

Pour savoir si elle tourne : `journal.txt` du dossier des sauvegardes, ou le
Planificateur de tâches (dernier résultat 0 = réussi, 1 = échec).

## Restaurer

**Restauration d'essai** (`sauvegarder_production.bat verifier`, à refaire de
temps en temps) : `outils/verifier_sauvegarde.php`, lancé dans Docker
(`php:8.3-cli`, le poste n'a pas PHP), recopie la dernière sauvegarde dans un
fichier temporaire, l'ouvre par `Base::ouvrir` (migrations jusqu'au schéma
actuel), contrôle `integrity_check` et `foreign_key_check`, compte comptes,
mots, chapitres et progression. Ni la sauvegarde ni `data/` ne sont touchées.

**Restauration réelle** (base en ligne perdue ou écrasée) :

1. Faire d'abord une copie de la base en ligne actuelle, même abîmée
   (FileZilla : télécharger `www/nihonjo/data/nihonjo.sqlite`).
2. Renommer la sauvegarde choisie en `nihonjo.sqlite` et l'envoyer dans
   `www/nihonjo/data/` (remplacer). Le code de la même version ou d'une
   version plus récente l'ouvre : `Base::ouvrir` joue les migrations manquantes.
3. Vérifier `…/api/index.php?action=sante` et se connecter.

Tout ce qui a été fait en ligne depuis la sauvegarde est perdu : prendre la
plus récente.

## Essais

- `tests/api_test.php`, essai « sauvegarde automatique (BL-032) » : clé
  exigée, trop courte refusée, copie lisible et complète.
- À la main le 30/11/2026 (Claude Code) : `php -S` dans `php:8.3-cli` sur une
  copie de la base locale, puis le script du poste — 403 sans clé ou avec une
  fausse, 200 et empreinte conforme avec la bonne, rotation (`-Garder`),
  restauration d'essai réussie (schéma v9, 1 185 mots). Une coupure du client
  en plein envoi ne laisse pas de copie dans `data/` (fonction d'arrêt PHP).
- **Pas vérifié** : chez OVH (version de SQLite, en-tête personnalisé reçu par
  PHP — il l'est pour `X-Nihonjo-Jeton`), la tâche planifiée réellement
  déclenchée.
