# IntelligensiBridge - CMS Plugins for Content Migration

IntelligensiBridge provides plugins/modules that enable content migration from various CMS platforms (Drupal, WordPress) to Intelligensi.ai.

## Architecture

Each CMS bridge consists of **two parts**:

### Part 1: Plugin/Module (This Repository)
Installed on the customer's CMS site to expose REST API endpoints.

### Part 2: Bridge Adapter (Intelligensi.ai V2 Backend)
Firebase Functions that call the customer's CMS endpoints and handle data transformation.

---

## Available CMS Bridges

### Drupal 11 Module
**Location**: [`intelligensi_bridge/`](intelligensi_bridge/)

**Installation**:
1. Download or clone this repository
2. Copy `intelligensi_bridge/` to your Drupal `modules/` directory
3. Enable via Drupal admin: `drush en intelligensi_bridge`

**API Endpoints**:
- `GET /intelligensi/site-info` - Site metadata
- `POST /intelligensi/update-homepage` - Update homepage content
- `GET /intelligensi/bulk-export` - Export nodes with pagination
- `POST /intelligensi/import-nodes` - Import new content

**Authentication**: Uses Drupal's built-in authentication (Basic Auth, OAuth, etc.)

**Documentation**: See [intelligensi_bridge/README.md](intelligensi_bridge/README.md) (if exists)

---

### WordPress Connector Plugin
**Location**: [`intelligensi_bridge_wordpress/`](intelligensi_bridge_wordpress/)

**Installation**:
1. Download plugin as ZIP or clone this repository
2. Upload to WordPress: Plugins → Add New → Upload Plugin
3. Activate plugin
4. Go to Settings → Intelligensi.ai
5. Click "Generate Token" and copy the connection code
6. Paste code into Intelligensi.ai migration interface

**API Endpoints**:
- `POST /wp-json/intelligensi/v1/connect` - Generate connection token (admin only)
- `POST /wp-json/intelligensi/v1/verify` - Verify token & get site capabilities
- `GET /wp-json/intelligensi/v1/status` - Connection status
- `GET /wp-json/intelligensi/v1/preview` - Preview content before migration
- `POST /wp-json/intelligensi/v1/migrate` - Execute content migration
- `POST /wp-json/intelligensi/v1/disconnect` - Revoke token

**Authentication**: Custom token-based system (`IG-{32 characters}`)
- 1-hour token expiration
- Rate limiting (100 requests/minute)
- Optional IP whitelisting

**Features**:
- ✅ Admin UI for token generation
- ✅ Comprehensive security (rate limiting, token expiration, audit logs)
- ✅ 66 automated tests (PHPUnit + Integration + CI/CD)
- ✅ Complete documentation (installation, testing, architecture)
- ✅ Batch API optimization (91% request reduction for WordPress 5.6+)

**Documentation**: See [intelligensi_bridge_wordpress/README.md](intelligensi_bridge_wordpress/README.md)

---

## Testing

### Drupal Module Tests
*Coming soon* - PHPUnit tests for Drupal module

### WordPress Plugin Tests
Comprehensive test suite with GitHub Actions CI/CD:

```bash
cd intelligensi_bridge_wordpress

# PHPUnit tests (53 tests)
composer install
composer test

# Integration tests (7 tests with Docker)
docker-compose -f docker-compose.test.yml up -d
npm install
npm run test:integration

# CI/CD: Runs automatically on push
# - 16 PHPUnit matrix combinations (PHP 7.4-8.2 × WordPress 5.6-latest)
# - 4 integration test combinations
# - E2E migration workflow tests
```

See [wordpress-plugin-tests.yml](.github/workflows/wordpress-plugin-tests.yml)

---

## Development

### Contributing
1. Fork this repository
2. Create feature branch: `git checkout -b feature/your-feature`
3. Make changes
4. Run tests
5. Submit pull request to upstream repository

### Adding New CMS Support
To add a new CMS (Joomla, Wix, etc.), follow this pattern:

1. **Create plugin/module directory**: `intelligensi_bridge_{cms_name}/`
2. **Implement REST API endpoints** (connect, verify, migrate, etc.)
3. **Add authentication layer** (token-based recommended)
4. **Create comprehensive tests** (unit + integration)
5. **Add CI/CD workflow** (.github/workflows/)
6. **Update this README** with installation instructions

---

## Bridge Adapters (Intelligensi.ai V2 Backend)

The companion Firebase Functions that call these plugins live in a separate repository:
**Repository**: [Intelligensi.ai.v2](https://github.com/intelligensi-ai/Intelligensi.ai.v2)

**Location**: `backend/functions/src/intelligensiBridge/`

**Files**:
- `IntelligensiBridgeDrupal11.ts` - Calls Drupal module endpoints
- `IntelligensiBridgeWordPress.ts` - Calls WordPress plugin endpoints
- `helpers/drupalHelpers.ts` - Drupal data transformation
- `helpers/wordPressHelpers.ts` - WordPress data transformation

---

## License

[Add license information]

## Support

For issues or questions:
- GitHub Issues: [intelligensi_bridge/issues](https://github.com/intelligensi-ai/intelligensi_bridge/issues)
- Intelligensi.ai Support: [support URL]
