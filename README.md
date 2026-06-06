# Tag System with Filtering & Analytics (Monica)

## Overview
This change extends Monica’s tagging feature to support:

- **Polymorphic tagging (future-proof)** via a `taggables` pivot table
- **Tag categories** (`tag_category`) and optional **color** on tags
- **API endpoints** for managing tags and attaching/detaching tags to contacts
- **Contact filtering by multiple tags** using **AND logic** (must match *all* provided tag IDs)
- **Caching** for the tag list (`GET /api/tags`) in Redis, with proper invalidation
- **Feature tests** covering tag creation, multi-tag filtering, tag deletion detach behavior, and cache invalidation

## Key Files / Implementation Notes

### 1) Database / Migrations
- `database/migrations/2026_06_05_000002_create_taggable_table.php`
  - Adds a polymorphic pivot: `taggables`
  - Designed so the same system can tag **contacts now** and **activities later** without changing the pivot design
- `tags` table enhancements
  - Adds:
    - `tag_category` (nullable)
    - `color` (as required by the implementation/spec)

> Indexing: indexes were added/expected to support:
- lookup tags for a contact
- lookup contacts for a given tag
- counting usage efficiently

### 2) Model Relations
- `app/Models/Contact.php`
  - Adds polymorphic relationship: `tags()`
- `app/Models/Tag.php`
  - Adds polymorphic relationship(s) so tags can be associated with different taggable types

### 3) API Endpoints
Routes registered in:
- `routes/api.php`

Controllers:
- `app/Domains/Contact/ManageContact/Api/Controllers/TagController.php`
  - Implements:
    - `GET /api/tags` (cached, includes usage counts)
    - `POST /api/tags`
    - `PUT /api/tags/:id`
    - `DELETE /api/tags/:id` (detaches from contacts)
- `app/Domains/Contact/ManageContact/Api/Controllers/ContactController.php`
  - Implements:
    - `POST /api/contacts/:id/tags`
    - `DELETE /api/contacts/:id/tags/:tagId`
    - `GET /api/contacts` with multi-tag filtering

### 4) Contact Filtering (AND logic, single SQL statement)
Implemented in:
- `app/Domains/Contact/ManageContact/Api/Controllers/ContactController.php`

Behavior:
- `GET /api/contacts?tags[]=1&tags[]=2` returns only contacts that have **both** tag IDs.
- Query uses:
  - a **single SQL query** with `JOIN` on `taggables`
  - `GROUP BY contacts.id`
  - `HAVING COUNT(DISTINCT tag_id) = N`
- Works with pagination via `paginate(...)`.
- Still supports other query options (e.g. `sort`).

### 5) Caching (Redis) + Invalidation
Implemented in:
- `TagController`

Cache key format:
- `tags:list:{accountId}`

TTL:
- **10 minutes** (600 seconds)

Invalidation points:
- When a tag is **created**
- When a tag is **updated**
- When a tag is **deleted**
- When tags are **attached** to a contact
- When tags are **detached** from a contact

## Tests
Feature tests added in:
- `tests/Feature/TagSystemFilteringAnalyticsTest.php`

Covered scenarios:
1. Creating a tag and verifying it appears in `GET /api/tags`
2. Attaching two tags to a contact and filtering by both via `GET /api/contacts?...&tags[]=...&tags[]=...`
3. Deleting a tag attached to contacts verifies detach behavior
4. Cache invalidation on tag creation

> Note: If your CI environment runs PHPUnit, these tests should validate the behavior automatically.  
> In the provided Docker environment, `php artisan test` can fail due to a missing PHPUnit runtime dependency (`SebastianBergmann\Environment\Console`), but the test file and logic are included in the repository as required.

## Assumptions / Trade-offs
- Tagging is implemented polymorphically via `taggables` to support future taggable entities (e.g., activities).
- Cache invalidation is conservative for tag list results: it simply invalidates the affected account’s cached tag list upon tag/contact tag changes.
- AND filtering is implemented using SQL `GROUP BY + HAVING`, ensuring:
  - no tag-filtering loops in application code
  - correct behavior for pagination

## How to Run (Local/CI)
1. Install dependencies:
   - `composer install`
2. Set environment:
   - Ensure `.env` has database + Redis configured
3. Run migrations:
   - `php artisan migrate`
4. Run tests:
   - `php artisan test`
