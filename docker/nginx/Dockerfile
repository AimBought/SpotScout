FROM nginx:1.31.10-alpine3.24

# openssl tworzy certyfikat self-signed przy pierwszym starcie (skrypt w /docker-entrypoint.d).
RUN apk add --no-cache openssl

# Szablon z ${APP_HTTPS_PORT} i ${APP_FORCE_HTTPS}: obraz nginx zamienia go przy starcie na conf.d/default.conf.
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY docker/nginx/snippets/ /etc/nginx/snippets/
COPY docker/nginx/05-spotscout-self-signed-cert.sh /docker-entrypoint.d/05-spotscout-self-signed-cert.sh
# Na Windowsie (core.autocrlf) plik może mieć końce linii CRLF, z którymi sh go nie uruchomi.
# Obraz uruchamia tylko wykonywalne skrypty z /docker-entrypoint.d.
RUN sed -i 's/\r$//' /docker-entrypoint.d/05-spotscout-self-signed-cert.sh \
    && chmod +x /docker-entrypoint.d/05-spotscout-self-signed-cert.sh

WORKDIR /app
