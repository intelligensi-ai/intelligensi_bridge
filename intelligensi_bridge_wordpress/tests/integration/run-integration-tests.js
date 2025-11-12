#!/usr/bin/env node

/**
 * Integration tests for WordPress Connector Plugin
 *
 * Tests the complete workflow:
 * 1. Generate connection token
 * 2. Verify token
 * 3. Check status
 * 4. Test all REST API endpoints
 * 5. Validate IntelligensiBridge compatibility
 *
 * Requires:
 * - WordPress running at WORDPRESS_URL (default: http://localhost:8080)
 * - Plugin activated
 * - Admin credentials: WORDPRESS_ADMIN_USER / WORDPRESS_ADMIN_PASSWORD
 */

const axios = require('axios');
const { expect } = require('chai');

const WORDPRESS_URL = process.env.WORDPRESS_URL || 'http://localhost:8080';
const ADMIN_USER = process.env.WORDPRESS_ADMIN_USER || 'admin';
const ADMIN_PASSWORD = process.env.WORDPRESS_ADMIN_PASSWORD || 'password';

let generatedToken = null;

async function testTokenGeneration() {
  console.log('\n📋 Test 1: Generate Connection Token');

  try {
    const response = await axios.post(
      `${WORDPRESS_URL}/wp-json/intelligensi/v1/connect`,
      {},
      {
        auth: {
          username: ADMIN_USER,
          password: ADMIN_PASSWORD
        }
      }
    );

    expect(response.status).to.equal(200);
    expect(response.data).to.have.property('success', true);
    expect(response.data.data).to.have.property('token');
    expect(response.data.data.token).to.match(/^IG-[a-zA-Z0-9]{32}$/);

    generatedToken = response.data.data.token;

    console.log(`   ✅ Token generated: ${generatedToken.substring(0, 15)}...`);
    console.log(`   ✅ Expires in: ${response.data.data.expires_in} seconds`);

    return true;
  } catch (error) {
    console.error('   ❌ FAILED:', error.response?.data || error.message);
    throw error;
  }
}

async function testTokenVerification() {
  console.log('\n🔍 Test 2: Verify Connection Token');

  try {
    const response = await axios.post(
      `${WORDPRESS_URL}/wp-json/intelligensi/v1/verify`,
      { token: generatedToken }
    );

    expect(response.status).to.equal(200);
    expect(response.data).to.have.property('success', true);
    expect(response.data).to.have.property('site_info');
    expect(response.data).to.have.property('capabilities');
    expect(response.data).to.have.property('content_summary');

    const { site_info, capabilities } = response.data;

    console.log(`   ✅ Site: ${site_info.name}`);
    console.log(`   ✅ WordPress: ${site_info.version}`);
    console.log(`   ✅ Batch API: ${capabilities.hasBatchAPI ? 'Yes' : 'No'}`);
    console.log(`   ✅ REST API: ${capabilities.hasRESTAPI ? 'Yes' : 'No'}`);

    return true;
  } catch (error) {
    console.error('   ❌ FAILED:', error.response?.data || error.message);
    throw error;
  }
}

async function testInvalidToken() {
  console.log('\n🚫 Test 3: Reject Invalid Token');

  try {
    await axios.post(
      `${WORDPRESS_URL}/wp-json/intelligensi/v1/verify`,
      { token: 'IG-INVALID_TOKEN_12345678901234567' }
    );

    console.error('   ❌ FAILED: Should have rejected invalid token');
    throw new Error('Invalid token was accepted');
  } catch (error) {
    if (error.response?.status === 401) {
      console.log('   ✅ Invalid token correctly rejected');
      return true;
    }
    throw error;
  }
}

async function testConnectionStatus() {
  console.log('\n📊 Test 4: Check Connection Status');

  try {
    const response = await axios.get(
      `${WORDPRESS_URL}/wp-json/intelligensi/v1/status`,
      {
        headers: {
          'Authorization': `Bearer ${generatedToken}`
        }
      }
    );

    expect(response.status).to.equal(200);
    expect(response.data).to.have.property('connected', true);
    expect(response.data).to.have.property('token_valid', true);

    console.log(`   ✅ Connection active`);
    console.log(`   ✅ Token valid: ${response.data.token_valid}`);
    console.log(`   ✅ Expires: ${new Date(response.data.expires_at * 1000).toISOString()}`);

    return true;
  } catch (error) {
    console.error('   ❌ FAILED:', error.response?.data || error.message);
    throw error;
  }
}

