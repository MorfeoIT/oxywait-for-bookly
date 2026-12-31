#!/bin/bash
# Prova OxyWait su un WordPress vero con Bookly: il modulo pubblico, il tetto
# alle richieste, la posta allo staff, la bacheca, la disinstallazione.
#
#   sudo -u webtest -H bash banco-prova.sh [classe-da-provare.php]
#
# Sul banco (ph.oxysoft.it), sul sito creato da banco-crea.sh. Si aspetta il
# pacchetto in /home/webtest/tmp/pk/oxywait-for-bookly.zip. Nessuna email esce:
# banco-posta.php le trattiene in un file.
#
# Con un argomento, dopo l'installazione mette quel file al posto di
# includes/class-oxywait-ajax.php: serve a far vedere che la prova della raffica
# si accorge di un tetto che non tiene (la versione senza blocco deve FALLIRE).

set -u
cd /home/webtest/tmp || exit 2
W=/home/webtest/web/test.44123.it/public_html/oxywait
U=https://test.44123.it/oxywait
ZIP=/home/webtest/tmp/pk/oxywait-for-bookly.zip
D=/home/webtest/tmp/banco-oxywait
POSTA=$D/posta.log
LOG=$W/wp-content/debug.log
B=$(cat /home/webtest/.basic-44123)
PASSATI=0; FALLITI=0

dice() { if [ "$1" = ok ]; then PASSATI=$((PASSATI+1)); echo "  ok  $2"; else FALLITI=$((FALLITI+1)); echo "  NO  $2"; fi; }
vero() { if eval "$1"; then dice ok "$2"; else dice no "$2"; fi; }
wpq() { (cd "$W" && wp "$@" 2>&1 | grep -vE 'Some code is trying|^Deprecated:'); }
righe() { wpq db query 'SELECT COUNT(*) FROM wp_oxywait_entries' --skip-column-names | tr -d '[:space:]'; }
lettere() { [ -f "$POSTA" ] && wc -l < "$POSTA" | tr -d '[:space:]' || echo 0; }
azzera() { wpq eval 'global $wpdb; $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE \"\\_transient%oxywait\\_rl\\_%\"" ); wp_cache_flush();' > /dev/null; }
# manda una richiesta al modulo: stampa «codice<TAB>corpo»
manda() { curl -s -u "$B" -o "$D/risposta" -w '%{http_code}' -X POST "$U/wp-admin/admin-ajax.php" "$@" ; printf '\t'; cat "$D/risposta"; echo; }
valida() { manda --data-urlencode "action=oxywait_submit" --data-urlencode "nonce=$NONCE" --data-urlencode "category_id=1" --data-urlencode "service_id=1" --data-urlencode "staff_id=1" --data-urlencode "first_name=${1:-Mario}" --data-urlencode "last_name=${2:-Rossi}" --data-urlencode "phone=0521000000" --data-urlencode "notes=${3:-}"; }

[ -f "$ZIP" ] || { echo "manca $ZIP"; exit 2; }
mkdir -p "$D"; : > "$POSTA"
prima_log=$( [ -f "$LOG" ] && wc -l < "$LOG" || echo 0 )

echo "== OxyWait su WordPress $(wpq core version), Bookly $(wpq plugin get bookly-responsive-appointment-booking-tool --field=version), PHP $(wpq eval 'echo PHP_VERSION;')"

