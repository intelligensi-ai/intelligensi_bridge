# Intelligensi.ai WordPress Connector Plugin

Production-ready WordPress plugin built with **TDD London School** methodology for connecting WordPress sites to Intelligensi.ai migration service.

## Development Philosophy

This plugin was developed following **Test-Driven Development (TDD) London School** approach:

- **RED**: Write failing tests first (20+ comprehensive tests)
- **GREEN**: Implement minimal code to pass tests
- **REFACTOR**: Optimize and extract duplication

All code is mock-first, focusing on **behavior verification** and **interaction testing** rather than state testing.

## Features

✅ **Secure Token Authentication** - IG-{32 char} format tokens with expiration
✅ **REST API Endpoints** - 6 custom endpoints for connection management
✅ **Security Features** - Rate limiting, IP whitelisting, audit logging, CSRF protection
✅ **WordPress Admin UI** - Settings page with one-click token generation
✅ **WordPress Coding Standards** - WordPress-VIP compliant
✅ **i18n Ready** - Full internationalization support

## Installation

### For Development

```bash
# Install dependencies
composer install

# Install WordPress test suite (one-time setup)
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest

# Run tests
composer test

# Run coding standards check
composer phpcs

# Auto-fix coding standards
composer phpcbf
```

### For Production

1. Upload `intelligensi-connector/` directory to `/wp-content/plugins/`
2. Activate through WordPress admin
3. Go to Settings → Intelligensi.ai
4. Copy connection code

## Testing

### PHPUnit Tests (53 tests)

- **test-token-manager.php** (20 tests) - Token generation, verification, expiration
- **test-rest-api.php** (18 tests) - REST endpoints, authentication, responses
- **test-security.php** (15 tests) - Rate limiting, XSS/SQL injection prevention

Run tests:

```bash
composer test
```

Run with coverage:

```bash
composer test:coverage
```

### Integration Testing with Docker

Test the plugin with a live WordPress instance using Docker:

```bash
# Start WordPress + MySQL
docker-compose -f docker-compose.test.yml up -d

# Wait for WordPress to be ready (~30 seconds)
sleep 30

# Setup WordPress and activate plugin
docker-compose -f docker-compose.test.yml exec wpcli bash tests/integration/setup-wordpress.sh

# Run integration tests
npm run test:integration

# View WordPress logs
npm run docker:logs

# Stop and cleanup
npm run docker:stop
```

### Test Different WordPress Versions

```bash
# Test with WordPress 5.6
WORDPRESS_VERSION=5.6 docker-compose -f docker-compose.test.yml up -d

# Test with WordPress 6.0
WORDPRESS_VERSION=6.0 docker-compose -f docker-compose.test.yml up -d

# Test with latest WordPress
WORDPRESS_VERSION=latest docker-compose -f docker-compose.test.yml up -d
```

### Manual Testing

Access the test WordPress site:
- **URL**: http://localhost:8080
- **Admin User**: `admin`
- **Admin Password**: `password`

Navigate to **Settings → Intelligensi.ai** to generate a connection code.

### GitHub Actions CI/CD

This plugin includes comprehensive GitHub Actions workflows that run automatically on push/PR:

1. **PHPUnit Tests** - PHP 7.4-8.2 × WordPress 5.6-latest (16 matrix combinations)
2. **Integration Tests** - Real WordPress + MySQL with Docker
3. **Backend TypeScript Tests** - IntelligensiBridge integration validation
4. **E2E Migration Tests** - Complete migration workflow testing

See [`.github/workflows/wordpress-plugin-tests.yml`](/.github/workflows/wordpress-plugin-tests.yml) for workflow configuration.

## REST API Endpoints

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/intelligensi/v1/connect` | POST | Admin | Generate connection token |
| `/intelligensi/v1/verify` | POST | Token | Verify token & get capabilities |
| `/intelligensi/v1/status` | GET | Bearer | Get connection status |
| `/intelligensi/v1/preview` | GET | Bearer | Preview migration content |
| `/intelligensi/v1/migrate` | POST | Bearer | Execute migration |
| `/intelligensi/v1/disconnect` | POST | Admin | Revoke connection |

## File Structure

```
wordpress-plugin/
├── includes/                     # PHP classes
│   ├── class-connector.php       # Main initialization
│   ├── class-token-manager.php   # Token CRUD
│   ├── class-rest-api.php        # REST endpoints
│   ├── class-security.php        # Security features
│   └── class-admin.php           # Admin UI
├── admin/                        # Admin interface
│   ├── views/settings.php        # Settings page template
│   ├── css/admin.css             # Admin styles
│   └── js/admin.js               # Admin JavaScript
├── tests/                        # PHPUnit tests
│   ├── test-token-manager.php
│   ├── test-rest-api.php
│   └── test-security.php
├── intelligensi-connector.php    # Main plugin file
├── composer.json                 # Dependencies
├── phpunit.xml                   # PHPUnit config
└── .phpcs.xml                    # Coding standards config
```

## Security Features

- **Token Expiration** - Default 1 hour, configurable
- **Rate Limiting** - Per-IP request limits
- **IP Whitelisting** - Optional IP restrictions
- **Timing-Safe Comparison** - Uses `hash_equals()`
- **XSS Prevention** - All input sanitized with `wp_kses_post()`
- **SQL Injection Prevention** - Uses WordPress options API
- **CSRF Protection** - Nonce-based tokens
- **Audit Logging** - Tracks all security events

## WordPress Coding Standards

This plugin follows **WordPress-VIP** coding standards:

```bash
# Check standards
composer phpcs

# Auto-fix issues
composer phpcbf
```

## Internationalization

All strings are wrapped with WordPress i18n functions:

```php
__( 'Text', 'intelligensi-connector' )
esc_html__( 'Text', 'intelligensi-connector' )
esc_attr__( 'Text', 'intelligensi-connector' )
```

Text domain: `intelligensi-connector`

## Requirements

- WordPress 5.6+
- PHP 7.4+
- MySQL 5.6+
- `manage_options` capability for admin features

## Quality Gates

✅ All PHPUnit tests pass (53+ assertions)
✅ WordPress-VIP coding standards compliant
✅ No direct database queries (uses WP APIs)
✅ All user input sanitized/escaped
✅ i18n ready with text domain

## License

GPL-2.0+

## Authors

- Michael O'Boyle
- Claude Code (TDD development assistant)

## Development Notes

**TDD London School Principles Applied:**

1. **Mock-First**: Tests define collaborator contracts through mocks
2. **Outside-In**: Started with REST API tests, drove implementation down
3. **Behavior Verification**: Tests verify interactions, not state
4. **Minimal Implementation**: Code does only what tests require
5. **Refactoring**: Extract duplication after tests pass

**Commit Strategy:**

- One commit per RED-GREEN-REFACTOR cycle
- Clear commit messages: "RED: Add token expiration tests"
- Git hooks ensure tests pass before commit
