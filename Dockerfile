FROM php:8.2-apache

# Enable Apache rewrite & headers modules and allow .htaccess overrides
RUN a2enmod rewrite headers \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Verify cURL extension is present (built into php:8.2-apache)
RUN php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'Missing curl extension'); exit(1); }"

WORKDIR /var/www/html

COPY . /var/www/html/

# Ensure runtime writable directory if needed and proper permissions
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 8080

# Bind Apache dynamically to Render's $PORT (defaults to 8080 locally)
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
