#!/usr/bin/env bash
# Puts the WordPress version of Al Anfal Doc on a cPanel account, next to the running Node.js website.
# The live website is switched over only in the last step, and switched back by itself if the check fails.
# Run in cPanel > Terminal. Safe to run again: finished steps are skipped.
set -Eeuo pipefail

DOMAIN="${DOMAIN:-alanfaldoc.com}"
OLD_APP="${OLD_APP:-$HOME/alanfaldoc-live}"
BRANCH="${BRANCH:-main}"
BASE="$HOME/alanfal-wp"
URL="${URL:-https://$DOMAIN}"

say() { printf '\n\033[1;32m== %s\033[0m\n' "$*"; }
die() { printf '\n\033[1;31mSTOP: %s\033[0m\nThe live website was not changed.\n' "$*" >&2; exit 1; }

trap 'printf "\n\033[1;31mSTOP at line %s. The live website was not changed. Send this output to Claude, then run the script again.\033[0m\n" "$LINENO" >&2' ERR
mkdir -p "$BASE/backup"; chmod 700 "$BASE"
umask 022
export PATH="/usr/local/cpanel/bin:/usr/local/bin:/usr/bin:/bin:$PATH"

say "1/8 Checking the server"
command -v uapi >/dev/null || die "the cPanel command 'uapi' was not found. Run this in cPanel > Terminal."
command -v git >/dev/null || die "git was not found."
PHP=""
for p in "$(command -v php || true)" /opt/alt/php8{3,2,4,1}/usr/bin/php /opt/cpanel/ea-php8{3,2,4,1}/root/usr/bin/php; do
	if [ -x "$p" ] && "$p" -r 'exit(PHP_VERSION_ID >= 70400 && extension_loaded("mysqli") && extension_loaded("dom") && extension_loaded("mbstring") && extension_loaded("phar") && PHP_SAPI === "cli" ? 0 : 1);' 2>/dev/null; then PHP="$p"; break; fi
done
[ -n "$PHP" ] || die "no PHP 7.4+ with mysqli, dom and mbstring was found. Choose PHP 8.2 or 8.3 in cPanel > MultiPHP Manager / Select PHP Version."
DOCROOT="${DOCROOT:-$(uapi --output=json DomainInfo single_domain_data domain="$DOMAIN" | "$PHP" -r '$d=json_decode(stream_get_contents(STDIN),true);echo $d["result"]["data"]["documentroot"]??"";')}"
[ -n "$DOCROOT" ] && [ -d "$DOCROOT" ] || die "the folder of $DOMAIN was not found. Run again with: DOCROOT=/home/.../public_html bash $0"
[ "$(cd "$DOCROOT" && pwd -P)" != "$(cd "$OLD_APP" 2>/dev/null && pwd -P || echo none)" ] || die "the domain folder and the Node.js folder are the same."
if [ ! -f "$BASE/installed" ] && [ -e "$DOCROOT/wp-config.php" ] && ! grep -q "alanfal-wp" "$DOCROOT/wp-config.php"; then die "there is already another WordPress in $DOCROOT."; fi
if [ -e "$DOCROOT/index.php" ] && ! grep -q "WP_USE_THEMES" "$DOCROOT/index.php"; then die "$DOCROOT already has its own index.php."; fi
FREE=$(df -Pk "$HOME" | awk 'NR==2{print int($4/1024)}'); [ "$FREE" -gt 700 ] || die "only $FREE MB of disk space is free, 700 MB is needed."
echo "Domain folder: $DOCROOT"; echo "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

CLI="$BASE/wp-cli.phar"
[ -s "$CLI" ] || { curl -fsSL -o "$CLI.tmp" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar && mv "$CLI.tmp" "$CLI"; } || die "wp-cli could not be downloaded."
wp() { "$PHP" -d memory_limit=512M "$CLI" --path="$DOCROOT" "$@"; }

