#!/bin/bash

# Translation Management Service - Quick Start Script
# This script automates the initial setup

echo "🚀 Starting Translation Management Service Setup..."
echo ""

# Check if .env exists
if [ ! -f .env ]; then
    echo "📝 Creating .env file from .env.example..."
    cp .env.example .env
    echo "✅ .env file created"
else
    echo "⚠️  .env file already exists, skipping..."
fi

echo ""
echo "📦 Installing Composer dependencies..."
composer install

echo ""
echo "🔑 Generating application key..."
php artisan key:generate

echo ""
echo "🗄️  Running database migrations..."
php artisan migrate --force

echo ""
echo "📊 Publishing Sanctum migrations..."
php artisan migrate --force

echo ""
echo "🌱 Seeding database with 100,000 translations..."
php artisan translations:seed 100000

echo ""
echo "✅ Setup complete!"
echo ""
echo "📚 Available commands:"
echo "  - php artisan serve              # Start development server"
echo "  - php artisan test               # Run tests"
echo "  - php artisan translations:seed  # Seed more translations"
echo ""
echo "🌐 API will be available at: http://localhost:8000/api"
echo "📖 Documentation: See README.md"
