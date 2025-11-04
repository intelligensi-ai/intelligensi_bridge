# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Intelligensi Bridge** is a Drupal 11 custom module providing REST API endpoints for content export/import operations. The module acts as a bridge for external systems to interact with Drupal content programmatically.

## Architecture

### Core Components

**Controller Layer** (`src/Controller/IntelligensiBridgeController.php`)
- Single controller handling all API endpoints
- Uses Drupal dependency injection for EntityTypeManager and AccountProxy services
- All endpoints return JsonResponse objects

**API Endpoints**
1. **GET `/api/info`** - Returns site metadata (name, slogan, timestamp)
2. **POST `/api/update-homepage`** - Updates the most recent promoted node's body field
3. **GET `/api/bulk-export`** - Exports published nodes with pagination (max 50/page)
4. **POST `/api/import-nodes`** - Creates nodes from JSON payload (max 50/request)

**Permission Model**
- `access intelligensi api` - Required for read operations (info, bulk-export)
- `administer intelligensi content` - Required for write operations (update-homepage, import-nodes)

### Security Features

- CSRF token validation on POST endpoints (configured in routing.yml)
- Input sanitization using `filter_var()` with `FILTER_SANITIZE_STRING`
- Content filtered through Drupal's `basic_html` text format
- Access checks on all entity queries (`accessCheck(TRUE)`)
- Rate limiting: max 50 items per import/export request
- Entity-level access validation (`$node->access('view')`)
- Revision tracking on updates with user attribution

## Development Commands

### Module Installation
```bash
# Enable the module
drush en intelligensi_bridge

# Clear cache after code changes
drush cr
```

### Testing API Endpoints

```bash
# Test site info endpoint
curl -H "Content-Type: application/json" http://your-site.local/api/info

# Test bulk export with pagination
curl -H "Content-Type: application/json" "http://your-site.local/api/bulk-export?page=1&limit=20"

# Test import nodes (requires authentication + CSRF token)
curl -X POST \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: YOUR_TOKEN" \
  --cookie "SESSION_COOKIE" \
  -d '[{"title":"Test","body":"Test body","type":"page"}]' \
  http://your-site.local/api/import-nodes
```

### Drupal Code Standards

```bash
# Install PHP CodeSniffer with Drupal standards
composer require --dev drupal/coder
vendor/bin/phpcs --standard=Drupal intelligensi_bridge/

# Auto-fix coding standards
vendor/bin/phpcbf --standard=Drupal intelligensi_bridge/
```

## Module Structure

```
intelligensi_bridge/
├── intelligensi_bridge/
│   ├── intelligensi_bridge.info.yml      # Module metadata, Drupal 11 requirement
│   ├── intelligensi_bridge.routing.yml   # Route definitions with permissions
│   └── intelligensi_bridge.permissions.yml # Permission definitions
└── src/
    └── Controller/
        └── IntelligensiBridgeController.php # All API logic
```

## Key Implementation Details

**Homepage Update Logic**
- Finds the most recent published, promoted node
- Prepends new content to existing body field
- Creates new revision with attribution to current user
- Uses revision log: "Updated via Intelligensi Bridge API"

**Bulk Export Features**
- Returns paginated node data (default 20, max 50 per page)
- Includes UUID for cross-site synchronization
- 5-minute cache on responses (`setMaxAge(300)`)
- Returns absolute URLs for canonical node pages
- X-Total-Count header for pagination metadata

**Import Validation**
- Validates node type exists before creation
- Enforces new entity creation (`enforceIsNew()`)
- Partial success handling with 207 Multi-Status responses
- Detailed error reporting per item with index reference

## Common Development Tasks

When adding new endpoints:
1. Define route in `intelligensi_bridge.routing.yml`
2. Add permission check to requirements section
3. Implement controller method returning JsonResponse
4. Add error logging via `\Drupal::logger('intelligensi_bridge')`
5. Clear cache: `drush cr`

When modifying export fields:
- Update the array structure in `bulkExport()` method
- Consider entity field access checks for new fields
- Test pagination with large datasets

When adding import capabilities:
- Validate all input fields before entity creation
- Use appropriate text format for body fields
- Maintain 50-item limit for performance
- Return detailed error messages with item index
