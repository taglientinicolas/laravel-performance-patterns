# N+1 Query Problem

## Overview

The N+1 problem is one of the most prevalent performance issues in Laravel applications. It occurs silently — the code looks correct, tests pass, and the problem only becomes visible under load or with larger datasets.

---

## The Problem

When iterating over a collection and accessing a relationship, Laravel fires a separate query for each record unless the relationship has been explicitly loaded upfront.

Given a collection of 100 posts, accessing `$post->author` inside a loop produces:
- 1 query to fetch all posts
- 100 queries to fetch each author individually

**Total: 101 queries.** As the dataset grows, so does the query count.

---

## Example

```php
// ❌ Generates 1 + N queries
$posts = Post::all();

foreach ($posts as $post) {
    echo $post->author->name;
}
```

---

## Solution

Use **eager loading** via `with()` to instruct Eloquent to load the relationship in a single additional query using an `IN` clause.

```php
// Generates exactly 2 queries regardless of collection size
$posts = Post::with('author')->get();

foreach ($posts as $post) {
    echo $post->author->name;
}
```

See [`example.php`](./example.php) for additional scenarios.

---

## Why It Matters

In a development environment with small datasets, N+1 issues are invisible. In production with thousands of records, they cause:

- Cascading slow response times
- Unnecessary load on the database server
- Queries that are individually fast but collectively destructive

A page rendering 50 components, each with an N+1 issue, can generate thousands of queries per request.

---

## Production Notes

**Use a query detector in local/staging environments.**  
Packages like [barryvdh/laravel-debugbar](https://github.com/barryvdh/laravel-debugbar) or [beyondcode/laravel-query-detector](https://github.com/beyondcode/laravel-query-detector) surface N+1 issues automatically during development.

**Eager load selectively.**  
Avoid loading every relationship by default. Only load what the current request actually needs. Over-eager loading can cause memory pressure when relationships return large datasets.

**Prefer `with()` at the query level over `load()` after the fact.**  
`load()` is useful when you already have a collection, but it still runs additional queries. Whenever possible, eager load at the point of retrieval.

**Be careful with conditional relationships.**  
If a relationship is only accessed in some code paths, consider `loadMissing()` to avoid redundant queries while still preventing N+1 in the paths that do access it.

**Nested eager loading compounds the benefit.**  
`Post::with(['author.profile', 'comments.user'])` loads the entire relationship graph in a fixed number of queries, independent of record count.
