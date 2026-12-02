# Integration tests

These tests use Symfony's `WebTestCase` / API test client and a real
(in-memory or containerized) database connection. They require the full
Composer dependency tree (symfony/framework-bundle, doctrine/orm,
lexik/jwt-authentication-bundle, etc.) to be installed and a test database
to be migrated, neither of which was possible in the sandbox this project
was built in (no PyPI/npm/Packagist network access - see PROJECT_REPORT.md).

They are included to document the intended coverage and are written against
the real controller/service API surface, but **have never been executed**.
Run them with:

```
composer install
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test -n
vendor/bin/phpunit tests/Integration
```
