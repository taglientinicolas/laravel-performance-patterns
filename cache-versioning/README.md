# Cache Versioning

## Overview

Cache versioning is a technique for invalidating specific cached values without issuing a global cache flush. It is particularly relevant in systems that share a single cache store across multiple services, or where a full cache flush would cause a thundering herd of requests hitting the database simultaneously.

---

## The Problem

Static cache keys do not reflect changes in the underlying data. When a model is updated, its cached representation stays valid until the TTL expires — or until someone manually clears it.

The naive solution is `Cache::flush()`. This works in simple setups but has significant drawbacks:

- Flushes **all** cached data, including unrelated entries
- Can trigger a thundering herd effect when all keys regenerate simultaneously
- Is not safe in shared cache environments (Redis used by multiple applications)

---

## Example

```php
// ❌ Static key — stale data persists until TTL expires regardless of updates
$profile = Cache::remember('user_profile_1', 3600, fn () =>
    User::with('profile')->find(1)
);
```

See [`example.php`](./example.php) for full implementations of both versioning approaches.

---

## Solution

Embed a version signal directly in the cache key. When the underlying data changes, the key changes too — making the old cached value unreachable without explicitly deleting it.

**1. Timestamp-based key** — uses the model's `updated_at` as a natural version signal:

```php
$user = User::find(1);
$key  = "user:{$user->id}:profile:v{$user->updated_at->timestamp}";

$profile = Cache::remember($key, 3600, fn () => $user->load('profile'));
```

**2. Explicit version counter** — stores a version integer in cache and increments it on change:

```php
// Invalidate by incrementing — old keys become orphans
Cache::increment("user:{$user->id}:version");
```

---

## Why It Matters

Cache invalidation is one of the more error-prone concerns in application development. Getting it wrong leads to:

- Users seeing outdated data after a change
- Inconsistent state across services sharing the same cache
- Difficult-to-reproduce bugs tied to timing and TTL windows

Versioned keys make invalidation explicit and deterministic, regardless of TTL settings.

---

## Production Notes

**Orphaned keys accumulate over time.**  
Timestamp and version-based keys are never explicitly deleted — they simply become unreachable. This is generally acceptable, as caches operate under a fixed memory budget and evict entries via LRU or similar policies. However, in memory-constrained environments, monitor cache memory usage and consider shorter TTLs for versioned keys.

**Encapsulate key generation in the model or a dedicated service.**  
Generating cache keys inline across the codebase leads to inconsistencies. A `cacheKey()` method on the model or a dedicated `UserCacheService` centralises the logic and makes changes easier to manage.

**Timestamp precision may not be sufficient for high-frequency updates.**  
If a model can be updated multiple times per second (e.g., via a background job), `updated_at` (second precision) may collide. In such cases, prefer an explicit version counter or a UUID-based key.

**In multi-server deployments, ensure clock synchronisation.**  
Timestamp-based keys rely on `updated_at` from the database, not the server clock, so clock skew between application servers is not an issue. However, if you generate timestamps locally (e.g., `now()->timestamp`), ensure NTP is configured.
