#!/usr/bin/env bash
# End-to-End-Test gegen die laufende Anwendung mit frischen Testdaten.
# Legt ein Testfahrzeug an: nur gegen eine Entwicklungsdatenbank ausführen.
set -u
URL="${1:-http://localhost:8080}/index.php"
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT
FIN="TEST$(date +%s)XYZ"
FEHLER=0

pruefe() { # Name, erwartet, tatsächlich
    if [ "$2" = "$3" ]; then echo "ok     $1"; else echo "FEHLER $1: erwartet '$2', erhalten '$3'"; FEHLER=1; fi
}
token() { curl -s -b "$TMP/$1" -c "$TMP/$1" "$URL?seite=$2" | sed -n 's/.*name="csrf" value="\([0-9a-f]*\)".*/\1/p' | head -1; }
login() { # Benutzer, Passwort
    local t; t=$(token "$1" login)
    curl -s -o /dev/null -w '%{http_code}' -b "$TMP/$1" -c "$TMP/$1" -d "csrf=$t" -d "benutzername=$1" -d "passwort=$2" "$URL?aktion=loginPruefen"
}
post() { # Benutzer, Aktion, Felder...
    local u=$1 a=$2; shift 2
    curl -s -o "$TMP/antwort" -w '%{http_code}' -b "$TMP/$u" -d "csrf=$(token "$u" fahrzeug_anlegen)" "$@" "$URL?aktion=$a"
}
enthaelt() { grep -q "$1" "$TMP/antwort" && echo ja || echo nein; }

AUTO=(-d marke=Testmarke -d modell=T1 -d erstzulassung=2020-01-01 -d kilometerstand=10 -d kraftstoff=Gas)

pruefe "Liste ohne Login leitet um"          302 "$(curl -s -o /dev/null -w '%{http_code}' "$URL?seite=fahrzeuge")"
pruefe "Falsches Passwort wird abgelehnt"    200 "$(login vk_weber falsch)"
pruefe "Gesperrtes Konto wird abgelehnt"     200 "$(login azubi_jan passwort)"
pruefe "Verkäufer meldet sich an"            302 "$(login vk_schmidt passwort)"
pruefe "Geschäftsführung meldet sich an"     302 "$(login gf_meier passwort)"

pruefe "Fahrzeug anlegen"                    302 "$(post vk_schmidt fahrzeugSpeichern "${AUTO[@]}" -d "fin=$FIN" -d ankaufspreis=100)"
pruefe "Doppelte FIN: Formular erscheint"    200 "$(post vk_schmidt fahrzeugSpeichern "${AUTO[@]}" -d "fin=$FIN" -d ankaufspreis=100)"
pruefe "Doppelte FIN: Meldung"               ja  "$(enthaelt 'existiert bereits')"
ID=$(curl -s -b "$TMP/vk_schmidt" "$URL?seite=fahrzeuge&marke=Testmarke" | sed -n 's/.*fahrzeug_bearbeiten&id=\([0-9]*\).*/\1/p' | sort -n | tail -1)

post vk_schmidt fahrzeugAktualisieren "${AUTO[@]}" -d "id=$ID" -d ankaufspreis=-100 -d status=Angekauft >/dev/null
pruefe "Negativer Preis: Meldung"            ja  "$(enthaelt 'Ankaufspreis muss')"
post vk_schmidt fahrzeugAktualisieren "${AUTO[@]}" -d "id=$ID" -d ankaufspreis=100 -d status=Verkauft >/dev/null
pruefe "Verbotener Statuswechsel: Meldung"   ja  "$(enthaelt 'Ungültiger Statuswechsel')"
pruefe "Erlaubter Statuswechsel"             302 "$(post vk_schmidt fahrzeugAktualisieren "${AUTO[@]}" -d "id=$ID" -d ankaufspreis=100 --data-urlencode 'status=In Aufbereitung')"
curl -s -b "$TMP/vk_schmidt" "$URL?seite=fahrzeug_bearbeiten&id=$ID" > "$TMP/antwort"
pruefe "Historie enthält die Neuanlage"      ja  "$(enthaelt '<kbd>Neuanlage</kbd>')"
pruefe "Historie enthält den Wechsel"        ja  "$(enthaelt '<kbd>In Aufbereitung</kbd>')"

pruefe "Verkäufer darf nicht archivieren"    403 "$(post vk_schmidt fahrzeugLoeschen -d "id=$ID")"
pruefe "Aktion ohne CSRF-Token"              403 "$(curl -s -o /dev/null -w '%{http_code}' -b "$TMP/vk_schmidt" -d "id=$ID" "$URL?aktion=fahrzeugAktualisieren")"
pruefe "Abmelden per Link ist gesperrt"      403 "$(curl -s -o /dev/null -w '%{http_code}' -b "$TMP/vk_schmidt" "$URL?aktion=logout")"
pruefe "Geschäftsführung archiviert"         302 "$(post gf_meier fahrzeugLoeschen -d "id=$ID")"
curl -s -b "$TMP/gf_meier" "$URL?seite=archiv" > "$TMP/antwort"
pruefe "Fahrzeug steht im Archiv"            ja  "$(enthaelt 'Testmarke')"
pruefe "Array statt Text im Filter"          200 "$(curl -s -g -o "$TMP/antwort" -w '%{http_code}' -b "$TMP/vk_schmidt" "$URL?seite=fahrzeuge&marke[]=x")"
pruefe "Keine PHP-Fehler in der Ausgabe"     nein "$(enthaelt 'Fatal error')"
pruefe "Abmelden"                            302 "$(post vk_schmidt logout)"
pruefe "Nach dem Abmelden ausgesperrt"       302 "$(curl -s -o /dev/null -w '%{http_code}' -b "$TMP/vk_schmidt" "$URL?seite=fahrzeuge")"

exit $FEHLER
