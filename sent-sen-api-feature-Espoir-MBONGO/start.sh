#!/bin/bash
set -e

# Sécurité : vérifier que PORT existe
if [ -z "$PORT" ]; then
  echo "❌ PORT is not set"
  exit 1
fi

echo " Checking JWT keys..."

mkdir -p config/jwt

if [ ! -f "config/jwt/private.pem" ]; then
    echo "Generating JWT keys..."
    openssl genrsa -out config/jwt/private.pem 4096
    openssl rsa -pubout -in config/jwt/private.pem -out config/jwt/public.pem
    chmod 600 config/jwt/private.pem
    chmod 644 config/jwt/public.pem
    echo "✅ JWT keys generated successfully"
else
    echo "✅ JWT keys already exist"
fi

echo "Starting PHP server on port $PORT..."
exec php -S 0.0.0.0:$PORT -t public