say "2/8 Backup"
STAMP=$(date +%Y%m%d-%H%M%S)
CONTENT="${CONTENT_DIR:-}"
if [ -z "$CONTENT" ]; then
	# The Node.js app can keep its data outside the app folder (CONTENT_DIR in its environment variables).
	CONTENT=$(cat "$DOCROOT/.htaccess" "$OLD_APP/.env" "$OLD_APP/.env.local" "$OLD_APP/.env.production" 2>/dev/null | grep -oE '(SetEnv +)?CONTENT_DIR[ =]+[^ ]+' | head -1 | sed -E 's/.*CONTENT_DIR[ =]+//; s/["'"'"']//g' || true)
	[ -n "$CONTENT" ] || CONTENT=$(grep -rhoE '"CONTENT_DIR": *"[^"]+"' "$HOME/.cl.selector" 2>/dev/null | head -1 | sed -E 's/.*: *"//; s/"$//' || true)
	CONTENT="${CONTENT:-content}"
fi
case "$CONTENT" in /*) ;; *) CONTENT="$OLD_APP/${CONTENT#./}";; esac
if [ -d "$CONTENT" ]; then
	tar -czf "$BASE/backup/old-content-$STAMP.tar.gz" -C "$(dirname "$CONTENT")" "$(basename "$CONTENT")"
	chmod 600 "$BASE/backup/old-content-$STAMP.tar.gz"
	echo "Old website data saved: $BASE/backup/old-content-$STAMP.tar.gz"
elif [ -z "${NO_OLD_DATA:-}" ]; then
	die "the data folder of the old website was not found at $CONTENT. Run again with CONTENT_DIR=/its/path, or NO_OLD_DATA=1 to use the built-in content."
fi
[ -f "$BASE/backup/htaccess-node" ] || cp -p "$DOCROOT/.htaccess" "$BASE/backup/htaccess-node" 2>/dev/null || : > "$BASE/backup/htaccess-node"

say "3/8 Code from GitHub"
REPO="$BASE/repo"
if [ ! -d "$REPO/.git" ]; then
	ORIGIN="${ORIGIN:-$(git -C "$OLD_APP" remote get-url origin)}" || die "the GitHub address was not found in $OLD_APP."
	git clone -q --depth 1 --branch "$BRANCH" "$ORIGIN" "$REPO" || die "the code could not be downloaded from GitHub."
	git -C "$REPO" config user.useConfigOnly false
	# use the same saved GitHub login as the old folder
	KEY=$(git -C "$OLD_APP" config --get core.sshCommand || true); [ -z "$KEY" ] || git -C "$REPO" config core.sshCommand "$KEY"
fi
[ -d "$REPO/wordpress/alanfal-doc" ] || die "the theme is not in the branch $BRANCH."

say "4/8 WordPress and database"
if [ ! -f "$DOCROOT/wp-settings.php" ]; then
	rm -rf "$BASE/core"; mkdir "$BASE/core"
	curl -fsSL https://wordpress.org/latest.tar.gz | tar -xz -C "$BASE/core"
	rsync -a "$BASE/core/wordpress/" "$DOCROOT/"; rm -rf "$BASE/core"
fi
if [ ! -f "$DOCROOT/wp-config.php" ]; then
	if [ -z "${DB_NAME:-}" ]; then
		PRE=$(uapi --output=json Mysql get_restrictions | "$PHP" -r '$d=json_decode(stream_get_contents(STDIN),true);echo $d["result"]["data"]["prefix"]??"";')
		DB_NAME="${PRE}aad$(date +%s | tail -c 5)"; DB_USER="$DB_NAME"; DB_PASS=$("$PHP" -r 'echo bin2hex(random_bytes(14))."Aa9";')
		api() { uapi --output=json "$@" | "$PHP" -r '$d=json_decode(stream_get_contents(STDIN),true);if(empty($d["result"]["status"])){fwrite(STDERR,implode(" ",(array)($d["result"]["errors"]??["unknown error"]))."\n");exit(1);}'; }
		api Mysql create_database name="$DB_NAME" || die "the database could not be created."
		api Mysql create_user name="$DB_USER" password="$DB_PASS" || die "the database user could not be created."
		api Mysql set_privileges_on_database user="$DB_USER" database="$DB_NAME" privileges="ALL PRIVILEGES" || die "the database rights could not be set."
	fi
	wp config create --dbname="$DB_NAME" --dbuser="${DB_USER}" --dbpass="${DB_PASS}" --dbhost="${DB_HOST:-localhost}" --extra-php <<'CFG'
/* alanfal-wp: the theme and the core plugin are deployed from GitHub, so they are not edited in the admin panel. */
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_POST_REVISIONS', 5 );
define( 'WP_MEMORY_LIMIT', '256M' );
CFG
	chmod 600 "$DOCROOT/wp-config.php"
