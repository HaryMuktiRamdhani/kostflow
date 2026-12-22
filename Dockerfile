FROM php:8.4-cli

# Install dependency sistem & ekstensi PHP yang dibutuhkan Laravel, Filament, DomPDF, dan TiDB/MySQL
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip curl libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    libonig-dev libxml2-dev libsqlite3-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql pdo_sqlite intl zip gd mbstring bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install Node.js 22 untuk build Vite / Tailwind v4
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY . .

# Bersihkan CRLF Windows agar script start.sh selalu jalan mulus di Linux
RUN sed -i 's/\r$//' docker/start.sh && chmod +x docker/start.sh

# Install dependency produksi & build aset frontend
RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && npm ci \
    && npm run build \
    && rm -rf node_modules

ENV PORT=8000
EXPOSE 8000

CMD ["sh", "docker/start.sh"]