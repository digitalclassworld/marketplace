<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCmsController extends Controller
{
    /**
     * Display Blog & CMS Management matching screenshot 1 pixel-for-pixel.
     */
    public function index(Request $request): View|Response
    {
        $tab = $request->query('tab', 'all');
        $search = $request->query('search');
        $typeFilter = $request->query('type');
        $categoryFilter = $request->query('category');
        $authorFilter = $request->query('author');
        $statusFilter = $request->query('status');

        $showDummy = config('marketplace.show_dummy_data', false);

        $query = Post::orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id');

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

        if ($showDummy && Post::count() === 0) {
            (new \Database\Seeders\PostSeeder())->run();
        }

        $perPage = in_array((int) $request->query('per_page', 10), [10, 25, 50], true)
            ? (int) $request->query('per_page', 10)
            : 10;

        $posts = $query->paginate($perPage)->withQueryString();

        $totalCount = Post::count();
        $pubCount   = Post::where('status', 'Published')->count();
        $draftCount = Post::where('status', 'Draft')->count();
        $schedCount = Post::where('status', 'Scheduled')->count();
        $pageCount  = Post::where('type', 'Page')->count();
        $totalViews = (int) Post::sum('views');
        $commentCount = \App\Models\PostComment::count();
        $viewsToday = 0;
        if (Schema::hasTable('post_views')) {
            $viewsToday = (int) DB::table('post_views')
                ->where('viewed_date', now()->toDateString())
                ->count();
        }

        $stats = [
            'total_posts'     => number_format($totalCount),
            'published_posts' => number_format($pubCount),
            'total_views'     => number_format($totalViews),
            'views_today'     => number_format($viewsToday),
            'total_comments'  => number_format($commentCount),
            'draft_scheduled' => number_format($draftCount + $schedCount),
        ];

        $counts = [
            'all'       => $totalCount,
            'published' => $pubCount,
            'drafts'    => $draftCount,
            'scheduled' => $schedCount,
            'pages'     => $pageCount,
        ];

        $categoryPostCounts = Post::selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $categories = Category::all()->map(function ($cat) use ($categoryPostCounts) {
            $cat->posts_count = (int) ($categoryPostCounts[$cat->name] ?? 0);
            return $cat;
        });

        $authors = Post::whereNotNull('author_name')
            ->where('author_name', '!=', '')
            ->distinct()
            ->orderBy('author_name')
            ->pluck('author_name');

        $allPostsSummary = Post::orderByDesc('id')->get();
        $recentComments = \App\Models\PostComment::with('post')->latest()->take(25)->get();
        $recentViewLogs = collect();
        if (Schema::hasTable('post_views')) {
            $recentViewLogs = DB::table('post_views')
                ->join('posts', 'post_views.post_id', '=', 'posts.id')
                ->select('posts.id as post_id', 'posts.title', 'posts.slug', 'posts.category', 'post_views.created_at')
                ->orderByDesc('post_views.id')
                ->limit(15)
                ->get();
        }

        return response()
            ->view('admin.cms.index', [
                'posts'           => $posts,
                'stats'           => $stats,
                'counts'          => $counts,
                'categories'      => $categories,
                'authors'         => $authors,
                'allPostsSummary' => $allPostsSummary,
                'recentComments'  => $recentComments,
                'recentViewLogs'  => $recentViewLogs,
                'currentTab'      => $tab,
                'search'          => $search,
                'typeFilter'      => $typeFilter,
                'categoryFilter'  => $categoryFilter,
                'authorFilter'    => $authorFilter,
                'statusFilter'    => $statusFilter,
                'perPage'         => $perPage,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Real-time JSON metrics for Admin CMS live polling & KPI popups.
     */
    public function liveStats(): JsonResponse
    {
        $totalCount = Post::count();
        $pubCount = Post::where('status', 'Published')->count();
        $totalViews = (int) Post::sum('views');
        $commentCount = \App\Models\PostComment::count();
        $allPosts = Post::orderByDesc('views')->orderByDesc('id')->get(['id', 'title', 'slug', 'category', 'views', 'status']);
        $postViews = $allPosts->pluck('views', 'id')->map(fn ($v) => number_format((int) $v));
        $viewsToday = 0;
        $recentViewLogs = [];

        if (Schema::hasTable('post_views')) {
            $viewsToday = (int) DB::table('post_views')
                ->where('viewed_date', now()->toDateString())
                ->count();
            $recentViewLogs = DB::table('post_views')
                ->join('posts', 'post_views.post_id', '=', 'posts.id')
                ->select('posts.title', 'posts.slug', 'posts.category', 'post_views.created_at')
                ->orderByDesc('post_views.id')
                ->limit(10)
                ->get()
                ->map(fn ($row) => [
                    'title'    => $row->title,
                    'slug'     => $row->slug,
                    'category' => $row->category,
                    'time'     => \Illuminate\Support\Carbon::parse($row->created_at)->diffForHumans(),
                ])
                ->all();
        }

        return response()
            ->json([
                'total_posts'      => number_format($totalCount),
                'published_posts'  => number_format($pubCount),
                'total_views'      => number_format($totalViews),
                'total_views_raw'  => $totalViews,
                'views_today'      => number_format($viewsToday),
                'total_comments'   => number_format($commentCount),
                'post_views'       => $postViews,
                'views_breakdown'  => $allPosts->map(fn ($p) => [
                    'id'       => $p->id,
                    'title'    => $p->title,
                    'slug'     => $p->slug,
                    'category' => $p->category,
                    'views'    => (int) $p->views,
                    'status'   => $p->status,
                ])->all(),
                'recent_view_logs' => $recentViewLogs,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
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

        // Featured image upload handling (no fake stock fallback if omitted)
        $featuredImage = null;
        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $file = $request->file('featured_image_file');
            $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'blog-image';
            $fileName = time() . '_' . $baseName . '.' . $file->getClientOriginalExtension();
            $featuredImage = \App\Support\PersistentUpload::save($file, 'blog', $fileName);
        } elseif ($request->filled('featured_image')) {
            $featuredImage = $request->input('featured_image');
        }

        $authorUser = auth()->user();
        $authorRole = match ($authorUser?->role) {
            'superadmin' => 'Super Admin',
            'admin'      => 'Admin',
            'seller'     => 'Educator / Seller',
            default      => 'Author',
        };

        $post = Post::create([
            'title'            => $request->input('title'),
            'slug'             => $slug,
            'excerpt'          => $request->input('excerpt') ?: Str::limit(strip_tags($request->input('content')), 150),
            'content'          => $request->input('content'),
            'featured_image'   => $featuredImage,
            'type'             => $request->input('type', 'Blog'),
            'category'         => $request->input('category', 'Technology'),
            'author_name'      => $authorUser?->name ?? 'Admin',
            'author_avatar'    => $authorUser?->avatar,
            'author_role'      => $authorRole,
            'status'           => $status,
            'published_at'     => $publishedAt,
            'allow_comments'   => $request->boolean('allow_comments', true),
            'is_featured'      => $request->boolean('is_featured', false),
            'tags'             => $tags ?: [],
            'meta_title'       => $request->input('meta_title') ?: ($request->input('title') . ' | Digital Class'),
            'meta_description' => $request->input('meta_description') ?: Str::limit(strip_tags($request->input('excerpt')), 160),
            'focus_keyword'    => $request->input('focus_keyword'),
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

        // Handle file upload or explicit image removal
        $featuredImage = $post->featured_image;
        if ($request->hasFile('featured_image_file') && $request->file('featured_image_file')->isValid()) {
            $file = $request->file('featured_image_file');
            $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'blog-image';
            $fileName = time() . '_' . $baseName . '.' . $file->getClientOriginalExtension();
            $featuredImage = \App\Support\PersistentUpload::save($file, 'blog', $fileName);
        } elseif ($request->boolean('remove_featured_image')) {
            $featuredImage = null;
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
            'tags'             => $request->has('tags') ? ($tags ?? []) : $post->tags,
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
     * Approve or hide a reader comment on a blog article.
     */
    public function toggleComment($commentId): RedirectResponse
    {
        $comment = \App\Models\PostComment::findOrFail($commentId);
        $comment->update(['is_approved' => !$comment->is_approved]);

        return redirect()->route('admin.cms.index')
            ->with('success', $comment->is_approved ? 'Comment approved and visible.' : 'Comment hidden from public view.');
    }

    /**
     * Permanently delete a reader comment.
     */
    public function destroyComment($commentId): RedirectResponse
    {
        $comment = \App\Models\PostComment::findOrFail($commentId);
        $comment->delete();

        return redirect()->route('admin.cms.index')->with('success', 'Comment deleted successfully.');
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

