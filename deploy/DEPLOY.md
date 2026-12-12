# Deploying Asset IQ on assetiq.co.ke

Asset IQ runs as one site with three parts:

| URL | Folder on the server | What it is |
|---|---|---|
| `https://assetiq.co.ke/` | `/var/www/assetiq/index.html` + `site/` | Landing page and virtual tour for clients |
| `https://assetiq.co.ke/pms/` | `/var/www/assetiq/pms` | The office (PMS) |
| `https://assetiq.co.ke/portal/` | `/var/www/assetiq/portal` | The resident app for tenants and owners |

The server is Ubuntu with Apache, running PHP 8.3 through PHP-FPM, plus MySQL or MariaDB.

---

## 1. Get the code (a git checkout of this repo)

```bash
cd /var/www/assetiq
git status            # "fatal: not a git repository"? then follow 1b
```

### 1a. It is already a git checkout

```bash
cd /var/www/assetiq && git pull origin main
```

### 1b. The folders were copied by hand

Replace them with a checkout, and keep your two config files:

```bash
cp /var/www/assetiq/pms/config/config.php    /root/assetiq-pms-config.php
cp /var/www/assetiq/portal/config/config.php /root/assetiq-portal-config.php
cd /var/www && mv assetiq assetiq.old
git clone https://github.com/AlfaZeroh1/assetiq.git assetiq
cp /root/assetiq-pms-config.php    /var/www/assetiq/pms/config/config.php
cp /root/assetiq-portal-config.php /var/www/assetiq/portal/config/config.php
cp -a /var/www/assetiq.old/pms/uploads/. /var/www/assetiq/pms/uploads/ 2>/dev/null || true
```

The config files are listed in `.gitignore`, so later `git pull`s never overwrite them.

## 2. Check both config files

`pms/config/config.php` and `portal/config/config.php` must agree on these:

```php
'pms_url'    => 'https://assetiq.co.ke/pms',
'portal_url' => 'https://assetiq.co.ke/portal',
'env'        => 'production',
'key'        => '…the SAME long secret in both files…',
'db'         => [… the SAME database in both …],
```

The portal must also use the PMS uploads folder:

```php
'uploads' => ['dir' => __DIR__ . '/../../pms/uploads', …],
```

## 3. Permissions

```bash
cd /var/www/assetiq
chown -R www-data:www-data pms/uploads pms/storage
find pms/uploads pms/storage -type d -exec chmod 775 {} \;
chmod 640 pms/config/config.php portal/config/config.php && chgrp www-data pms/config/config.php portal/config/config.php
```

## 4. Apache site

```bash
cp /var/www/assetiq/deploy/assetiq.co.ke.conf /etc/apache2/sites-available/assetiq.co.ke.conf
a2enmod rewrite headers proxy_fcgi setenvif deflate
a2ensite assetiq.co.ke.conf
ls /run/php/                       # php8.3-fpm.sock must be there
apache2ctl configtest && systemctl reload apache2
```

## 5. HTTPS (Let's Encrypt)

```bash
dig +short assetiq.co.ke && dig +short www.assetiq.co.ke     # both must show this server's IP
certbot --apache -d assetiq.co.ke -d www.assetiq.co.ke --redirect
systemctl reload apache2
```

Certbot writes `assetiq.co.ke-le-ssl.conf` and renews the certificate by itself.

## 6. Scheduled jobs

```bash
crontab -u www-data -e
```

Add this line:

```cron
*/5 * * * * php /var/www/assetiq/pms/cron.php >> /var/www/assetiq/pms/storage/logs/cron.log 2>&1
```

## 7. Check

```bash
curl -sI https://assetiq.co.ke/ | head -1                              # 200
curl -sI https://assetiq.co.ke/pms/login.php | head -1                 # 200
curl -sI https://assetiq.co.ke/portal/login.php | head -1              # 200
curl -sI https://assetiq.co.ke/pms/config/config.php | head -1         # 403
curl -sI https://assetiq.co.ke/.git/config | head -1                   # 403 or 404
tail -n 50 /var/log/apache2/assetiq_error.log
```

## 8. Payment callbacks (when going live)

Register these URLs in the Daraja portal, or use **Setup → Connections → Register URLs** in the PMS:

| Provider | Callback URL |
|---|---|
| M-Pesa confirmation | `https://assetiq.co.ke/pms/webhooks/mpesa.php?action=confirm&i=mpesa_main` |
| M-Pesa validation | `https://assetiq.co.ke/pms/webhooks/mpesa.php?action=validate&i=mpesa_main` |
| M-Pesa STK result | `https://assetiq.co.ke/pms/webhooks/mpesa.php?action=stk&i=mpesa_main` |
| Stripe | `https://assetiq.co.ke/pms/webhooks/stripe.php?i=stripe_main` |

## Updating later

```bash
cd /var/www/assetiq && git pull origin main && systemctl reload php8.3-fpm
```

## Demo data

`php pms/database/install.php` (without `--no-demo`) loads the demo portfolio used in the virtual tour. That is handy for live demos. Before a real client's data goes in, start clean:

```bash
php /var/www/assetiq/pms/database/install.php --fresh --no-demo
```

**This deletes everything in the database.** Then sign in as `admin` and change the password straight away.
