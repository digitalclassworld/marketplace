<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCmsController extends Controller
{
    /**
     * Display Blog & CMS Management matching screenshot 1 pixel-for-pixel.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'all');
        $search = $request->query('search');
        $typeFilter = $request->query('type');
        $categoryFilter = $request->query('category');
        $authorFilter = $request->query('author');
        $statusFilter = $request->query('status');

        $showDummy = config('marketplace.show_dummy_data', false);

        $query = Post::latest('published_at');

        // Tab Filter
        if ($tab === 'published') {
            $query->where('status', 'Published');
        } elseif ($tab === 'drafts') {
            $query->where('status', 'Draft');
        } elseif ($tab === 'scheduled') {
            $query->where('status', 'Scheduled');
        } elseif ($tab === 'pages') {
            $query->where('type', 'Page');
        }

        // Search Filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%")
                  ->orWhere('author_name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Dropdown Filters
        if (!empty($typeFilter)) {
            $query->where('type', $typeFilter);
        }
        if (!empty($categoryFilter)) {
            $query->where('category', $categoryFilter);
        }
        if (!empty($authorFilter)) {
            $query->where('author_name', $authorFilter);
        }
        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $dbPosts = $query->get();

        if ($showDummy && Post::count() === 0) {
            (new \Database\Seeders\PostSeeder())->run();
            $dbPosts = $query->get();
        }

        if (!$showDummy && Post::count() === 0) {
            $posts = collect();
        } else {
            $posts = $dbPosts;
        }

        if ($showDummy) {
            $stats = [
                'total_posts'     => '248',
                'posts_growth'    => '↑ 18%',
                'posts_sub'       => '+36 this month',
                'total_views'     => '1,24,560',
                'views_growth'    => '↑ 32%',
                'views_sub'       => '+28,400 this month',
                'unique_visitors' => '42,380',
                'visitors_growth' => '↑ 26%',
                'visitors_sub'    => '+8,920 this month',
                'total_comments'  => '860',
                'comments_growth' => '↑ 14%',
                'comments_sub'    => '+105 this month',
            ];

            $counts = [
                'all'       => 248,
                'published' => 186,
                'drafts'    => 32,
                'scheduled' => 14,
                'pages'     => 28,
            ];
        } else {
            $totalCount = Post::count();
            $pubCount   = Post::where('status', 'Published')->count();
            $draftCount = Post::where('status', 'Draft')->count();
            $schedCount = Post::where('status', 'Scheduled')->count();
            $pageCount  = Post::where('type', 'Page')->count();

            $stats = [
                'total_posts'     => number_format($totalCount),
                'posts_growth'    => '↑ 0%',
                'posts_sub'       => '+' . Post::where('created_at', '>=', now()->startOfMonth())->count() . ' this month',
                'total_views'     => number_format(Post::sum('views')),
                'views_growth'    => '↑ 0%',
                'views_sub'       => '0 this month',
                'unique_visitors' => number_format(round(Post::sum('views') * 0.35)),
                'visitors_growth' => '↑ 0%',
                'visitors_sub'    => '0 this month',
                'total_comments'  => number_format(\App\Models\PostComment::count()),
                'comments_growth' => '↑ 0%',
                'comments_sub'    => '0 this month',
            ];

            $counts = [
                'all'       => $totalCount,
                'published' => $pubCount,
                'drafts'    => $draftCount,
                'scheduled' => $schedCount,
                'pages'     => $pageCount,
            ];
        }

        $categories = Category::all();
        $recentPosts = Post::latest('published_at')->take(3)->get();

        return view('admin.cms.index', [
            'posts'          => $posts,
            'stats'          => $stats,
            'counts'         => $counts,
            'categories'     => $categories,
            'recentPosts'    => $recentPosts,
            'currentTab'     => $tab,
            'search'         => $search,
            'typeFilter'     => $typeFilter,
            'categoryFilter' => $categoryFilter,
            'authorFilter'   => $authorFilter,
            'statusFilter'   => $statusFilter,
        ]);
    }

    /**
     * Display Create Blog Post form matching screenshot 2 pixel-for-pixel.
     */
    public function create(): View
    {
        $categories = Category::all();

        return view('admin.cms.create', [
            'categories' => $categories,
        ]);
    }

    /**
     * Store newly created blog post.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'title'               => 'required|string|max:200',
            'slug'                => 'nullable|string|max:255',
            'content'             => 'required|string',
            'featured_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'featured_image'      => 'nullable|string|max:1000',
        ]);

        $baseSlug = $request->filled('slug') ? Str::slug($request->input('slug')) : Str::slug($request->input('title'));
        if (empty($baseSlug)) {
            $baseSlug = 'post-' . time();
        }
        $slug = $baseSlug;
        $counter = 2;
        while (Post::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        $status = $request->input('status', 'Published');
        if ($status === 'Published') {
            $publishedAt = now();
        } elseif ($status === 'Scheduled') {
            $date = $request->input('published_date');
            $time = $request->input('published_time', '10:30');
            $publishedAt = $date ? \Illuminate\Support\Carbon::parse(trim($date . ' ' . $time)) : ($request->input('published_at') ?: now()->addDay());
        } else {
            $publishedAt = null;
        }

        $tags = $request->input('tags');
        if (is_string($tags)) {
            $tags = array_values(array_filter(array_map('trim', explode(',', $tags))));
        }

        // Featured image upload handling
        $featuredImage = null;
        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $file = $request->file('featured_image_file');
            $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'blog-image';
            $fileName = time() . '_' . $baseName . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/blog');
            if (!file_exists($destinationPath)) {
                @mkdir($destinationPath, 0777, true);
            }
            $file->move($destinationPath, $fileName);
            $featuredImage = 'uploads/blog/' . $fileName;
        } elseif ($request->filled('featured_image')) {
            $featuredImage = $request->input('featured_image');
        } else {
            $featuredImage = 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=1200&auto=format&fit=crop&q=80';
        }

        $post = Post::create([
            'title'            => $request->input('title'),
            'slug'             => $slug,
            'excerpt'          => $request->input('excerpt') ?: Str::limit(strip_tags($request->input('content')), 150),
            'content'          => $request->input('content'),
            'featured_image'   => $featuredImage,
            'type'             => $request->input('type', 'Blog'),
            'category'         => $request->input('category', 'Technology'),
            'author_name'      => auth()->user()?->name ?? 'Admin',
            'author_avatar'    => auth()->user()?->avatar ?? 'https://ui-avatars.com/api/?name=Admin&background=0066ff&color=fff',
            'author_role'      => 'Super Admin',
            'status'           => $status,
            'published_at'     => $publishedAt,
            'allow_comments'   => $request->boolean('allow_comments', true),
            'is_featured'      => $request->boolean('is_featured', false),
            'tags'             => $tags ?: ['AI', 'Education', 'Productivity'],
            'meta_title'       => $request->input('meta_title') ?: ($request->input('title') . ' | Digital Class'),
            'meta_description' => $request->input('meta_description') ?: Str::limit(strip_tags($request->input('excerpt')), 160),
            'focus_keyword'    => $request->input('focus_keyword', 'AI tools for students'),
            'views'            => 0,
        ]);

        return redirect()->route('admin.cms.index')->with('success', "Blog post \"{$post->title}\" published successfully.");
    }

    /**
     * Display Edit Blog Post form.
     */
    public function edit($id): View
    {
        $post = Post::findOrFail($id);
        $categories = Category::all();

        return view('admin.cms.edit', [
            'post'       => $post,
            'categories' => $categories,
        ]);
    }

    /**
     * Update an existing blog post.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $post = Post::findOrFail($id);

        $request->validate([
            'title'               => 'required|string|max:200',
            'slug'                => 'nullable|string|max:255',
            'content'             => 'required|string',
            'featured_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'featured_image'      => 'nullable|string|max:1000',
        ]);

        $baseSlug = $request->filled('slug') ? Str::slug($request->input('slug')) : Str::slug($request->input('title'));
        if (empty($baseSlug)) {
            $baseSlug = 'post-' . $post->id;
        }
        $slug = $baseSlug;
        $counter = 2;
        while (Post::where('slug', $slug)->where('id', '!=', $post->id)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        $status = $request->input('status', $post->status);
        $publishedAt = $status === 'Published' ? ($post->published_at ?: now()) : ($status === 'Scheduled' ? $request->input('published_at', now()->addDay()) : null);

        $tags = $request->input('tags');
        if (is_string($tags)) {
            $tags = array_values(array_filter(array_map('trim', explode(',', $tags))));
        }

        // Handle file upload
        $featuredImage = $post->featured_image;
        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $file = $request->file('featured_image_file');
            $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'blog-image';
            $fileName = time() . '_' . $baseName . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/blog');
            if (!file_exists($destinationPath)) {
                @mkdir($destinationPath, 0777, true);
            }
            $file->move($destinationPath, $fileName);
            $featuredImage = 'uploads/blog/' . $fileName;
        } elseif ($request->filled('featured_image')) {
            $featuredImage = $request->input('featured_image');
        }

        $post->update([
            'title'            => $request->input('title'),
            'slug'             => $slug,
            'excerpt'          => $request->input('excerpt') ?: Str::limit(strip_tags($request->input('content')), 150),
            'content'          => $request->input('content'),
            'featured_image'   => $featuredImage,
            'type'             => $request->input('type', $post->type ?? 'Blog'),
            'category'         => $request->input('category', $post->category ?? 'Technology'),
            'status'           => $status,
            'published_at'     => $publishedAt,
            'allow_comments'   => $request->boolean('allow_comments', true),
            'is_featured'      => $request->boolean('is_featured', false),
            'tags'             => $tags ?: $post->tags,
            'meta_title'       => $request->input('meta_title') ?: ($request->input('title') . ' | Digital Class'),
            'meta_description' => $request->input('meta_description') ?: Str::limit(strip_tags($request->input('excerpt')), 160),
            'focus_keyword'    => $request->input('focus_keyword', $post->focus_keyword),
        ]);

        return redirect()->route('admin.cms.index')->with('success', "Blog post \"{$post->title}\" updated successfully.");
    }

    /**
     * Toggle post status between Published and Draft.
     */
    public function toggleStatus($id): RedirectResponse
    {
        $post = Post::findOrFail($id);
        $newStatus = $post->status === 'Published' ? 'Draft' : 'Published';
        $post->update([
            'status' => $newStatus,
            'published_at' => $newStatus === 'Published' ? ($post->published_at ?: now()) : null,
        ]);

        return redirect()->route('admin.cms.index')->with('success', "Post status changed to {$newStatus}.");
    }

    /**
     * Delete a blog post.
     */
    public function destroy($id): RedirectResponse
    {
        $post = Post::findOrFail($id);
        $title = $post->title;
        $post->delete();

        return redirect()->route('admin.cms.index')->with('success', "Post \"{$title}\" deleted successfully.");
    }

    /**
     * Export blog posts to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $posts = Post::latest()->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"posts-export-" . date('Y-m-d') . ".csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($posts) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Title', 'Slug', 'Type', 'Category', 'Author', 'Views', 'Status', 'Published At']);

            foreach ($posts as $p) {
                fputcsv($handle, [
                    $p->id,
                    $p->title,
                    $p->slug,
                    $p->type,
                    $p->category,
                    $p->author_name,
                    $p->views,
                    $p->status,
                    $p->published_at ? $p->published_at->format('d M Y, h:i A') : '-',
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }
}

