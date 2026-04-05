# Production VPS Redis Object Cache Configuration Guide

This guide provides step-by-step instructions to configure Redis Object Cache on a production VPS using **DirectAdmin** and **LiteSpeed Web Server**, ensuring compatibility with our custom theme strategy.

---

## Phase 1: Install Redis Server (The Database)

You need to install the Redis software on your VPS operating system (likely AlmaLinux, CentOS, or Ubuntu).

1.  **SSH into your VPS** as `root`.
2.  **Install Redis** using your package manager:

    _If using AlmaLinux / CentOS / Rocky Linux (Most common with DirectAdmin):_

    ```bash
    yum install epel-release -y
    yum install redis -y
    ```

    _If using Ubuntu/Debian:_

    ```bash
    apt update
    apt install redis-server -y
    ```

3.  **Enable and Start Redis:**
    ```bash
    systemctl enable redis
    systemctl start redis
    ```

---

## Phase 2: Secure and Optimize Redis (Critical for Production)

Unlike your local Docker container which is isolated, your VPS Redis needs security and memory management to prevent data loss ("The Empty Cart" problem).

1.  **Edit the configuration file:**

    ```bash
    nano /etc/redis.conf
    ```

2.  **Configure Security:**
    - Find `requirepass` (might be commented out). Uncomment and set a strong password:
      ```conf
      requirepass your-very-strong-password-here
      ```
    - Find `bind`. Ensure it is bound to localhost only:
      ```conf
      bind 127.0.0.1
      ```

3.  **Configure Eviction Policy (Prevent Cart Loss):**
    - Find `maxmemory`. Set a limit appropriate for your server (e.g., `256mb` or `512mb`).
    - Find `maxmemory-policy`. Set it to `allkeys-lru` to delete old keys instead of erroring out.
      ```conf
      maxmemory 256mb
      maxmemory-policy allkeys-lru
      ```

4.  **Save and Exit** (Ctrl+O, Enter, Ctrl+X).
5.  **Restart Redis:**
    ```bash
    systemctl restart redis
    ```

---

## Phase 3: Install PhpRedis Extension via DirectAdmin

DirectAdmin uses a tool called **CustomBuild** to manage PHP extensions. Do **not** use `pecl` manually here; let DirectAdmin manage it so it survives PHP updates.

1.  **Navigate to CustomBuild:**
    ```bash
    cd /usr/local/directadmin/custombuild
    ```
2.  **Enable the Redis extension in configurations:**
    ```bash
    ./build set redis yes
    ```
3.  **Build the extension:**
    ```bash
    ./build php_redis
    ```
    _(This compiles the high-performance C-extension for all PHP versions installed on your server)._

---

## Phase 4: Configure WordPress on Production

Update your `custom-config.php` on the live server to use the local Redis credentials.

**Edit `app/custom-config.php`:**

Locate the `else` block (Production Environment) and ensure it matches this configuration:

```php
} else {
  /* ==================================
     PRODUCTION ENVIRONMENT (VPS)
     ================================== */

  /*  --- Debug settings --- */
  define('WP_DEBUG_DISPLAY', false);
  define('WP_DEBUG_LOG', false);
  define('SCRIPT_DEBUG', false);
  define('SAVEQUERIES', false);

  /*  --- Redis (Production) --- */
  // 1. Use 127.0.0.1 because Redis is on the same VPS
  define('WP_REDIS_HOST', '127.0.0.1');
  define('WP_REDIS_PORT', 6379);

  // 2. Add the password you created in Phase 2
  define('WP_REDIS_PASSWORD', 'your-very-strong-password-here');

  /**
   * OPTIONAL: Use separate Redis DB per site on VPS (0-15).
   * Useful if you want "Flush Cache" to only affect this site.
   */
  define('WP_REDIS_DATABASE', 0);

  /*  --- SMTP (Real) --- */
  // ... rest of your SMTP config ...
}
```

_Note: Ensure the global `WP_REDIS_CLIENT` is defined as `'phpredis'` and `WP_REDIS_IGNORED_GROUPS` are set correctly at the top of your config file._

---

## Phase 5: Important Note regarding LiteSpeed

Since you use **LiteSpeed Web Server**, you likely have the **LSCache (LiteSpeed Cache)** plugin installed.

1.  **Disable LSCache Object Cache:**
    Go to **LiteSpeed Cache > Cache > Object** in your WordPress Admin.
    Make sure **Object Cache** is turned **OFF**.
    _Reason: You cannot have two plugins trying to control the `object-cache.php` drop-in. Our custom theme logic relies on the "Redis Object Cache" plugin strategies._

2.  **Keep LSCache Page Cache:**
    You **SHOULD** keep the standard LiteSpeed Page Cache enabled. It works perfectly alongside Redis Object Cache.
    - **Redis Object Cache** handles internal PHP data queries (Menus, Categories, Transients).
    - **LiteSpeed Page Cache** handles full HTML page generation for guests.

---

## Summary of Verification

Once deployed:

1.  Go to **Settings > Redis** on your live site.
2.  Click **Enable Object Cache**.
3.  Check the **Diagnostics** tab:
    - **Status:** `Connected`
    - **Client:** `PhpRedis` (Not Predis)
    - **Redis:** `Reachable`
    - **Key Prefix:** Should be unique (e.g., `wc_mysite_com_`)
