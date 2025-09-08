#!/bin/bash

# === CONFIG ===
PLUGIN_SLUG="basic-form-plugin"
ZIP_NAME="$PLUGIN_SLUG-release.zip"
BUILD_DIR="build"

# === CLEAN PREVIOUS BUILD ===
rm -rf "$BUILD_DIR" "$ZIP_NAME"

# === CREATE BUILD DIR ===
mkdir -p "$BUILD_DIR/$PLUGIN_SLUG"

# === COPY FILES (EXCLUDE JUNK) ===
rsync -av --exclude='.git' \
          --exclude='.idea' \
          --exclude='.vscode' \
          --exclude='node_modules' \
          --exclude='build' \
          --exclude='*.log' \
          --exclude='composer.lock' \
          --exclude='*.zip' \
          --exclude='build-release.sh' \
          ./ "$BUILD_DIR/$PLUGIN_SLUG/"

# === COMPOSER INSTALL (PROD ONLY) ===
cd "$BUILD_DIR/$PLUGIN_SLUG" || exit
composer install --no-dev --optimize-autoloader
cd - >/dev/null || exit

# === CREATE ZIP ===
cd "$BUILD_DIR" || exit
zip -r "../$ZIP_NAME" "$PLUGIN_SLUG"
cd - >/dev/null || exit

# === CLEAN PREVIOUS BUILD ===
rm -rf "$BUILD_DIR"

echo "✅ Done. Release zip created: $ZIP_NAME"
