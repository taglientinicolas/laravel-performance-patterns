# Query Optimization

## Overview

Writing queries that return correct results is necessary but not sufficient. In production, query efficiency determines whether an application scales gracefully or degrades under load. This section covers practical query-level patterns that reduce the amount of work the database must do, the amount of data transferred over the network, and the memory consumed by the PHP process.

---

## The Problem

Several common patterns generate more database work than necessary:

- Fetching all columns when only a few are needed
- Loading entire collections into memory to perform operations PHP could delegate to the database
- Using Eloquent methods that trigger queries in ways that are not immediately obvious
- Processing large datasets without batching, causing memory exhaustion

These problems are often invisible in development and surface only at scale.

---

## Example

```php
// ❌ Fetches every column, loads all records into PHP memory, then filters
User::all()->where('active', true);

// ✅ Filters at the database level, transfers only what is needed
User::where('active', true)->get();
```

---

## Solution

### 1. Select only the columns you need

`SELECT *` transfers unnecessary data across the network and forces the database to read columns that will never be used. Specify columns explicitly.

```php
// ❌
User::all();

// ✅
User::select('id', 'name', 'email')->get();

// ✅ With eager loading — constrain the relationship columns too
Post::with('author:id,name')->select('id', 'title', 'user_id')->get();
```

### 2. Push aggregations to the database

PHP is not the right tool for summing, counting, or averaging large datasets. These operations belong in SQL.

```php
// ❌ Loads all orders into memory to sum in PHP
$total = Order::where('user_id', $id)->get()->sum('amount');

// ✅ Single aggregation query
$total = Order::where('user_id', $id)->sum('amount');
```

### 3. Use `exists()` instead of `first()` for existence checks

`first()` fetches the full model row. `exists()` produces `SELECT 1 ... LIMIT 1`, which is cheaper.

```php
// ❌ Retrieves a full row just to check a boolean condition
if (User::where('email', $email)->first()) { }

// ✅
if (User::where('email', $email)->exists()) { }
```

### 4. Use `pluck()` for single-column extraction

```php
// ❌ Fetches full User models, then extracts emails in PHP
User::select('email')->get()->pluck('email');

// ✅ Returns a flat collection of email strings directly
User::pluck('email');
```

### 5. Process large datasets in batches

Loading 100,000 records into a single collection will exhaust PHP memory. Use `chunk()` or `chunkById()` to process records in bounded batches.

```php
// ❌ Loads entire table into memory
User::all()->each(fn ($user) => $this->notify($user));

// ✅ Processes 500 records per query, bounded memory usage
User::chunk(500, function ($users) {
    $users->each(fn ($user) => $this->notify($user));
});

// ✅ Preferred when the query has an ORDER BY on the primary key
//    Avoids the offset-skipping issue that chunk() can exhibit with deletions
User::chunkById(500, function ($users) {
    $users->each(fn ($user) => $this->notify($user));
});
```

### 6. Use `lazy()` or `cursor()` for large iterations

`lazy()` wraps `chunkById()` internally and returns a `LazyCollection`, processing records in batches without loading the full result set into memory at once.

```php
// ✅ Processes records in internal chunks, bounded memory
foreach (User::lazy() as $user) {
    $this->process($user);
}
```

`cursor()` issues a single query and streams rows one at a time using a PHP generator, keeping the database connection open for the duration of the iteration. It uses less memory than `lazy()` but holds a persistent connection.

```php
// ✅ Single query, one record in memory at a time
// Avoid for long-running processes — holds the DB connection open
foreach (User::cursor() as $user) {
    $this->process($user);
}
```

Prefer `lazy()` for most batch processing. Use `cursor()` only when minimising query count matters more than connection duration.

### 7. Use `when()` for conditional query building

`when()` applies a constraint only if the first argument is truthy, keeping the query in a single fluent chain without explicit `if` branching.

```php
// ❌ Separate queries per condition
if ($request->has('status')) {
    $users = User::where('status', $request->status)->get();
} else {
    $users = User::get();
}

// ✅ Single query path, condition applied only when present
$users = User::when($request->status, fn ($q, $status) =>
    $q->where('status', $status)
)->get();
```

---

## Why It Matters

Individual query inefficiencies compound quickly. A single endpoint that loads unnecessary columns, performs PHP-level aggregations, and checks existence with `first()` may execute acceptably at low traffic. As concurrent requests increase, the cumulative cost — more data transferred, more memory allocated, more CPU time spent — becomes measurable in both response time and infrastructure cost.

---

## Production Notes

**Profile before optimising.**  
Use Laravel Telescope, Debugbar, or the `DB::listen()` hook to identify which queries are actually slow before changing code. Optimising the wrong query has no impact.

**`chunk()` can skip records if rows are deleted during iteration.**  
`chunk()` uses `OFFSET`-based pagination. If records are deleted inside the chunk callback, the offset shifts and some records may be skipped. Use `chunkById()` when mutations happen during iteration.

**Column selection breaks some Eloquent features.**  
Specifying columns with `select()` may cause issues with methods that depend on hidden attributes, `$appends`, or relationships that require a foreign key column. Ensure the foreign key columns are always included when eager loading.

**Raw expressions bypass query builder safety.**  
`selectRaw`, `whereRaw`, and `orderByRaw` are useful for expressions the query builder cannot express, but they bypass parameter binding safety if used carelessly. Always pass user input as bound parameters, never interpolated strings.

```php
// ❌ SQL injection risk
->whereRaw("status = '{$request->status}'")

// ✅ Safe
->whereRaw('status = ?', [$request->status])
```
