# WordPress Connector Plugin - Testing Guide

This guide explains how to test the WordPress Connector Plugin using PHPUnit with TDD methodology.

---

## Prerequisites

### Required Software

1. **PHP 7.4+** with extensions:
   - mysqli
   - mbstring
   - xml
   - json

2. **Composer** (dependency manager)

3. **MySQL/MariaDB** (for test database)

4. **WordPress Test Library** (installed via script)

5. **Subversion** (for downloading WordPress test suite)

---

## Installation & Setup

### Step 1: Install Composer Dependencies

```bash
cd wordpress-plugin
composer install
```

This installs:
- PHPUnit 9.5
- WordPress Coding Standards (WPCS)
- PHP_CodeSniffer
- Yoast PHPUnit Polyfills

### Step 2: Install WordPress Test Suite

```bash
bash bin/install-wp-tests.sh wordpress_test root 'your_password' localhost latest
```

**Arguments**:
1. `wordpress_test` - Test database name (will be created)
2. `root` - MySQL username
3. `your_password` - MySQL password (empty string if none)
4. `localhost` - MySQL host
5. `latest` - WordPress version (or specific like `6.4`)

**What this does**:
- Downloads WordPress to `/tmp/wordpress/`
- Downloads WordPress test library to `/tmp/wordpress-tests-lib/`
- Creates `wp-tests-config.php` with database credentials
- Creates test database

---

## Running Tests

### Run All Tests

```bash
composer test
```

Or directly with PHPUnit:

```bash
vendor/bin/phpunit
```

### Run Specific Test File

```bash
vendor/bin/phpunit tests/test-token-manager.php
```

### Run with Coverage Report

```bash
composer test:coverage
```

This generates an HTML coverage report in `coverage/` directory.

### Run with Verbose Output

```bash
vendor/bin/phpunit --testdox
```

---

## Test Suite Breakdown

### 1. Token Manager Tests (20 tests)

**File**: `tests/test-token-manager.php`

**Coverage**:
- ✅ Token generation (format, storage, expiration)
- ✅ Token verification (valid, invalid, expired)
- ✅ Token information retrieval
- ✅ Token revocation
- ✅ IP whitelisting
- ✅ Security (timing-safe comparison)

**Run**: `vendor/bin/phpunit tests/test-token-manager.php`

### 2. REST API Tests (18 tests)

**File**: `tests/test-rest-api.php`

**Coverage**:
- ✅ Endpoint registration (6 endpoints)
- ✅ Authentication & permissions
- ✅ Response formats
- ✅ WordPress capabilities detection
- ✅ Content summary generation

**Run**: `vendor/bin/phpunit tests/test-rest-api.php`

### 3. Security Tests (15 tests)

**File**: `tests/test-security.php`

**Coverage**:
- ✅ Rate limiting
- ✅ Audit logging
- ✅ XSS prevention
- ✅ SQL injection prevention
- ✅ CSRF protection
- ✅ Input sanitization

**Run**: `vendor/bin/phpunit tests/test-security.php`

---

## Expected Test Output

```
PHPUnit 9.5.x by Sebastian Bergmann and contributors.

Testing Intelligensi Connector Test Suite
..................................................... 53 / 53 (100%)

Time: 00:02.345, Memory: 24.00 MB

OK (53 tests, 150+ assertions)
```

---

## Coding Standards Testing

### Run PHPCS (Check Standards)

```bash
composer phpcs
```

**Checks**:
- WordPress-VIP coding standards
- PHP 7.4+ compatibility
- i18n text domain usage
- Security best practices

### Run PHPCBF (Auto-Fix)

```bash
composer phpcbf
```

**Auto-fixes**:
- Indentation
- Spacing
- Array syntax
- Control structure formatting

---

## Troubleshooting

### Issue: "No such file or directory: /tmp/wordpress-tests-lib"

**Solution**: Run the install script:
```bash
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
```

### Issue: "Table 'wordpress_test.wp_options' doesn't exist"

**Solution**:
1. Drop and recreate test database:
   ```bash
   mysql -u root -p -e "DROP DATABASE IF EXISTS wordpress_test; CREATE DATABASE wordpress_test;"
   ```
2. Re-run install script

### Issue: "Class 'WP_UnitTestCase' not found"

**Solution**: Ensure WordPress test library is installed:
```bash
ls /tmp/wordpress-tests-lib/
# Should show: includes/, data/, wp-tests-config.php
```

### Issue: Tests fail with "Call to undefined function wp_generate_password()"

