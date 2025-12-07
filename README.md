# LMS Santé Pro - Development Setup Guide

Quick guide to get the Laravel React LMS project running in development mode.

## Prerequisites

- Docker & Docker Compose
- PHP 8.3+
- Composer
- Node.js 18+ & npm
- Git

## Quick Start (5 minutes)

### 1. Start Docker Services

```bash
# Navigate to the mnbd folder
cd mnbd

# Copy environment file
cp .env.example .env

# Start MySQL, Redis, and Minio
docker-compose up -d

# Verify all services are running
docker-compose ps
```

**Services started:**
- MySQL: `localhost:3306`
- Redis: `localhost:6379`
- Minio API: `localhost:9000`
- Minio Console: `localhost:9001`

### 2. Configure Application

```bash
# Go back to project root
cd ..

# Copy Laravel environment file
cp .env.example .env

# Edit .env and update these values to match Docker services:
# DB_HOST=127.0.0.1  (or 'mysql' if app runs in Docker)
# DB_DATABASE=lms_sante_pro
# DB_USERNAME=lms_user
# DB_PASSWORD=lms_password_2025
# REDIS_HOST=127.0.0.1  (or 'redis' if app runs in Docker)
# REDIS_PASSWORD=redis_password_2025
# AWS_ENDPOINT=http://127.0.0.1:9000  (or 'http://minio:9000' if app runs in Docker)
```

### 3. Install & Setup Application

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install

# Generate application key
php artisan key:generate

# Run database migrations
php artisan migrate

# Seed database with roles and initial data (optional)
php artisan db:seed
```

### 4. Start Development Servers

**Option A: Using Composer Script (Recommended)**
```bash
composer dev
```
This starts all servers concurrently:
- Laravel (http://localhost:8000)
- Queue worker
- Log viewer (Pail)
- Vite dev server (http://localhost:3000)

**Option B: Manual (Separate Terminals)**
```bash
# Terminal 1: Laravel server
php artisan serve

# Terminal 2: Queue worker
php artisan queue:listen

# Terminal 3: Real-time logs
php artisan pail

# Terminal 4: Vite dev server
npm run dev
```

### 5. Access the Application

Open your browser: **http://localhost:8000**

## Default Credentials

After seeding, you can log in with:

- **Super Admin:**
  - Email: Create via `/register` or check seeders
  - Role: Super Administrator

## Available Commands

### Docker Management
```bash
# Start services
docker-compose up -d

# Stop services
docker-compose down

# View logs
docker-compose logs -f [service_name]

# Restart a service
docker-compose restart [service_name]

# Stop and remove volumes (clean slate)
docker-compose down -v
```

### Development
```bash
# Run all dev servers
composer dev

# Run with SSR support
composer dev:ssr

# Run tests
composer test

# Code quality check (lint + type-check + tests)
composer verify
```

### Database
```bash
# Fresh migration
php artisan migrate:fresh

# Fresh migration with seed
php artisan migrate:fresh --seed

# Seed specific seeder
php artisan db:seed --class=RoleSeeder
```

### Frontend
```bash
# Development server
npm run dev

# Build for production
npm run build

# Build with SSR
npm run build:ssr

# Lint JavaScript/TypeScript
npm run lint

# Format code
npm run format

# Type checking
npm run types
```

## Accessing Docker Services

### MySQL
```bash
# Using Docker
docker exec -it lms_mysql mysql -u lms_user -p

# Using local MySQL client
mysql -h 127.0.0.1 -P 3306 -u lms_user -p
# Password: lms_password_2025
```

### Redis
```bash
# Using Docker
docker exec -it lms_redis redis-cli -a redis_password_2025

# Using local Redis client
redis-cli -h 127.0.0.1 -p 6379 -a redis_password_2025
```

### Minio Console
Open browser: **http://localhost:9001**
- Username: `minioadmin`
- Password: `minioadmin123`

**Buckets created automatically:**
- `local` - Default storage
- `documents` - Course documents
- `videos` - Training videos
- `certificates` - Generated certificates
- `exports` - RGPD exports

## Testing Features

### 1. Authentication
- Register: http://localhost:8000/register
- Login: http://localhost:8000/login
- Password reset: http://localhost:8000/forgot-password

### 2. Main Features
- **Formations:** http://localhost:8000/formations
- **Quizzes:** http://localhost:8000/quiz
- **User Settings:** http://localhost:8000/settings
- **Admin Panel:** http://localhost:8000/admin (requires admin role)

### 3. Run Automated Tests
```bash
# All tests
composer test

# Specific test
php artisan test --filter=QuizTest
```

## Troubleshooting

### Services won't start
```bash
# Check if ports are already in use
lsof -i :3306  # MySQL
lsof -i :6379  # Redis
lsof -i :9000  # Minio

# View Docker logs
docker-compose logs
```

### Database connection failed
```bash
# Verify MySQL is running
docker-compose ps mysql

# Check MySQL logs
docker-compose logs mysql

# Ensure .env has correct credentials
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lms_sante_pro
DB_USERNAME=lms_user
DB_PASSWORD=lms_password_2025
```

### Redis connection failed
```bash
# Verify Redis is running
docker-compose ps redis

# Test connection
redis-cli -h 127.0.0.1 -p 6379 -a redis_password_2025 ping
# Should return: PONG
```

### Minio/S3 errors
```bash
# Verify Minio is running
docker-compose ps minio

# Check if buckets exist
docker-compose logs minio-setup

# Verify .env settings
AWS_ENDPOINT=http://127.0.0.1:9000
AWS_USE_PATH_STYLE_ENDPOINT=true
```

### Vite not hot-reloading
```bash
# Ensure port 3000 is available
lsof -i :3000

# Check Vite config in .env
VITE_HOT_HOST=localhost
VITE_HOT_PORT=3000
VITE_HOT_PROTOCOL=ws
```

### Permission errors
```bash
# Seed roles
php artisan db:seed --class=RoleSeeder

# Clear cache
php artisan cache:clear
php artisan config:clear
```

## Clean Restart

If you need to start fresh:

```bash
# Stop Docker services and remove volumes
docker-compose down -v

# Start services again
docker-compose up -d

# Reset database
php artisan migrate:fresh --seed

# Clear all caches
php artisan optimize:clear
```

## Project Structure

```
laravel_react_tancou_mnbd/
├── app/                    # Backend logic
│   ├── Http/Controllers/  # Controllers
│   ├── Models/            # Eloquent models
│   └── Services/          # Business logic
├── resources/
│   ├── js/                # React frontend
│   │   ├── pages/         # Inertia pages
│   │   ├── components/    # React components
│   │   └── layouts/       # Layout components
│   └── css/               # Styles (Tailwind)
├── database/
│   ├── migrations/        # Database migrations
│   └── seeders/           # Database seeders
├── routes/
│   └── web.php            # Application routes
└──── README.md            # This file
```


## Tech Stack

- **Backend:** Laravel 12, PHP 8.3+
- **Frontend:** React 19, TypeScript, Inertia.js v2
- **Styling:** Tailwind CSS 4, shadcn/ui
- **Build Tool:** Vite 7
- **Database:** MySQL 8.0
- **Cache/Sessions:** Redis 7
- **Storage:** Minio (S3-compatible)
- **Testing:** Pest PHP

## Support

For issues or questions:
1. Check documentation in `docs/` folder
2. Review this README
3. Check Docker logs: `docker-compose logs`
4. Check Laravel logs: `storage/logs/laravel.log`

---


Pour toute autre question : mnbdpro@gmail.com!

--- 


## Logs

login: mnbdpro@gmail.com
password: MKNLNir@Q3bRK
