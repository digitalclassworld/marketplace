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

        // Super Admin Pending Approvals Central modal on Dashboard links Course Preview to dedicated full-page route
        $dashView = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashView->assertStatus(200);
        $dashView->assertSee(route('admin.approvals.preview', ['type' => 'course', 'id' => $pendingCourse->id]), false);
        $dashView->assertSee('pendingRejectCourseModal');
        $dashView->assertSee('Cloud Architecture Bootcamp');

        // Dedicated full-page Course Preview displays full curriculum, pricing, dates, and actions
        $this->actingAs($admin)
            ->get(route('admin.approvals.preview', ['type' => 'course', 'id' => $pendingCourse->id]))
            ->assertStatus(200)
            ->assertSee('Super Admin Course Listing Preview')
            ->assertSee('Cloud Architecture Bootcamp')
            ->assertSee('Module 1: Infrastructure Foundations')
            ->assertSee('VPC &amp; Subnet Design', false)
            ->assertSee('Complete Course Curriculum');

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

    public function test_seller_can_preview_edit_and_delete_own_course_with_ownership_protection(): void
    {
        [$sellerUser, $seller] = $this->createSeller();

        $otherUser = User::factory()->create(['role' => 'seller']);
        Seller::create([
            'user_id'             => $otherUser->id,
            'seller_code'         => 'DC-SELL-8899',
            'account_type'        => Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        $course = Course::create([
            'seller_id'            => $seller->id,
            'title'                => 'Original Seller Course',
            'slug'                 => 'original-seller-course',
            'category'             => 'Programming',
            'language'             => 'English',
            'level'                => 'Beginner',
            'short_description'    => 'Initial summary',
            'description'          => 'Initial detailed curriculum description',
            'price'                => 2999,
            'discount_price'       => 1499,
            'access_type'          => 'lifetime',
            'status'               => 'rejected',
            'rejection_reason'     => 'Need updated thumbnail and lecture 2.',
        ]);

        CourseContent::create([
            'course_id'     => $course->id,
            'section_title' => 'Section 1',
            'lecture_title' => 'Intro Lesson',
            'duration'      => '12:00',
            'sort_order'    => 1,
        ]);

        // Index shows Preview, Edit, Delete buttons & modals
        $indexRes = $this->actingAs($sellerUser, 'seller')->get(route('seller.courses.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('openSellerCoursePreview');
        $indexRes->assertSee('openDeleteSellerCourseModal');
        $indexRes->assertSee(route('seller.courses.edit', ['id' => $course->id, 'source' => 'catalog']), false);
        $indexRes->assertSee('sellerCoursePreviewModal');
        $indexRes->assertSee('deleteSellerCourseModal');
        $indexRes->assertSee('Intro Lesson');

        // Seller edits course and resubmits
        $editPage = $this->actingAs($sellerUser, 'seller')->get(route('seller.courses.edit', ['id' => $course->id, 'source' => 'catalog']));
        $editPage->assertStatus(200);
        $editPage->assertSee('Need updated thumbnail and lecture 2.');
        $editPage->assertSee('Intro Lesson');

        $updateRes = $this->actingAs($sellerUser, 'seller')->put(route('seller.courses.update', $course->id), [
            'source'                => 'catalog',
            'title'                 => 'Updated Seller Course Pro',
            'category'              => 'Web Development',
            'language'              => 'English, Hindi',
            'level'                 => 'Intermediate',
            'short_description'     => 'Updated summary',
            'description'           => 'Updated full overview',
            'thumbnail'             => 'https://example.com/updated-thumb.jpg',
            'price'                 => 3999,
            'discount_price'        => 1999,
            'access_type'           => 'lifetime',
            'certificate_included'  => '1',
            'qa_enabled'            => '1',
            'resubmit_for_approval' => '1',
            'sections_submitted'    => '1',
            'sections'              => [
                [
                    'section_title' => 'Section 1',
                    'lecture_title' => 'Updated Lecture One',
                    'duration'      => '15:00',
                    'video_url'     => 'https://example.com/v1.mp4',
                ],
                [
                    'section_title' => 'Section 1',
                    'lecture_title' => 'New Lecture Two',
                    'duration'      => '20:00',
                    'video_url'     => 'https://example.com/v2.mp4',
                ],
            ],
        ]);
        $updateRes->assertRedirect(route('seller.courses.index'));

        $course->refresh();
        $this->assertSame('Updated Seller Course Pro', $course->title);
        $this->assertSame('pending', $course->status);
        $this->assertNull($course->rejection_reason);
        $this->assertSame('https://example.com/updated-thumb.jpg', $course->getRawOriginal('thumbnail'));
        $this->assertSame(2, CourseContent::where('course_id', $course->id)->count());

        // Another seller cannot edit or delete someone else's course
        $this->actingAs($otherUser, 'seller')
            ->get(route('seller.courses.edit', $course->id))
            ->assertStatus(404);
        $this->actingAs($otherUser, 'seller')
            ->delete(route('seller.courses.destroy', $course->id))
            ->assertStatus(404);

        // Owning seller deletes course cleanly
        $delRes = $this->actingAs($sellerUser, 'seller')->delete(route('seller.courses.destroy', $course->id), [
            'source' => 'catalog',
        ]);
        $delRes->assertRedirect(route('seller.courses.index'));
        $this->assertNull(Course::find($course->id));
        $this->assertSame(0, CourseContent::where('course_id', $course->id)->count());
    }

    public function test_pending_approvals_central_has_preview_for_sellers_services_businesses_and_products(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        [, $approvedSeller] = $this->createSeller();

        // 1. Pending Seller
        $pendingSellerUser = User::factory()->create(['name' => 'Vishnu Applicant', 'role' => 'seller']);
        $pendingSeller = Seller::create([
            'user_id'             => $pendingSellerUser->id,
            'seller_code'         => 'DC-SELL-017637',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_PENDING_APPROVAL,
            'verification_status' => Seller::VERIFICATION_PENDING,
            'registration_date'   => now(),
        ]);

        // 2. Pending Service
        $pendingService = \App\Models\Service::create([
            'seller_id'         => $approvedSeller->id,
            'title'             => 'Pending SEO Growth Audit',
            'slug'              => 'pending-seo-growth-audit',
            'category'          => 'Digital Marketing',
            'short_description' => 'Full technical SEO site review',
            'description'       => 'Includes speed, schema, and keyword audit.',
            'package_features'  => ['Core Web Vitals Audit', 'Schema Fix'],
            'price'             => 2499,
            'delivery_days'     => 5,
            'status'            => 'pending',
        ]);

        // 3. Pending Business Listing
        $pendingListing = \App\Models\BusinessListing::create([
            'seller_id'     => $approvedSeller->id,
            'business_name' => 'TISA Tech Academy',
            'slug'          => 'tisa-tech-academy',
            'category'      => 'Coaching Institute',
            'city'          => 'Jaipur',
            'phone'         => '9876543210',
            'email'         => 'info@tisatech.test',
            'description'   => 'Hands-on coding & IT training center.',
            'status'        => 'pending',
        ]);

        // 4. Pending Product
        $pendingProduct = \App\Models\Product::create([
            'seller_id'    => $approvedSeller->id,
            'title'        => 'Pending DSA Printed Handbook',
            'slug'         => 'pending-dsa-printed-handbook',
            'category'     => 'Books & Study Notes',
            'product_type' => 'physical',
            'sku'          => 'PRD-DSA-001',
            'price'        => 499,
            'mrp'          => 799,
            'description'  => '300-page illustrated interview preparation guide.',
            'status'       => 'pending',
        ]);

        $res = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));
        $res->assertStatus(200)
            ->assertSee(route('admin.approvals.preview', ['type' => 'seller', 'id' => $pendingSeller->id]), false)
            ->assertSee(route('admin.approvals.preview', ['type' => 'service', 'id' => $pendingService->id]), false)
            ->assertSee(route('admin.approvals.preview', ['type' => 'business', 'id' => $pendingListing->id]), false)
            ->assertSee(route('admin.approvals.preview', ['type' => 'product', 'id' => $pendingProduct->id]), false)
            ->assertSee('Vishnu Applicant')
            ->assertSee('Pending SEO Growth Audit')
            ->assertSee('TISA Tech Academy')
            ->assertSee('Pending DSA Printed Handbook');

        // Dedicated full-page preview works for Seller, Service, Business Listing, and Product with full details
        $this->actingAs($admin, 'admin')
            ->get(route('admin.approvals.preview', ['type' => 'seller', 'id' => $pendingSeller->id]))
            ->assertStatus(200)
            ->assertSee('Super Admin Seller Application Preview')
            ->assertSee('Vishnu Applicant')
            ->assertSee('DC-SELL-017637')
            ->assertSee('Complete Seller Application Specifications');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.approvals.preview', ['type' => 'service', 'id' => $pendingService->id]))
            ->assertStatus(200)
            ->assertSee('Super Admin Service Listing Preview')
            ->assertSee('Pending SEO Growth Audit')
            ->assertSee('Core Web Vitals Audit')
            ->assertSee('5 day(s)');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.approvals.preview', ['type' => 'business', 'id' => $pendingListing->id]))
            ->assertStatus(200)
            ->assertSee('Super Admin Business Listing Preview')
            ->assertSee('TISA Tech Academy')
            ->assertSee('info@tisatech.test')
            ->assertSee('Jaipur');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.approvals.preview', ['type' => 'product', 'id' => $pendingProduct->id]))
            ->assertStatus(200)
            ->assertSee('Super Admin Product Listing Preview')
            ->assertSee('Pending DSA Printed Handbook')
            ->assertSee('PRD-DSA-001');

        $pendingSeller->refresh();
        $this->assertSame(Seller::STATUS_PENDING_APPROVAL, $pendingSeller->seller_status);

        // Approving a pending seller on the preview page renders the success alert ONLY ONCE
        $approveSellerRes = $this->followingRedirects()
            ->actingAs($admin, 'admin')
            ->from(route('admin.approvals.preview', ['type' => 'seller', 'id' => $pendingSeller->id]))
            ->post(route('admin.sellers.approve', $pendingSeller->id));

        $approveSellerRes->assertStatus(200);
        $msg = 'Seller DC-SELL-017637 (Vishnu Applicant) has been approved successfully!';
        $this->assertSame(1, substr_count($approveSellerRes->getContent(), $msg));

        // Seller Dashboard "Your Store Preview -> View Store" links to own store preview (even with 0 items)
        $sellerDash = $this->actingAs($pendingSellerUser, 'seller')->get(route('seller.dashboard'));
        $sellerDash->assertStatus(200)
            ->assertSee(route('seller.store.preview'), false);

        $storePreviewRes = $this->actingAs($pendingSellerUser, 'seller')->get(route('seller.store.preview'));
        $storePreviewRes->assertStatus(200)
            ->assertSee('Live Store Preview')
            ->assertSee('Vishnu Applicant')
            ->assertSee('DC-SELL-017637');
    }
}
