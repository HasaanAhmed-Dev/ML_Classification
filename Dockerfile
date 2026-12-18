FROM php:8.3-cli-alpine

WORKDIR /app

COPY public ./public
COPY src ./src

# The model service is reached by its Compose service name.
ENV ML_SERVICE_URL=http://ml-service:5000
EXPOSE 8080

# PHP's built-in web server (fine for this lab/demo; use php-fpm + nginx or Apache for production).
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/index.php"]
