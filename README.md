# RACIMA Tracker - Docker

Sistema de seguimiento de incidencias para el proyecto RACIMA, containerizado con Docker.

## Arquitectura

```
┌─────────────────────────────────────────────────────────────────┐
│                         Docker Network                          │
│                                                                 │
│  ┌─────────────┐    ┌─────────────┐    ┌─────────────────────┐ │
│  │   Nginx     │    │   PHP-FPM   │    │       MySQL         │ │
│  │   :8080     │───▶│   :9000     │───▶│       :3306         │ │
│  │  (Alpine)   │    │  (8.2-fpm)  │    │       (8.0)         │ │
│  └─────────────┘    └─────────────┘    └─────────────────────┘ │
│         │                  │                     │              │
│         │                  │                     │              │
│         ▼                  ▼                     ▼              │
│  ┌─────────────────────────────────────────────────────────────┐│
│  │                    Volúmenes                                ││
│  │  ./app ──────────▶ /var/www/html                           ││
│  │  mysql_data ─────▶ /var/lib/mysql                          ││
│  └─────────────────────────────────────────────────────────────┘│
│                                                                 │
│  ┌─────────────┐                                               │
│  │ phpMyAdmin  │  (Opcional - Administración BD)               │
│  │   :8081     │                                               │
│  └─────────────┘                                               │
└─────────────────────────────────────────────────────────────────┘
```

## Requisitos

- Docker 20.10+
- Docker Compose 2.0+

## Inicio Rápido

### 1. Clonar y configurar

```bash
# Clonar el repositorio
git clone <repositorio> racima-tracker
cd racima-tracker

# Copiar archivo de entorno
cp .env.example .env

# Editar variables si es necesario
nano .env
```

### 2. Iniciar

```bash
# Opción 1: Con Make (recomendado)
make install

# Opción 2: Con Docker Compose
docker-compose up -d --build
```

### 3. Acceder

| Servicio | URL | Credenciales |
|----------|-----|--------------|
| Aplicación | http://localhost:8080 | admin / admin123 |
| phpMyAdmin | http://localhost:8081 | root / rootpassword |

## Comandos Útiles

### Con Makefile

```bash
make help          # Ver todos los comandos disponibles
make up            # Iniciar contenedores
make down          # Detener contenedores
make restart       # Reiniciar contenedores
make logs          # Ver logs de todos los servicios
make logs-php      # Ver logs de PHP
make shell         # Abrir shell en contenedor PHP
make mysql         # Abrir consola MySQL
make clean         # Eliminar todo (¡cuidado!)
```

### Con Docker Compose

```bash
# Iniciar
docker-compose up -d

# Detener
docker-compose down

# Ver logs
docker-compose logs -f

# Reconstruir
docker-compose build --no-cache

# Shell en PHP
docker-compose exec php bash

# Shell en MySQL
docker-compose exec mysql mysql -u root -p
```

## Estructura de Archivos

```
racima-docker/
├── app/                      # Código de la aplicación
│   ├── api/
│   ├── assets/
│   ├── classes/
│   ├── config/
│   ├── includes/
│   ├── uploads/
│   └── *.php
├── docker/
│   ├── mysql/
│   │   └── init.sql         # Script de inicialización BD
│   ├── nginx/
│   │   └── default.conf     # Configuración Nginx
│   └── php/
│       ├── Dockerfile       # Imagen PHP personalizada
│       └── php.ini          # Configuración PHP
├── .env.example             # Variables de entorno ejemplo
├── .gitignore
├── docker-compose.yml       # Definición de servicios
├── Makefile                 # Comandos útiles
└── README.md
```

## Configuración

### Variables de Entorno (.env)

```env
# MySQL
MYSQL_ROOT_PASSWORD=rootpassword123
MYSQL_DATABASE=racima_tracker
MYSQL_USER=racima_user
MYSQL_PASSWORD=racima_password_segura

# Aplicación
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost:8080
```

### Puertos

| Servicio | Puerto Host | Puerto Container |
|----------|-------------|------------------|
| Nginx | 8080 | 80 |
| phpMyAdmin | 8081 | 80 |
| MySQL | 3306 | 3306 |

Para cambiar los puertos, edita `docker-compose.yml`:

```yaml
ports:
  - "PUERTO_HOST:PUERTO_CONTAINER"
```

## Producción

Para desplegar en producción:

### 1. Ajustar variables de entorno

```env
APP_ENV=production
APP_DEBUG=false
MYSQL_ROOT_PASSWORD=<contraseña_muy_segura>
MYSQL_PASSWORD=<otra_contraseña_segura>
```

### 2. Modificar php.ini

```ini
display_errors = Off
display_startup_errors = Off
error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT
```

### 3. Eliminar phpMyAdmin

Comentar o eliminar el servicio `phpmyadmin` en `docker-compose.yml`.

### 4. Configurar HTTPS

Añadir certificados SSL y configurar Nginx para HTTPS.

### 5. Backups

Configurar backups automáticos del volumen MySQL:

```bash
# Backup manual
docker-compose exec mysql mysqldump -u root -p racima_tracker > backup.sql

# Restaurar
docker-compose exec -T mysql mysql -u root -p racima_tracker < backup.sql
```

## Solución de Problemas

### MySQL no arranca
```bash
# Ver logs
docker-compose logs mysql

# Eliminar volumen y reiniciar
docker-compose down -v
docker-compose up -d
```

### PHP no conecta a MySQL
```bash
# Verificar que MySQL está listo
docker-compose exec mysql mysqladmin ping -h localhost

# La aplicación tiene reintentos automáticos de conexión
```

### Permisos en uploads
```bash
# Arreglar permisos
docker-compose exec -u root php chown -R www-data:www-data /var/www/html/uploads
docker-compose exec -u root php chmod -R 755 /var/www/html/uploads
```

### Limpiar todo y empezar de nuevo
```bash
make clean
# o
docker-compose down -v --rmi local
docker-compose up -d --build
```

## Licencia

Desarrollado para uso interno del proyecto RACIMA.

---

**Versión**: 1.0.0  
**Docker**: Compose v3.8
