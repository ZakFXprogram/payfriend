FROM php:8.3-cli

# Install extensions
RUN apt-get update && apt-get install -y \
    libpng-dev libfreetype6-dev libjpeg62-turbo-dev \
    libsqlite3-dev unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_sqlite sqlite3 gd mbstring \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Install Node.js for Tailwind build
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Copy project
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

# Build Tailwind CSS
RUN npx tailwindcss -i ./public/css/input.css -o ./public/css/app.css --minify

# Generate icons if not present
RUN php generate-icons.php || true

# Create data directory
RUN mkdir -p /app/data

EXPOSE 8080

CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/router.php"]
