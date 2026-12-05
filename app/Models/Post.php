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
     * Branded inline SVG placeholder used only when no featured image was set or an uploaded file is unavailable.
     */
    public static function placeholderSvg(string $title = 'Digital Class Article', string $category = 'Blog'): string
    {
        $safeCat = htmlspecialchars(mb_strimwidth($category ?: 'Blog', 0, 26, '…'), ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars(mb_strimwidth($title ?: 'Article', 0, 44, '…'), ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630" width="1200" height="630">'
            . '<defs><linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="#eff6ff"/><stop offset="55%" stop-color="#dbeafe"/><stop offset="100%" stop-color="#e0e7ff"/>'
            . '</linearGradient></defs>'
            . '<rect width="1200" height="630" fill="url(#bg)"/>'
            . '<circle cx="1050" cy="110" r="190" fill="#bfdbfe" opacity="0.45"/>'
            . '<circle cx="150" cy="540" r="210" fill="#c7d2fe" opacity="0.45"/>'
            . '<rect x="510" y="135" width="180" height="120" rx="22" fill="#2563eb" opacity="0.12"/>'
            . '<rect x="546" y="160" width="108" height="70" rx="10" fill="none" stroke="#2563eb" stroke-width="6"/>'
            . '<circle cx="578" cy="186" r="8" fill="#2563eb"/>'
            . '<path d="M558 218 l24-22 18 16 14-12 28 18" fill="none" stroke="#2563eb" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>'
            . '<rect x="500" y="280" width="200" height="36" rx="18" fill="#2563eb"/>'
            . '<text x="600" y="304" font-family="Arial,sans-serif" font-size="16" font-weight="700" fill="#ffffff" text-anchor="middle">' . $safeCat . '</text>'
            . '<text x="600" y="370" font-family="Arial,sans-serif" font-size="38" font-weight="800" fill="#0f172a" text-anchor="middle">' . $safeTitle . '</text>'
            . '<text x="600" y="420" font-family="Arial,sans-serif" font-size="20" font-weight="600" fill="#475569" text-anchor="middle">Digital Class Educational World</text>'
            . '</svg>';

        return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
    }

    /**
     * Check whether this post currently resolves to a real stored/external image (vs placeholder).
     */
    public function getHasValidFeaturedImageAttribute(): bool
    {
        if (empty($this->featured_image)) {
            return false;
        }
        $img = preg_replace('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?\//', '/', $this->featured_image);
        if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://') || str_starts_with($img, 'data:image/')) {
            return true;
        }
        $clean = ltrim($img, '/');
        return \App\Support\PersistentUpload::exists($clean) || is_file(public_path('storage/' . $clean));
    }

    /**
     * Check whether a previously uploaded local file path is saved in DB but missing from storage.
     */
    public function getHasMissingUploadAttribute(): bool
    {
        if (empty($this->featured_image)) {
            return false;
        }
        $img = preg_replace('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?\//', '/', $this->featured_image);
        if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://') || str_starts_with($img, 'data:image/')) {
            return false;
        }
        $clean = ltrim($img, '/');
        return !(\App\Support\PersistentUpload::exists($clean) || is_file(public_path('storage/' . $clean)));
    }

    /**
     * Get accessible featured image URL (handles uploads, storage, full URLs, and clean neutral placeholder).
     */
    public function getFeaturedImageUrlAttribute(): string
    {
        if (!empty($this->featured_image)) {
            $img = preg_replace('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?\//', '/', $this->featured_image);
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://') || str_starts_with($img, 'data:image/')) {
                return $img;
            }
            $clean = ltrim($img, '/');
            if (\App\Support\PersistentUpload::exists($clean) || is_file(public_path('storage/' . $clean))) {
                return '/' . $clean;
            }
        }
        return self::placeholderSvg($this->title ?? 'Article', $this->category ?? 'Blog');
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

