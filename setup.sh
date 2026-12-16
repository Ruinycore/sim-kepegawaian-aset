#!/usr/bin/env bash
# Setup lingkungan SIM Kepegawaian & Aset di VM Muse (Ubuntu 24.04).
# Idempotent: aman dijalankan ulang, termasuk setelah VM diganti
# (direktori sistem hilang, ~/workspace persisten).
set -euo pipefail

PROYEK_DIR="${PROYEK_DIR:-$HOME/workspace/sim-kepegawaian-aset}"
MYSQL_HOME="$HOME/workspace/.mysql-sim"
MYSQL_DATA="$MYSQL_HOME/data"
MYSQL_RUN="/tmp/mysql-sim"
MYSQL_PORT="${MYSQL_PORT:-3306}"
DB_NAME="sim_kepegawaian"
DB_USER="sim"

echo "==> 1. PHP 8.3 + ekstensi + MySQL (bawaan Ubuntu 24.04, tanpa PPA)"
if ! command -v php >/dev/null || ! command -v mysqld >/dev/null; then
  export DEBIAN_FRONTEND=noninteractive
  # apt-get update hanya bila daftar paket belum ada (hemat waktu di VM yang sama)
  ls /var/lib/apt/lists/*_Packages >/dev/null 2>&1 || apt-get update
  apt-get install -y php-cli php-mysql php-mbstring php-xml php-curl \
    php-zip php-gd php-bcmath php-intl php-opcache php-sqlite3 \
    mysql-server unzip git
fi
php -v | head -n 1
for ext in pdo_mysql mbstring xml curl zip gd bcmath intl fileinfo exif; do
  php -m | grep -qix "$ext" || { echo "Ekstensi PHP kurang: $ext"; exit 1; }
done
echo "    Semua ekstensi wajib ada."

echo "==> 2. Composer (disimpan di workspace agar persisten)"
TOOLS_DIR="$HOME/workspace/.tools"
mkdir -p "$TOOLS_DIR"
if [ ! -f "$TOOLS_DIR/composer.phar" ]; then
  curl -sS https://getcomposer.org/installer | php -- \
    --install-dir="$TOOLS_DIR" --filename=composer.phar
fi
php "$TOOLS_DIR/composer.phar" -V

echo "==> 3. MySQL dengan datadir di workspace (persisten)"
mkdir -p "$MYSQL_HOME" "$MYSQL_RUN"
# Kata sandi dibuat acak sekali, hanya disimpan lokal (chmod 600).
if [ ! -f "$MYSQL_HOME/db_password" ]; then
  (umask 077; openssl rand -hex 16 > "$MYSQL_HOME/db_password")
fi
DB_PASS="$(cat "$MYSQL_HOME/db_password")"

# --no-defaults WAJIB: config bawaan Ubuntu memaksa user=mysql, sedangkan
# datadir di workspace tidak bisa di-chown ke user itu (init gagal:
# "Can't change data directory owner to mysql", terverifikasi 16 Des 2026).
MYSQL_OPTS=(--no-defaults --user="$(id -un)" --datadir="$MYSQL_DATA"
  --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
  --secure-file-priv="" --tmpdir="$MYSQL_RUN")

if [ ! -d "$MYSQL_DATA/mysql" ]; then
  mkdir -p "$MYSQL_DATA"
  rm -rf "${MYSQL_DATA:?}/"*   # bersihkan sisa init yang gagal
  mysqld "${MYSQL_OPTS[@]}" --initialize-insecure
fi

if ! mysqladmin --socket="$MYSQL_RUN/mysql.sock" ping >/dev/null 2>&1; then
  mysqld "${MYSQL_OPTS[@]}" \
    --socket="$MYSQL_RUN/mysql.sock" --pid-file="$MYSQL_RUN/mysql.pid" \
    --port="$MYSQL_PORT" --bind-address=127.0.0.1 --mysqlx=OFF \
    --log-error="$MYSQL_RUN/error.log" &
  for _ in $(seq 1 60); do
    mysqladmin --socket="$MYSQL_RUN/mysql.sock" ping >/dev/null 2>&1 && break
    sleep 1
  done
fi
mysqladmin --socket="$MYSQL_RUN/mysql.sock" ping

mysql --socket="$MYSQL_RUN/mysql.sock" -u root <<SQL
CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON $DB_NAME.* TO '$DB_USER'@'127.0.0.1';
GRANT ALL PRIVILEGES ON $DB_NAME.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
echo "    Database $DB_NAME siap di 127.0.0.1:$MYSQL_PORT"

echo "==> 4. Nilai .env proyek (tulis manual / periksa, jangan commit)"
cat <<ENV
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=$MYSQL_PORT
DB_DATABASE=$DB_NAME
DB_USERNAME=$DB_USER
DB_PASSWORD=<isi dari $MYSQL_HOME/db_password>
ENV

if [ -d "$PROYEK_DIR" ]; then
  echo "==> 5. Migrasi + seed (bukti bisa dibangun ulang dari nol)"
  (cd "$PROYEK_DIR" && php artisan migrate --force)
fi

echo "Selesai. Jalankan aplikasi: cd $PROYEK_DIR && php artisan serve --host=0.0.0.0 --port=8000"
