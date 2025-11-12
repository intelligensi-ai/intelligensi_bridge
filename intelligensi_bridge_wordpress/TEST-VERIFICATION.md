# WordPress Bridge Plugin - Test Verification Checklist

## Status: ⚠️ Tests Ready But Not Yet Run Locally

The WordPress Bridge plugin has comprehensive tests written, but they need to be executed to verify everything passes before considering the bridge "done".

---

## Test Suite Overview

### 1. PHPUnit Tests (53 Tests)
**Location**: `tests/`
- `test-token-manager.php` - 20 tests
- `test-rest-api.php` - 18 tests
- `test-security.php` - 15 tests

**Requirements**:
```bash
# Install Composer (macOS)
brew install composer

# Install dependencies
cd backend/functions/src/intelligensiBridge/bridge/wordpress
composer install

# Run tests
composer test
```

**Expected Output**:
```
PHPUnit 9.x
..................................................... 53 / 53 (100%)

Time: 00:00.234, Memory: 10.00 MB

OK (53 tests, 150 assertions)
```

---

### 2. Integration Tests (7 Tests)
**Location**: `tests/integration/run-integration-tests.js`

**Tests**:
1. ✅ Generate connection token
2. ✅ Verify connection token
3. ✅ Reject invalid tokens
4. ✅ Check connection status
5. ✅ Preview content
6. ✅ Rate limiting enforcement
7. ✅ Token revocation (disconnect)

**Requirements**:
```bash
# Start Dockerized WordPress
docker-compose -f docker-compose.test.yml up -d

# Wait for WordPress to be ready
sleep 30

# Setup WordPress
docker-compose -f docker-compose.test.yml exec wpcli bash tests/integration/setup-wordpress.sh

# Run integration tests
npm run test:integration
```

**Expected Output**:
```
🧪 WordPress Connector Plugin - Integration Tests
================================================

Testing WordPress at: http://localhost:8080

📋 Test 1: Generate Connection Token
   ✅ Token generated: IG-abc123def456...
   ✅ Expires in: 3600 seconds

🔍 Test 2: Verify Connection Token
   ✅ Site: Intelligensi Test Site
   ✅ WordPress: 6.4.2
   ✅ Batch API: Yes
   ✅ REST API: Yes

🚫 Test 3: Reject Invalid Token
   ✅ Invalid token correctly rejected

📊 Test 4: Check Connection Status
   ✅ Connection active
   ✅ Token valid: true

👀 Test 5: Preview Content
   ✅ Posts: 10
   ✅ Media: 5
   ✅ Categories: 3

⚡ Test 6: Rate Limiting
   ✅ Rate limiting active (5/105 blocked)

🔌 Test 7: Disconnect (Revoke Token)
   ✅ Token revoked successfully
   ✅ Revoked token correctly rejected

================================================
✅ Tests passed: 7
❌ Tests failed: 0
================================================
```

---

### 3. Backend TypeScript Tests (6 Tests)
**Location**: `backend/functions/src/intelligensiBridge/__tests__/wordPressPluginAuth.test.ts`

**Requirements**:
```bash
cd backend/functions
npm ci
npm test -- --run src/intelligensiBridge/__tests__/wordPressPluginAuth.test.ts
```

**Tests**:
- ✅ WordPressPluginTokenAuth interface validation
- ✅ WordPressPluginVerifyResponse interface validation
- ✅ Token format validation (IG-{32 char})
- ✅ authenticateWithPlugin() function signature
- ✅ Valid token authentication
- ✅ Invalid token rejection

---

### 4. GitHub Actions CI/CD (Automated)
**Location**: `.github/workflows/wordpress-plugin-tests.yml`

**Matrix Testing**:
- **PHPUnit**: 16 combinations (PHP 7.4-8.2 × WordPress 5.6-latest)
- **Integration**: 4 WordPress versions (5.6, 6.0, 6.4, latest)
- **Backend**: TypeScript integration tests
- **E2E**: Complete migration workflow

**Status**: ✅ Configured (will run on next push to main/claude-dev)

---

## Pre-Completion Checklist

Before marking the WordPress Bridge as "done", verify:

### Local Tests
- [ ] **PHP Composer installed** (`brew install composer`)
- [ ] **PHPUnit tests passing** (53/53)
- [ ] **Docker Desktop running**
- [ ] **Integration tests passing** (7/7)
- [ ] **Backend TypeScript tests passing** (6/6)

