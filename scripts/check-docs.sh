#!/usr/bin/env bash
# Vérifie que les index de la doc et du backlog disent encore vrai (BL-043). N'écrit rien.
# Pourquoi : le 19/11, backlog/index.md est resté périmé après l'ajout de 14 tickets, et la conversion
# tickets/ → backlog/ du 14/11 est le genre de changement qui laisse des liens morts. Rien ne le signalait.
#
# Usage : bash scripts/check-docs.sh      code 0 si tout est juste ; code 1 et la liste des écarts sinon
#
# Contrôles :
#   1. chaque page doc_pour_agents/*.md (hors README.md) figure au tableau de doc_pour_agents/README.md
#   1b. chaque page doc_pour_agents/*.md (hors README.md) et decisions/ figurent aussi à la table « DOC DE CONCEPTION »
#       de CLAUDE.md (BL-066 : une page qu'aucun skill n'aiguille n'est lue que si CLAUDE.md la nomme)
#   2. chaque compétence .claude/skills/<nom>/ figure au tableau AIGUILLAGE de CLAUDE.md
#   3. aucun .md ne cite tickets/ comme un emplacement vivant (voir plus bas ce qui est toléré)
#   4. un ticket de backlog/todo/ ou backlog/humain/ n'a pas de « done: » ; un ticket de backlog/done/ en a un
#   5. chaque tâche ouverte (todo/ ou humain/) « production: true » figure à backlog/production-readiness.md
#   6. bash scripts/backlog-index.sh --check (les deux index.md générés sont à jour)
set -u
cd "$(dirname "$0")/.." || exit 2

erreurs=0
ecart() { echo "✗ $*"; erreurs=$((erreurs + 1)); }

# Lit le champ $2 de l'en-tête (entre les deux premières lignes « --- ») du fichier $1.
champ() {
  awk -v k="$2" '
    { sub(/\r$/, "") }
    NR == 1 { if ($0 != "---") exit; next }
    $0 == "---" { exit }
    index($0, k ":") == 1 { v = substr($0, length(k) + 2); gsub(/^[ \t]+|[ \t]+$/, "", v); print v; exit }
  ' "$1"
}

# 1. Pages de doc_pour_agents/ absentes de son index : on cherche le lien « (page.md) ».
for f in doc_pour_agents/*.md; do
  nom=$(basename "$f")
  [ "$nom" = README.md ] && continue
  grep -qF "($nom)" doc_pour_agents/README.md || ecart "doc_pour_agents/$nom manque au tableau de doc_pour_agents/README.md"
done

# 1b. Les mêmes pages, et decisions/, absentes de la table « DOC DE CONCEPTION » de CLAUDE.md (BL-066).
for f in doc_pour_agents/*.md; do
  nom=$(basename "$f")
  [ "$nom" = README.md ] && continue
  # Une LIGNE de la table, en début de ligne (« | `doc_pour_agents/page.md` | »), pas une simple mention :
  # architecture.md et comptes_et_connexion.md sont aussi cités par les douze règles, et decisions/ par la table
  # « Où je note ça ? » ; leur ligne pouvait disparaître sans écart (relecture de BL-066).
  grep -q "^| \`doc_pour_agents/$nom\` |" CLAUDE.md || ecart "doc_pour_agents/$nom manque à la table DOC DE CONCEPTION de CLAUDE.md"
done
grep -q "^| \`doc_pour_agents/decisions/\` |" CLAUDE.md || ecart "doc_pour_agents/decisions/ manque à la table DOC DE CONCEPTION de CLAUDE.md"

# 2. Compétences absentes de l'aiguillage de CLAUDE.md : on cherche le chemin du SKILL.md.
for d in .claude/skills/*/; do
  nom=$(basename "$d")
  [ -f "$d/SKILL.md" ] || continue
  grep -qF ".claude/skills/$nom/SKILL.md" CLAUDE.md || ecart "la compétence $nom manque au tableau AIGUILLAGE de CLAUDE.md"
done

# 3. Citations de tickets/. Hors périmètre : archives/, _a_supprimer/, carnet_agent/journal/, CHANGEMENTS_*,
#    et les fiches de tickets (backlog/{todo,done,humain,suggestions}/) : ce sont des récits datés, jamais réécrits,
#    qui citent légitimement l'ancien emplacement d'origine ; les index.md générés les recopient.
#    Toléré ailleurs : une ligne qui présente tickets/ comme du passé (« avant », « ancien », « jusqu'au »…).
while IFS= read -r ligne; do
  ecart "cite encore tickets/ : $ligne"
done < <(
  find . -name '*.md' \
    -not -path './archives/*' -not -path './_a_supprimer/*' -not -path './carnet_agent/journal/*' \
    -not -name 'CHANGEMENTS_*' -not -path '*/node_modules/*' -not -path './.git/*' \
    -not -path './backlog/todo/*' -not -path './backlog/done/*' -not -path './backlog/humain/*' \
    -not -path './backlog/suggestions/*' -not -path './version_prod/*' -not -path './application_android/*' \
    -print0 \
  | xargs -0 grep -nE '(^|[^a-z_])tickets/' 2>/dev/null \
  | grep -viE 'avant|ancien|jusqu|autrefois|remplac|BL-043' \
  | sed 's|^\./||' | cut -c1-200
)

# 4. « done: » au bon endroit.
for f in backlog/todo/*.md backlog/humain/*.md; do
  [ -f "$f" ] || continue
  [ -n "$(champ "$f" done)" ] && ecart "$f est ouvert mais porte « done: » (le déplacer dans done/ ou retirer le champ)"
done
for f in backlog/done/*.md; do
  [ -f "$f" ] && [ "$(basename "$f")" != index.md ] || continue
  [ -z "$(champ "$f" done)" ] && ecart "$f est dans done/ sans « done: AAAA-MM-JJ » dans l'en-tête"
done

# 5. Tâches ouvertes bloquant la mise en ligne, absentes de production-readiness.md.
for f in backlog/todo/*.md backlog/humain/*.md; do
  [ -f "$f" ] || continue
  [ "$(champ "$f" production)" = true ] || continue
  id=$(champ "$f" id); [ -n "$id" ] || id=$(basename "$f" .md)
  grep -qF "[$id]" backlog/production-readiness.md || ecart "$id (production: true, ouverte) manque à backlog/production-readiness.md"
done

# 6. Les sommaires générés du backlog.
if ! bash scripts/backlog-index.sh --check; then
  ecart "un index.md du backlog n'est plus à jour : bash scripts/backlog-index.sh"
fi

if [ "$erreurs" -gt 0 ]; then
  echo "check-docs : $erreurs écart(s)."
  exit 1
fi
echo "check-docs : tout est à jour."
