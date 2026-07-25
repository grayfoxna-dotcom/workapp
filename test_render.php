<?php

$post = \App\Models\Post::firstOrCreate(
    ['title' => 'Test Post'],
    ['type' => 'article', 'slug' => 'test-post', 'content' => 'Test', 'is_active' => true]
);

$post->blocks()->delete();
$post->blocks()->create([
    'type' => 'text',
    'content' => ['html' => '<p>Hello World</p>'],
    'sort_order' => 1
]);

// We just output length to confirm it renders without crashing
$html = view('posts.show', ['post' => $post->load('blocks')])->render();
echo "Render success! HTML length: " . strlen($html) . " bytes.\n";
