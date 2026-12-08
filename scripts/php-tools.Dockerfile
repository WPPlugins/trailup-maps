FROM composer:2

# The upstream image may omit this extension; PHPUnit needs native mbstring.
RUN if ! php -r 'exit(extension_loaded("mbstring") ? 0 : 1);'; then \
      apk add --no-cache oniguruma \
      && apk add --no-cache --virtual .trailup-build-deps $PHPIZE_DEPS oniguruma-dev \
      && docker-php-ext-install mbstring \
      && apk del .trailup-build-deps; \
    fi

RUN php -r 'foreach (["mbstring", "dom", "xml", "xmlwriter"] as $extension) { if (!extension_loaded($extension)) { throw new RuntimeException("Missing PHP extension: " . $extension); } }'
