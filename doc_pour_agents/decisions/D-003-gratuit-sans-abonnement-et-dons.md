# D-003 · Gratuit, sans abonnement : un don libre sur le site, pas d'achat dans l'application pour l'instant

- **Date** : 2026-11-30
- **Statut** : Accepté
- **Tâche liée** : BL-018

**Contexte**  
Nihonjo se finance par une bannière AdMob dans l'application Android
(BL-033, BL-025). La tour de contrôle (proposition n° 9) proposait d'y
ajouter, sans jamais fermer un exercice derrière un paiement, **un achat
unique** qui retire les publicités (Kanji Study, Renshuu, Bunpro) **ou un
don** présenté comme du soutien (AnkiDroid).

**Décision**  
- **Aucun exercice, aucun chapitre du cours ne se paie**, ni par abonnement
  ni autrement. « Mon compte » le dit (section « Soutenir Nihonjo »,
  `assets/js/vues/compte.js`, `sectionSoutien`), comme les CGU (« gratuit,
  sans abonnement ») et l'écran d'arrivée.
- **Le don** : un bouton « Faire un don » vers une page de dons extérieure
  (Liberapay, Ko-fi… : `LIEN_SOUTIEN`, `assets/js/config_soutien.js`),
  **sur le site seulement**, et seulement quand l'adresse est réglée
  (`https://…` ; vide, la section garde sa phrase, sans bouton).
- **L'achat unique « sans publicité » n'est pas fait** pour l'instant.

**Pourquoi**  
- Dans une application de Google Play, ce qui se paie pour l'application
  passe par Google Play Billing ; envoyer vers un paiement extérieur (lien de
  don compris, hors associations caritatives) est interdit et peut faire
  retirer l'application. D'où le bouton absent de l'application
  (`estApplication()`), qui ne renvoie pas non plus vers le site pour donner.
- L'achat unique exige Google Play Billing (greffon natif, produit déclaré
  dans la Play Console, vérification de l'achat par le serveur, préférence
  du compte « sans publicité » lue par `publicites.js`) : il attend la Play
  Console (BL-027), le statut pour encaisser (BL-022) et une bannière qui
  rapporte (BL-025). Un don par lien ne demande qu'une page de dons.
- Le lien est un fichier de configuration, comme `config_publicites.js` :
  rien à changer dans le code le jour où la page existe (BL-065, José).

**Conséquences**  
- Encaisser des dons suppose aussi un statut (BL-022) : José ouvre sa page
  de dons quand il l'a.
- Pour ajouter plus tard l'achat unique : une préférence de compte
  (`Depot::CLES_PREFERENCES`) posée par le SERVEUR après vérification de
  l'achat auprès de Google (jamais par le navigateur : règle 11 de
  `CLAUDE.md`, réflexe 8 du carnet), lue par `majBanniere` dans
  `publicites.js`. Les exercices restent ouverts à tous dans tous les cas.
