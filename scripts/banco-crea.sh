#!/bin/bash
# Crea (una volta) il sito di prova di OxyWait sul banco: WordPress, Bookly, il
# minimo di dati, una pagina col modulo, la posta trattenuta.
#
#   bash banco-crea.sh          da root, su ph.oxysoft.it
#
# Si aspetta accanto a se' banco-posta.php e banco-semina.php. Se il sito c'e'
# gia' non lo tocca: aggiorna solo WordPress e Bookly all'ultima versione.
# Le credenziali che genera restano sul server, in /home/webtest/.banco-oxywait.

set -euo pipefail
S=oxywait
R=/home/webtest/web/test.44123.it/public_html
W=$R/$S
QUI=$(cd "$(dirname "$0")" && pwd)
wpq() { sudo -u webtest -H bash -c "cd $W && wp $*" 2>&1 | grep -vE 'Some code is trying|^Deprecated:' || true; }

if [ ! -f "$W/wp-config.php" ]; then
  DBPW=$(openssl rand -hex 16)
  ADPW=$(openssl rand -hex 12)
  /usr/local/hestia/bin/v-add-database webtest "$S" "$S" "$DBPW" > /dev/null
  mkdir -p "$W" && chown webtest:webtest "$W"
  wpq "core download --locale=it_IT --quiet"
  wpq "config create --dbname=webtest_$S --dbuser=webtest_$S --dbpass=$DBPW --quiet"
  wpq "core install --url=https://test.44123.it/$S --title='Banco OxyWait' --admin_user=banco --admin_password=$ADPW --admin_email=banco@test.44123.it --skip-email --quiet"
  printf 'banco:%s\n' "$ADPW" > /home/webtest/.banco-oxywait
  chown webtest:webtest /home/webtest/.banco-oxywait && chmod 600 /home/webtest/.banco-oxywait
  wpq "option update blog_public 0 --quiet"
  wpq "config set WP_DEBUG true --raw --quiet"
  wpq "config set WP_DEBUG_LOG true --raw --quiet"
  wpq "config set WP_DEBUG_DISPLAY false --raw --quiet"
  echo "sito creato: https://test.44123.it/$S"
fi

wpq "core update --quiet"
wpq "core update-db --quiet"
if sudo -u webtest -H bash -c "cd $W && wp plugin is-installed bookly-responsive-appointment-booking-tool" 2> /dev/null; then
  wpq "plugin update bookly-responsive-appointment-booking-tool --quiet"
else
  wpq "plugin install bookly-responsive-appointment-booking-tool --quiet"
fi
wpq "plugin activate bookly-responsive-appointment-booking-tool --quiet"

mkdir -p "$W/wp-content/mu-plugins" /home/webtest/tmp/banco-oxywait
cp "$QUI/banco-posta.php" "$W/wp-content/mu-plugins/banco-posta.php"
chown -R webtest:webtest "$W/wp-content/mu-plugins" /home/webtest/tmp/banco-oxywait

echo "dati di Bookly: $(wpq "eval-file $QUI/banco-semina.php --use-include")"

if [ -z "$(wpq "post list --post_type=page --name=lista-attesa --field=ID")" ]; then
  wpq "post create --post_type=page --post_status=publish --post_name=lista-attesa --post_title='Lista di attesa' --post_content='[bookly-form] [oxywait_waitlist]' --porcelain" > /dev/null
fi

echo "WordPress $(wpq "core version"), Bookly $(wpq "plugin get bookly-responsive-appointment-booking-tool --field=version"), PHP $(wpq "eval 'echo PHP_VERSION;'")"
