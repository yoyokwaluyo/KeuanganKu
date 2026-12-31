#!/bin/bash

set -e

# ==========================================
# MyCashflow - Full Deployment Script
# ==========================================

PROJECT_DIR="$HOME/Docker/keuangan-ku"
ZIP_NAME="keuanganku-deploy.zip"
STAGING_DIR="$PROJECT_DIR/.deploy-staging"

echo "=========================================="
echo " MyCashflow Full Deployment"
echo "=========================================="

cd "$PROJECT_DIR"

# 1. Install production dependencies
echo ""
echo "[1/5] Installing production dependencies..."

composer install --no-dev --optimize-autoloader

# 2. Build frontend
echo ""
echo "[2/5] Building frontend assets..."

npm run build

# Pastikan hasil build tersedia
if [ ! -f "public/build/manifest.json" ]; then
    echo "ERROR: public/build/manifest.json tidak ditemukan."
    exit 1
fi

# 3. Prepare staging directory
echo ""
echo "[3/5] Preparing deployment files..."

rm -rf "$STAGING_DIR"
mkdir -p "$STAGING_DIR"

for DIR in app bootstrap config database resources routes vendor; do
    if [ ! -d "$DIR" ]; then
        echo "ERROR: Folder $DIR tidak ditemukan."
        exit 1
    fi

    rsync -a "$DIR/" "$STAGING_DIR/$DIR/"
done

# Copy build assets dari public/build ke root/build
mkdir -p "$STAGING_DIR/build"
rsync -a public/build/ "$STAGING_DIR/build/"

# Copy Laravel root files
cp artisan "$STAGING_DIR/"
cp composer.json "$STAGING_DIR/"
cp composer.lock "$STAGING_DIR/"

# 4. Create deployment ZIP
echo ""
echo "[4/5] Creating deployment ZIP..."

rm -f "$ZIP_NAME"

cd "$STAGING_DIR"

zip -qr "$PROJECT_DIR/$ZIP_NAME" . \
    -x "*.DS_Store" "*/.DS_Store"

cd "$PROJECT_DIR"

# 5. Cleanup staging
echo ""
echo "[5/5] Cleaning temporary files..."

rm -rf "$STAGING_DIR"

echo ""
echo "=========================================="
echo " Deployment package successfully created!"
echo "=========================================="

ls -lh "$ZIP_NAME"

echo ""
echo "File: $PROJECT_DIR/$ZIP_NAME"
echo ""
echo "Upload ZIP ke htdocs InfinityFree"
echo "Extract langsung di dalam htdocs."
echo ""