#!/usr/bin/env bash
# Régénère les deux sommaires du backlog à partir de l'en-tête des fichiers de tickets
# (repris de la référence over-9000-tokens-main ; colonnes « secteur » et « valide » ajoutées pour Nihonjo) :
#   backlog/index.md       tâches ouvertes par gravité (backlog/todo/), celles pour José (backlog/humain/), puis les idées
#                          (backlog/suggestions/)
#   backlog/done/index.md  tâches faites (backlog/done/), les plus récentes d'abord
# Usage : bash scripts/backlog-index.sh           réécrit les deux fichiers
#         bash scripts/backlog-index.sh --check   n'écrit rien ; code 1 si un sommaire n'est plus à jour
#         bash scripts/backlog-index.sh --dump    une ligne par en-tête de ticket, champs séparés par des tabulations
#                                                 colonnes :
#   1 path  2 id  3 title  4 type  5 severity  6 production  7 personal-data  8 added  9 done
#   10 status  11 value  12 effort  13 priority  14 decided  15 became  16 secteur  17 valide  18 humain
# Tous les en-têtes sont lus en un seul passage d'awk : un processus par champ est bien trop lent sous Git Bash.
set -u
cd "$(dirname "$0")/.." || exit 2

mode=write
case "${1:-}" in
  "") ;;
  --check) mode=check ;;
  --dump) mode=dump ;;
  *) echo "usage : bash scripts/backlog-index.sh [--check | --dump]" >&2; exit 2 ;;
esac