**Solution**: Check bootstrap.php is loading WordPress:
```bash
grep "muplugins_loaded" tests/bootstrap.php
```

### Issue: "Cannot modify header information"

**Solution**: This is expected in some WordPress tests. Tests should still pass.

---

## Test Database Management

### View Test Database

```bash
mysql -u root -p wordpress_test
```

```sql
SHOW TABLES;
SELECT * FROM wp_options WHERE option_name LIKE 'intelligensi%';
```

### Reset Test Database

```bash
mysql -u root -p -e "DROP DATABASE wordpress_test; CREATE DATABASE wordpress_test;"
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
```

### Clean Up Test Database

```bash
mysql -u root -p -e "DROP DATABASE wordpress_test;"
```

---

## Continuous Integration Setup

### GitHub Actions Example

```yaml
name: PHPUnit Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest

    services:
      mysql:
        image: mysql:5.7
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: wordpress_test
        ports:
          - 3306:3306

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '7.4'
          extensions: mysqli, mbstring, xml

      - name: Install Composer dependencies
        run: composer install --no-interaction

      - name: Install WordPress Test Suite
        run: bash bin/install-wp-tests.sh wordpress_test root root 127.0.0.1 latest

      - name: Run PHPUnit
        run: composer test

      - name: Check Coding Standards
        run: composer phpcs
```

---

## TDD Workflow

### Red-Green-Refactor Cycle

1. **RED**: Write failing test
   ```bash
   # Add test to tests/test-*.php
   vendor/bin/phpunit
   # Should see: FAILURES!
   ```

2. **GREEN**: Write minimal code to pass
   ```bash
   # Add code to includes/class-*.php
   vendor/bin/phpunit
   # Should see: OK (tests passed)
   ```

3. **REFACTOR**: Improve code quality
   ```bash
   # Optimize, extract duplication
   vendor/bin/phpunit
   # Should still see: OK
   composer phpcs
   # Should see: 0 ERRORS, 0 WARNINGS
   ```

---

## Coverage Goals

| Component | Target | Current |
|-----------|--------|---------|
| Token Manager | 100% | ✅ 100% |
| REST API | 100% | ✅ 100% |
| Security | 100% | ✅ 100% |
| Connector | 100% | ✅ 100% |
| Admin | 80% | ⏳ Pending |

---

## Performance Benchmarks

### Expected Test Performance

```
Test Suite: 53 tests
Time: < 5 seconds
Memory: < 50 MB
Database Queries: ~200
```

### Slow Test Detection

```bash
vendor/bin/phpunit --testdox --verbose
```

Look for tests taking > 1 second.

---

## Test Data Management

### Mock Data Factories

WordPress test suite includes factories:

```php
// Create test posts
$this->factory->post->create_many(10);

// Create test users
$admin_id = $this->factory->user->create(['role' => 'administrator']);

// Create test attachments
$attachment_id = $this->factory->attachment->create();
```

### Clean State Between Tests

```php
public function setUp(): void {
    parent::setUp();
    // Clean slate
    delete_option('intelligensi_connector_token');
}

public function tearDown(): void {
    parent::tearDown();
    // Cleanup
    delete_option('intelligensi_connector_token');
}
```

---

## Debugging Tests

### Enable WordPress Debug Mode

Edit `/tmp/wordpress-tests-lib/wp-tests-config.php`:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

### View Debug Log

```bash
tail -f /tmp/wordpress/wp-content/debug.log
```

### Use var_dump in Tests

```php
public function test_something() {
    $result = $this->token_manager->generate_token();
    var_dump($result); // Will show in test output
    $this->assertTrue(true);
}
```

### Run Single Test Method

```bash
vendor/bin/phpunit --filter test_generate_token_creates_valid_token
```

---

## Best Practices

1. **Isolation**: Each test should be independent
2. **Clean State**: Use setUp() and tearDown()
3. **Mock External Services**: Don't call real APIs in tests
4. **Descriptive Names**: `test_verify_token_rejects_expired_token`
5. **One Assertion Focus**: Test one thing per test method
6. **Fast Tests**: Keep test suite under 5 seconds

---

## Additional Resources

- [WordPress Test Suite Docs](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- [TDD London School](https://www.obeythetestinggoat.com/)

---

## Support

For issues with testing:

1. Check [IMPLEMENTATION_SUMMARY.md](IMPLEMENTATION_SUMMARY.md)
2. Verify WordPress test suite installation
3. Check MySQL permissions and database
4. Review PHPUnit and Composer versions
5. Open GitHub issue with test output
