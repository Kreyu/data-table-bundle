# Dockerised test environment — mirrors the GitHub Actions CI.
# Usage: `make install` once, then `make test` / `make quality`.
# Override the PHP version: `make test PHP_VERSION=8.6`.

PHP_VERSION ?= 8.1
HOST_UID := $(shell id -u)
HOST_GID := $(shell id -g)
export PHP_VERSION HOST_UID HOST_GID

DC := docker compose
RUN := $(DC) run --rm php
MAGO := $(RUN) vendor/bin/mago

DEMO_PORT ?= 8090
DAISYUI_VERSION := 5.8.3
export DEMO_PORT
DEMO_DC := $(DC) --profile demo
DEMO_RUN := $(DEMO_DC) run --rm demo

.DEFAULT_GOAL := help

.PHONY: help build install test fmt fmt-check lint analyze quality ci shell matrix demo demo-stop

help: ## List available targets
	@grep -hE '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN{FS=":.*?## "}{printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

build: ## Build the PHP image
	$(DC) build

install: build ## Resolve & install dependencies for the container PHP (composer.lock is gitignored)
	$(RUN) composer update --no-interaction

test: ## Run PHPUnit
	$(RUN) vendor/bin/phpunit

fmt: ## Format code with Mago
	$(MAGO) fmt

fmt-check: ## Check formatting (dry-run)
	$(MAGO) fmt --check

lint: ## Run Mago linter
	$(MAGO) lint

analyze: ## Run Mago static analysis (CI uses PHP 8.6 dependencies)
	$(MAGO) analyze --minimum-report-level warning

quality: fmt-check lint analyze ## Run all code-quality checks

ci: install test quality ## Reproduce the full CI run on PHP $(PHP_VERSION)

shell: ## Open a shell in the container
	$(RUN) bash

matrix: ## Run PHPUnit across PHP 8.1-8.6 x {lowest,highest} (host files untouched)
	@for v in 8.1 8.2 8.3 8.4 8.5 8.6; do \
		for d in lowest highest; do \
			echo "==> PHP $$v / $$d dependencies"; \
			PHP_VERSION=$$v $(DC) build >/dev/null || exit 1; \
			PHP_VERSION=$$v $(RUN) bash -c '\
				cp -a /app /tmp/build && cd /tmp/build && rm -rf vendor composer.lock && \
				composer update '"$$([ $$d = lowest ] && echo --prefer-lowest --prefer-stable --no-security-blocking || echo --prefer-stable)"' --no-interaction -q && \
				vendor/bin/phpunit' || exit 1; \
		done; \
	done
	@echo "==> matrix complete"

demo: ## Run the demo app on http://localhost:8090 (override with DEMO_PORT)
	$(DEMO_DC) build demo
	$(DEMO_RUN) composer install --no-interaction
	$(DEMO_RUN) sh -c 'test -f var/daisyui/daisyui.mjs || curl -fsSL --create-dirs -o var/daisyui/daisyui.mjs https://github.com/saadeghi/daisyui/releases/download/v$(DAISYUI_VERSION)/daisyui.mjs'
	$(DEMO_RUN) bin/console tailwind:build assets/styles/tailwind.css
	$(DEMO_RUN) bin/console tailwind:build assets/styles/daisyui.css
	$(DEMO_RUN) bin/console app:load-fixtures
	$(DEMO_DC) up --detach --wait demo
	@echo "Demo running at http://localhost:$(DEMO_PORT)/"

demo-stop: ## Stop the demo app
	$(DEMO_DC) rm --stop --force demo
