-- Separate database for the PHPUnit suite (phpunit.xml forces DB_DATABASE=tiny_transport_testing)
-- so RefreshDatabase never touches the dev data. Runs only when the mysql volume is first created.
CREATE DATABASE IF NOT EXISTS tiny_transport_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON tiny_transport_testing.* TO 'tatransport'@'%';
FLUSH PRIVILEGES;

-- Database for the Playwright end-to-end suite (app-e2e service, port 8001).
CREATE DATABASE IF NOT EXISTS tiny_transport_e2e CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON tiny_transport_e2e.* TO 'tatransport'@'%';
FLUSH PRIVILEGES;
