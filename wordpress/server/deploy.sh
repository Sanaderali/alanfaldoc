#!/usr/bin/env bash
# Runs every 5 minutes (cron): when GitHub has a new commit, checks it and copies the theme and the core plugin to the live website.
# If the website stops working after a deploy, the previous version is put back.
set -uo pipefail
main() {
	BASE="$(cd "$(dirname "$0")" && pwd)"
	. "$BASE/config"
	exec 9>"$BASE/deploy.lock"; flock -n 9 || exit 0
	log() { echo "$(date '+%Y-%m-%d %H:%M:%S') $*"; }
	cd "$REPO" || exit 1
	B=$(git rev-parse --abbrev-ref HEAD)
	git fetch -q --depth 1 origin "$B" 2>/tmp/aad-git-$$ || { log "GitHub not reachable: $(tail -1 /tmp/aad-git-$$)"; rm -f /tmp/aad-git-$$; exit 1; }
	rm -f /tmp/aad-git-$$
	NEW=$(git rev-parse FETCH_HEAD); OLD=$(cat "$BASE/deployed" 2>/dev/null || echo none); BAD=$(cat "$BASE/failed" 2>/dev/null || echo none)
	# Opens every page of the sitemap once, so visitors get finished pages from the cache instead of waiting for WordPress.
	warm() {
		touch "$BASE/warm"
		curl -ks --max-time 40 "$URL/wp-sitemap.xml" | grep -oE '<loc>[^<]+' | cut -c6- | while read -r M; do curl -ks --max-time 40 "$M"; done | grep -oE '<loc>[^<]+' | cut -c6- | sort -u |
			nice xargs -P 3 -n 1 curl -ks --compressed --max-time 40 -o /dev/null
	}
	# after a deploy and every 6 hours
	if [ "$NEW" = "$OLD" ] && { [ ! -e "$BASE/warm" ] || [ -n "$(find "$BASE/warm" -mmin +360)" ]; }; then warm; fi
	if [ "$NEW" = "$OLD" ] || [ "$NEW" = "$BAD" ]; then exit 0; fi
	git reset -q --hard "$NEW" || exit 1
	T="$DOCROOT/wp-content/themes/alanfal-doc"; P="$DOCROOT/wp-content/plugins/alanfal-core"
	reject() { echo "$NEW" > "$BASE/failed"; log "NOT deployed ${NEW:0:7}: $*"; exit 1; }
	[ -f wordpress/alanfal-doc/style.css ] && [ -f wordpress/alanfal-core/alanfal-core.php ] || reject "theme or plugin files are missing in the branch $B"
	while IFS= read -r -d '' f; do
		E=$("$PHP" -l "$f" 2>&1) || reject "PHP error: $(grep -m1 -i 'error' <<<"$E")"
	done < <(find wordpress/alanfal-doc wordpress/alanfal-core -name '*.php' -print0)
	wp() { "$PHP" -d memory_limit=512M "$BASE/wp-cli.phar" --path="$DOCROOT" "$@"; }
	# The hosting keeps finished pages (LiteSpeed Cache); without this visitors would see the version before the deploy.
	# The order to clear it reaches the web server with the next page WordPress builds, so one is requested.
	purge() { wp cache flush >/dev/null 2>&1; if wp plugin is-active litespeed-cache 2>/dev/null; then wp litespeed-purge all >/dev/null 2>&1; curl -ks --max-time 40 -o /dev/null "$URL/?purge=$RANDOM$RANDOM"; fi; }
	# A page counts as working when it answers 200, is complete and shows no WordPress error message.
	alive() {
		for i in 1 2 3; do
			H=$(curl -ksL --max-time 40 -w '\n%{http_code}' "$URL$1?d=$RANDOM"); C=${H##*$'\n'}
			if [ "$C" = 200 ] && grep -q '</html>' <<<"$H" && ! grep -q 'critical error on this website' <<<"$H"; then return 0; fi
			sleep 2
		done
		return 1
	}
	alive / && WAS=1 || WAS=""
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
	log "deployed ${NEW:0:7}: $(git log -1 --format=%s)"
	warm
}
main "$@"; exit
