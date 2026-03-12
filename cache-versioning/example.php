<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

// ----------------------------------------------------------------------------
// APPROACH 1: Static cache key (problematic)
// ----------------------------------------------------------------------------

// ❌ The key never changes. If the user updates their profile,
//    this entry remains stale until the TTL expires.
$profile = Cache::remember('user:1:profile', 3600, fn () =>
    User::with('profile')->find(1)
);

// ----------------------------------------------------------------------------
// APPROACH 2: Timestamp-based versioning
// The key is tied to updated_at. Any save() on the model changes the key,
// making the old cached value unreachable immediately.
// ----------------------------------------------------------------------------

$user = User::find(1);
$key  = sprintf('user:%d:profile:v%d', $user->id, $user->updated_at->timestamp);

// ✅ Old key becomes orphaned as soon as updated_at changes
$profile = Cache::remember($key, 3600, fn () => $user->load('profile'));

// ----------------------------------------------------------------------------
// APPROACH 3: Explicit version counter
// Provides manual control over invalidation without relying on model timestamps.
// Useful when the cached data depends on multiple models or external factors.
// ----------------------------------------------------------------------------

$versionKey = "user:{$user->id}:version";

// Initialise version if not yet stored
Cache::rememberForever($versionKey, fn () => 1);

$version = (int) Cache::get($versionKey);
$key     = "user:{$user->id}:profile:v{$version}";

$profile = Cache::remember($key, 3600, fn () => $user->load('profile'));

// To invalidate: increment the version; old keys become unreachable
Cache::increment($versionKey);

// ----------------------------------------------------------------------------
// APPROACH 4: Encapsulated in the Model
// Centralises key generation. Prevents scattered, inconsistent key strings.
// ----------------------------------------------------------------------------

class User extends Model
{
    public function profileCacheKey(): string
    {
        return sprintf('user:%d:profile:v%d', $this->id, $this->updated_at->timestamp);
    }

    // Returns the Profile model; key generation is internal to the User model
    public function cachedProfile(): \App\Models\Profile
    {
        return Cache::remember($this->profileCacheKey(), 3600, function () {
            return $this->profile;
        });
    }
}

// Usage — key generation is handled internally
$user    = User::find(1);
$profile = $user->cachedProfile(); // returns Profile model

// After updating the user, updated_at changes and the next call
// generates a new key, bypassing the stale cached entry automatically.
$user->update(['name' => 'Nicolas']);
$profile = $user->cachedProfile(); // fresh data, new key

// ----------------------------------------------------------------------------
// APPROACH 5: Tagged cache for grouped invalidation (Redis / Memcached only)
// Tags allow invalidating a group of related keys atomically.
// Not supported by file or database cache drivers.
// ----------------------------------------------------------------------------

$profile = Cache::tags(["user:{$user->id}"])->remember('profile', 3600, fn () =>
    $user->load('profile')
);

// Invalidates all entries tagged with this user's ID in one call
Cache::tags(["user:{$user->id}"])->flush();
