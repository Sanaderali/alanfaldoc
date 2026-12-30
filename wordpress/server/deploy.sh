#!/usr/bin/env bash
# Runs every 5 minutes (cron): when GitHub has a new commit, checks it and copies the theme and the core plugin to the live website.
# The live state is saved first; if the website stops working after a deploy, the previous version is put back.
# Every run also does the waiting work of WordPress (scheduled articles, emails that have to be sent again) and the nightly backup.
set -uo pipefail
main() {
	BASE="$(cd "$(dirname "$0")" && pwd)"
	. "$BASE/config"
	log() { echo "$(date '+%Y-%m-%d %H:%M:%S') $*"; }
	wp() { "$PHP" -d memory_limit=512M "$BASE/wp-cli.phar" --path="$DOCROOT" "$@"; }
	# Most visitors get finished pages from the cache, so WordPress itself is rarely asked to do its waiting work.
	(
		flock -n 8 || exit 0
		wp cron event run --due-now; wp alanfal queue
		wp alanfal translate | grep 'cache emptied' && rm -f "$BASE/warm"
		[ ! -f "$BASE/backup.sh" ] || bash "$BASE/backup.sh" daily >&7 2>&1
	) 8>"$BASE/tasks.lock" 7>&1 >/dev/null 2>&1
	exec 9>"$BASE/deploy.lock"; flock -n 9 || exit 0
	cd "$REPO" || exit 1
	B=$(git rev-parse --abbrev-ref HEAD)
	git fetch -q --depth 1 origin "$B" 2>/tmp/aad-git-$$ || { log "GitHub not reachable: $(tail -1 /tmp/aad-git-$$)"; rm -f /tmp/aad-git-$$; exit 1; }
	rm -f /tmp/aad-git-$$
	NEW=$(git rev-parse FETCH_HEAD); OLD=$(cat "$BASE/deployed" 2>/dev/null || echo none); BAD=$(cat "$BASE/failed" 2>/dev/null || echo none)
	# Opens every page of the sitemap once, so visitors get finished pages from the cache instead of waiting for WordPress.
	warm() {
		touch "$BASE/warm"
		curl -ksL --max-time 40 "$URL/wp-sitemap.xml" | grep -oE '<loc>[^<]+' | cut -c6- | while read -r M; do curl -ksL --max-time 40 "$M"; done | grep -oE '<loc>[^<]+' | cut -c6- | sort -u |
			nice xargs -P 2 -n 1 curl -ks --compressed --max-time 40 -o /dev/null
	}
	# Files outside the theme and the plugin: the backup tool and the memory cache of the database.
	extras() {
		cmp -s wordpress/server/backup.sh "$BASE/backup.sh" || { cp wordpress/server/backup.sh "$BASE/backup.sh.new" && chmod 700 "$BASE/backup.sh.new" && mv "$BASE/backup.sh.new" "$BASE/backup.sh"; }
		OC="$DOCROOT/wp-content/object-cache.php"; S=wordpress/alanfal-core/dropins/object-cache.php
		if cmp -s "$S" "$OC" || { [ -e "$OC" ] && ! grep -q AAD_OBJECT_CACHE "$OC"; }; then return; fi
		[ ! -e "$OC" ] || cp "$OC" "$BASE/object-cache.old"
		cp "$S" "$OC.new" && mv "$OC.new" "$OC"; sleep 5
		if ! alive /; then
			if [ -e "$BASE/object-cache.old" ]; then mv "$BASE/object-cache.old" "$OC"; else rm -f "$OC"; fi
			log "the new database cache did not work and was taken out"
		fi
		rm -f "$BASE/object-cache.old"
	}
	# A page counts as working when it answers 200, is complete and shows no WordPress error message.
	alive() {
		for i in 1 2 3; do
			H=$(curl -ksL --max-time 40 -w '\n%{http_code}' "$URL$1?d=$RANDOM"); C=${H##*$'\n'}
			if [ "$C" = 200 ] && grep -q '</html>' <<<"$H" && ! grep -q 'critical error on this website' <<<"$H"; then return 0; fi
			sleep 2
		done
		return 1
	}
	[ "$NEW" != "$OLD" ] || extras
	# after a deploy and every 6 hours
	if [ "$NEW" = "$OLD" ] && { [ ! -e "$BASE/warm" ] || [ -n "$(find "$BASE/warm" -mmin +360)" ]; }; then warm; fi
	# New articles of the daily plan go into WordPress once their files have arrived.
	A=wordpress/content/daily/articles.json
	if [ "$NEW" = "$OLD" ] && [ -f "$A" ] && ! cmp -s "$A" "$BASE/articles.json"; then
		if R=$(wp alanfal articles "$REPO/$A" 2>&1); then cp "$A" "$BASE/articles.json"; log "articles: $(tail -1 <<<"$R")"; else log "articles NOT imported: $(tail -1 <<<"$R")"; fi
	fi
	if [ "$NEW" = "$OLD" ] || [ "$NEW" = "$BAD" ]; then exit 0; fi
	git reset -q --hard "$NEW" || exit 1
	T="$DOCROOT/wp-content/themes/alanfal-doc"; P="$DOCROOT/wp-content/plugins/alanfal-core"
	reject() { echo "$NEW" > "$BASE/failed"; log "NOT deployed ${NEW:0:7}: $*"; exit 1; }
	[ -f wordpress/alanfal-doc/style.css ] && [ -f wordpress/alanfal-core/alanfal-core.php ] || reject "theme or plugin files are missing in the branch $B"
	while IFS= read -r -d '' f; do
		E=$("$PHP" -l "$f" 2>&1) || reject "PHP error: $(grep -m1 -i 'error' <<<"$E")"
	done < <(find wordpress/alanfal-doc wordpress/alanfal-core -name '*.php' -print0)
	# The hosting keeps finished pages (LiteSpeed Cache); without this visitors would see the version before the deploy.
	# The order to clear it reaches the web server with the next page WordPress builds, so one is requested.
	purge() { wp cache flush >/dev/null 2>&1; if wp plugin is-active litespeed-cache 2>/dev/null; then wp litespeed-purge all >/dev/null 2>&1; curl -ks --max-time 40 -o /dev/null "$URL/?purge=$RANDOM$RANDOM"; fi; }
	alive / && WAS=1 || WAS=""
	AAD_BASE="$BASE" bash wordpress/server/backup.sh deploy "${NEW:0:7}" || { log "NOT deployed ${NEW:0:7}: no backup, trying again in 5 minutes"; exit 1; }
	rm -rf "$BASE/previous"; mkdir -p "$BASE/previous"
	cp -a "$T" "$BASE/previous/theme"; cp -a "$P" "$BASE/previous/plugin"
	rsync -a --delete wordpress/alanfal-core/ "$P/" && rsync -a --delete wordpress/alanfal-doc/ "$T/"
	# Started from the terminal PHP reads the new files at once; the web server may use its copy for a few seconds, so wait before asking it.
	C="PHP error"; FINE=""
	if wp eval 'echo "fine";' 2>/dev/null | grep -q fine; then wp rewrite flush >/dev/null 2>&1; purge; sleep 5; alive / && alive /services/ && alive /blog/ && FINE=1; fi
	if [ -n "$WAS" ] && [ -z "$FINE" ]; then
		rsync -a --delete "$BASE/previous/plugin/" "$P/"; rsync -a --delete "$BASE/previous/theme/" "$T/"
		purge
		reject "the website did not work after the update ($C), the previous version was put back"
	fi
	echo "$NEW" > "$BASE/deployed"; rm -f "$BASE/failed"
	cp wordpress/server/deploy.sh "$BASE/deploy.sh.new" && chmod 700 "$BASE/deploy.sh.new" && mv "$BASE/deploy.sh.new" "$BASE/deploy.sh"
	rm -f "$BASE/warm"
	extras
	log "deployed ${NEW:0:7}: $(git log -1 --format=%s)"
	warm
}
main "$@"; exit
