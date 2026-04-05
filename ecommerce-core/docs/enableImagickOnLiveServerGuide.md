# Reference Guide: Enabling Imagick on DirectAdmin Servers

**Goal:** Enable the PHP `imagick` extension and the underlying `ImageMagick` library for WordPress, ensuring proper PDF support (Ghostscript) and resolving common "fallback to GD" issues.

### 1. Prerequisites (OS Level)

Before building, ensure the operating system has the required development libraries.

**For CentOS / AlmaLinux / CloudLinux / RHEL:**

```bash
yum install ImageMagick ImageMagick-devel ImageMagick-c++-devel ghostscript libtool -y
```

**For Ubuntu / Debian:**

```bash
apt-get install libmagickwand-dev ghostscript libtool -y
```

---

### 2. Configure CustomBuild

Navigate to the CustomBuild directory and configure it to manage Imagick.

```bash
cd /usr/local/directadmin/custombuild
./build update
./build set imagick yes
```

_(Note: In some older versions of CustomBuild, the option might be named `php_imagick`. If the above fails, try `./build set php_imagick yes`)_

---

### 3. Build PHP (Crucial Step)

**Why?** CustomBuild only compiles extensions for PHP versions that _it installed_. If you enabled a new PHP version in `options.conf` but never ran the build, the Imagick installation will silently skip that version.

This ensures all binary paths (`/usr/local/phpXX`) are valid and ready.

```bash
./build php
```

_Note: This can take 10-20 minutes depending on server speed._

---

### 4. Build Imagick

This compiles the ImageMagick core library and the PHP extension (`imagick.so`) for every installed PHP version.

```bash
./build imagick
```

---

### 5. Finalize & Restart

Apply configuration changes and restart the web server/PHP processes.

```bash
./build php_extensions
```

---

### 6. Verify Installation

Check if the module is loaded in PHP CLI for your specific version (e.g., PHP 8.1, 8.4).

```bash
# Check default PHP
php -m | grep imagick

# Check specific version (adjust path as needed)
/usr/local/php81/bin/php -m | grep imagick
/usr/local/php84/bin/php -m | grep imagick
```

_Output should be: `imagick`_

---

### 7. Flush Caches (Required)

If your site uses Redis, Memcached, or any Object Cache, **you must flush it**. WordPress caches the "active image editor" status. Even after fixing the server, WordPress will remember the "GD" fallback until the cache is cleared.

**Via WP-CLI (if installed):**

```bash
wp cache flush
```

**Via Redis CLI:**

```bash
redis-cli flushall
```

**Or via WordPress Admin:**

- Go to your caching plugin settings (Redis Object Cache / LiteSpeed Cache) and click **"Flush All"**.

---

### 8. Validation

1.  Go to WordPress Admin.
2.  Navigate to **Tools > Site Health > Info**.
3.  Expand **Media Handling**.
4.  **Active editor resource** should be: `WP_Image_Editor_Imagick`.
