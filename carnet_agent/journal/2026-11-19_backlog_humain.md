# 19/11/2026 — `backlog/humain/` : ce que seul José peut faire

Outil : Claude (app, session « tour de contrôle »), sur le PC de José par le dossier partagé.

**Ce qui s'est passé.** José veut que la boucle « Développeur » traite le plus de tickets possible
sans lui, et voir à part ceux qu'elle ne peut pas faire. Un dossier `backlog/humain/` (plutôt qu'un
champ dans l'en-tête) : la boucle ne lit que `todo/`, elle n'a donc rien à filtrer. Cinq tickets y
sont partis ; BL-025 a été découpée (BL-033 garde le code).

**Ce que j'en retiens.**
- Un ticket « mixte » (José fait une partie, un agent l'autre) bloque la boucle s'il reste entier
  dans `todo/` : la découper, et que la partie code cite l'autre (« Dépend de »).
- Les `question` vont aussi dans `humain/` : ce sont des décisions de José.
