<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseContent;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseApprovalAndPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function createSeller(): array
    {
        $user = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-8801',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        return [$user, $seller];
    }

    public function test_seller_courses_tracks_live_kpis_dates_and_rejection_reasons_in_real_time(): void
    {
        [$sellerUser, $seller] = $this->createSeller();

        $approvedAt = now()->subDays(2);
        $submittedApproved = now()->subDays(5);
        $submittedPending = now()->subDays(1);
        $submittedRejected = now()->subHours(10);

        $approvedCourse = Course::create([
            'seller_id'         => $seller->id,
            'title'             => 'Full Stack Laravel Mastery',
            'slug'              => 'full-stack-laravel-mastery',
            'category'          => 'Development',
            'language'          => 'English',
            'level'             => 'Intermediate',
            'short_description' => 'Build scalable SaaS products.',
            'price'             => 4999,
            'discount_price'    => 2999,
            'status'            => 'approved',
            'approved_at'       => $approvedAt,
        ]);
        $approvedCourse->forceFill(['created_at' => $submittedApproved])->save();

        Course::create([
            'seller_id'         => $seller->id,
            'title'             => 'Pending AI Agents Workshop',
            'slug'              => 'pending-ai-agents-workshop',
            'category'          => 'AI & Tools',
            'language'          => 'English',
            'level'             => 'Beginner',
            'short_description' => 'Hands-on AI automation training.',
            'price'             => 1999,
            'status'            => 'pending',
            'created_at'        => $submittedPending,
        ]);

        Course::create([
            'seller_id'         => $seller->id,
            'title'             => 'Incomplete SEO Draft Course',
            'slug'              => 'incomplete-seo-draft-course',
            'category'          => 'Marketing',
            'language'          => 'Hindi',
            'level'             => 'Beginner',
            'short_description' => 'SEO basics draft.',
            'price'             => 999,
            'status'            => 'rejected',
            'rejection_reason'  => 'Video lectures missing from Section 2 syllabus.',
            'created_at'        => $submittedRejected,
        ]);

        $res = $this->actingAs($sellerUser)->get(route('seller.courses.index'));
        $res->assertStatus(200);
        $res->assertSee('Total Courses');
        $res->assertSee('Live Courses');
        $res->assertSee('Pending Approval');
        $res->assertSee('Rejected');
        $res->assertSee('Real-Time Tracking');
        $res->assertSee('Video lectures missing from Section 2 syllabus.');
        $res->assertSee($submittedApproved->format('d M Y'));
        $res->assertSee($approvedAt->format('d M Y'));

        // Live KPI filter still preserves total counts across all statuses
        $pendingFilterRes = $this->actingAs($sellerUser)->get(route('seller.courses.index', ['status' => 'pending']));
        $pendingFilterRes->assertStatus(200);
        $pendingFilterRes->assertSee('Pending AI Agents Workshop');
        $pendingFilterRes->assertDontSee('Full Stack Laravel Mastery');

        $liveFilterRes = $this->actingAs($sellerUser)->get(route('seller.courses.index', ['status' => 'live']));
        $liveFilterRes->assertStatus(200);
        $liveFilterRes->assertSee('Full Stack Laravel Mastery');
        $liveFilterRes->assertDontSee('Pending AI Agents Workshop');

        // Real-time JSON tracking endpoint returns accurate counts & dates
        $jsonRes = $this->actingAs($sellerUser)->getJson(route('seller.courses.index', ['format' => 'json']));
        $jsonRes->assertStatus(200)
            ->assertJsonPath('stats.total', 3)
            ->assertJsonPath('stats.live', 1)
            ->assertJsonPath('stats.approved', 1)
            ->assertJsonPath('stats.pending', 1)
            ->assertJsonPath('stats.rejected', 1);

        $this->assertNotEmpty($approvedCourse->approved_at);
    }

    public function test_super_admin_only_full_preview_approve_dates_and_rejection_reason(): void
    {
        [$sellerUser, $seller] = $this->createSeller();
        $admin = User::factory()->create(['role' => 'superadmin']);

        $pendingCourse = Course::create([
            'seller_id'            => $seller->id,
            'title'                => 'Cloud Architecture Bootcamp',
            'slug'                 => 'cloud-architecture-bootcamp',
            'category'             => 'Development',
            'language'             => 'English',
            'level'                => 'Advanced',
            'short_description'    => 'Deep dive into cloud infrastructure.',
            'description'          => 'Full enterprise syllabus covering containers, CI/CD, and observability.',
            'video_url'            => 'https://example.com/intro-cloud.mp4',
            'price'                => 7999,
            'discount_price'       => 4999,
            'certificate_included' => true,
            'qa_enabled'           => true,
            'status'               => 'pending',
        ]);

        CourseContent::create([
            'course_id'     => $pendingCourse->id,
            'section_title' => 'Module 1: Infrastructure Foundations',
            'lecture_title' => 'VPC & Subnet Design',
            'duration'      => '25m',
            'sort_order'    => 1,
        ]);

        // Public visitors must NOT see pending courses before approval
        $this->get('/course/' . $pendingCourse->slug)->assertStatus(404);

        // Super Admin Pending Approvals Central modal on Dashboard also includes Preview button, curriculum & reject modal
        $dashView = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashView->assertStatus(200);
        $dashView->assertSee('openPendingCoursePreview');
        $dashView->assertSee('pendingCoursePreviewModal');
        $dashView->assertSee('pendingRejectCourseModal');
        $dashView->assertSee('Cloud Architecture Bootcamp');
        $dashView->assertSee('Module 1: Infrastructure Foundations');
        $dashView->assertSee('VPC \u0026 Subnet Design', false);

        // Super Admin sees Full Admin Preview modal + curriculum + dates inside /admin/catalog/courses
        $adminView = $this->actingAs($admin)->get(route('admin.catalog.courses', ['tab' => 'pending']));
        $adminView->assertStatus(200);
        $adminView->assertSee('Super Admin Course Preview');
        $adminView->assertSee('Full Admin Preview');
        $adminView->assertSee('Cloud Architecture Bootcamp');
        $adminView->assertSee('Module 1: Infrastructure Foundations');
        $adminView->assertSee('VPC &amp; Subnet Design', false);
        $adminView->assertSee('Submitted Date');
        $adminView->assertSee('Approved Date');
        $adminView->assertSee('Reject Course &amp; Specify Reason', false);

        // Super Admin rejects with a custom reason
        $rejectRes = $this->actingAs($admin)->post(route('admin.catalog.courses.reject', $pendingCourse->id), [
            'source' => 'modern',
            'reason' => 'Please add at least 3 video lessons before resubmitting.',
        ]);
        $rejectRes->assertRedirect();

        $pendingCourse->refresh();
        $this->assertSame('rejected', $pendingCourse->status);
        $this->assertSame('Please add at least 3 video lessons before resubmitting.', $pendingCourse->rejection_reason);
        $this->assertNull($pendingCourse->approved_at);

        // Seller immediately sees the exact rejection reason
        $this->actingAs($sellerUser)
            ->get(route('seller.courses.index'))
            ->assertStatus(200)
            ->assertSee('Please add at least 3 video lessons before resubmitting.');

        // Now Super Admin approves the course -> sets approved_at, approved_by, clears rejection_reason, goes live
        $approveRes = $this->actingAs($admin)->post(route('admin.catalog.courses.approve', $pendingCourse->id), [
            'source' => 'modern',
        ]);
        $approveRes->assertRedirect();

        $pendingCourse->refresh();
        $this->assertSame('approved', $pendingCourse->status);
        $this->assertNull($pendingCourse->rejection_reason);
        $this->assertNotNull($pendingCourse->approved_at);
        $this->assertSame($admin->id, $pendingCourse->approved_by);

        // Now public route works and seller dashboard shows approved timestamp
        $this->get('/course/' . $pendingCourse->slug)->assertStatus(200);
        $this->actingAs($sellerUser)
            ->get(route('seller.courses.index'))
            ->assertStatus(200)
            ->assertSee($pendingCourse->approved_at->format('d M Y'));
    }
}
