<?php

namespace Tests\Feature;

use App\Models\DiscountCoupon;
use App\Models\Post;
use Tests\TestCase;

class CourseCouponAndBlogTest extends TestCase
{
    public function test_course_show_page_renders_with_dynamic_coupons(): void
    {
        // Ensure an active coupon exists
        DiscountCoupon::updateOrCreate(
            ['coupon_code' => 'TESTOFFER15'],
            [
                'seller_id'        => 1,
                'discount_type'    => 'percentage',
                'discount_value'   => 15.00,
                'min_order_amount' => 100.00,
                'valid_from'       => now(),
                'valid_until'      => now()->addYear(),
                'status'           => 'Active',
            ]
        );

        if (!\Illuminate\Support\Facades\Schema::hasTable('dc_elearn_course')) {
            // In sqlite test environment without legacy table, test via standard Course
            $user = \App\Models\User::factory()->create(['role' => 'seller']);
            $seller = \App\Models\Seller::create([
                'user_id' => $user->id,
                'seller_code' => 'SEL' . rand(1000, 9999),
                'account_type' => 'individual',
                'status' => 'approved',
            ]);
            $course = \App\Models\Course::create([
                'seller_id' => $seller->id,
                'title'     => 'Java Program Training Course',
                'slug'      => 'java-program-training-course',
                'category'  => 'Development',
                'price'     => 10000,
                'status'    => 'approved',
            ]);
            $response = $this->get('/course/' . $course->slug);
        } else {
            $response = $this->get('/e-learning/course/2014/java-program-training-course');
        }

        if ($response->status() === 301 || $response->status() === 302) {
            $response = $this->followRedirects($response);
        }

        $response->assertStatus(200);
        $response->assertSee('TESTOFFER15');
        $response->assertSee('15% OFF');
        $response->assertSee('udemyStickyTopbar', false);
        $response->assertSee('udemy-dark-hero', false);
        $response->assertSee('sticky-purchase-card', false);
        $response->assertSee('object-fit: contain', false);
        $response->assertSee('sticky-card-preview-strip', false);
        $response->assertSee("params.get('couponCode')", false);
    }

