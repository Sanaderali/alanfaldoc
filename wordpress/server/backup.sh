#!/usr/bin/env bash
# Backups of the live website. They are kept outside the public folder, only this account can read them.
#   bash ~/alanfal-wp/backup.sh list                         what is there
#   bash ~/alanfal-wp/backup.sh now                          make a complete backup now
#   bash ~/alanfal-wp/backup.sh restore NAME [all|db|files]  put one back (the present state is saved first)
# Automatic: every night a complete backup (7 days and 4 Sundays are kept) and one before every deploy (the last 10).
set -uo pipefail; umask 077
main() {
	BASE="${AAD_BASE:-$(cd "$(dirname "$0")" && pwd)}"; . "$BASE/config"
	B="$BASE/backup/auto"; mkdir -p "$B"; C="$DOCROOT/wp-content"
	T="$C/themes/alanfal-doc"; P="$C/plugins/alanfal-core"
	log() { echo "$(date '+%Y-%m-%d %H:%M:%S') backup: $*"; }
	die() { log "ERROR $*"; [ -z "${W:-}" ] || rm -rf "$W"; exit 1; }
	wp() { "$PHP" -d memory_limit=512M "$BASE/wp-cli.phar" --path="$DOCROOT" "$@"; }
	db() { # a dump counts only when its last line is there
		wp db export - --single-transaction --quick 2>/dev/null | nice gzip > "$1" && gzip -dc "$1" 2>/dev/null | tail -c 300 | grep -q 'Dump completed'
	}
	files() { # everything that is not WordPress itself: pictures, theme, plugins, settings
		(cd "$DOCROOT" && L=(wp-content wp-config.php) && for f in .htaccess uploads; do [ ! -e "$f" ] || L+=("$f"); done &&
			nice tar czf "$1" --exclude='wp-content/cache' --exclude='wp-content/litespeed' --exclude='wp-content/upgrade*' "${L[@]}") && gzip -t "$1"
	}
	make() { # name, full|code
		[ "$(df -Pk "$B" | awk 'NR==2{print $4}')" -gt 1000000 ] || die "less than 1 GB free, no backup was made"
		W="$B/.new-$$"; rm -rf "$W"; mkdir "$W" || die "no folder"
		db "$W/db.sql.gz" || die "the database could not be saved"
		if [ "$2" = full ]; then files "$W/files.tar.gz" || die "the files could not be saved"
		else tar czf "$W/code.tar.gz" -C "$C" themes/alanfal-doc plugins/alanfal-core || die "the theme could not be saved"; fi
		rm -rf "${B:?}/$1"; mv "$W" "$B/$1"; W=""; log "saved $1 ($(du -sh "$B/$1" | cut -f1))"
	}
	keep() { ls -1d "$B/$1"* 2>/dev/null | sort -r | tail -n +"$(($2 + 1))" | while read -r d; do rm -rf "$d"; done; }
	NOW=$(date +%Y%m%d-%H%M%S); DAY=$(TZ=Asia/Dubai date +%Y%m%d)
	case "${1:-list}" in
	daily) # called every 5 minutes: works once a day, after 3 at night in Dubai
		[ "$(TZ=Asia/Dubai date +%-H)" -ge 3 ] && [ ! -d "$B/daily-$DAY" ] || exit 0
		rm -rf "$B"/.new-*
		make "daily-$DAY" full; keep daily- 7
		if [ "$(TZ=Asia/Dubai date +%u)" = 7 ]; then cp -al "$B/daily-$DAY" "$B/weekly-$DAY"; keep weekly- 4; fi
		wp eval 'update_option( "aad_backup", time(), false );' >/dev/null 2>&1 ;;
	deploy) make "deploy-$NOW-${2:-x}" code; keep deploy- 10 ;;
	now) make "manual-$NOW" full ;;
	list) (cd "$B" && for d in */; do [ -d "$d" ] && printf '%-34s %6s  %s\n' "${d%/}" "$(du -sh "$d" | cut -f1)" "$(cd "$d" && echo *)"; done) ;;
	restore)
		N="${2:-}"; S="$B/$N"; WHAT="${3:-all}"
		[ -n "$N" ] && [ "$N" = "$(basename "$N")" ] && [ -f "$S/db.sql.gz" ] || die "which one? See: bash $BASE/backup.sh list"
		case "$WHAT" in all | db | files) ;; *) die "choose all, db or files" ;; esac
		exec 9>"$BASE/deploy.lock"; flock -w 120 9 || die "a deploy is running, try again in a minute"
		make "before-restore-$NOW" full; keep before-restore- 3
		if [ "$WHAT" != db ]; then
			W="$B/.new-$$"; mkdir "$W"
			if [ -f "$S/files.tar.gz" ]; then
				tar xzpf "$S/files.tar.gz" -C "$W" && [ -d "$W/wp-content/plugins" ] || die "the files cannot be read, nothing was changed"
				rsync -a --delete --exclude=/cache --exclude=/litespeed --exclude='/upgrade*' "$W/wp-content/" "$C/" || die "the files were not completely put back, please run it again"
				[ ! -d "$W/uploads" ] || rsync -a "$W/uploads/" "$DOCROOT/uploads/"
			else
				tar xzpf "$S/code.tar.gz" -C "$W" && [ -f "$W/themes/alanfal-doc/style.css" ] || die "the files cannot be read, nothing was changed"
				rsync -a --delete "$W/themes/alanfal-doc/" "$T/"; rsync -a --delete "$W/plugins/alanfal-core/" "$P/"
			fi
			rm -rf "$W"; W=""
		fi
		if [ "$WHAT" != files ]; then gzip -dc "$S/db.sql.gz" | wp db import - >/dev/null || die "the database was not completely put back: bash $BASE/backup.sh restore before-restore-$NOW db"; fi
		wp cache flush >/dev/null 2>&1; wp rewrite flush >/dev/null 2>&1
		if wp plugin is-active litespeed-cache 2>/dev/null; then wp litespeed-purge all >/dev/null 2>&1; curl -ks --max-time 40 -o /dev/null "$URL/?purge=$RANDOM"; fi
		rm -f "$BASE/warm"
		log "restored $N ($WHAT). The state before it is in before-restore-$NOW. Home page now answers $(curl -ksL --max-time 40 -o /dev/null -w '%{http_code}' "$URL/")" ;;
	*) die "use: list | now | restore NAME [all|db|files]" ;;
	esac
}
main "$@"; exit
