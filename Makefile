# SymfoStore – developer commands.
# Docker (default):           make up | make test | make stan
# Local Symfony CLI + DB:     make test LOCAL=1   (uses `symfony php` / `symfony console`)

LOCAL ?= 0
ifeq ($(LOCAL),1)
	PHP      = symfony php
	CONSOLE  = symfony console
	COMPOSER = symfony composer
else
	DC       = docker compose
	PHP      = $(DC) exec -T php php
	CONSOLE  = $(DC) exec -T php php bin/console
	COMPOSER = $(DC) exec -T php composer
endif

.DEFAULT_GOAL := help
.PHONY: help up down build restart logs sh install test test-reset stan fix cs rector qa db-reset demo assets worker

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

up: ## Build and start the stack (shop on https://localhost, Mailpit on :8025)
	docker compose up -d --build --wait
	@echo "Shop: https://localhost  –  Admin: https://localhost/admin  –  Mails: http://localhost:8025"

down: ## Stop the stack
	docker compose down --remove-orphans

build: ## Rebuild images without cache
	docker compose build --pull --no-cache

restart: down up ## Restart the stack

logs: ## Follow logs
	docker compose logs -f

sh: ## Shell in the PHP container
	docker compose exec php sh

install: ## Install Composer dependencies
	$(COMPOSER) install

test: ## Run the test suite (test DB is prepared automatically)
	$(PHP) vendor/bin/phpunit

test-reset: ## Rebuild the test database, then run the tests
	SYMFOSTORE_TEST_DB_RESET=1 $(PHP) vendor/bin/phpunit

stan: ## Static analysis (PHPStan level 8)
	$(CONSOLE) cache:warmup --env=dev -q
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G

fix: ## Fix code style (PHP-CS-Fixer) and apply Rector
	$(PHP) vendor/bin/rector process
	$(PHP) vendor/bin/php-cs-fixer fix

cs: ## Check code style without changing files
	$(PHP) vendor/bin/php-cs-fixer fix --dry-run --diff

rector: ## Rector dry-run
	$(PHP) vendor/bin/rector process --dry-run

qa: cs rector stan test ## Everything CI runs

db-reset: ## Drop and recreate the dev database with demo data
	$(CONSOLE) doctrine:database:drop --force --if-exists
	$(CONSOLE) doctrine:database:create
	$(CONSOLE) doctrine:migrations:migrate --no-interaction
	$(CONSOLE) symfostore:demo:load --no-interaction

demo: ## Load demo data into an empty shop
	$(CONSOLE) symfostore:demo:load --no-interaction

assets: ## Build Tailwind CSS
	$(CONSOLE) tailwind:build

worker: ## Consume async messages (mails, image variants, …)
	$(CONSOLE) messenger:consume async scheduler_shop -vv
