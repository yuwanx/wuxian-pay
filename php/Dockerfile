ARG PHP_IMAGE=php:8.1-fpm
FROM ${PHP_IMAGE}

# ---------------------------------------------------------------------------
# 站点锁定 PHP 8.1
#
# SourceGuardian 加密字节码只认 API20210902（PHP 8.1 / NTS / x86_64）。
# 换任何其它小版本都会在运行时报：
#   SourceGuardian Loader - This protected script was not encoded for
#   version X.Y.Z of PHP
# 所以这个基础镜像不能动。
# ---------------------------------------------------------------------------

ENV TZ=Asia/Shanghai \
    PHP_INI_SCAN_DIR=/usr/local/etc/php/conf.d \
    DEBIAN_FRONTEND=noninteractive

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev \
        libzip-dev libonig-dev libxml2-dev ca-certificates; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" \
        bcmath gd gettext mysqli pcntl pdo_mysql shmop sockets sysvsem zip; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false; \
    rm -rf /var/lib/apt/lists/* /tmp/pear

# 站点要求 www-data 与宿主机 uid 一致（1Panel 默认 1000）
RUN usermod -u 1000 www-data 2>/dev/null || true; \
    groupmod -g 1000 www-data 2>/dev/null || true

WORKDIR /var/www/html

RUN mkdir -p /var/lib/php/sessions /var/lib/wuxianpay /var/log/php \
    && chown www-data:www-data /var/lib/php/sessions /var/lib/wuxianpay /var/log/php \
    && chmod 0700 /var/lib/php/sessions /var/lib/wuxianpay

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=5 \
    CMD php-fpm -t >/dev/null 2>&1 || exit 1
