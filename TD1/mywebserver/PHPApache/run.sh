docker build -t my_php_apache .
docker run -rm -d --name my_php_apache_c -v "$PWD/www2:/var/www/html" -p 8080:80 my_php_apache