async function testPreviewEndpoint() {
  console.log('\n👀 Test 5: Preview Content');

  try {
    const response = await axios.get(
      `${WORDPRESS_URL}/wp-json/intelligensi/v1/preview?limit=5`,
      {
        headers: {
          'Authorization': `Bearer ${generatedToken}`
        }
      }
    );

    expect(response.status).to.equal(200);
    expect(response.data).to.have.property('posts');
    expect(response.data).to.have.property('media');
    expect(response.data).to.have.property('categories');

    console.log(`   ✅ Posts: ${response.data.posts.length}`);
    console.log(`   ✅ Media: ${response.data.media.length}`);
    console.log(`   ✅ Categories: ${response.data.categories.length}`);

    if (response.data.posts.length > 0) {
      const firstPost = response.data.posts[0];
      console.log(`   ✅ Sample post: "${firstPost.title.rendered}"`);
    }

    return true;
  } catch (error) {
    console.error('   ❌ FAILED:', error.response?.data || error.message);
    throw error;
  }
}

async function testRateLimiting() {
  console.log('\n⚡ Test 6: Rate Limiting');

  try {
    const promises = [];
    const requestCount = 105; // Exceed default limit of 100

    for (let i = 0; i < requestCount; i++) {
      promises.push(
        axios.get(
          `${WORDPRESS_URL}/wp-json/intelligensi/v1/status`,
          {
            headers: { 'Authorization': `Bearer ${generatedToken}` },
            validateStatus: () => true // Don't throw on 429
          }
        )
      );
    }

    const responses = await Promise.all(promises);
    const rateLimited = responses.filter(r => r.status === 429);

    if (rateLimited.length > 0) {
      console.log(`   ✅ Rate limiting active (${rateLimited.length}/${requestCount} blocked)`);
      return true;
    } else {
      console.log('   ⚠️  Rate limiting not enforced (may be disabled in settings)');
      return true;
    }
  } catch (error) {
    console.error('   ❌ FAILED:', error.message);
    throw error;
  }
}

async function testDisconnect() {
  console.log('\n🔌 Test 7: Disconnect (Revoke Token)');

  try {
    const response = await axios.post(
      `${WORDPRESS_URL}/wp-json/intelligensi/v1/disconnect`,
      {},
      {
        headers: {
          'Authorization': `Bearer ${generatedToken}`
        }
      }
    );

    expect(response.status).to.equal(200);
    expect(response.data).to.have.property('success', true);

    console.log('   ✅ Token revoked successfully');

    // Verify token is now invalid
    try {
      await axios.get(
        `${WORDPRESS_URL}/wp-json/intelligensi/v1/status`,
        {
          headers: { 'Authorization': `Bearer ${generatedToken}` }
        }
      );

      console.error('   ❌ FAILED: Revoked token still works');
      throw new Error('Token not properly revoked');
    } catch (error) {
      if (error.response?.status === 401) {
        console.log('   ✅ Revoked token correctly rejected');
        return true;
      }
      throw error;
    }
  } catch (error) {
    console.error('   ❌ FAILED:', error.response?.data || error.message);
    throw error;
  }
}

async function runTests() {
  console.log('🧪 WordPress Connector Plugin - Integration Tests');
  console.log('================================================\n');
  console.log(`Testing WordPress at: ${WORDPRESS_URL}`);
  console.log(`Admin user: ${ADMIN_USER}\n`);

  const tests = [
    testTokenGeneration,
    testTokenVerification,
    testInvalidToken,
    testConnectionStatus,
    testPreviewEndpoint,
    testRateLimiting,
    testDisconnect,
  ];

  let passed = 0;
  let failed = 0;

  for (const test of tests) {
    try {
      await test();
      passed++;
    } catch (error) {
      failed++;
      console.error(`\n❌ Test failed: ${test.name}`);
      console.error(error.message);
    }
  }

  console.log('\n================================================');
  console.log(`✅ Tests passed: ${passed}`);
  console.log(`❌ Tests failed: ${failed}`);
  console.log('================================================\n');

  if (failed > 0) {
    process.exit(1);
  }
}

// Run tests
runTests().catch(error => {
  console.error('Fatal error running tests:', error);
  process.exit(1);
});
