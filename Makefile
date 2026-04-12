.PHONY: help up down shell migrate migrate-diff migrate-status db-validate

up: ## Start containers
	docker-compose up -d

down: ## Stop containers
	docker-compose down

shell: ## Enter container shell
	docker-compose exec slim sh

migrate: ## Drop migrations
	docker-compose exec slim php bin/doctrine.php orm:schema-tool:drop --force --full-database

migrate: ## Run migrations
	docker-compose exec slim php vendor/bin/doctrine-migrations migrate --no-interaction


migrate-diff: ## Generate new migration
	docker-compose exec slim php vendor/bin/doctrine-migrations diff

migrate-status: ## Show migration status
	docker-compose exec slim php vendor/bin/doctrine-migrations status

db-validate: ## Validate database schema
	docker-compose exec slim php vendor/bin/doctrine orm:validate-schema

composer-install: ## Install composer dependencies
	docker-compose exec slim composer install

composer-update: ## Update composer dependencies
	docker-compose exec slim composer update

logs: ## Show container logs
	docker-compose logs -f slim

flush redis:
	docker-compose exec redis redis-cli FLUSHAL

test:
	./vendor/bin/phpunit

test-unit:
	./vendor/bin/phpunit --testsuite Unit

test-integration:
	./vendor/bin/phpunit --testsuite Integration