# SafeCore Safety Academy LMS — Deployment Guide

## Quick Start

1. Upload all project files to your server (cPanel File Manager, FTP, or SSH)
2. Point your domain's document root to the project folder
3. Ensure the `data/` and `uploads/` directories are writable (chmod 755)
4. Open your browser and log in as admin (see credentials below)
5. Visit `/install.php` to verify server requirements and create missing directories

---

## Default Admin Credentials

| Field    | Value                      |
|----------|----------------------------|
| Email    | admin@safecore.academy     |
| Password | Admin@123                  |

**Change this password immediately after your first login** via Admin → Profile.

---

## Server Requirements

### Required

| Requirement       | Minimum Version | Notes                                       |
|-------------------|----------------|---------------------------------------------|
| PHP               | 8.2+           | PHP 8.2 or higher                           |
| php-json          | bundled        | JSON encode/decode                          |
| php-mbstring      | any            | Multibyte string functions                  |
| php-curl          | any            | HTTP requests (translation API)             |
| php-fileinfo      | any            | File MIME-type validation for uploads       |
| php-zip           | any            | PPTX file parsing                           |
| php-gd            | any            | Slide image generation (GD library)         |
| php-dom           | bundled        | PPTX XML parsing                            |
| php-libxml        | bundled        | XML support                                 |
| php-session       | bundled        | User sessions                               |
| php-openssl       | any            | CSRF tokens, secure random bytes            |
| Apache mod_rewrite| any            | Clean URL routing via .htaccess             |

### Optional (for TTS / Audio Narration)

| Requirement | Notes                                                       |
|-------------|-------------------------------------------------------------|
| python3     | Version 3.7+ recommended                                    |
| edge-tts    | Python package — `pip install edge-tts`                     |
| shell_exec()| Must NOT be in PHP's `disable_functions`                    |
| proc_open() | Optional — improves TTS streaming performance               |

### Optional (for PPT-to-Image Conversion)

| Requirement  | Notes                                                      |
|--------------|------------------------------------------------------------|
| LibreOffice  | Converts uploaded `.pptx` files to PDF                     |
| poppler-utils| Provides `pdftoppm` to convert PDF pages to PNG images     |

> **Without LibreOffice:** Uploaded PPTX slides are rendered as text-based images using PHP GD. All other features work normally.

---

## Installation on cPanel (Shared Hosting)

### Step 1 — Upload Files

Upload the entire project folder to your server. You can use cPanel File Manager or FTP.

### Step 2 — Set Document Root

In cPanel → Domains, set the document root for your domain to the project folder (e.g., `public_html/lms`).

### Step 3 — Set Directory Permissions

Make `data/` and `uploads/` writable:

```
chmod 755 data/
chmod 755 uploads/
chmod -R 755 uploads/
```

Or in cPanel File Manager, right-click each folder → Permissions → set to `755`.

### Step 4 — Enable mod_rewrite

Make sure Apache mod_rewrite is enabled. On most cPanel hosts it is already active.
The `.htaccess` file is included and routes all requests to `index.php`.

If you get 404 errors on every page except the homepage, check that:
- `AllowOverride All` is set for your document root in Apache config (ask hosting support)
- The `.htaccess` file was uploaded (it may be hidden — enable "Show Hidden Files" in cPanel)

### Step 5 — Install edge-tts (Optional, for TTS)

**Via SSH:**
```bash
pip3 install edge-tts --upgrade
```

**Via cPanel Python App (if SSH is unavailable):**
Use the built-in TTS installer at `/install_edge_tts.php` (admin login required).

### Step 6 — Run the Setup Check

Visit `/install.php` (admin login required) to:
- Verify all PHP extensions are loaded
- Check python3/edge-tts/LibreOffice availability
- Create any missing upload directories in one click

---

## Installation on VPS / Dedicated Server (Ubuntu/Debian)

```bash
# Install PHP 8.2 and required extensions
apt install php8.2 php8.2-curl php8.2-mbstring php8.2-zip php8.2-gd php8.2-dom php8.2-fileinfo

# Install Apache + mod_rewrite
apt install apache2
a2enmod rewrite
systemctl restart apache2

# Optional: LibreOffice + poppler for PPT-to-image
apt install libreoffice poppler-utils

# Optional: Python3 + edge-tts for TTS narration
apt install python3 python3-pip
pip3 install edge-tts

# Set permissions
chmod 755 data/ uploads/
chown -R www-data:www-data data/ uploads/
```

