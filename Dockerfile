FROM wordpress:latest

# Install libxml2-dev (required for soap) and the soap extension
RUN apt-get update && apt-get install -y libxml2-dev \
    && docker-php-ext-install soap

# Install the Redis PHP extension via PECL and enable it
RUN pecl install redis \
    && docker-php-ext-enable redis