fi
if ! wp core is-installed 2>/dev/null; then
	PASS=$("$PHP" -r 'echo substr(strtr(base64_encode(random_bytes(18)),"+/=","xyz"),0,18);')
	wp core install --url="$URL" --title="Al Anfal Doc" --admin_user=alanfal --admin_password="$PASS" --admin_email="${ADMIN_EMAIL:-info@alanfaldoc.com}" --skip-email
	( umask 077; printf 'Login: %s/wp-admin/\nUser: alanfal\nPassword: %s\n' "$URL" "$PASS" > "$BASE/login.txt" )
fi

say "5/8 Theme, plugin and Elementor"
rsync -a --delete "$REPO/wordpress/alanfal-doc/" "$DOCROOT/wp-content/themes/alanfal-doc/"
rsync -a --delete "$REPO/wordpress/alanfal-core/" "$DOCROOT/wp-content/plugins/alanfal-core/"
wp plugin is-installed elementor || { curl -fsSL -o "$BASE/elementor.zip" https://downloads.wordpress.org/plugin/elementor.latest-stable.zip && wp plugin install "$BASE/elementor.zip"; } || echo "Elementor could not be installed now. Add it later in Plugins > Add New."
wp theme activate alanfal-doc; wp plugin activate alanfal-core
if wp plugin is-installed elementor; then wp plugin activate elementor; fi

say "6/8 Your content"
if [ ! -f "$BASE/installed" ]; then
	if [ -d "$CONTENT" ]; then
		if [ -d "$CONTENT/uploads" ]; then mkdir -p "$DOCROOT/uploads"; rsync -a "$CONTENT/uploads/" "$DOCROOT/uploads/"; fi
		wp alanfal import --dir="$CONTENT"
	else
		wp alanfal import
	fi
	touch "$BASE/installed"
	# in a fresh process: the import itself still ran with the address style of the empty WordPress
	wp rewrite flush
else
	echo "Already imported, your WordPress content is left as it is."
fi

say "7/8 Automatic deploy from GitHub"
cat > "$BASE/config" <<CFG
PHP='$PHP'
DOCROOT='$DOCROOT'
REPO='$REPO'
URL='$URL'
CFG
cp "$REPO/wordpress/server/deploy.sh" "$BASE/deploy.sh"; chmod 700 "$BASE/deploy.sh"
git -C "$REPO" rev-parse HEAD > "$BASE/deployed"
CRON="$BASE/backup/crontab-before"
if crontab -l > "$CRON.now" 2>/dev/null || [ ! -s "$CRON.now" ]; then
	if ! grep -q "alanfal-wp/deploy.sh" "$CRON.now"; then
		cp "$CRON.now" "$CRON"
		{ cat "$CRON"; echo "*/5 * * * * /bin/bash $BASE/deploy.sh >> $BASE/deploy.log 2>&1"; } > "$CRON.new"
		crontab "$CRON.new" || echo "The automatic job could not be added. Add it in cPanel > Cron Jobs: /bin/bash $BASE/deploy.sh"
		# every job that was there before must still be there
		crontab -l > "$CRON.now" 2>/dev/null || true
		if [ -s "$CRON" ] && grep -vxFf "$CRON.now" "$CRON" | grep -q .; then crontab "$CRON"; die "the existing cron jobs could not be kept, so they were put back."; fi
	fi
fi

say "8/8 Switching $DOMAIN to WordPress"
NEW="$BASE/htaccess-wordpress"
{
	case "$URL" in https://*) cat <<'HT'
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{HTTPS} !=on
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
</IfModule>
<IfModule mod_headers.c>
Header always set Strict-Transport-Security "max-age=63072000; includeSubDomains; preload"
</IfModule>

HT
	esac
	cat <<'HT'
# BEGIN WordPress
DirectoryIndex index.php
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress

<IfModule mod_expires.c>
ExpiresActive On
ExpiresByType text/css "access plus 1 year"
ExpiresByType application/javascript "access plus 1 year"
ExpiresByType text/javascript "access plus 1 year"
ExpiresByType font/woff2 "access plus 1 year"
ExpiresByType image/webp "access plus 1 month"
ExpiresByType image/svg+xml "access plus 1 month"
ExpiresByType image/png "access plus 1 month"
ExpiresByType image/jpeg "access plus 1 month"
</IfModule>
<IfModule mod_deflate.c>
AddOutputFilterByType DEFLATE text/html text/css application/javascript text/javascript application/json image/svg+xml text/plain application/xml
</IfModule>
<IfModule mod_headers.c>
Header always set X-Content-Type-Options "nosniff"
Header always set X-Frame-Options "SAMEORIGIN"
Header always set Referrer-Policy "strict-origin-when-cross-origin"
Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=()"
Header always set Content-Security-Policy "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; upgrade-insecure-requests"
</IfModule>
<FilesMatch "^(readme\.html|license\.txt|xmlrpc\.php|wp-config\.php|\.ht.*|\.env.*)$">
Require all denied
</FilesMatch>
Options -Indexes

HT
	# keep every other line of the old file (PHP version, https redirect), drop only the Node.js blocks
	sed -E '/CLOUDLINUX PASSENGER CONFIGURATION BEGIN/,/CLOUDLINUX PASSENGER CONFIGURATION END/d; /CLOUDLINUX ENV VARS CONFIGURATION BEGIN/,/CLOUDLINUX ENV VARS CONFIGURATION END/d; /^# BEGIN WordPress/,/^# END WordPress/d; /^[[:space:]]*Passenger/d' "$BASE/backup/htaccess-node"
} > "$NEW"

cat > "$BASE/rollback.sh" <<RB
#!/usr/bin/env bash
# Back to the old Node.js website.
cp -p "$BASE/backup/htaccess-node" "$DOCROOT/.htaccess" && mkdir -p "$OLD_APP/tmp" && touch "$OLD_APP/tmp/restart.txt" && echo "The old website is back."
RB
# Back to WordPress after a rollback.
printf '#!/usr/bin/env bash\ncp "%s" "%s/.htaccess" && echo "WordPress is live."\n' "$NEW" "$DOCROOT" > "$BASE/go-live.sh"
chmod 700 "$BASE/rollback.sh" "$BASE/go-live.sh"

trap - ERR
page() { curl -ksL --max-time 40 -w '\n%{http_code}' "$URL$1?check=$RANDOM"; }
cp "$NEW" "$DOCROOT/.htaccess.new" && chmod 644 "$DOCROOT/.htaccess.new" && mv "$DOCROOT/.htaccess.new" "$DOCROOT/.htaccess"
OK=""
for i in 1 2 3 4 5 6; do
	sleep 3
	A=$(page / || true); B=$(page /services/trade-license/ || true)
	if [ "${A##*$'\n'}" = 200 ] && [ "${B##*$'\n'}" = 200 ] && grep -q "themes/alanfal-doc" <<<"$A" && grep -q "themes/alanfal-doc" <<<"$B"; then OK=1; break; fi
	echo "waiting... (home ${A##*$'\n'}, service page ${B##*$'\n'})"
done
if [ -z "$OK" ]; then
	bash "$BASE/rollback.sh"
	die "WordPress is installed, but the live check failed, so the old website was switched on again. Send this output to Claude."
fi

say "DONE: $URL now runs on WordPress"
[ -t 1 ] && cat "$BASE/login.txt" 2>/dev/null || true
cat <<INFO

The login details are in $BASE/login.txt
Old website back:  bash $BASE/rollback.sh
Do not press Start/Restart for the old app in "Setup Node.js App": cPanel would put the old website in front again.
INFO