Set `AllowOverride All` in your Apache vhost config:
```apache
<Directory /var/www/html/your-project>
    AllowOverride All
</Directory>
```

---

## SITE_URL Setting

In `config.php` the constant `SITE_URL` is defined as an empty string:

```php
define('SITE_URL', '');
```

This constant is currently a placeholder — it is defined but not yet referenced in
view URLs (which use PHP's root-relative paths such as `/auth/login` and `/uploads/...`).
You **do not need to change it** for a standard root-level deployment.

## Sub-Directory Installation (Not Supported)

The LMS is designed to run at the **root of a domain or subdomain**
(e.g., `https://lms.example.com/` or `https://example.com/`).

It does **not** support sub-directory installs
(e.g., `https://example.com/lms/`) because all internal URLs are root-relative
(`/auth/login`, `/uploads/avatars/...`, etc.) — there are hundreds of such URLs
spread across the views, and there is no single `SITE_URL` prefix mechanism wired
into them yet.

**Recommended approach:** Point a subdomain directly to the project folder in cPanel:
- Create a subdomain, e.g., `lms.example.com`
- Set its document root to your project folder

This avoids sub-directory issues entirely and gives the LMS a clean URL.

---

## Resetting the Admin Password

If you are locked out, edit `data/profiles.csv` directly and replace the
`password_hash` field for the admin row with a new bcrypt hash.

Generate a bcrypt hash via PHP CLI:
```bash
php -r "echo password_hash('YourNewPassword', PASSWORD_DEFAULT);"
```

Then paste the output into the `password_hash` column in `data/profiles.csv`.

---

## Data & File Storage

This LMS uses CSV flat-files instead of a database — no MySQL/PostgreSQL is needed.

| Path              | Purpose                                   |
|-------------------|-------------------------------------------|
| `data/`           | All CSV data files (users, courses, etc.) |
| `uploads/`        | All uploaded media files                  |
| `uploads/ppt/`    | Uploaded PowerPoint files                 |
| `uploads/ppt_data/`   | Extracted PPT JSON slide data         |
| `uploads/ppt_slides/` | Generated slide images               |
| `uploads/ppt_audio/`  | Generated TTS audio (PPT slides)     |
| `uploads/builder_slides/` | Slide Builder image renders      |
| `uploads/builder_audio/`  | Slide Builder TTS audio          |
| `uploads/avatars/`| User profile pictures                     |
| `uploads/pdfs/`   | Uploaded PDF resources                    |
| `uploads/cert-uploads/`   | Certificate logos and signatures  |

**To back up or migrate:** simply copy the `data/` and `uploads/` folders.

---

## PHP Configuration Recommendations

Add these to your `php.ini` or `.htaccess`:

```ini
upload_max_filesize = 50M
post_max_size = 55M
max_execution_time = 120
memory_limit = 256M
```

The application sets these via `ini_set()` in `config.php`, but server-level
limits (e.g., cPanel's PHP settings) may override them for file uploads.

---

## Security Notes

- The `data/` directory contains CSV files with user data and passwords.
  The `.htaccess` blocks direct access to `.csv` files, but also confirm
  your web server cannot serve `data/*.csv` directly.
- Change the default admin password immediately after deployment.
- Keep `data/` and `uploads/` outside the public web root if possible (requires
  updating `DATA_DIR` and `UPLOAD_DIR` in `config.php`).
- The `.htaccess` also blocks `.md`, `.toml`, `.lock`, `.nix`, `.ini` files.

---

## Troubleshooting

| Symptom                        | Likely Cause & Fix                                              |
|--------------------------------|-----------------------------------------------------------------|
| Blank page / 500 error         | PHP error — check server error log; missing PHP extension       |
| 404 on all pages               | mod_rewrite not enabled or .htaccess not uploaded               |
| File uploads fail              | `uploads/` not writable — set chmod 755                        |
| TTS audio not generating       | edge-tts not installed — run `/install_edge_tts.php`           |
| PPT slides show as text        | LibreOffice not installed — text fallback is used automatically |
| Session errors / login loops   | `data/sessions/` not writable — chmod 755 data/                |
| PPTX parsing fails             | php-zip extension missing                                       |

For a full environment health report, visit `/install.php` after logging in as admin.
