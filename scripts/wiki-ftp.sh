#!/usr/bin/env bash
# MediaWiki <-> FTP for GitHub Actions. The wiki lives in public/; the server keeps its own
# LocalSettings.php, uploads, cache and logs, which are never sent nor downloaded.
#
#   wiki-ftp.sh changed <before-sha> <after-sha>   upload only the files changed in public/ between the commits
#   wiki-ftp.sh full                               upload all of public/ (size compare, never deletes)
#   wiki-ftp.sh pull                               download the server's wiki into public/ (never deletes)
#   wiki-ftp.sh verify <ref>                       fail if the server has a file missing from, or different in, <ref>
#   wiki-ftp.sh wire                               make the server's LocalSettings.php load public/settings/site.php
#                                                  (once; keeps a dated LocalSettings.backup-*.php, never a .bak the web server would show as text, and checks the PHP before uploading)
#
# Env: FTP_HOST, FTP_USER, FTP_PASSWORD (secrets); FTP_PORT (default 21); WIKI_FTP_DIR (default /);
#      FTP_SSL_VERIFY (default false); DRY_RUN=true only lists what would be transferred.
set -euo pipefail

: "${FTP_HOST:?secret FTP_HOST is missing}"
: "${FTP_USER:?secret FTP_USER is missing}"
: "${FTP_PASSWORD:?secret FTP_PASSWORD is missing}"
port="${FTP_PORT:-21}"
remote="${WIKI_FTP_DIR:-/}"
remote="/${remote#/}"
remote="${remote%/}"
dry="${DRY_RUN:-false}"
local_dir="public"

# Never transferred: server configuration, secrets, user uploads and runtime state.
EXCLUDES="--exclude \"(^|/)(\.git|\.github|\.svn|cache|images|logs|mwstore|temp|thumb|tmp|uploads|backup|backups|\.lftp-state)(/|\$)\" --exclude \"(^|/)(\.env(\..*)?|mediawiki\.env|LocalSettings(\..*)?\.php|access_log|error_log|php_errorlog|\.user\.ini)\$\" --exclude \"\.(sql|sqlite3?|db|bak|backup|old|orig|log|key|pem|p12|pfx|zip|tar|tgz|gz|rar|7z)\$\""
protected() {
  [[ "$1" =~ (^|/)(cache|images|logs|mwstore|temp|thumb|tmp|uploads)/ ]] && return 0
  [[ "$1" =~ (^|/)(\.env(\..*)?|LocalSettings(\..*)?\.php|\.user\.ini)$ ]] && return 0
  return 1
}

lftp_run() {
  # The password goes through the environment (LFTP_PASSWORD + --env-password), never on the command line.
  LFTP_PASSWORD="$FTP_PASSWORD" lftp --env-password -u "$FTP_USER" -p "$port" "$FTP_HOST" <<EOF
set cmd:fail-exit true
set net:max-retries 3
set net:timeout 30
set ftp:ssl-allow true
set ssl:verify-certificate ${FTP_SSL_VERIFY:-false}
set ftp:list-options -a
$1
bye
EOF
}

dryflag() { [ "$dry" = "true" ] && echo "--dry-run" || true; }

# Never touch a folder that is not the wiki: the FTP root of a hosting is often the account's home
# (.bash_history, mail, other sites) and the wiki lives below it (e.g. WIKI_FTP_DIR=/public_html).
ensure_wiki_root() {
  if ! lftp_run "cls \"$remote/LocalSettings.php\"" >/dev/null 2>&1; then
    echo "::error::No LocalSettings.php in '${remote:-/}' on the FTP: set the repository variable WIKI_FTP_DIR to the wiki's folder (e.g. /public_html)." >&2
    exit 1
  fi
}

case "${1:-}" in
  changed|full|pull|verify) ensure_wiki_root ;;
esac

