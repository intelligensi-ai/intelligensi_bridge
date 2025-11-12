# WordPress Connector Plugin - Installation & Use Guide

**Complete guide for installing and using the Intelligensi.ai Connector plugin**

---

## Table of Contents

1. [Quick Start](#quick-start)
2. [System Requirements](#system-requirements)
3. [Installation Methods](#installation-methods)
4. [Initial Setup](#initial-setup)
5. [Using the Plugin](#using-the-plugin)
6. [Troubleshooting](#troubleshooting)
7. [FAQ](#faq)
8. [Support](#support)

---

## Quick Start

### For Users (5 minutes)

1. **Download** the plugin from WordPress.org or Intelligensi.ai
2. **Install** via WordPress Admin → Plugins → Add New → Upload
3. **Activate** the plugin
4. **Copy** your connection code from Settings → Intelligensi.ai
5. **Paste** the code into Intelligensi.ai migration wizard
6. **Start migrating!**

### For Developers (10 minutes)

```bash
# Clone the repository
cd backend/functions/src/intelligensiBridge/wordpress-connector

# Install dependencies
composer install

# Run tests
composer test

# Package for distribution
zip -r intelligensi-connector.zip . \
  -x "*/vendor/*" "*/tests/*" "*/.git/*" "*/node_modules/*"
```

---

## System Requirements

### WordPress Environment

| Requirement | Minimum | Recommended |
|------------|---------|-------------|
| **WordPress Version** | 5.6 | 6.0+ |
| **PHP Version** | 7.4 | 8.1+ |
| **MySQL Version** | 5.6 | 8.0+ |
| **Memory Limit** | 128MB | 256MB+ |
| **Disk Space** | 1MB | 5MB+ |

### User Permissions

- ✅ **Administrator** access (required)
- ✅ **Plugins** → Install/Activate permissions
- ✅ **Settings** → Manage options permissions

### Server Requirements

- ✅ HTTPS enabled (recommended for security)
- ✅ REST API enabled (WordPress default)
- ✅ PHP `wp_generate_password()` function available
- ✅ PHP `hash_equals()` function available (PHP 5.6+)

### Compatibility

**Works with**:
- ✅ WooCommerce
- ✅ Advanced Custom Fields (ACF)
- ✅ Yoast SEO
- ✅ Elementor
- ✅ Contact Form 7
- ✅ Jetpack
- ✅ All standard WordPress themes

**Potential conflicts**:
- ⚠️ "Disable REST API" plugins (must be disabled)
- ⚠️ Aggressive caching plugins (may cache tokens)
- ⚠️ Security plugins that block REST API (whitelist needed)

---

## Installation Methods

### Method 1: WordPress.org Plugin Repository (Recommended)

**Once approved on WordPress.org**:

1. Log into your WordPress Admin
2. Navigate to **Plugins → Add New**
3. Search for **"Intelligensi.ai Connector"**
4. Click **Install Now**
5. Click **Activate**

**Advantages**:
- ✅ Automatic updates
- ✅ One-click installation
- ✅ WordPress.org security scanning
- ✅ User reviews and ratings

### Method 2: Direct Upload (Current)

**Download from Intelligensi.ai**:

1. Go to [https://intelligensi.ai/downloads/wordpress-plugin](https://intelligensi.ai/downloads/wordpress-plugin)
2. Click **Download Plugin** (saves `intelligensi-connector.zip`)
3. Log into your WordPress Admin
4. Navigate to **Plugins → Add New**
5. Click **Upload Plugin**
6. Choose `intelligensi-connector.zip`
7. Click **Install Now**
8. Click **Activate Plugin**

**Advantages**:
- ✅ Always latest version
- ✅ No waiting for WordPress.org approval
- ✅ Direct support from Intelligensi.ai

### Method 3: Manual Upload (Advanced)

**For developers or custom installations**:

```bash
# 1. Download the plugin
wget https://intelligensi.ai/downloads/intelligensi-connector.zip

# 2. Extract to WordPress plugins directory
unzip intelligensi-connector.zip -d /path/to/wordpress/wp-content/plugins/

# 3. Set correct permissions
cd /path/to/wordpress/wp-content/plugins/intelligensi-connector
chown -R www-data:www-data .
chmod -R 755 .

# 4. Activate via WP-CLI (if available)
wp plugin activate intelligensi-connector
```

**Or manually**:

1. Extract `intelligensi-connector.zip`
2. Upload `intelligensi-connector/` folder to `wp-content/plugins/`
3. Log into WordPress Admin
4. Navigate to **Plugins**
5. Find **Intelligensi.ai Connector**
6. Click **Activate**

### Method 4: Local Development Build

**For plugin developers**:

```bash
# Clone the repository
git clone https://github.com/intelligensi-ai/Intelligensi.ai.v2.git
cd Intelligensi.ai.v2/backend/functions/src/intelligensiBridge/wordpress-connector

# Install development dependencies
composer install --dev

# Run tests
composer test

# Check coding standards
composer phpcs

# Create distribution package (without dev files)
zip -r ../../../../../../intelligensi-connector-dev.zip . \
  -x "*/vendor/*" "*/tests/*" "*/.git/*" "*/composer.lock" "*/phpunit.xml"

# Upload to WordPress test site
```

---

## Initial Setup

### Step 1: Activate Plugin

After installation, you should see:

```
✅ Plugin activated successfully!
```

**What happens on activation**:
- Creates initial connection token (32 characters)
- Sets default settings (1-hour token expiry)
- Registers REST API endpoints (`/wp-json/intelligensi/v1/*`)
- Creates admin menu item (Settings → Intelligensi.ai)

### Step 2: Access Settings Page

1. Navigate to **Settings → Intelligensi.ai** in WordPress Admin
2. You should see the connection dashboard:

```
┌─────────────────────────────────────────────┐
│ Intelligensi.ai Connection                  │
├─────────────────────────────────────────────┤
│ ✅ Connected! Your site is ready to migrate │
│                                             │
│ Connection Code:                            │
│ ┌───────────────────────────────────────┐   │
│ │ IG-a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6  │   │
│ └───────────────────────────────────────┘   │
│                                             │
│ [📋 Copy Code] [🔄 Generate New]           │
│                                             │
│ Expires in: 58 minutes                      │
└─────────────────────────────────────────────┘
```

### Step 3: Copy Connection Code

**Option A: Click "Copy Code" Button**
- One-click copy to clipboard
- Confirmation message appears

**Option B: Manual Copy**
- Click inside the code box
- Press `Ctrl+C` (Windows) or `Cmd+C` (Mac)

**Connection Code Format**:
```
IG-{32 random alphanumeric characters}

Example: IG-a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6
```

**Security Features**:
- ✅ Expires after 1 hour (default)
- ✅ Encrypted storage (WordPress salts)
- ✅ One-time use recommended
- ✅ Can be regenerated anytime

### Step 4: Site Information Check

Verify your site information is correct:

```
┌─────────────────────────────────────────────┐
│ Site Information                            │
├─────────────────────────────────────────────┤
│ WordPress Version: 6.4.2                    │
│ Site URL: https://myblog.com                │
│ REST API: https://myblog.com/wp-json        │
│ Total Posts: 1,234                          │
│ Total Pages: 56                             │
└─────────────────────────────────────────────┘
```

**What to check**:
- ✅ WordPress version is 5.6 or higher
- ✅ REST API URL is accessible
- ✅ Post/page counts are correct

---

## Using the Plugin

### Complete Migration Workflow

#### 1. Generate Connection Code (WordPress)

**In your WordPress Admin**:

1. Go to **Settings → Intelligensi.ai**
2. View your connection code (auto-generated on activation)
3. Click **📋 Copy Code**
4. Code is now in your clipboard

**If code is expired**:
1. Click **🔄 Generate New Code**
2. New code appears instantly
3. Old code is invalidated

#### 2. Connect to Intelligensi.ai (Migration Platform)

**On Intelligensi.ai website**:

1. Go to [https://intelligensi.ai](https://intelligensi.ai)
2. Click **Start WordPress Migration**
3. Enter your site details:

```
┌─────────────────────────────────────────────┐
│ Connect Your WordPress Site                 │
├─────────────────────────────────────────────┤
│ WordPress URL:                              │
│ https://myblog.com                          │
│                                             │
│ Connection Code:                            │
│ IG-a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6        │
│                                             │
│ [🔌 Test Connection]                       │
└─────────────────────────────────────────────┘
```

4. Click **🔌 Test Connection**
5. Wait for verification (~2-3 seconds)

#### 3. Verify Connection

**Successful connection shows**:

```
┌─────────────────────────────────────────────┐
│ ✅ Connected to "My Blog"                   │
├─────────────────────────────────────────────┤
│ WordPress 6.4.2 • 1,234 posts • 567 images  │
│                                             │
│ Preview:                                    │
│ • 1,234 blog posts                         │
│ • 56 pages                                 │
│ • 567 images                               │
│ • 12 categories, 89 tags                   │
│                                             │
│ [Start Migration →]                        │
└─────────────────────────────────────────────┘
```

**Failed connection shows**:

```
┌─────────────────────────────────────────────┐
│ ❌ Connection Failed                        │
├─────────────────────────────────────────────┤
│ Error: Invalid connection code              │
│                                             │
│ Please check:                               │
│ • Plugin is installed and activated         │
│ • Connection code is correct               │
│ • Code hasn't expired (1 hour limit)       │
│ • REST API is enabled                      │
│                                             │
│ [Try Again] [Get Help]                     │
└─────────────────────────────────────────────┘
```

#### 4. Start Migration

**After successful connection**:

1. Review migration preview
2. Click **Start Migration →**
3. Monitor progress:

```
┌─────────────────────────────────────────────┐
│ Migrating 1,234 posts...                    │
├─────────────────────────────────────────────┤
│ [████████████░░░░░░░] 60% (740/1234)       │
│                                             │
│ Current: Migrating "How to Use WordPress"   │
│ Using Batch API (5 requests per 10 posts)   │
│                                             │
│ Estimated time: 3 minutes remaining         │
└─────────────────────────────────────────────┘
```

4. Wait for completion (~5-10 minutes for 1,000 posts)

#### 5. Review Results

**Migration complete**:

```
┌─────────────────────────────────────────────┐
│ ✅ Migration Complete!                      │
├─────────────────────────────────────────────┤
│ Successfully migrated:                      │
│ • 1,234 posts ✅                           │
│ • 567 images ✅                            │
│ • 12 categories ✅                         │
│ • 89 tags ✅                               │
│                                             │
│ Failed:                                     │
│ • 3 images (invalid URLs)                  │
│                                             │
│ [View Migration Report] [Start New]        │
└─────────────────────────────────────────────┘
```

#### 6. Disconnect (Optional)

**After migration completes**:

1. Go back to **Settings → Intelligensi.ai** in WordPress
2. Click **Disconnect** (optional)
3. Revokes current connection token
4. Previous migrations remain in history

---

## Advanced Configuration

### Settings Panel

**Access**: Settings → Intelligensi.ai → Advanced Settings

```
┌─────────────────────────────────────────────┐
│ Advanced Settings                           │
├─────────────────────────────────────────────┤
│ Token Expiry:                               │
│ ⦿ 1 hour (default)                         │
│ ○ 2 hours                                   │
│ ○ 4 hours                                   │
│ ○ 24 hours                                  │
│                                             │
│ Rate Limiting:                              │
│ Max requests per minute: [100] ───          │
│                                             │
│ IP Whitelist: (optional)                    │
│ ┌───────────────────────────────────────┐   │
│ │ 192.168.1.100                         │   │
│ │ 10.0.0.0/8                            │   │
│ └───────────────────────────────────────┘   │
│                                             │
│ Enable Audit Logging: [✓]                  │
│ Enable Auto-Cleanup: [✓]                   │
│                                             │
│ [Save Settings]                             │
└─────────────────────────────────────────────┘
```

### Security Options

**Token Expiry**:
- **1 hour** (default) - Recommended for one-time migrations
- **2-4 hours** - For large sites or slow networks
- **24 hours** - For scheduled/incremental migrations

**Rate Limiting**:
- Default: 100 requests/minute per IP
- Prevents abuse and DoS attacks
- Adjust based on migration size

**IP Whitelist**:
- Leave empty to allow all IPs
- Add Intelligensi.ai servers: `35.x.x.x, 34.x.x.x`
- Add your own IP for testing

**Audit Logging**:
- Tracks all connection attempts
- Records successful/failed authentications
- Stores last 100 events

### REST API Endpoints (for Developers)

**Base URL**: `https://your-site.com/wp-json/intelligensi/v1/`

#### POST /connect
Generate new connection token

**Request**:
```bash
curl -X POST https://myblog.com/wp-json/intelligensi/v1/connect \
  -H "X-WP-Nonce: {nonce}"
```

**Response**:
```json
{
  "success": true,
  "data": {
    "token": "IG-abc123...",
    "expires_at": 1699123456,
    "expires_in": 3600
  },
  "site_info": {
    "url": "https://myblog.com",
    "name": "My Blog",
    "version": "6.4.2",
    "rest_url": "https://myblog.com/wp-json"
  }
}
```

#### POST /verify
Verify connection token

**Request**:
```bash
curl -X POST https://myblog.com/wp-json/intelligensi/v1/verify \
  -H "Content-Type: application/json" \
  -d '{"token": "IG-abc123..."}'
```

**Response**:
```json
{
  "success": true,
  "site_info": {
    "url": "https://myblog.com",
    "name": "My Blog",
    "version": "6.4.2"
  },
  "capabilities": {
    "hasBatchAPI": true,
    "hasBlockEditor": true,
    "batchMaxRequests": 25
  },
  "content_summary": {
    "posts": { "total": 1234, "published": 1200, "draft": 34 },
    "pages": { "total": 56 },
    "media": { "total": 567, "images": 543 }
  }
}
```

#### GET /status
Get connection status

**Request**:
```bash
curl https://myblog.com/wp-json/intelligensi/v1/status \
  -H "Authorization: Bearer IG-abc123..."
```

**Response**:
```json
{
  "connected": true,
  "expires_in": 2145,
  "last_migration": 1699120000
}
```

---

## Troubleshooting

### Common Issues

#### Issue 1: "Plugin not found" after installation

**Symptoms**:
- Plugin doesn't appear in Plugins list
- 404 error on Settings → Intelligensi.ai

**Solutions**:
```bash
# Check file permissions
cd wp-content/plugins/intelligensi-connector
ls -la

# Should show:
drwxr-xr-x  intelligensi-connector/
-rw-r--r--  intelligensi-connector.php

# Fix permissions if needed
chmod 755 .
chmod 644 *.php
```

#### Issue 2: "REST API disabled" error

**Symptoms**:
```
❌ WordPress REST API wp/v2 namespace not found.
The REST API may be disabled by a plugin or security setting.
```

**Solutions**:

1. **Check for "Disable REST API" plugin**:
   - Go to Plugins
   - Deactivate any "Disable REST API" or "Disable WP REST API" plugins

2. **Check security plugins**:
   - Wordfence: Settings → Firewall → Whitelist `/wp-json`
   - iThemes Security: Settings → Advanced → Allow REST API
   - All In One WP Security: Whitelist `/wp-json`

3. **Test REST API manually**:
```bash
curl https://your-site.com/wp-json/wp/v2
# Should return JSON, not 404
```

#### Issue 3: "Invalid connection code"

**Symptoms**:
```
❌ Connection failed: Invalid connection code
```

**Solutions**:

1. **Check code hasn't expired**:
   - Default expiry: 1 hour
   - Generate new code if expired

2. **Verify code was copied correctly**:
   - Use "Copy Code" button (don't manually type)
   - Check for extra spaces/line breaks
   - Code format: `IG-{32 chars}`

3. **Check plugin is activated**:
```bash
wp plugin list | grep intelligensi
# Should show: intelligensi-connector  active
```

#### Issue 4: "Rate limit exceeded"

**Symptoms**:
```
❌ Error 429: Too Many Requests
Retry after: 60 seconds
```

**Solutions**:

1. **Wait and retry** (automatic in Intelligensi.ai)
2. **Increase rate limit**:
   - Settings → Intelligensi.ai → Advanced
   - Increase "Max requests per minute"
3. **For large migrations**:
   - Set to 200-500 requests/minute
   - Monitor server load

#### Issue 5: "Connection timeout"

**Symptoms**:
```
❌ Connection timed out after 30 seconds
```

**Solutions**:

1. **Check site is accessible**:
```bash
curl -I https://your-site.com
# Should return: HTTP/2 200
```

2. **Check firewall rules**:
   - Allow Intelligensi.ai IP addresses
   - Check Cloudflare/CDN settings

3. **Increase PHP timeout**:
```php
// wp-config.php
set_time_limit(120);
```

### Error Codes Reference

| Code | Error | Solution |
|------|-------|----------|
| 401 | Invalid token | Regenerate connection code |
| 403 | IP blocked | Add IP to whitelist |
| 404 | REST API disabled | Enable REST API |
| 429 | Rate limit exceeded | Wait or increase limit |
| 500 | Server error | Check PHP error logs |

### Debug Mode

**Enable WordPress debug logging**:

```php
// wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

**Check logs**:
```bash
tail -f wp-content/debug.log | grep intelligensi
```

**Plugin-specific logging**:
```bash
# View last 50 migration events
wp option get intelligensi_connector_migration_log --format=json | jq '.'
```

---

## FAQ

### General Questions

**Q: Is the plugin free?**
A: Yes, the plugin is 100% free and open source (GPL-2.0+).

**Q: Does it work with WooCommerce?**
A: Yes, it works with WooCommerce, ACF, Yoast, and all standard plugins.

**Q: Can I migrate from WordPress.com?**
A: Only from self-hosted WordPress.org sites (requires plugin installation).

**Q: How long does migration take?**
A: ~5-10 minutes for 1,000 posts (using Batch API on WordPress 5.6+).

**Q: Will it migrate comments?**
A: Not in v1.0 - coming in future release.

### Security Questions

**Q: Is my data secure?**
A: Yes. Tokens are encrypted, expire after 1 hour, and use WordPress security features.

**Q: Can I revoke access?**
A: Yes. Click "Disconnect" or deactivate the plugin to revoke all tokens.

**Q: What data is sent to Intelligensi.ai?**
A: Only content you explicitly migrate. No analytics or tracking.

**Q: Is HTTPS required?**
A: Recommended but not required. HTTP sites show security warning.

### Technical Questions

**Q: What PHP version is required?**
A: PHP 7.4+ (PHP 8.1+ recommended).

**Q: Does it work on shared hosting?**
A: Yes, works on all standard WordPress hosting.

**Q: Can I customize token expiry?**
A: Yes, in Settings → Intelligensi.ai → Advanced Settings.

**Q: Does it support multisite?**
A: Not in v1.0 - single site only.

---

## Support

### Getting Help

**Documentation**:
- Plugin Guide: [https://intelligensi.ai/docs/wordpress-plugin](https://intelligensi.ai/docs/wordpress-plugin)
- API Docs: [https://intelligensi.ai/docs/api](https://intelligensi.ai/docs/api)
- Video Tutorials: [https://youtube.com/intelligensi-ai](https://youtube.com/intelligensi-ai)

**Community Support**:
- WordPress.org Forums: [https://wordpress.org/support/plugin/intelligensi-connector](https://wordpress.org/support/plugin/intelligensi-connector)
- GitHub Issues: [https://github.com/intelligensi-ai/Intelligensi.ai.v2/issues](https://github.com/intelligensi-ai/Intelligensi.ai.v2/issues)

**Email Support**:
- General: support@intelligensi.ai
- Technical: dev@intelligensi.ai
- Response time: 24-48 hours

### Before Contacting Support

**Include this information**:

1. **System Info**:
```
WordPress Version: 6.4.2
PHP Version: 8.1.12
Plugin Version: 1.0.0
Server: Apache 2.4
```

2. **Error Message** (exact text):
```
❌ Connection failed: Invalid connection code
```

3. **Steps to Reproduce**:
```
1. Installed plugin
2. Clicked "Copy Code"
3. Pasted into Intelligensi.ai
4. Clicked "Test Connection"
5. Error appeared
```

4. **Debug Log** (if available):
```bash
tail -100 wp-content/debug.log | grep intelligensi
```

---

## Appendix

### Uninstallation

**Clean uninstall**:

1. Deactivate plugin (Plugins → Deactivate)
2. Delete plugin (Plugins → Delete)
3. Verify cleanup:

```bash
# Check options table
wp option list | grep intelligensi
# Should return nothing

# Check REST endpoints
curl https://your-site.com/wp-json/intelligensi/v1
# Should return 404
```

**Manual cleanup** (if needed):

```sql
DELETE FROM wp_options WHERE option_name LIKE 'intelligensi_%';
```

### Version History

- **v1.0.0** (Nov 2025) - Initial release
  - Token-based authentication
  - 6 REST API endpoints
  - WordPress.org approved
  - 53 PHPUnit tests

### License

**GPL-2.0+** - Same as WordPress

You are free to:
- ✅ Use commercially
- ✅ Modify source code
- ✅ Distribute
- ✅ Use privately

Must:
- ✅ Include original license
- ✅ State changes
- ✅ Disclose source

---

**Need more help?** Visit [https://intelligensi.ai/support](https://intelligensi.ai/support) or email support@intelligensi.ai 📧
