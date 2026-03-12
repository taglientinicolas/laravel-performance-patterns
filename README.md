# laravel-performance-patterns

A collection of production-oriented performance patterns for Laravel applications.

Each pattern documents a real problem encountered in production systems, the recommended solution, and the trade-offs involved.

---

## Why performance matters in real systems

Performance problems in Laravel are rarely dramatic at first. They emerge gradually: a query that is fine at 10,000 rows becomes a bottleneck at 1,000,000. A page that loads in 200ms under development takes 4 seconds with real data. The patterns in this repository address the class of issues that are invisible in development and expensive in production.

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

**Related repositories**  
For structural application patterns (service layer, repository, DTOs, error handling), see [php-backend-architecture](https://github.com/taglientinicolas/php-backend-architecture).  
For design patterns used in real backend systems, see [php-design-patterns-in-practice](https://github.com/taglientinicolas/php-design-patterns-in-practice).

---

## Author

**Nicolas Taglienti** — Backend Engineer, PHP / Laravel  
[linkedin.com/in/nicolastaglienti](https://www.linkedin.com/in/nicolastaglienti/)
