<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BlogController extends Controller
{
    /**
     * Display public blog directory on the main marketplace website.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $category = $request->query('category');
        $tag = $request->query('tag');

        $query = Post::where('status', 'Published')->latest('published_at');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%")
                  ->orWhere('author_name', 'like', "%{$search}%");
            });
        }

        if (!empty($category) && $category !== 'All') {
            $query->where('category', $category);
        }

        if (!empty($tag)) {
            $query->whereJsonContains('tags', $tag);
        }

        $posts = $query->paginate(9)->withQueryString();

        // Featured Hero Post
        $featuredPost = Post::where('status', 'Published')
            ->where('is_featured', true)
            ->latest('published_at')
            ->first() ?? Post::where('status', 'Published')->first();

        $categoryPostCounts = Post::where('status', 'Published')
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $categories = Category::all()->map(function ($cat) use ($categoryPostCounts) {
            $cat->posts_count = (int) ($categoryPostCounts[$cat->name] ?? 0);
            return $cat;
        })->filter(fn ($cat) => $cat->posts_count > 0 || (!empty($category) && $cat->name === $category))->values();

        foreach ($categoryPostCounts as $catName => $catTotal) {
            if ($catTotal > 0 && !$categories->contains('name', $catName)) {
                $extraCat = new Category(['name' => $catName, 'slug' => \Illuminate\Support\Str::slug($catName)]);
                $extraCat->posts_count = (int) $catTotal;
                $categories->push($extraCat);
            }
        }

        $recentPosts = Post::where('status', 'Published')->latest('published_at')->take(4)->get();
        $popularPosts = Post::where('status', 'Published')->orderByDesc('views')->take(4)->get();

        return view('home.blog.index', [
            'posts'        => $posts,
            'featuredPost' => $featuredPost,
            'categories'   => $categories,
            'recentPosts'  => $recentPosts,
            'popularPosts' => $popularPosts,
            'search'       => $search,
            'selectedCat'  => $category,
        ]);
    }

    /**
     * Display individual blog post reader on the main website.
     */
    public function show(Request $request, string $slug): View
    {
        $post = Post::with('comments')->where('slug', $slug)->firstOrFail();

        $this->recordRealView($request, $post);

        $relatedPosts = Post::where('status', 'Published')
            ->where('id', '!=', $post->id)
            ->where('category', $post->category)
            ->take(3)
            ->get();

        if ($relatedPosts->count() === 0) {
            $relatedPosts = Post::where('status', 'Published')
                ->where('id', '!=', $post->id)
                ->latest('published_at')
                ->take(3)
                ->get();
        }

        $categoryPostCounts = Post::where('status', 'Published')
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $categories = Category::all()->map(function ($cat) use ($categoryPostCounts, $post) {
            $cat->posts_count = (int) ($categoryPostCounts[$cat->name] ?? 0);
            return $cat;
        })->filter(fn ($cat) => $cat->posts_count > 0 || $cat->name === $post->category)->values();

        foreach ($categoryPostCounts as $catName => $catTotal) {
            if ($catTotal > 0 && !$categories->contains('name', $catName)) {
                $extraCat = new Category(['name' => $catName, 'slug' => \Illuminate\Support\Str::slug($catName)]);
                $extraCat->posts_count = (int) $catTotal;
                $categories->push($extraCat);
            }
        }

        return view('home.blog.show', [
            'post'         => $post,
            'relatedPosts' => $relatedPosts,
            'categories'   => $categories,
        ]);
    }

    /**
     * Post a comment on a public blog article.
     */
    public function comment(Request $request, string $slug): RedirectResponse
    {
        $request->validate([
            'name'    => 'required|string|max:100',
            'email'   => 'nullable|email|max:150',
            'comment' => 'required|string|max:1000',
        ]);

        $post = Post::where('slug', $slug)->firstOrFail();

        $post->comments()->create([
            'name'        => $request->input('name'),
            'email'       => $request->input('email'),
            'comment'     => $request->input('comment'),
            'is_approved' => true,
        ]);

        return back()->with('success', 'Thank you! Your comment has been posted successfully.');
    }

    /**
     * Record a unique daily view from a genuine non-admin, non-bot reader.
     */
    protected function recordRealView(Request $request, Post $post): void
    {
        if ($request->boolean('preview') || $post->status !== 'Published') {
            return;
        }

        $adminUser = Auth::guard('admin')->user();
        $webUser = Auth::guard('web')->user();
        foreach ([$adminUser, $webUser] as $authUser) {
            if ($authUser && (in_array($authUser->role, ['admin', 'superadmin'], true) || (method_exists($authUser, 'isSuperAdmin') && $authUser->isSuperAdmin()))) {
                return;
            }
        }
        $user = $webUser;

        // Ignore link/browser prefetches and automated bots/CLI tools
        if (
            strtolower((string) $request->header('Sec-Purpose')) === 'prefetch' ||
            strtolower((string) $request->header('X-Purpose')) === 'preview'
        ) {
            return;
        }

        $ua = (string) $request->userAgent();
        if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|curl|wget|python-requests|go-http-client|headlesschrome|lighthouse|facebookexternalhit|whatsapp|twitterbot|linkedinbot|slackbot/i', $ua)) {
            return;
        }

        $viewedIds = $request->hasSession() ? $request->session()->get('viewed_post_ids', []) : [];
        if (in_array($post->id, $viewedIds, true)) {
            return;
        }

        try {
            if (!Schema::hasTable('post_views')) {
                Schema::create('post_views', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('post_id')->index();
                    $table->string('viewer_hash', 64);
                    $table->date('viewed_date');
                    $table->timestamps();
                    $table->unique(['post_id', 'viewer_hash', 'viewed_date'], 'post_views_unique_daily');
                });
            }

            $identity = $user ? 'user:' . $user->id : ($request->ip() . '|' . substr($ua, 0, 180));
            $viewerHash = hash('sha256', $identity);
            $today = now()->toDateString();

            $inserted = DB::table('post_views')->insertOrIgnore([
                'post_id'     => $post->id,
                'viewer_hash' => $viewerHash,
                'viewed_date' => $today,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            if ($inserted > 0) {
                $post->increment('views');
            }

            if ($request->hasSession()) {
                $viewedIds[] = $post->id;
                $request->session()->put('viewed_post_ids', array_values(array_unique($viewedIds)));
            }
        } catch (\Throwable $e) {
            // Do not fail article rendering if view tracking fails
        }
    }
}

