# wordpress-apcu-object-cache
Lightweight, zero-plugin WordPress APCu persistent object cache drop-in for shared hosting and PHP 8+ environments.

# WordPress APCu Object Cache Drop-in

A lightweight, single-file **APCu persistent object cache drop-in** (`object-cache.php`) for WordPress. Designed specifically for shared hosting and single-server environments where PHP's `apcu` extension is available, but external cache daemons like **Redis** or **Memcached** are not supported.

## Features

- **Zero Plugin Overhead:** Runs directly as a native WordPress drop-in (`wp-content/object-cache.php`) without adding extra admin menus, background cron jobs, or database tables.
- **Full WordPress Object Cache API Support:** Implements `add_multiple`, `set_multiple`, `get_multiple`, `delete_multiple`, `flush_runtime`, and `flush_group`.
- **Site & Multisite Isolation:** Automatically prefixes cache keys using `WP_APCU_KEY_SALT`, `WP_CACHE_KEY_SALT`, or `DB_NAME` + `$table_prefix` to prevent cache collisions across multiple WordPress installations on the same server.
- **Safe Fallback:** Automatically exits gracefully if the `apcu` extension is disabled or unavailable, preventing fatal errors.
- **Site Health Ready:** Resolves the *"You should use a persistent object cache"* notice in **Tools > Site Health**.

## Requirements

- WordPress 6.0 or higher
- PHP 7.4 or higher (tested on PHP 8.x)
- PHP `apcu` extension installed and enabled (`apc.enabled=1`)

## Installation

1. **Remove Conflicting Drop-ins:** Check your `wp-content/` directory via cPanel File Manager or FTP. If an existing `object-cache.php` file is present from an older plugin, rename it (e.g., `object-cache.php.old`) or delete it.
2. **Upload `object-cache.php`:** Download `object-cache.php` from this repository and upload it directly into your WordPress `wp-content/` folder:
   ```text
   /wp-content/object-cache.php
