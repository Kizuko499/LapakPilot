# LapakPilot: satu kontainer untuk demo publik (PHP + SQLite).
FROM node:22-alpine AS aset
WORKDIR /app
COPY package*.json vite.config.* ./
COPY resources ./resources
COPY public ./public
RUN npm ci && npm run build

FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libonig-dev libsqlite3-dev unzip \
    && docker-php-ext-install pdo_sqlite mbstring zip bcmath \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
COPY --from=aset /app/public/build ./public/build
COPY --from=aset /app/node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2 ./public/fonts/plus-jakarta-sans-var.woff2
COPY --from=aset /app/node_modules/@fontsource/poppins/files/poppins-latin-500-normal.woff2 ./public/fonts/poppins-500.woff2
COPY --from=aset /app/node_modules/@fontsource/poppins/files/poppins-latin-600-normal.woff2 ./public/fonts/poppins-600.woff2
COPY --from=aset /app/node_modules/@fontsource/poppins/files/poppins-latin-700-normal.woff2 ./public/fonts/poppins-700.woff2
COPY --from=aset /app/node_modules/@fontsource-variable/sora/files/sora-latin-wght-normal.woff2 ./public/fonts/sora-var.woff2
COPY --from=aset /app/node_modules/@fontsource-variable/jetbrains-mono/files/jetbrains-mono-latin-wght-normal.woff2 ./public/fonts/jetbrains-mono-var.woff2
RUN composer install --no-dev --optimize-autoloader \
    && touch database/database.sqlite \
    && chmod -R 775 storage bootstrap/cache database
ENV DB_CONNECTION=sqlite DB_DATABASE=/app/database/database.sqlite QUEUE_CONNECTION=database
EXPOSE 8000
CMD ["sh", "docker-entrypoint.sh"]
