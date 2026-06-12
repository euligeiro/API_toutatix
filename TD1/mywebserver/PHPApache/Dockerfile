FROM php:8.3-apache

# Ajout du module de rewriting d'Apache
RUN a2enmod rewrite

# Mise à jour du gestionnaire de paquets apt-get et installation de zip / unzip
RUN apt-get update && apt-get install -y unzip zip

# Changement du workdir principal pour qu'il pointe vers /var/www/html
# (dossier d'entrée du serveur d'application ou se trouvent les sources)
WORKDIR /var/www/html

# Installation de quelques extensions php indispensables pour notre projet
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions gd pdo_mysql bcmath zip intl opcache

# Installation de composer en utilisant le "build multistage" permettant d’exécuter des sous
# parties du Dockerfile d'une autre image (plus concis qu'une install 'classique' avec apt-get)
COPY --from=composer:2.0 /usr/bin/composer /usr/local/bin/composer

EXPOSE 80