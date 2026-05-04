GT LIGHTS G7 - DOCKER + CLOUDFLARE READY NOTES

LOCAL DOCKER RUN:
1. Open this folder in VS Code.
2. Make sure Docker Desktop is running.
3. Run:
   docker compose down -v
   docker compose up --build
4. Open:
   Website:    http://localhost:8080
   phpMyAdmin: http://localhost:8082

LOCAL DATABASE LOGIN:
Host inside Docker: db
Host from your PC:  localhost
Port from your PC:  3308
Database:           gtlights_g7_db
Username:           root
Password:           root

IMPORTANT FIXES APPLIED:
- Added Dockerfile.
- Added docker-compose.yml.
- Added phpMyAdmin on port 8082 to avoid the common 8081 conflict.
- Added MariaDB on host port 3308 to avoid XAMPP/MySQL 3306/3307 conflicts.
- Added automatic database import using database.sql.
- Updated config/database.php to use environment variables in Docker.
- Added DB waiting script to reduce first-load database errors.
- Added Apache ServerName config to remove the common warning.

CLOUDFLARE DEPLOYMENT NOTE:
Cloudflare Pages does not directly run a normal PHP + MySQL website like this.
Use Dockerfile/container-style deployment for the PHP app, and use an external MySQL/MariaDB database.
Do not use docker-compose.yml for Cloudflare production; it is for local testing.
Set these production environment variables/secrets:
DB_HOST
DB_PORT
DB_NAME
DB_USER
DB_PASSWORD

COMMON ERRORS:
1. "no configuration file provided"
   You are outside the project folder. Run cd into this folder first.

2. "port is already allocated"
   Change the left side port in docker-compose.yml, for example 8080:80 to 8090:80.

3. "getaddrinfo for db failed"
   Make sure you are running through docker compose and the service is named db.
