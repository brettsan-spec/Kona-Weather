#!/usr/bin/env bash
# Stop hook (owner's rule, 2026-11-27): before Claude finishes a turn, make sure the documentation was considered whenever
# site files changed. Blocks the stop once with instructions; never loops (stop_hook_active), never blocks when nothing changed.
# Claude records "checked, no update needed" for the current set of changes in .claude/docs-checked (gitignored), so the same
# unchanged diff is not asked about again on every turn until the owner commits.
input=$(cat)
case "$input" in *'"stop_hook_active":true'*|*'"stop_hook_active": true'*) exit 0;; esac
cd "${CLAUDE_PROJECT_DIR:-.}" 2>/dev/null || exit 0
git rev-parse --is-inside-work-tree >/dev/null 2>&1 || exit 0

changed=$(git status --porcelain --untracked-files=all 2>/dev/null | sed 's/^...//; s/.* -> //')
code=$(printf '%s\n' "$changed" | grep -E '(^index\.html$|\.js$|\.css$|\.php$|(^|/)\.htaccess$)' )
[ -z "$code" ] && exit 0                                             # no site files changed: nothing to check
printf '%s\n' "$changed" | grep -q '^documentation/' && exit 0       # documentation already updated alongside

# Same changes already checked and judged "no documentation update needed"?
sig=$( { printf '%s\n' "$code"; git diff HEAD -- $code 2>/dev/null; } | md5sum | cut -c1-32 )
[ -f .claude/docs-checked ] && [ "$(cat .claude/docs-checked 2>/dev/null)" = "$sig" ] && exit 0

files=$(printf '%s' "$code" | tr '\n' ' ')
cat <<EOF
{"decision":"block","reason":"Documentation check (owner's rule): site files changed ($files) but nothing in documentation/ changed. Before finishing, check documentation/user-manual.md (visible features and how to use them), documentation/installation-guide.md (setup, settings files, folders, station-specific values, the Step 9 table) and CLAUDE.md for anything these changes make out of date, and update them. If no update is needed, run: echo $sig > .claude/docs-checked  . In your reply to the owner, say which documents were updated, or why none needed updating."}
EOF
exit 0
