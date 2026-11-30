# 14/11/2026 — le backlog passe à un fichier par ticket

Outil : Claude (app, session « tour de contrôle »), sur le PC de José par le dossier partagé.

**Ce qui s'est passé.** La boucle « Développeur » de gookup ne lisait que des tickets « BL-NNN » dans
`backlog/backlog.md` ; Nihonjo tenait les siens en « T-NNN » dans `tickets/BACKLOG.md` : la boucle
aurait fini sur « Échec : backlog illisible ». José a demandé de mettre Nihonjo à l'architecture de
la référence (`over-9000-tokens-main`) plutôt que d'adapter la boucle à Nihonjo. Conversion par un
script Python (rien à la main) : 9 tâches ouvertes → `backlog/todo/`, 9 fiches « à tester » →
`backlog/done/` avec `valide: non`, décisions → `doc_pour_agents/decisions/`.

**Ce que j'en retiens.**
- `scripts/backlog-index.sh` met un programme awk entre apostrophes shell : une apostrophe française
  dans un `print` (« d'abord ») casse tout le script, avec une erreur loin de la cause. Écrire `\047`.
- `backlog-index.sh --check` a dit « propre » alors que la génération avait échoué : quand les deux
  générations échouent, elles rendent la même chaîne vide. Après une modification du script, lire
  `backlog/index.md`, pas seulement le code de retour.
- Les récits datés (`CHANGEMENTS_2026-10.md`, ce journal) gardent « T-NNN » : T-NNN = BL-NNN.
