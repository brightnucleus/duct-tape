ARG PHP_IMAGE=php:8.6.1-cli@sha256:f147b01a2bd734fd4e08e17dc2d94af736910522e9e6f7a7e36b404bbfc8859a
FROM ${PHP_IMAGE}

RUN apt-get update && apt-get install -y --no-install-recommends git unzip libonig-dev \
    && rm -rf /var/lib/apt/lists/* \
    && extensions="mysqli gettext" \
    && if ! php -m | grep -qx mbstring; then extensions="$extensions mbstring"; fi \
    && docker-php-ext-install -j4 $extensions

RUN curl -fsSL --retry 3 https://getcomposer.org/download/2.11.4/composer.phar -o /usr/local/bin/composer \
    && echo '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de  /usr/local/bin/composer' | sha256sum -c - \
    && chmod +x /usr/local/bin/composer

WORKDIR /suite
ENV COMPOSER_CACHE_DIR=/suite/cache
COPY composer.json composer.lock ./
COPY render/composer.* plugins/published/
COPY content/composer.* plugins/content/
RUN set -eu; for dir in . plugins/published plugins/content; do \
        composer --working-dir="$dir" --no-plugins --no-scripts --no-interaction install --prefer-dist --no-progress; \
    done

ARG WP_VERSION
ENV WP_VERSION=${WP_VERSION}
RUN mkdir core && composer --working-dir=core --no-plugins --no-scripts --no-interaction require --no-progress \
    "johnpbloch/wordpress-core:$WP_VERSION" "wp-phpunit/wp-phpunit:$WP_VERSION"

COPY render/plugin.php plugins/published/
COPY render/views plugins/published/views
COPY content/plugin.php plugins/content/

# A Docker bind mount can retain the host user's UID. Trust only the fixture paths.
RUN git config --global --add safe.directory /workspace/view \
    && git config --global --add safe.directory /workspace/config \
    && git config --global --add safe.directory /workspace/invoker \
    && git config --global --add safe.directory /workspace/dependencies \
    && git config --global --add safe.directory /workspace/custom-content \
    && git config --global --add safe.directory /workspace/shortcodes \
    && git config --global --add safe.directory /workspace/collection

ARG WITH_SETTINGS
COPY settings/composer.* plugins/settings/
RUN if [ "$WITH_SETTINGS" = 1 ]; then \
        git config --global --add safe.directory /workspace/settings && \
        composer --working-dir=plugins/settings --no-plugins --no-scripts --no-interaction install --prefer-dist --no-progress; \
    fi
