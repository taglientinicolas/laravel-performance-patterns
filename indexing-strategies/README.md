# Indexing Strategies

## Overview

Database indexes are the most impactful performance lever available at the schema level. A well-optimised query running against an unindexed column is still a slow query. Conversely, a mediocre query against a properly indexed column often performs well enough that further optimisation is unnecessary.

This section covers practical indexing decisions in the context of Laravel migrations and Eloquent query patterns.

---

## The Problem

Without indexes, the database engine must scan every row in a table to satisfy a query — a full table scan. On tables with millions of rows, this is expensive regardless of how well the query is written.

Common symptoms of missing indexes:

- Queries that are fast in development (small dataset) but degrade significantly in production
- High CPU usage on the database server under normal load
- `EXPLAIN` output showing `type: ALL` (MySQL) or `Seq Scan` (PostgreSQL)

Indexes are not free. They consume disk space, slow down write operations, and increase memory usage for the buffer pool. The goal is not to index everything, but to index the right columns.

---

## Example

```php
// This query will perform a full table scan on a large orders table
// if there is no index on user_id
Order::where('user_id', $userId)->where('status', 'pending')->get();

// With a composite index on (user_id, status), the database resolves
// this query using the index alone, without touching the main table rows
```

---

## Solution

### Single-column indexes

Add indexes on columns frequently used in `WHERE`, `ORDER BY`, or `JOIN` conditions.

```php
// Migration
$table->index('status');
$table->index('created_at');
```

### Composite indexes

When queries filter or sort by multiple columns together, a composite index is more selective than individual single-column indexes.

```php
// Optimises: WHERE user_id = ? AND status = ?
$table->index(['user_id', 'status']);
```

Column order in a composite index matters. The index is useful for queries that filter on the **leftmost prefix**. An index on `(user_id, status)` is useful for `WHERE user_id = ?` alone, but an index on `(status, user_id)` is not useful for `WHERE user_id = ?` alone.

Place the most frequently filtered column first, or the most selective one if both are equally common.

### Unique indexes

Unique indexes enforce data integrity at the database level and behave as regular indexes for query resolution.

```php
$table->unique('email');
$table->unique(['user_id', 'post_id']); // composite unique constraint
```

### Foreign key columns

On **MySQL/InnoDB**, adding a foreign key constraint implicitly creates an index on the referencing column if one does not already exist. On **PostgreSQL**, no index is created automatically — it must be added explicitly.

Since Laravel applications commonly target both engines (or migrate between them), adding the index explicitly in the migration is the safe default.

```php
$table->foreignId('user_id')->constrained();
$table->index('user_id'); // implicit on MySQL/InnoDB; required on PostgreSQL
```

### Covering indexes

A covering index includes all columns needed to satisfy a query, allowing the engine to resolve it entirely from the index without reading the main table rows.

```php
// Query: SELECT id, name FROM users WHERE status = 'active'
// A covering index on (status, id, name) resolves this without a table lookup
$table->index(['status', 'id', 'name']);
```

Covering indexes are most valuable for high-frequency read queries on large tables.

### Partial indexes (PostgreSQL / MySQL 8+)

Partial indexes cover only a subset of rows, keeping the index small and efficient.

```php
// PostgreSQL: index only active users
DB::statement('CREATE INDEX active_users_email_idx ON users (email) WHERE deleted_at IS NULL');
```

---

## Why It Matters

The difference between a full table scan and an index lookup on a multi-million-row table can be the difference between a 3,000ms query and a 2ms query. No amount of application-level optimisation compensates for missing indexes on frequently queried columns.

Indexes are also the most durable performance investment. Unlike caching, which must be invalidated, or query refactoring, which requires code changes, an index added to a migration continues to benefit every query against that column without further maintenance.

---

## Production Notes

**Use `EXPLAIN` (or `EXPLAIN ANALYZE`) to verify index usage.**  
Add an index, then verify with `EXPLAIN` that the query plan actually uses it. MySQL may choose not to use an index if the optimizer estimates a full scan is cheaper (e.g., on very small tables or low-cardinality columns).

```php
$plan = DB::select('EXPLAIN SELECT * FROM orders WHERE user_id = ? AND status = ?', [$userId, 'pending']);
dd($plan);
```

Look for `type: ref` or `type: range` in MySQL output. `type: ALL` indicates a full table scan.

**Low-cardinality columns are poor index candidates.**  
A boolean column (`is_active`) with only two distinct values is not a good standalone index candidate — the optimizer may choose a full scan regardless. However, it can be useful as the second column in a composite index alongside a high-cardinality column.

**Adding indexes to large production tables requires care.**  
On MySQL, `ALTER TABLE` to add an index can lock the table depending on the engine and MySQL version. Use `CREATE INDEX ... ALGORITHM=INPLACE, LOCK=NONE` where supported, or a tool like `gh-ost` or `pt-online-schema-change` for zero-downtime migrations on large tables.

**Monitor index usage over time.**  
Indexes added for a query pattern that no longer exists become write overhead with no read benefit. In PostgreSQL, `pg_stat_user_indexes` shows usage statistics per index. In MySQL, the `sys.schema_unused_indexes` view provides similar information.

**Do not add indexes speculatively.**  
Index every column you think might be queried, and you will slow down writes and increase storage without measurable read benefit. Add indexes in response to measured slow queries, not in anticipation of them.
