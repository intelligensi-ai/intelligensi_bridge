#!/bin/bash

# Setup WordPress for integration testing
# This script runs inside the WP-CLI container

set -e

echo "🚀 Setting up WordPress for integration testing..."

# Wait for WordPress to be ready
echo "⏳ Waiting for WordPress to be ready..."
sleep 10

# Install WordPress
echo "📦 Installing WordPress..."
wp core install \
  --url=http://localhost:8080 \
  --title="Intelligensi Test Site" \
  --admin_user=admin \
  --admin_password=password \
  --admin_email=admin@example.com \
  --skip-email \
  --allow-root \
  --path=/var/www/html

echo "✅ WordPress installed"

# Activate Intelligensi Connector Plugin
echo "🔌 Activating Intelligensi Connector plugin..."
wp plugin activate intelligensi-connector --allow-root --path=/var/www/html

echo "✅ Plugin activated"

# Create test content
echo "📝 Creating test content..."

# Create 10 test posts
for i in {1..10}; do
  wp post create \
    --post_title="Test Post $i" \
    --post_content="This is test content for post $i. Lorem ipsum dolor sit amet." \
    --post_status=publish \
    --post_author=1 \
    --allow-root \
    --path=/var/www/html
done

# Create 3 pages
wp post create \
  --post_type=page \
  --post_title="About Us" \
  --post_content="About page content" \
  --post_status=publish \
  --allow-root \
  --path=/var/www/html

wp post create \
  --post_type=page \
  --post_title="Contact" \
  --post_content="Contact page content" \
  --post_status=publish \
  --allow-root \
  --path=/var/www/html

wp post create \
  --post_type=page \
  --post_title="Services" \
  --post_content="Services page content" \
  --post_status=publish \
  --allow-root \
  --path=/var/www/html

# Create categories
wp term create category "Technology" --allow-root --path=/var/www/html
wp term create category "Business" --allow-root --path=/var/www/html
wp term create category "Lifestyle" --allow-root --path=/var/www/html

# Create tags
wp term create post_tag "wordpress" --allow-root --path=/var/www/html
wp term create post_tag "migration" --allow-root --path=/var/www/html
wp term create post_tag "cms" --allow-root --path=/var/www/html

echo "✅ Test content created"

# Display site info
echo ""
echo "📊 WordPress Site Information:"
echo "================================"
wp core version --allow-root --path=/var/www/html
echo "URL: http://localhost:8080"
echo "Admin User: admin"
echo "Admin Password: password"
echo ""

# Display content summary
echo "📈 Content Summary:"
echo "================================"
echo "Posts: $(wp post list --post_type=post --format=count --allow-root --path=/var/www/html)"
echo "Pages: $(wp post list --post_type=page --format=count --allow-root --path=/var/www/html)"
echo "Categories: $(wp term list category --format=count --allow-root --path=/var/www/html)"
echo "Tags: $(wp term list post_tag --format=count --allow-root --path=/var/www/html)"
echo ""

echo "✅ WordPress setup complete!"
echo "🧪 Ready for integration tests"
