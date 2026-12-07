#!/bin/sh
# Przy pierwszym starcie kontenera tworzy certyfikat self-signed dla localhost (HTTPS w środowisku
# lokalnym). Klucz powstaje w kontenerze i leży w wolumenie tls-certs, więc nie trafia ani do
# repozytorium, ani do obrazu. Przy kolejnych startach używany jest ten sam certyfikat, więc wyjątek
# zaakceptowany w przeglądarce pozostaje ważny. Własny certyfikat (np. zaufany certyfikat z mkcert)
# wystarczy zapisać w wolumenie jako spotscout.crt i spotscout.key.
set -eu

CERT_DIR=/etc/nginx/certs
CERT="$CERT_DIR/spotscout.crt"
KEY="$CERT_DIR/spotscout.key"

if [ -s "$CERT" ] && [ -s "$KEY" ]; then
    exit 0
fi

mkdir -p "$CERT_DIR"
openssl req -x509 -newkey rsa:2048 -nodes -days 825 -sha256 \
    -keyout "$KEY" -out "$CERT" \
    -subj "/CN=localhost" \
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" >/dev/null 2>&1
chmod 600 "$KEY"
echo "$0: utworzono certyfikat self-signed dla localhost (ważny 825 dni)"
