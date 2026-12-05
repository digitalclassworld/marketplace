<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'type',
        'category',
        'category_id',
        'author_name',
        'author_avatar',
        'author_role',
        'views',
        'status',
        'published_at',
        'allow_comments',
        'is_featured',
        'tags',
        'meta_title',
        'meta_description',
        'focus_keyword',
    ];

    protected $casts = [
        'tags'           => 'array',
        'published_at'   => 'datetime',
        'allow_comments' => 'boolean',
        'is_featured'    => 'boolean',
        'views'          => 'integer',
    ];

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class, 'post_id')->where('is_approved', true)->latest();
    }

    /**
     * Scope for published posts.
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'Published')->latest('published_at');
    }

    /**
     * Get accessible featured image URL (handles uploads, storage, full URLs, and fallback).
     */
    public function getFeaturedImageUrlAttribute(): string
    {
        $fallback = 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=1200&auto=format&fit=crop&q=80';
        if (!empty($this->featured_image)) {
            $img = preg_replace('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?\//', '/', $this->featured_image);
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                return $img;
            }
            $clean = ltrim($img, '/');
            if (\App\Support\PersistentUpload::exists($clean) || is_file(public_path('storage/' . $clean))) {
                return '/' . $clean;
            }
        }
        return $fallback;
    }

    /**
     * Get author avatar URL.
     */
    public function getAuthorAvatarUrlAttribute(): string
    {
        if (!empty($this->author_avatar)) {
            $avatar = preg_replace('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?\//', '/', $this->author_avatar);
            if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
                return $avatar;
            }
            $clean = ltrim($avatar, '/');
            if (\App\Support\PersistentUpload::exists($clean) || is_file(public_path('storage/' . $clean))) {
                return '/' . $clean;
            }
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->author_name ?: 'Admin') . '&background=0066ff&color=fff&size=100&bold=true';
    }

    /**
     * Estimated reading time in minutes.
     */
    public function getReadingTimeAttribute(): int
    {
        $wordCount = str_word_count(strip_tags((string)$this->content));
        return max(1, (int)ceil($wordCount / 200));
    }
}

