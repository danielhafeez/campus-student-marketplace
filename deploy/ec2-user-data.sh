#!/bin/bash
# =====================================================================
# Campus Student Marketplace - EC2 bootstrap script (Amazon Linux 2023)
#
# Paste this whole file into: EC2 > Launch instance > Advanced details > User data
# It runs once, as root, on the instance's first boot.
#
# FILL IN THE 5 VALUES BELOW BEFORE PASTING.
# Progress log on the instance: sudo cat /var/log/marketplace-setup.log
# =====================================================================

REPO_URL="https://github.com/YOUR_GITHUB_USERNAME/campus-student-marketplace.git"
DB_HOST="campus-db.xxxxxxxxxxxx.us-east-1.rds.amazonaws.com"   # RDS endpoint
DB_USER="admin"                                                  # RDS master username
DB_PASS="CHANGE_ME"                                              # RDS master password
S3_BUCKET="campus-marketplace-images-yourname"                   # S3 bucket name
AWS_REGION="us-east-1"

# ---------------------------------------------------------------------
# The log contains the DB password (set -x), so only root may read it
install -m 600 /dev/null /var/log/marketplace-setup.log
exec > >(tee -a /var/log/marketplace-setup.log) 2>&1
set -euxo pipefail
export HOME=/root COMPOSER_ALLOW_SUPERUSER=1

# 1. Web server, PHP and MySQL client
dnf update -y
dnf install -y httpd php php-cli php-mysqlnd php-mbstring php-xml php-gd git unzip mariadb105

# 2. Composer (PHP package manager, used to install the AWS SDK)
php -r "copy('https://getcomposer.org/installer', '/tmp/composer-setup.php');"
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer

# 3. Application code from GitHub
rm -rf /var/www/html/*
git clone "$REPO_URL" /var/www/html
cd /var/www/html
composer install --no-dev --optimize-autoloader --no-interaction

# 4. App configuration (kept out of git)
cat > /var/www/html/config/config.php <<EOF
<?php
return [
    'db_host'    => '${DB_HOST}',
    'db_name'    => 'campus_marketplace',
    'db_user'    => '${DB_USER}',
    'db_pass'    => '${DB_PASS}',
    'aws_region' => '${AWS_REGION}',
    's3_bucket'  => '${S3_BUCKET}',
];
EOF
chmod 640 /var/www/html/config/config.php

# 5. Create tables in RDS (only if they don't exist yet).
#    Done with PHP's own MySQL driver, which supports MySQL 8.4's default
#    caching_sha2_password login (the MariaDB command-line client may not).
env DB_HOST="$DB_HOST" DB_USER="$DB_USER" DB_PASS="$DB_PASS" php -r '
$pdo = new PDO("mysql:host=" . getenv("DB_HOST"), getenv("DB_USER"), getenv("DB_PASS"),
               [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($pdo->query("SHOW DATABASES LIKE \"campus_marketplace\"")->fetch()) {
    echo "Database already exists, skipping import\n";
} else {
    $pdo->exec(file_get_contents("/var/www/html/database.sql"));
    echo "Database schema imported\n";
}'

# 6. Block web access to files that must not be public
cat > /etc/httpd/conf.d/marketplace.conf <<'EOF'
<DirectoryMatch "^/var/www/html/(\.git|vendor|config|deploy|docs)(/|$)">
    Require all denied
</DirectoryMatch>
<FilesMatch "\.(sql|json|lock|md|sh)$">
    Require all denied
</FilesMatch>
EOF

# 7. Permissions and start services
chown -R apache:apache /var/www/html
systemctl enable --now php-fpm httpd
systemctl restart php-fpm httpd

echo "=== Marketplace setup complete ==="
