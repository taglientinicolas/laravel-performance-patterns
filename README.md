# laravel-performance-patterns

A curated collection of production-oriented performance patterns for Laravel applications.

Each pattern documents a real problem encountered in production systems, the recommended solution, and the trade-offs involved. The goal is not to cover every edge case, but to provide clear, technically accurate references for engineers working on scalable Laravel applications.

---

## Patterns

| Pattern | Problem addressed |
|---|---|
| [N+1 Queries](./n-plus-one-queries/README.md) | Relationship loading that generates one query per record |
| [Cache Versioning](./cache-versioning/README.md) | Stale cache invalidation without flushing the entire store |
| [Query Optimization](./query-optimization/README.md) | Inefficient queries causing unnecessary database load |
| [Indexing Strategies](./indexing-strategies/README.md) | Missing or incorrect indexes causing full table scans |

---

## Scope

These patterns focus on the **application and database layer**. Infrastructure-level concerns (CDN, load balancing, horizontal scaling) are outside the scope of this repository.

All examples target **Laravel 9+** and **MySQL/MariaDB** unless otherwise stated. Concepts generally apply to earlier versions with minor adjustments.

---

## Author

**Nicolas Taglienti** — Backend Engineer, PHP / Laravel  
[linkedin.com/in/nicolastaglienti](https://www.linkedin.com/in/nicolastaglienti/)