### CI/CD Verification
- [ ] **Push to claude-dev branch**
- [ ] **GitHub Actions workflow triggered**
- [ ] **All 4 jobs passing** (phpunit, integration, backend-integration, e2e)
- [ ] **No failing tests in any matrix combination**

### Documentation
- [ ] **Test results documented** (screenshot or logs)
- [ ] **Coverage report generated** (if applicable)
- [ ] **Any failures investigated and fixed**

---

## Running Complete Test Suite

### Quick Test Script

```bash
#!/bin/bash
# run-all-tests.sh - Complete test suite

set -e

echo "🧪 WordPress Bridge - Complete Test Suite"
echo "=========================================="

# 1. PHPUnit Tests
echo ""
echo "📋 Step 1: PHPUnit Tests (53 tests)"
cd backend/functions/src/intelligensiBridge/bridge/wordpress
composer install --no-interaction
composer test

# 2. Start Docker WordPress
echo ""
echo "🐳 Step 2: Start Dockerized WordPress"
docker-compose -f docker-compose.test.yml up -d
sleep 30

# 3. Setup WordPress
echo ""
echo "⚙️  Step 3: Setup WordPress"
docker-compose -f docker-compose.test.yml exec wpcli bash tests/integration/setup-wordpress.sh

# 4. Integration Tests
echo ""
echo "🔗 Step 4: Integration Tests (7 tests)"
npm run test:integration

# 5. Backend Tests
echo ""
echo "💻 Step 5: Backend TypeScript Tests (6 tests)"
cd ../../../../../
npm ci
npm test -- --run src/intelligensiBridge/__tests__/wordPressPluginAuth.test.ts

# 6. Cleanup
echo ""
echo "🧹 Step 6: Cleanup"
cd backend/functions/src/intelligensiBridge/bridge/wordpress
docker-compose -f docker-compose.test.yml down -v

echo ""
echo "✅ All tests completed successfully!"
```

---

## Test Results Template

Once tests are run, document results here:

### PHPUnit Results
```
Date: ___________
Status: [ ] Pass  [ ] Fail
Tests: ___/53
Time: _____
Notes: ___________
```

### Integration Test Results
```
Date: ___________
Status: [ ] Pass  [ ] Fail
Tests: ___/7
WordPress Version: _____
Notes: ___________
```

### Backend TypeScript Results
```
Date: ___________
Status: [ ] Pass  [ ] Fail
Tests: ___/6
Notes: ___________
```

### GitHub Actions Results
```
Date: ___________
Workflow Run: https://github.com/intelligensi-ai/Intelligensi.ai.v2/actions/runs/_____
Status: [ ] Pass  [ ] Fail
Matrix Results: ___/20 jobs passed
Notes: ___________
```

---

## Known Issues / Blockers

### Current Blockers
1. **Composer not installed** - Need to run `brew install composer`
2. **Tests not yet run locally** - Need to execute test suite
3. **CI/CD not yet triggered** - Need to push to verify GitHub Actions

### Resolution Steps
```bash
# Install Composer
brew install composer

# Run local tests
cd backend/functions/src/intelligensiBridge/bridge/wordpress
composer install
composer test

# Start Docker tests
docker-compose -f docker-compose.test.yml up -d
sleep 30
docker-compose -f docker-compose.test.yml exec wpcli bash tests/integration/setup-wordpress.sh
npm run test:integration

# Push to trigger CI/CD
git push origin claude-dev
```

---

## Success Criteria

The WordPress Bridge is considered **DONE** when:

✅ All 53 PHPUnit tests pass locally
✅ All 7 integration tests pass against Docker WordPress
✅ All 6 backend TypeScript tests pass
✅ GitHub Actions workflow runs successfully
✅ All 20 CI/CD matrix jobs pass (16 PHPUnit + 4 integration)
✅ No critical bugs or failures
✅ Test results documented

**Estimated Time**: 30-45 minutes to run complete test suite locally

---

## Next Steps

1. **Install Composer**: `brew install composer`
2. **Run PHPUnit tests**: `composer test`
3. **Run integration tests**: Docker + npm test
4. **Push to trigger CI/CD**: `git push origin claude-dev`
5. **Document results**: Fill in test results template above
6. **Mark as complete**: Once all tests pass

---

**Status**: Ready for testing - all test code written, need execution verification.
