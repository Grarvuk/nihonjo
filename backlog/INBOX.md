# INBOX
<!--
  Dump tes idées ici, n'importe comment.
  L'IA se charge de les formaliser et de les déplacer dans le bon dossier backlog.
  Une fois traitée, une entrée est supprimée de ce fichier.
-->
- (relecture BL-002, 30/11) Mineur : la règle 8 de `CLAUDE.md` dit encore « version de PHP d'OVH non relevée » ; relevé le 30/11 : PHP 8.2.36, SQLite 3.27.2 (`carnet_agent/en_suspens.md`). Mettre la règle à jour, et y signaler SQLite 3.27 (pas de `RETURNING`, `DROP COLUMN`).
- (relecture BL-026, 30/11) Mineur : `signingConfigs.release` (posé par `regler_release.mjs`) reste vide si `gradlew bundleRelease` est lancé sans `NIHONJO_CLE_PROPRIETES` : `.aab` non signé sans message clair. Faire échouer la construction avec une phrase.
- (relecture BL-026, 30/11) Mineur : `regler_release.mjs` écrit le `.properties` en UTF-8, Java le lit en ISO-8859-1 : un chemin de profil accentué casserait `storeFile`. Échapper en `\uXXXX`.
- (relecture BL-026, 30/11) Mineur : le mot de passe de la clé passe en argument de `keytool` (`-storepass`), visible un instant dans la liste des processus. Préférer `-storepass:env`.
- (relecture BL-033, 30/11) Mineur : `publicites.js` n'a pas d'essai gardé dans `tests/` (simulation sous Node faite à la main par le développeur et la relecture). Ajouter un petit essai Node avec un faux `window.Capacitor` : consentement → `initialize` → `showBanner`, cachée en exercice, et reprise après `bannerAdFailedToLoad`.
- (relecture BL-033, 30/11) Mineur : si `resumeBanner` échoue, `publicites.js` repasse à `showBanner`, qui recharge la vue native sans la rendre visible (`updateExistingAdView`) : bannière invisible jusqu'au prochain écran d'exercice. Cas rare ; `removeBanner` avant de recréer le réglerait.
- (relecture BL-011, 30/11) Mineur : `Depot::objectifDuJour` lit un tableau JSON (`objectif_jour` = [5]) comme 1, par `(int)` d'un tableau ; n'accepter qu'un nombre (`is_numeric`), sinon 10.
- (relecture BL-013, 30/11) Mineur : une publication dont le chapitre a été vidé après coup reste dans la bibliothèque (0 mot) et sa copie crée un chapitre vide. `listerPublications` pourrait taire les publications vides, `copierPublication` les refuser.
- (relecture BL-013, 30/11) Mineur : `listerPublications` fait deux requêtes par publication (aperçu, nombre de mots) ; à regrouper si la bibliothèque grossit.
- (relecture BL-013, 30/11) Mineur : `nb_copies` monte à chaque copie, même répétée par le même compte : le compteur se gonfle à la main.
- (relecture BL-013, 30/11) Mineur : la bibliothèque affiche `libelleChapitre(p.nom)` ; un chapitre de compte nommé comme une page du manuel (« p45 ») y paraîtrait « Chapitre 1 ».

- (relecture BL-032, 30/11) Mineur : `outils/sauvegarder_production.ps1` lance `Invoke-WebRequest` sans `$ProgressPreference = 'SilentlyContinue'` ; sous PowerShell 5.1, la barre de progression rend les gros téléchargements très lents (base de 450 Ko aujourd'hui, sans effet visible ; à poser avant que la base grossisse, limite de la tâche : 15 min).
- (relecture BL-032, 30/11) Mineur : `doc_pour_agents/sauvegarde.md` dit que la tâche planifiée « réessaie trois fois si le réseau manque » ; le redémarrage du Planificateur (`-RestartCount`) suit un échec de lancement, pas forcément un code de retour 1 du script. À vérifier, puis corriger la phrase ou faire réessayer le script lui-même.
