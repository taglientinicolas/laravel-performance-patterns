<?php

declare(strict_types=1);

// ----------------------------------------------------------------------------
// SCENARIO 1: Basic N+1
// ----------------------------------------------------------------------------

// ❌ Problem: 1 query for posts + 1 query per post for its author
$posts = Post::all();

foreach ($posts as $post) {
    echo $post->author->name;
}

// ✅ Solution: 2 queries total — one for posts, one for all authors
$posts = Post::with('author')->get();

foreach ($posts as $post) {
    echo $post->author->name;
}

// ----------------------------------------------------------------------------
// SCENARIO 2: Nested relationships
// ----------------------------------------------------------------------------

// ❌ Problem: compounds for each level of nesting
$posts = Post::all();

foreach ($posts as $post) {
    echo $post->author->profile->bio;

    foreach ($post->comments as $comment) {
        echo $comment->user->name;
    }
}

// ✅ Solution: entire relationship graph loaded in 5 queries
//    (posts, authors, profiles, comments, comment users)
$posts = Post::with([
    'author.profile',
    'comments.user',
])->get();

// ----------------------------------------------------------------------------
// SCENARIO 3: Eager loading with column constraints
// Avoid loading full models when only specific columns are needed
// ----------------------------------------------------------------------------

// ✅ Load only the columns you actually use
$posts = Post::with('author:id,name,email')->get();

// ----------------------------------------------------------------------------
// SCENARIO 4: Lazy eager loading on an existing collection
// Use when you receive a collection and cannot modify the original query
// ----------------------------------------------------------------------------

$posts = Post::all();

// Loads the relationship for all records in one query
$posts->load('author');

// Loads only if not already loaded — safe to call multiple times
$posts->loadMissing('author');

// ----------------------------------------------------------------------------
// SCENARIO 5: Counting related records without loading them
// ----------------------------------------------------------------------------

// ❌ Loads all comments into memory just to count them
$posts = Post::with('comments')->get();

foreach ($posts as $post) {
    echo $post->comments->count();
}

// ✅ Adds a comments_count attribute via a single aggregation query
$posts = Post::withCount('comments')->get();

foreach ($posts as $post) {
    echo $post->comments_count;
}
