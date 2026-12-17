#!/bin/bash
set -e
SRC="$(cd "$(dirname "$0")" && pwd)"
DEST="/Applications/XAMPP/xamppfiles/htdocs/pos_twins_api"
echo "Sync $SRC -> $DEST"
sudo rsync -a --delete --exclude='.git' --exclude='uploads' --exclude='SETUP_XAMPP.command' --exclude='setup_xampp_mac.sh' --exclude='SYNC_TO_HTDOCS.command' "$SRC/" "$DEST/"
sudo mkdir -p "$DEST/uploads/products" "$DEST/uploads/logo"
sudo chmod -R a+rX "$DEST"
sudo chmod -R a+rwX "$DEST/uploads"
echo "Running migrate_sell_units.sql ..."
/Applications/XAMPP/xamppfiles/bin/mysql -u root < "$SRC/migrate_sell_units.sql"
echo "DONE. Test: http://localhost/pos_twins_api/products/GetAll.php"
read -n 1 -s -r -p "Tekan tombol untuk menutup..."
echo