# One line per ticket file, sorted by ID. A file without a front matter gives a line of empty fields.
dump() {
  local files=() f
  for f in backlog/todo/*.md backlog/humain/*.md backlog/done/*.md backlog/suggestions/*.md; do
    [ -f "$f" ] && [ "$(basename "$f")" != index.md ] && files+=("$f")
  done
  [ ${#files[@]} -eq 0 ] && return 0
  awk '
    BEGIN { n = split("id title type severity production personal-data added done status value effort priority decided became secteur valide humain", keys, " ") }
    function out(   line, i) {
      if (file == "") return
      line = file
      for (i = 1; i <= n; i++) line = line "\t" ((keys[i] in v) ? v[keys[i]] : "")
      print line
    }
    { sub(/\r$/, "") }
    FNR == 1 { out(); file = FILENAME; split("", v); state = ($0 == "---") ? 1 : 2; next }
    state == 1 && $0 == "---" { state = 2; next }
    state == 1 {
      i = index($0, ":")
      if (i > 1) {
        k = substr($0, 1, i - 1); val = substr($0, i + 1)
        gsub(/^[ \t]+|[ \t]+$/, "", val); gsub(/\t/, " ", val)
        if (!(k in v)) v[k] = val
      }
    }
    END { out() }
  ' "${files[@]}" | sort -t "$(printf '\t')" -k2,2V
}

generate_index() {
  awk -F '\t' '
    function cell(s) { gsub(/\|/, "\\|", s); return s }
    function base(p) { sub(/^backlog\//, "", p); return p }
    $1 ~ /^backlog\/todo\// {
      prod = ($6 == "true") ? "oui" : ""
      task[$5] = task[$5] "| [" $2 "](" base($1) ") | " cell($3) " | " cell($16) " | " $4 " | " prod " | " $8 " |\n"
    }
    $1 ~ /^backlog\/humain\// {
      humain = humain "| [" $2 "](" base($1) ") | " cell($3) " | " $5 " | " cell($16) " | " cell($18) " |\n"
    }
    $1 ~ /^backlog\/suggestions\// {
      if ($10 == "to-study") idea[$13] = idea[$13] "| [" $2 "](" base($1) ") | " cell($3) " | " $13 " | " $11 " | " $12 " | " $8 " |\n"
      else if ($10 == "accepted") acc = acc "| [" $2 "](" base($1) ") | " cell($3) " | " $14 " | " $15 " |\n"
      else if ($10 == "rejected") rej = rej "| [" $2 "](" base($1) ") | " cell($3) " | " $14 " |\n"
    }
    END {
      print "<!-- GÉNÉRÉ par scripts/backlog-index.sh à partir des en-têtes des tickets : ne pas modifier à la main. -->"
      print ""
      print "# Backlog"
      print ""
      print "Les tâches ouvertes par gravité, puis les idées. Un fichier par ticket : le détail est dans"
      print "`todo/BL-NNN.md` et `suggestions/SUG-NNN.md` ; les tâches faites sont dans [done/index.md](done/index.md)."
      print "Format et règles : [README.md](README.md). Ce qui bloque la mise en ligne : [production-readiness.md](production-readiness.md)."
      split("Imperative Critical High Medium Low", sev, " "); split("Impérative|Critique|Haute|Moyenne|Basse", nomsev, "|")
      for (i = 1; i <= 5; i++) {
        if (i == 1 && task[sev[i]] == "") continue  # Impérative : donnée par José seul, la section n\047apparaît que si elle sert
        print ""; print "## " nomsev[i] " (" sev[i] ")"; print ""
        if (task[sev[i]] == "") print "_Aucune tâche._"
        else { print "| ID | Titre | Secteur | Type | Bloque la mise en ligne | Ajoutée |"; print "| --- | --- | --- | --- | --- | --- |"; printf "%s", task[sev[i]] }
      }
      print ""; print "## Pour José (humain)"; print ""
      print "Ce que les agents ne peuvent pas faire : un compte à ouvrir, de l\047argent, une signature, une décision,"
      print "une publication sous son nom. Le Développeur ne les prend jamais. Fait : le fichier passe dans `done/`."
      print ""
      if (humain == "") print "_Rien n\047attend José._"
      else { print "| ID | Titre | Gravité | Secteur | Pourquoi |"; print "| --- | --- | --- | --- | --- |"; printf "%s", humain }
      print ""; print "## Idées à étudier"; print ""
      ideas = idea["P1"] idea["P2"] idea["P3"]
      if (ideas == "") print "_Aucune idée en attente de décision._"
      else { print "| ID | Idée | Priorité | Valeur | Effort | Ajoutée |"; print "| --- | --- | --- | --- | --- | --- |"; printf "%s", ideas }
      print ""; print "## Idées acceptées"; print ""
      if (acc == "") print "_Aucune._"
      else { print "| ID | Idée | Décidée | Devenue |"; print "| --- | --- | --- | --- |"; printf "%s", acc }
      print ""; print "## Idées refusées (jamais reproposées)"; print ""
      if (rej == "") print "_Aucune._"
      else { print "| ID | Idée | Décidée |"; print "| --- | --- | --- |"; printf "%s", rej }
    }
  ' <<<"$records"
}

generate_done() {
  grep '^backlog/done/' <<<"$records" | sort -t "$(printf '\t')" -k9,9r -k2,2Vr | awk -F '\t' '
    function cell(s) { gsub(/\|/, "\\|", s); return s }
    BEGIN {
      print "<!-- GÉNÉRÉ par scripts/backlog-index.sh à partir des en-têtes des tickets : ne pas modifier à la main. -->"
      print ""
      print "# Fait"
      print ""
      print "Les tâches faites, les plus récentes d\047abord. Chaque fichier garde la tâche d\047origine et ses lignes"
      print "**Correction** et **Tests** (ou **Décision**). « Validée » : José l\047a essayée. Tâches ouvertes : [../index.md](../index.md)."
      print ""
    }
    NF > 1 {
      if (!rows++) { print "| ID | Faite le | Validée | Secteur | Titre |"; print "| --- | --- | --- | --- | --- |" }
      file = $1; sub(/^backlog\/done\//, "", file)
      print "| [" $2 "](" file ") | " $9 " | " $17 " | " cell($16) " | " cell($3) " |"
    }
    END { if (!rows) print "_Aucune tâche faite pour l\047instant._" }
  '
}

records=$(dump)
if [ "$mode" = dump ]; then
  [ -n "$records" ] && printf '%s\n' "$records"
  exit 0
fi

status=0
for path in backlog/index.md backlog/done/index.md; do
  if [ "$path" = backlog/index.md ]; then content=$(generate_index); else content=$(generate_done); fi
  if [ "$mode" = check ]; then
    if [ "$(tr -d '\r' < "$path" 2>/dev/null)" != "$content" ]; then
      echo "$path n'est plus à jour : lancez bash scripts/backlog-index.sh"
      status=1
    fi
  else
    mkdir -p "$(dirname "$path")"
    printf '%s\n' "$content" > "$path"
  fi
done
exit $status