    public function test_public_blog_index_and_show(): void
    {
        $post = Post::where('status', 'Published')->first();
        if (!$post) {
            $post = Post::create([
                'title'            => 'Test Practical Blog Post',
                'slug'             => 'test-practical-blog-post',
                'excerpt'          => 'Summary of practical blog post.',
                'content'          => '<h2>Introduction</h2><p>This is a real life article test.</p>',
                'status'           => 'Published',
                'published_at'     => now(),
                'category'         => 'Technology',
                'author_name'      => 'Admin Author',
                'views'            => 15,
            ]);
        }

        // Test blog index
        $indexResponse = $this->get(route('blog.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee($post->title);
        $indexResponse->assertSee('fa-share-nodes', false);
        $indexResponse->assertSee('01');

        // Test blog show
        $showResponse = $this->get(route('blog.show', $post->slug));
        $showResponse->assertStatus(200);
        $showResponse->assertSee($post->title);
        $showResponse->assertDontSee('Content Editor & Educational Researcher at Digital Class Educational World.');

        // Missing local upload must fall back to neutral SVG placeholder, never unrelated Unsplash stock photo
        $post->update(['featured_image' => 'uploads/blog/missing-test-file.png']);
        $post->refresh();
        $this->assertTrue($post->has_missing_upload);
        $this->assertStringStartsWith('data:image/svg+xml', $post->featured_image_url);
        $missingShow = $this->get(route('blog.show', $post->slug));
        $missingShow->assertStatus(200);
        $missingShow->assertDontSee('images.unsplash.com/photo-1522202176988-66273c2fd55f');
    }

    public function test_blog_tracks_unique_real_views_excluding_bots_and_admin_previews(): void
    {
        $post = Post::create([
            'title'        => 'Unique View Tracking Test ' . uniqid(),
            'slug'         => 'unique-view-tracking-' . uniqid(),
            'excerpt'      => 'Testing genuine reader view counting.',
            'content'      => '<p>Genuine article content.</p>',
            'status'       => 'Published',
            'published_at' => now(),
            'category'     => 'Technology',
            'author_name'  => 'Test Author',
            'views'        => 0,
        ]);

        // 1. Explicit ?preview=1 flag must not increment views
        $this->get(route('blog.show', ['slug' => $post->slug, 'preview' => 1]))->assertStatus(200);
        $this->assertSame(0, (int) $post->fresh()->views);

        // 2. Bot / CLI User-Agent must not increment views
        $this->withHeaders(['User-Agent' => 'curl/8.4.0'])
            ->get(route('blog.show', $post->slug))
            ->assertStatus(200);
        $this->assertSame(0, (int) $post->fresh()->views);

        // 3. First real public browser visit counts immediately (+1)
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0'])
            ->get(route('blog.show', $post->slug))
            ->assertStatus(200);
        $this->assertSame(1, (int) $post->fresh()->views);

        // 4. Immediate reload within 30s by same visitor is debounced (stays 1)
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0'])
            ->get(route('blog.show', $post->slug))
            ->assertStatus(200);
        $this->assertSame(1, (int) $post->fresh()->views);

        // 5. Real-time admin live-stats JSON reflects live DB view count immediately
        $superAdmin = \App\Models\User::where('role', 'superadmin')->first()
            ?: \App\Models\User::factory()->create(['role' => 'superadmin', 'email' => 'sa_live_' . uniqid() . '@example.com']);
        $liveStats = $this->actingAs($superAdmin, 'admin')->get(route('admin.cms.live-stats'));
        $liveStats->assertStatus(200)
            ->assertJsonPath('post_views.' . $post->id, '1')
            ->assertJsonStructure(['views_today', 'views_breakdown', 'recent_view_logs']);
        \Illuminate\Support\Facades\Auth::guard('admin')->logout();

        // Clean up test post
        \Illuminate\Support\Facades\DB::table('post_views')->where('post_id', $post->id)->delete();
        $post->delete();
    }

    public function test_admin_cms_routes(): void
    {
        $post = Post::first();
        $this->assertNotNull($post);

        // Authenticate as Admin
        $admin = \App\Models\User::where('role', 'admin')->orWhere('role', 'superadmin')->first();
        if (!$admin) {
            $admin = \App\Models\User::factory()->create([
                'role' => 'admin',
                'email' => 'admin_test_' . rand(1000, 9999) . '@example.com',
            ]);
        }

        $this->actingAs($admin, 'web');

        // CMS Index & 4 Interactive KPI Popups
        $indexResponse = $this->get(route('admin.cms.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee($post->title);
        $indexResponse->assertSee(route('blog.show', $post->slug), false);
        $indexResponse->assertSee(route('admin.cms.edit', $post->id), false);
        $indexResponse->assertSee('#totalPostsModal', false);
        $indexResponse->assertSee('#publishedPostsModal', false);
        $indexResponse->assertSee('#articleViewsModal', false);
        $indexResponse->assertSee('#readerCommentsModal', false);
        $indexResponse->assertDontSee('01 Oct 2026 - 31 Oct 2026');
        $indexResponse->assertDontSee('>25</a>', false);

        // Comment toggle & delete inside Reader Comments popup
        $comment = $post->comments()->create([
            'name'        => 'Popup Tester',
            'email'       => 'tester@example.com',
            'comment'     => 'Testing comment moderation popup.',
            'is_approved' => true,
        ]);
        $this->post(route('admin.cms.comments.toggle', $comment->id))->assertRedirect(route('admin.cms.index'));
        $this->assertFalse((bool) $comment->fresh()->is_approved);
        $this->delete(route('admin.cms.comments.destroy', $comment->id))->assertRedirect(route('admin.cms.index'));
        $this->assertNull(\App\Models\PostComment::find($comment->id));

        // CMS Create Form
        $createResponse = $this->get(route('admin.cms.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Create Blog Post');
        $createResponse->assertSee('function updateTitleMeta', false);
        $createResponse->assertSee('function generateSlugFromTitle', false);
        $createResponse->assertSee('function previewSelectedImage', false);
        $createResponse->assertSee('function submitPostWithStatus', false);
        $createResponse->assertDontSee('photo-1522202176988-66273c2fd55f');
        $createResponse->assertDontSee('AI,Students,Education,Productivity,Tools');

        // CMS Store with uploaded image & auto-generated slug
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/5+hHgAHggJ/PchI7wAAAABJRU5ErkJggg==');
        $fakeImage = \Illuminate\Http\UploadedFile::fake()->createWithContent('cms-cover.png', $tinyPng);
        $uniqueTitle = 'Top AI Skills Test ' . uniqid();
        $expectedSlug = \Illuminate\Support\Str::slug($uniqueTitle);
        $storeResponse = $this->post(route('admin.cms.store'), [
            'title'               => $uniqueTitle,
            'slug'                => '',
            'excerpt'             => 'A practical guide to modern study skills.',
            'content'             => '<p>Detailed blog content about AI study tools.</p>',
            'category'            => 'Technology',
            'status'              => 'Published',
            'featured_image_file' => $fakeImage,
        ]);

        $storeResponse->assertRedirect(route('admin.cms.index'));
        $created = Post::where('slug', $expectedSlug)->first();
        $this->assertNotNull($created);
        $this->assertStringStartsWith('uploads/blog/', $created->featured_image);
        $this->assertStringStartsWith('/uploads/blog/', $created->featured_image_url);
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('uploaded_assets')->where('path', $created->featured_image)->exists());

        // Verify fallback route serves from DB even if BOTH public and storage files are removed (e.g. container rebuild)
        if (file_exists(public_path($created->featured_image))) {
            @unlink(public_path($created->featured_image));
        }
        if (file_exists(storage_path('app/public/' . $created->featured_image))) {
            @unlink(storage_path('app/public/' . $created->featured_image));
        }
        $uploadServeResponse = $this->get('/' . $created->featured_image);
        $uploadServeResponse->assertStatus(200);

        if (file_exists(public_path($created->featured_image))) {
            @unlink(public_path($created->featured_image));
        }
        if (file_exists(storage_path('app/public/' . $created->featured_image))) {
            @unlink(storage_path('app/public/' . $created->featured_image));
        }
        \Illuminate\Support\Facades\DB::table('uploaded_assets')->where('path', $created->featured_image)->delete();
        $created->delete();

        // CMS Edit Form & Update
        $editResponse = $this->get(route('admin.cms.edit', $post->id));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Edit Blog Post');
        $editResponse->assertSee($post->title);
        $editResponse->assertSee('Save Changes');

        $originalTitle = $post->title;
        $updateResponse = $this->put(route('admin.cms.update', $post->id), [
            'title'    => $originalTitle . ' Updated',
            'slug'     => $post->slug,
            'content'  => $post->content,
            'category' => $post->category,
            'status'   => $post->status,
        ]);
        $updateResponse->assertRedirect(route('admin.cms.index'));
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => $originalTitle . ' Updated']);

        // Restore original title so shared test state stays clean
        $post->update(['title' => $originalTitle]);
    }
}