case "${1:-}" in
  changed)
    before="${2:?before sha}"; after="${3:?after sha}"
    if [[ "$before" =~ ^0+$ ]] || ! git cat-file -e "$before^{commit}" 2>/dev/null; then
      echo "No previous commit to compare: doing a full upload."
      exec bash "$0" full
    fi
    mapfile -t files < <(git diff --name-only --diff-filter=ACMRT "$before" "$after" -- "$local_dir/")
    mapfile -t removed < <(git diff --name-only --diff-filter=D "$before" "$after" -- "$local_dir/")
    cmds=""
    for f in "${files[@]}"; do
      rel="${f#"$local_dir"/}"
      if protected "$rel"; then echo "skip (server-only): $rel"; continue; fi
      dir="$(dirname "$rel")"
      [ "$dir" = "." ] && dir=""
      echo "upload: $rel"
      cmds+="mkdir -p -f \"$remote/$dir\""$'\n'"put -O \"$remote/$dir\" \"$f\""$'\n'
    done
    for f in "${removed[@]}"; do echo "removed in git, kept on the server (delete by hand if needed): ${f#"$local_dir"/}"; done
    if [ -z "$cmds" ]; then echo "Nothing to upload."; exit 0; fi
    if [ "$dry" = "true" ]; then echo "(dry run: nothing sent)"; exit 0; fi
    lftp_run "$cmds"
    ;;
  full)
    lftp_run "mirror --reverse --verbose --ignore-time --no-perms --parallel=4 $(dryflag) $EXCLUDES \"$local_dir\" \"${remote:-/}\""
    ;;
  pull)
    # Into a separate folder, then merged by content: git checkout dates say nothing about the server's.
    # WIKI_INCOMING keeps that folder between runs (the workflow caches it), so a big first download
    # that hits the time limit resumes where it stopped: mirror only fetches what is new or different.
    incoming="${WIKI_INCOMING:-}"
    if [ -z "$incoming" ]; then incoming="$(mktemp -d)"; trap 'rm -rf "$incoming"' EXIT; fi
    mkdir -p "$incoming"
    lftp_run "mirror --verbose --no-perms --parallel=8 $(dryflag) $EXCLUDES \"${remote:-/}\" \"$incoming\""
    [ "$dry" = "true" ] && exit 0
    mkdir -p "$local_dir"
    rsync -a --checksum --no-perms "$incoming"/ "$local_dir"/
    ;;
  verify)
    # The repository must hold everything that is on the server before anything is sent: every server file
    # must exist in <ref> with the same content. Otherwise the deploy stops and asks for a pull first.
    ref="${2:?ref}"
    if [[ "$ref" =~ ^0+$ ]] || ! git cat-file -e "$ref^{commit}" 2>/dev/null; then ref="HEAD"; fi
    # Inside the work tree, so .gitattributes (line endings) apply when hashing like git does.
    check=".wiki-verify"
    rm -rf "$check"; mkdir -p "$check"
    trap 'rm -rf "$check"' EXIT
    after="${3:-}"
    if [ -n "$after" ]; then
      # Only the files this deploy sends: each one on the server must still be what <ref> has (or not exist
      # yet, for new files). Downloading the whole wiki takes hours; "verify <ref>" alone still does that.
      mapfile -t files < <(git diff --name-only --diff-filter=ACMRT "$ref" "$after" -- "$local_dir/")
      cmds=""
      for f in "${files[@]}"; do
        rel="${f#"$local_dir"/}"
        protected "$rel" && continue
        mkdir -p "$check/$(dirname "$rel")"
        cmds+="get -e \"$remote/$rel\" -o \"$check/$rel\""$'
'
      done
      if [ -n "$cmds" ]; then
        # A file missing on the server is fine (new file): no fail-exit for these gets.
        lftp_run "set cmd:fail-exit false"$'
'"$cmds" >/dev/null 2>&1 || true
      fi
      find "$check" -type f -size 0 -delete
    else
      lftp_run "mirror --no-perms --parallel=4 $EXCLUDES \"${remote:-/}\" \"$check\"" >/dev/null
    fi
    declare -A tree=()
    while IFS=$'\t' read -r meta path; do tree["${path#"$local_dir"/}"]="${meta##* }"; done \
      < <(git ls-tree -r "$ref" -- "$local_dir/")
    missing=0; differ=0
    while IFS= read -r -d '' file; do
      rel="${file#"$check"/}"
      protected "$rel" && continue
      if [ -z "${tree[$rel]:-}" ]; then
        echo "only on the server: $rel"; missing=$((missing + 1)); continue
      fi
      sha="$(git hash-object --path="$local_dir/$rel" "$file")"
      if [ "$sha" != "${tree[$rel]}" ]; then echo "different on the server: $rel"; differ=$((differ + 1)); fi
    done < <(find "$check" -type f -print0)
    echo "Server vs $(git rev-parse --short "$ref"): $missing only on the server, $differ different."
    if [ $((missing + differ)) -gt 0 ]; then
      echo "::error::The repository does not have everything that is on the FTP. Run 'Pull wiki from FTP', merge its PR, then deploy."
      exit 1
    fi
    ;;
  wire)
    [ -f "$local_dir/settings/site.php" ] || { echo "No settings/site.php in the repository: nothing to wire."; exit 0; }
    if [ "$dry" = "true" ]; then echo "(dry run: LocalSettings.php not checked)"; exit 0; fi
    work="$(mktemp -d)"
    trap 'rm -rf "$work"' EXIT
    # The versioned file must already be on the server, or the wiki would break.
    lftp_run "cls \"$remote/settings/site.php\"" >/dev/null || { echo "settings/site.php is not on the server yet." >&2; exit 1; }
    lftp_run "get \"$remote/LocalSettings.php\" -o \"$work/LocalSettings.php\""
    if grep -q "settings/site.php" "$work/LocalSettings.php"; then echo "LocalSettings.php already loads settings/site.php."; exit 0; fi
    cp "$work/LocalSettings.php" "$work/original.php"
    # A closing ?> at the end would print the new line as text: drop it.
    python3 - "$work/LocalSettings.php" <<'PY2'
import re, sys
p = sys.argv[1]
s = open(p, encoding="utf-8", errors="surrogateescape").read()
s = re.sub(r"\?>\s*$", "", s).rstrip() + "\n\n// Versioned settings of the wiki repository (friendly URLs, etc.).\nrequire_once __DIR__ . '/settings/site.php';\n"
open(p, "w", encoding="utf-8", errors="surrogateescape").write(s)
PY2
    php -l "$work/LocalSettings.php" >/dev/null
    stamp="$(date -u +%Y%m%d%H%M%S)"
    lftp_run "put \"$work/original.php\" -o \"$remote/LocalSettings.backup-$stamp.php\"
put \"$work/LocalSettings.php\" -o \"$remote/LocalSettings.php\""
    echo "LocalSettings.php now loads settings/site.php (backup: LocalSettings.backup-$stamp.php)."
    ;;
  *)
    echo "usage: $0 changed <before> <after> | full | pull | verify <ref> | wire" >&2; exit 2 ;;
esac
