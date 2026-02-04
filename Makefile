# =====================================================
# RACIMA Tracker - Makefile
# Comandos útiles para gestionar el entorno Docker
# =====================================================

.PHONY: help build up down restart logs shell mysql clean

# Colores
GREEN  := \033[0;32m
YELLOW := \033[0;33m
RED    := \033[0;31m
NC     := \033[0m # No Color

help: ## Muestra esta ayuda
	@echo "$(GREEN)RACIMA Tracker - Comandos disponibles$(NC)"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  $(YELLOW)%-15s$(NC) %s\n", $$1, $$2}'

build: ## Construye las imágenes Docker
	@echo "$(GREEN)Construyendo imágenes...$(NC)"
	docker-compose build

up: ## Inicia todos los contenedores
	@echo "$(GREEN)Iniciando contenedores...$(NC)"
	docker-compose up -d
	@echo ""
	@echo "$(GREEN)¡Aplicación iniciada!$(NC)"
	@echo "  - Aplicación: http://localhost:8080"
	@echo "  - phpMyAdmin: http://localhost:8081"
	@echo ""
	@echo "$(YELLOW)Credenciales por defecto:$(NC)"
	@echo "  - Usuario: admin"
	@echo "  - Contraseña: admin123"

down: ## Detiene todos los contenedores
	@echo "$(RED)Deteniendo contenedores...$(NC)"
	docker-compose down

restart: ## Reinicia todos los contenedores
	@echo "$(YELLOW)Reiniciando contenedores...$(NC)"
	docker-compose restart

logs: ## Muestra los logs de todos los contenedores
	docker-compose logs -f

logs-php: ## Muestra los logs de PHP
	docker-compose logs -f php

logs-nginx: ## Muestra los logs de Nginx
	docker-compose logs -f nginx

logs-mysql: ## Muestra los logs de MySQL
	docker-compose logs -f mysql

shell: ## Abre una shell en el contenedor PHP
	docker-compose exec php bash

shell-root: ## Abre una shell como root en el contenedor PHP
	docker-compose exec -u root php bash

mysql: ## Abre una consola MySQL
	docker-compose exec mysql mysql -u root -p$(MYSQL_ROOT_PASSWORD) $(MYSQL_DATABASE)

mysql-import: ## Importa el SQL inicial (uso: make mysql-import)
	docker-compose exec -T mysql mysql -u root -prootpassword racima_tracker < docker/mysql/init.sql

status: ## Muestra el estado de los contenedores
	docker-compose ps

clean: ## Elimina contenedores, volúmenes e imágenes
	@echo "$(RED)¡CUIDADO! Esto eliminará todos los datos.$(NC)"
	@read -p "¿Estás seguro? [y/N] " confirm && [ "$$confirm" = "y" ]
	docker-compose down -v --rmi local
	@echo "$(GREEN)Limpieza completada.$(NC)"

clean-volumes: ## Elimina solo los volúmenes (borra la BD)
	@echo "$(RED)¡CUIDADO! Esto eliminará la base de datos.$(NC)"
	@read -p "¿Estás seguro? [y/N] " confirm && [ "$$confirm" = "y" ]
	docker-compose down -v
	@echo "$(GREEN)Volúmenes eliminados.$(NC)"

install: build up ## Instala y arranca el proyecto completo
	@echo "$(GREEN)Esperando a que MySQL esté listo...$(NC)"
	@sleep 10
	@echo "$(GREEN)¡Instalación completada!$(NC)"

update: ## Actualiza la aplicación (rebuild + restart)
	@echo "$(YELLOW)Actualizando aplicación...$(NC)"
	docker-compose build --no-cache php
	docker-compose up -d
	@echo "$(GREEN)¡Actualización completada!$(NC)"

# Alias útiles
start: up
stop: down
