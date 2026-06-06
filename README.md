# Enhanced Tagging System & Optimization Assignment

A highly optimized, scalable backend implementation upgrading the existing Tagging System in Monica CRM. Built as part of the technical assessment for Envobyte Ltd.

## 🚀 Core Approach

Coming from a heavy **PERN (PostgreSQL, Express, React, Node.js)** background, the architecture was approached with modularity, query optimization, and rapid runtime performance in mind, translating enterprise Node patterns natively into Laravel.

### 1. Database Architecture (Polymorphic Many-to-Many)
- **Choice:** Implemented a polymorphic pivot table configuration (`taggables`).
- **Reasoning:** Rather than creating tight coupling using standalone traditional join tables (e.g., `contact_tag`), a polymorphic architecture makes the tagging ecosystem **completely DRY (Don't Repeat Yourself)**. The `taggable_type` and `taggable_id` columns allow any future entities (such as *Activities*, *Deals*, or *Notes*) to inherit full tagging capabilities seamlessly without requiring future database migrations.

### 2. Multi-Tag "AND" Query Optimization
- **Choice:** Utilized Eloquent's aggregate subquery constraint (`whereHas` with a counting operator) to compile down to a single native SQL `EXISTS` statement.
- **Reasoning:** Traditional looping approaches filter records out in memory (runtime application level), causing massive performance drops on large datasets. This implementation offloads the strict "AND" matching directly to the MySQL engine database-side, fully retaining support for fast cursor-based pagination out of the box.

### 3. High-Throughput Redis Caching Strategy
- **Choice:** Leveraged the Cache-Aside pattern via Redis using unique string key-scoping (`user:{id}:tags:list`) with a 10-minute TTL.
- **Reasoning:** Read queries on metadata (like a user's tag collection) happen constantly but update infrequently. By caching database lookups and setting instant event-driven Cache Invalidation (`Cache::forget`) immediately inside the mutation lifecycle controllers (`store`, `update`, `destroy`), we achieve single-digit millisecond response times while preserving absolute data consistency.

---

## 🛠️ Modified & Added Components
- `database/migrations/xxxx_create_taggables_table.php` - Polymorphic schema with composite index strategy.
- `app/Models/Contact.php` & `App\Models/Tag.php` - Polymorphic Eloquent relationship mappings.
- `app/Http/Controllers/API/ContactController.php` - Optimized aggregate index querying logic.
- `app/Http/Controllers/API/TagController.php` - High-performance Redis caching and proactive lifecycle invalidation.
- `tests/Feature/TagSystemTest.php` - Automated feature integration suites proving isolation rules.

---

## 🧪 Testing and Validation
The entire setup was configured and validated within a **Docker (Laravel Sail)** ecosystem. Automated feature testing enforces:
1. Strict relational AND-logic filtering when queries contain multiple tags.
2. Immediate Redis cache eviction when data integrity state changes.

To execute tests within the Docker boundary, use:
```bash
./vendor/bin/sail artisan test tests/Feature/TagSystemTest.php
```