echo "-- Installazione"
wpq plugin install "$ZIP" --force --activate --quiet
V=$(wpq plugin get oxywait-for-bookly --field=version)
vero '[ "$(wpq plugin get oxywait-for-bookly --field=status)" = active ]' "attivo, versione $V"
vero '[ "$(wpq db query "SHOW TABLES LIKE \"wp_oxywait_entries\"" --skip-column-names | tr -d "[:space:]")" = wp_oxywait_entries ]' "la tabella delle richieste c'e'"
if [ $# -ge 1 ]; then
  cp "$1" "$W/wp-content/plugins/oxywait-for-bookly/includes/class-oxywait-ajax.php"
  echo "     >>> al posto del gestore del pacchetto: $1"
fi
wpq db query 'TRUNCATE wp_oxywait_entries' > /dev/null
azzera

echo "-- La pagina col modulo"
ID=$(wpq post list --post_type=page --name=lista-attesa --field=ID)
curl -s -u "$B" "$U/?page_id=$ID" > "$D/pagina.html"
vero 'grep -q "oxywait-category" "$D/pagina.html"' "il modulo e' nella pagina"
vero 'grep -q ">Visite<" "$D/pagina.html"' "con la categoria letta da Bookly"
vero 'grep -q "bookly-form\|bookly-js-form\|BooklyL10n" "$D/pagina.html"' "accanto al modulo di prenotazione di Bookly"
vero 'grep -q "/oxywait-for-bookly/assets/js/waitlist.js" "$D/pagina.html"' "e carica il suo script"
NONCE=$(grep -o '"nonce":"[a-f0-9]*"' "$D/pagina.html" | head -1 | cut -d'"' -f4)
vero '[ -n "$NONCE" ]' "la pagina porta il suo nonce"

echo "-- Le tendine"
r=$(manda --data-urlencode "action=oxywait_get_services" --data-urlencode "nonce=$NONCE" --data-urlencode "category_id=1")
vero 'echo "$r" | grep -q "^200.*Prima visita"' "servizi della categoria"
r=$(manda --data-urlencode "action=oxywait_get_staff" --data-urlencode "nonce=$NONCE" --data-urlencode "service_id=1")
vero 'echo "$r" | grep -q "^200.*Operatore di prova"' "persone del servizio"
vero '! echo "$r" | grep -q "staff@"' "senza la loro email"

echo "-- Richieste da rifiutare"
r=$(manda --data-urlencode "action=oxywait_submit" --data-urlencode "nonce=sbagliato" --data-urlencode "category_id=1" --data-urlencode "service_id=1" --data-urlencode "staff_id=1" --data-urlencode "first_name=A" --data-urlencode "last_name=B" --data-urlencode "phone=1")
vero 'echo "$r" | grep -q "^403"' "nonce sbagliato: 403"
r=$(manda --data-urlencode "action=oxywait_submit" --data-urlencode "nonce=$NONCE" --data-urlencode "category_id=1" --data-urlencode "service_id=1" --data-urlencode "staff_id=1" --data-urlencode "first_name=A")
vero 'echo "$r" | grep -q "^400"' "campo mancante: 400"
r=$(manda --data-urlencode "action=oxywait_submit" --data-urlencode "nonce=$NONCE" --data-urlencode "oxywait_hp=sono-un-robot" --data-urlencode "category_id=1" --data-urlencode "service_id=1" --data-urlencode "staff_id=1" --data-urlencode "first_name=A" --data-urlencode "last_name=B" --data-urlencode "phone=1")
vero 'echo "$r" | grep -q "^200.*\"success\":true"' "campo trappola riempito: risponde come a una persona"
vero '[ "$(righe)" = 0 ] && [ "$(lettere)" = 0 ]' "e fin qui niente salvato, nessuna email"

echo "-- Una richiesta vera"
# Niente <script> qui: il filtro del server di prova (ModSecurity) respinge la
# richiesta con un 403 prima che WordPress la veda, e la prova direbbe del
# filtro, non del plugin. I tag innocui passano e bastano a vedere la pulizia.
r=$(valida "Anna <b>O'Brien</b>" 'Verdi "x"' '<b>mattina</b> <u>presto</u>')
vero 'echo "$r" | grep -q "^200.*\"success\":true"' "accettata"
vero '[ "$(righe)" = 1 ]' "salvata"
vero '[ "$(lettere)" = 1 ] && grep -q "staff@test.44123.it" "$POSTA"' "una email, alla persona dello staff scelta"
vero 'grep -q "Prima visita" "$POSTA" && grep -q "Operatore di prova" "$POSTA"' "con servizio e persona presi da Bookly, non dal browser"
vero '! wpq db query "SELECT CONCAT(first_name,last_name,notes) FROM wp_oxywait_entries" --skip-column-names | grep -qi "<b>\|<u>"' "niente HTML nella riga salvata"

echo "-- La bacheca"
wpq eval 'wp_set_current_user( 1 ); $s = time() + 600; foreach ( array( array( SECURE_AUTH_COOKIE, "secure_auth" ), array( LOGGED_IN_COOKIE, "logged_in" ) ) as $c ) { echo $c[0] . "=" . wp_generate_auth_cookie( 1, $s, $c[1], WP_Session_Tokens::get_instance( 1 )->create( $s ) ) . "; "; }' > "$D/biscotti"

curl -s -u "$B" -b "$(cat "$D/biscotti")" "$U/wp-admin/admin.php?page=oxywait-list" > "$D/bacheca.html"
vero 'grep -q "0521000000" "$D/bacheca.html"' "l'elenco mostra la richiesta"
vero '! grep -qi "<b>mattina\|<u>presto\|<b>O" "$D/bacheca.html"' "senza l'HTML che il visitatore ha scritto"
vero 'grep -q "O&#039;Brien\|O&#8217;Brien\|O&#39;Brien" "$D/bacheca.html"' "apostrofi e virgolette escono come testo"
anon=$(curl -s -u "$B" -o /dev/null -w '%{http_code}' "$U/wp-admin/admin.php?page=oxywait-list")
vero '[ "$anon" = 302 ]' "senza accesso la bacheca non si apre ($anon)"
anon=$(curl -s -u "$B" -o /dev/null -w '%{http_code}' -X POST "$U/wp-admin/admin-post.php" --data-urlencode "action=oxywait_delete" --data-urlencode "id=1")
vero '[ "$(righe)" = 1 ]' "e senza accesso non si cancella niente (risposta $anon)"

echo "-- Il tetto: dieci richieste in dieci minuti"
for i in 2 3 4 5 6 7 8 9 10; do r=$(valida "Uno$i"); echo "$r" | grep -q '^200' || echo "     la $i: $r"; done
vero '[ "$(righe)" = 10 ]' "le prime dieci passano (il campo mancante di prima non ha consumato un turno)"
r=$(valida Undicesimo)
vero 'echo "$r" | grep -q "^429"' "l'undicesima: 429"
vero 'echo "$r" | grep -q "\"success\":false"' "con un messaggio, non una pagina d'errore"
vero '[ "$(righe)" = 10 ] && [ "$(lettere)" = 10 ]' "e non salva ne' scrive a nessuno"

echo "-- Il tetto: trenta richieste nello stesso istante"
wpq db query 'TRUNCATE wp_oxywait_entries' > /dev/null; azzera; : > "$POSTA"
for i in $(seq 1 30); do
  ( curl -s -u "$B" -o /dev/null -w '%{http_code}\n' -X POST "$U/wp-admin/admin-ajax.php" --data-urlencode "action=oxywait_submit" --data-urlencode "nonce=$NONCE" --data-urlencode "category_id=1" --data-urlencode "service_id=1" --data-urlencode "staff_id=1" --data-urlencode "first_name=Raffica$i" --data-urlencode "last_name=X" --data-urlencode "phone=1" >> "$D/raffica.$$" ) &
done
wait
ok200=$(grep -c '^200' "$D/raffica.$$"); no429=$(grep -c '^429' "$D/raffica.$$"); altri=$(grep -vc '^200\|^429' "$D/raffica.$$")
echo "     risposte: $ok200 accettate, $no429 rifiutate, $altri altro; righe salvate: $(righe); email: $(lettere)"
vero '[ "$(righe)" = 10 ]' "ne passano dieci, non una di piu'"
vero '[ "$ok200" = 10 ] && [ "$no429" = 20 ] && [ "$altri" = 0 ]' "dieci accettate e venti rifiutate, nessun errore"
vero '[ "$(lettere)" = 10 ]' "dieci email"
rm -f "$D/raffica.$$"

echo "-- Disinstallazione"
wpq plugin deactivate oxywait-for-bookly --quiet
wpq plugin uninstall oxywait-for-bookly --quiet
vero '[ -z "$(wpq db query "SHOW TABLES LIKE \"wp_oxywait_entries\"" --skip-column-names | tr -d "[:space:]")" ]' "la tabella non c'e' piu'"
vero '[ "$(wpq db query "SELECT COUNT(*) FROM wp_options WHERE option_name LIKE \"%oxywait%\"" --skip-column-names | tr -d "[:space:]")" = 0 ]' "ne' opzioni ne' contatori rimasti"
vero '[ "$(wpq plugin get bookly-responsive-appointment-booking-tool --field=status)" = active ]' "Bookly resta attivo"

echo "-- Pulizia"
wpq plugin install "$ZIP" --force --activate --quiet
vero '[ "$(wpq plugin get oxywait-for-bookly --field=status)" = active ]' "pacchetto rimesso e attivo"
dopo_log=$( [ -f "$LOG" ] && wc -l < "$LOG" || echo 0 )
nuove=$( [ -f "$LOG" ] && tail -n +$((prima_log+1)) "$LOG" | grep -c "PHP \(Fatal\|Warning\|Notice\|Deprecated\|Parse\)" || echo 0 )
if [ "$nuove" = 0 ]; then dice ok "debug.log: nessun errore o avviso PHP nuovo durante la prova"; else dice no "debug.log: $nuove righe nuove"; tail -n +$((prima_log+1)) "$LOG" | grep "PHP " | cut -c1-220 | sort | uniq -c | head -8; fi

echo
echo "oxywait-for-bookly: $PASSATI passati, $FALLITI falliti"
[ "$FALLITI" = 0 ]
