DEV = UID=$(shell id -u) GID=$(shell id -g) docker compose -f compose.yaml -f compose.dev.yaml

.PHONY: setup up down dev dev-stop test lint demo admin

setup: ## Cria o .env com chave e senha de banco aleatórias
	@test ! -f .env || { echo ".env já existe"; exit 1; }
	@sed -e "s|^APP_KEY=.*|APP_KEY=base64:$$(openssl rand -base64 32)|" \
	     -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$$(openssl rand -hex 16)|" .env.example > .env
	@echo ".env criado"

up: ## Sobe as imagens de produção
	docker compose up -d --build --wait --remove-orphans

down: ## Para tudo (os dados são mantidos)
	docker compose down --remove-orphans

dev: ## Sobe com hot reload
	$(DEV) build app
	$(DEV) run --rm --no-deps app composer install
	$(DEV) run --rm --no-deps vite npm install
	$(DEV) up -d --wait
	$(DEV) exec app php artisan migrate

test: ## Testes no banco isolado delayapp_test (precisa do `make dev`)
	$(DEV) exec app php artisan test

lint: ## Estilo e tipos (precisa do `make dev`)
	$(DEV) exec app vendor/bin/pint --test
	$(DEV) exec vite npm run format:check
	$(DEV) exec vite npm run types
	$(DEV) exec vite npx eslint .

demo: ## Contas e questões de exemplo (recusado em produção)
	docker compose exec app php artisan db:seed --class=DemoSeeder

admin: ## make admin EMAIL=pessoa@exemplo.com
	docker compose exec app php artisan app:make-admin $(EMAIL)
