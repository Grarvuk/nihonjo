# Mise en ligne — ce qui la bloque

Ce qui sépare Nihonjo d'une mise en ligne sûre : la cible, l'avis par domaine et **une ligne par tâche bloquante**, avec un lien vers son ticket. **Le détail vit dans `todo/BL-NNN.md`** (ou `done/BL-NNN.md` une fois faite) ; chaque tâche ouverte listée a `production: true` dans son en-tête. Tenu à jour par les agents (skill `backlog`).

- **Cible** : `nihonjo.odyvresse.com` (hébergement mutualisé OVH, `www/nihonjo/`) et l'application Android (Capacitor), pour plusieurs comptes (Google, Discord).
- **Dernière revue** : 2026-11-19, inscription des propositions de la tour de contrôle (sécurité et lancement, rapports n° 10 et 12). Ce n'est pas une revue complète.
- **Avis** : la v2 (base SQLite, comptes) est en ligne depuis le 26/10, vérifiée de l'extérieur le 30/11 (BL-002 : base et configuration en 403, PHP 8.2, mode `firebase`). Sécurité HTTP écrite le 30/11 (BL-020) ; reste à l'envoyer et la vérifier en ligne (BL-034, José).

## Par domaine

| Domaine | État | Tâches | Note |
| --- | --- | --- | --- |
| Sécurité | Bloquant | BL-034 | Faille Capacitor 8.4.0 de l'APK corrigée le 30/11 (BL-019, Capacitor 8.4.3, à essayer sur téléphone) ; HTTPS et en-têtes écrits dans le `.htaccess` (BL-020), pas encore envoyés ni vérifiés en ligne (BL-034). |
| Données | À revoir | BL-032 | Sauvegarde complète par le menu du compte ; `data/` ne part jamais par FTP (`CLAUDE.md`, règle 2). Sauvegarde automatique hors d'OVH à faire avant de vendre (non bloquante). |
| Juridique et mise en vente | Bloquant | BL-022, BL-023, BL-024, BL-025, BL-033 | Statut, droits du manuel, pages légales, AdMob et consentement (Responsable du lancement, rapport n° 10). |
| Distribution (Play Store) | Bloquant | BL-026, BL-027, BL-035 | `.aab` signé, empreintes Firebase, Play Console et test fermé de 14 jours. |
| Fiabilité | À revoir | | |
| Exploitation et mise en ligne | À revoir | | Mise en ligne vérifiée le 30/11 (BL-002) ; `doc_pour_agents/deploiement.md`. |
| Performance | À revoir | | |

## Les tâches qui bloquent

| ID | Titre | Gravité | Domaine | État |
| --- | --- | --- | --- | --- |
| [BL-019](done/BL-019.md) | Monter Capacitor en 8.4.3 ou plus et refaire l'APK | Critical | Sécurité | Faite le 2026-11-30 (à valider sur téléphone) |
| [BL-002](done/BL-002.md) | Mettre la v2 en ligne sur OVH et la vérifier | High | Exploitation et mise en ligne | Faite le 2026-11-30 (vérifications en ligne) |
| [BL-020](done/BL-020.md) | Forcer le HTTPS et ajouter HSTS, CSP et X-Frame-Options | High | Sécurité | Faite le 2026-11-30 (écrite, à envoyer : BL-034) |
| [BL-034](humain/BL-034.md) | Envoyer le .htaccess de BL-020, vérifier HTTPS et CSP en ligne, puis les durcir | High | Sécurité | Ouverte (José) |
| [BL-022](humain/BL-022.md) | Choisir un statut pour encaisser et s'immatriculer | High | Juridique et mise en vente | Ouverte (José) |
| [BL-023](humain/BL-023.md) | Faire trancher les droits sur le vocabulaire du manuel | High | Juridique et mise en vente | Ouverte (José) |
| [BL-024](done/BL-024.md) | Publier mentions légales, confidentialité, CGU, page de suppression | High | Juridique et mise en vente | Faite le 2026-11-30 (à envoyer en ligne ; adresses à saisir dans la Play Console : BL-027) |
| [BL-025](humain/BL-025.md) | Créer le compte AdMob, l'application et le bloc bannière | High | Juridique et mise en vente | Ouverte (José) |
| [BL-033](done/BL-033.md) | Brancher la bannière AdMob et le consentement RGPD | High | Juridique et mise en vente | Code fait le 2026-11-30 (identifiants d'essai) ; reste à José : identifiants, message RGPD, `app-ads.txt`, essai sur téléphone (BL-025) |
| [BL-026](humain/BL-026.md) | Construire un .aab release signé et déclarer ses empreintes dans Firebase | High | Distribution (Play Store) | `.aab` signé fait le 2026-11-30 ; reste à José : empreintes Firebase et essai depuis le test interne (BL-027) |
| [BL-035](humain/BL-035.md) | Sauvegarder la clé d'envoi, déclarer ses empreintes dans Firebase et essayer l'application depuis le test interne Play | High | Distribution (Play Store) | Ouverte (José) |
| [BL-027](humain/BL-027.md) | Ouvrir la Play Console, remplir la fiche, test fermé de 14 jours | High | Distribution (Play Store) | Ouverte (José) |
| [BL-080](humain/BL-080.md) | Mettre en ligne la version actuelle complète et contrôler sept adresses | High | Exploitation et mise en ligne | Ouverte (José) — ajoutée le 2026-12-04 |
| [BL-081](done/BL-081.md) | Enregistrer dans git le travail des 30/11 au 03/12 et le pousser sur GitHub | High | Fiabilité | Faite le 2026-12-05 |
| [BL-082](humain/BL-082.md) | Choisir l'adresse publique et déclarer le statut DSA dans la Play Console | High | Juridique et mise en vente | Ouverte (José) — ajoutée le 2026-12-04 |
