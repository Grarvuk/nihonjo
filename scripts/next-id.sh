#!/usr/bin/env bash
# Donne le prochain numéro libre de tâche ou d'idée (repris de la référence over-9000-tokens-main). Un numéro
# n'est jamais réutilisé : un ticket n'est jamais supprimé, il passe de backlog/todo/ (ou humain/) à backlog/done/.
# Usage: bash scripts/next-id.sh BL     → next task ID (looks in backlog/todo/, backlog/humain/ and backlog/done/)
#        bash scripts/next-id.sh SUG    → next suggestion ID (looks in backlog/suggestions/)
set -u
cd "$(dirname "$0")/.." || exit 2

case "${1:-}" in
  BL)  dirs="backlog/todo backlog/humain backlog/done" ;;
  SUG) dirs="backlog/suggestions" ;;
  *)   echo "usage: bash scripts/next-id.sh BL|SUG" >&2; exit 2 ;;
esac

# shellcheck disable=SC2086
last=$(ls $dirs 2>/dev/null | grep -oE "^$1-[0-9]+\.md$" | grep -oE '[0-9]+' | sort -n | tail -1)
printf '%s-%03d\n' "$1" $((10#${last:-0} + 1))
