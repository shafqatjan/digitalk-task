# Translation Management Service - Windows Setup Script
# This script automates the initial setup

Write-Host "🚀 Starting Translation Management Service Setup..." -ForegroundColor Green
Write-Host ""

# Check if .env exists
if (!(Test-Path .env)) {
    Write-Host "📝 Creating .env file from .env.example..." -ForegroundColor Yellow
    Copy-Item .env.example .env
    Write-Host "✅ .env file created" -ForegroundColor Green
} else {
    Write-Host "⚠️  .env file already exists, skipping..." -ForegroundColor Yellow
}

Write-Host ""
Write-Host "📦 Installing Composer dependencies..." -ForegroundColor Yellow
composer install

Write-Host ""
Write-Host "🔑 Generating application key..." -ForegroundColor Yellow
php artisan key:generate

Write-Host ""
Write-Host "🗄️  Running database migrations..." -ForegroundColor Yellow
php artisan migrate --force

Write-Host ""
Write-Host "📊 Publishing Sanctum migrations..." -ForegroundColor Yellow
php artisan migrate --force

Write-Host ""
Write-Host "🌱 Seeding database with 100,000 translations..." -ForegroundColor Yellow
php artisan translations:seed 100000

Write-Host ""
Write-Host "✅ Setup complete!" -ForegroundColor Green
Write-Host ""
Write-Host "📚 Available commands:" -ForegroundColor Cyan
Write-Host "  - php artisan serve              # Start development server"
Write-Host "  - php artisan test               # Run tests"
Write-Host "  - php artisan translations:seed  # Seed more translations"
Write-Host ""
Write-Host "🌐 API will be available at: http://localhost:8000/api" -ForegroundColor Green
Write-Host "📖 Documentation: See README.md" -ForegroundColor Cyan
