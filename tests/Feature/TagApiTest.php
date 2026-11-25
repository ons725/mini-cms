<?php

use App\Models\Post;
use App\Models\Tag;

it('lists the tags with their published post count', function () {
    Tag::factory()->create();

    $this->getJson('/api/tags')
        ->assertOk()
        ->assertJsonStructure([
            'data' => ['*' => ['id', 'name', 'slug', 'posts_count']],
        ]);
});

it('shows a tag', function () {
    $tag = Tag::factory()->create();

    $this->getJson('/api/tags/'.$tag->id)
        ->assertOk()
        ->assertJsonPath('data.id', $tag->id)
        ->assertJsonPath('data.slug', $tag->slug);
});

it('filters the posts by tag slug', function () {
    $tag = Tag::factory()->create();
    $tagged = Post::factory()->published()->create();
    $tagged->tags()->attach($tag);
    Post::factory()->published()->create();

    $this->getJson('/api/posts?tag='.$tag->slug)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $tagged->id);
});

it('returns a 404 for an unknown tag id', function () {
    $this->getJson('/api/tags/999999')
        ->assertNotFound();
});
