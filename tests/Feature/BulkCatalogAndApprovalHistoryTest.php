<?php

namespace Tests\Feature;

use App\Models\ApprovalHistory;
use App\Models\Course;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BulkCatalogAndApprovalHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveSeller(): array
    {
        $user = User::factory()->create(['role' => 'seller', 'name' => 'Bulky Academy Owner']);
        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-009100',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now()->subDays(5),
            'approved_at'         => now()->subDays(4),
        ]);

        return [$user, $seller];
    }

    public function test_seller_bulk_add_accepts_only_csv_shows_sample_columns_and_rejects_other_files(): void
    {
        [$sellerUser, $seller] = $this->createActiveSeller();

        // Dashboard shows Bulk Add entry points
        $this->actingAs($sellerUser, 'seller')
            ->get(route('seller.dashboard'))
            ->assertStatus(200)
            ->assertSee(route('seller.bulk-import.index'), false)
            ->assertSee('+ Bulk Courses')
            ->assertSee('+ Bulk Services')
            ->assertSee('+ Bulk Products');

        // Bulk import page shows Sample Column Titles, Sample CSV Preview & Download Sample button (CSV Only)
        $pageRes = $this->actingAs($sellerUser, 'seller')->get(route('seller.bulk-import.index', ['type' => 'courses']));
        $pageRes->assertStatus(200);
        $pageRes->assertSee('Sample CSV Column Titles');
        $pageRes->assertSee('Download Sample Courses CSV');
        $pageRes->assertSee('title * (Required)');
        $pageRes->assertSee('img_url');
        $pageRes->assertSee('Python Automation Bootcamp');
        $pageRes->assertSee('Only .csv files are accepted');

        // Template download works for courses, services, products and includes img_url column
        foreach (['courses', 'services', 'products'] as $type) {
            $tpl = $this->actingAs($sellerUser, 'seller')->get(route('seller.bulk-import.template', $type));
            $tpl->assertStatus(200);
            $this->assertStringContainsString('text/csv', (string) $tpl->headers->get('content-type'));
            $this->assertStringContainsString('img_url', (string) $tpl->streamedContent());
        }

        // Reject non-CSV files (.txt, .xlsx, .pdf)
        foreach (['notes.txt', 'catalog.xlsx', 'catalog.pdf'] as $badName) {
            $badFile = UploadedFile::fake()->createWithContent($badName, "title,category,price\nTest Course,IT,999");
            $badRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.bulk-import.store', 'courses'), [
                'csv_file' => $badFile,
            ]);
            $badRes->assertSessionHasErrors('csv_file');
        }
        $this->assertSame(0, Course::where('seller_id', $seller->id)->count());

        // Reject missing file / plain post without csv_file
        $emptyRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.bulk-import.store', 'courses'), []);
        $emptyRes->assertSessionHasErrors('csv_file');

        // Valid CSV upload for Courses including img_url
        $courseCsv = UploadedFile::fake()->createWithContent(
            'courses.csv',
            "title,category,level,language,price,discount_price,img_url,short_description\n"
            . "CSV Course One,Programming,Beginner,English,2999,1499,https://example.com/course-one.jpg,First CSV course\n"
            . "CSV Course Two,Marketing,Intermediate,Hindi,1999,,https://example.com/course-two.png,Second CSV course"
        );
        $courseRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.bulk-import.store', 'courses'), [
            'csv_file' => $courseCsv,
        ]);
        $courseRes->assertRedirect(route('seller.courses.index'));
        $this->assertSame(2, Course::where('seller_id', $seller->id)->where('status', 'pending')->count());
        $createdCourseOne = Course::where('seller_id', $seller->id)->where('title', 'CSV Course One')->first();
        $this->assertNotNull($createdCourseOne);
        $this->assertSame('https://example.com/course-one.jpg', $createdCourseOne->getRawOriginal('thumbnail'));
        $this->assertSame('https://example.com/course-one.jpg', $createdCourseOne->getRawOriginal('cover_image'));

        // Valid CSV upload for Services
        $serviceCsv = UploadedFile::fake()->createWithContent(
            'services.csv',
            "title,category,package_name,delivery_days,price,tags,short_description\n"
            . "Bulk SEO Consulting,Digital Marketing,Standard Package,4,2499,\"seo, audit\",SEO service\n"
            . "Bulk UI Audit Service,Design,Pro Review,2,1999,\"ui, ux\",UX review"
        );
        $serviceRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.bulk-import.store', 'services'), [
            'csv_file' => $serviceCsv,
        ]);
        $serviceRes->assertRedirect(route('seller.services.index'));
        $this->assertSame(2, Service::where('seller_id', $seller->id)->where('status', 'pending')->count());

        // Valid CSV upload for Products
        $productCsv = UploadedFile::fake()->createWithContent(
            'products.csv',
            "title,category,product_type,price,mrp,stock_quantity,sku,description\n"
            . "Bulk Notes Pack A,Study Material,Digital,199,399,100,SKU-BULK-A,Full PDF notes\n"
            . "Bulk Flashcards Kit B,Books,Physical,499,699,25,SKU-BULK-B,Printed flashcards"
        );
        $productRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.bulk-import.store', 'products'), [
            'csv_file' => $productCsv,
        ]);
        $productRes->assertRedirect(route('seller.products.index'));
        $this->assertSame(2, Product::where('seller_id', $seller->id)->where('status', 'pending')->count());

        // Sidebar now shows Services & Products since seller added both
        $dashHtml = $this->actingAs($sellerUser, 'seller')->get(route('seller.dashboard'))->getContent();
        preg_match('/<aside[^>]*id="sellerSidebar".*?<\/aside>/s', $dashHtml, $m);
        $sidebar = $m[0] ?? '';
        $this->assertStringContainsString(route('seller.services.index'), $sidebar);
        $this->assertStringContainsString(route('seller.products.index'), $sidebar);
    }

    public function test_super_admin_approval_and_rejection_history_visible_everywhere_and_filters(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'name' => 'Root Reviewer']);
        [, $seller] = $this->createActiveSeller();

        $pendingSellerUser = User::factory()->create(['role' => 'seller', 'name' => 'Rejected Applicant']);
        $pendingSeller = Seller::create([
            'user_id'             => $pendingSellerUser->id,
            'seller_code'         => 'DC-SELL-009200',
            'account_type'        => Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => Seller::STATUS_PENDING_APPROVAL,
            'verification_status' => Seller::VERIFICATION_PENDING,
            'registration_date'   => now()->subDays(2),
        ]);

        $cApprove = Course::create([
            'seller_id' => $seller->id,
            'title'     => 'Approved Course History Item',
            'slug'      => 'approved-course-history-item',
            'category'  => 'Development',
            'language'  => 'English',
            'level'     => 'Beginner',
            'price'     => 1999,
            'status'    => 'pending',
        ]);

        $cReject = Course::create([
            'seller_id' => $seller->id,
            'title'     => 'Rejected Course History Item',
            'slug'      => 'rejected-course-history-item',
            'category'  => 'Marketing',
            'language'  => 'English',
            'level'     => 'Beginner',
            'price'     => 999,
            'status'    => 'pending',
        ]);

        $sBulkApprove = Service::create([
            'seller_id'     => $seller->id,
            'title'         => 'Bulk Approved Service Item',
            'slug'          => 'bulk-approved-service-item',
            'category'      => 'Consulting',
            'package_name'  => 'Basic',
            'delivery_days' => 3,
            'price'         => 1499,
            'status'        => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.catalog.courses.approve', $cApprove->id), ['source' => 'modern'])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.catalog.courses.reject', $cReject->id), [
            'source' => 'modern',
            'reason' => 'Missing syllabus videos for module 3.',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.sellers.reject', $pendingSeller->id), [
            'reason' => 'Invalid KYC document uploaded.',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.approvals.bulk-approve'), [
            'entity' => 'services',
            'ids'    => [$sBulkApprove->id],
            'mode'   => 'selected',
        ])->assertRedirect();

        $this->assertGreaterThanOrEqual(4, ApprovalHistory::count());

        // Visible directly on Admin Dashboard (top bar, header button, sidebar, AND Pending Approvals Central History tab)
        $dashRes = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('Approval &amp; Reject History', false);
        $dashRes->assertSee('History (Approved / Rejected)');
        $dashRes->assertSee('Approved Course History Item');
        $dashRes->assertSee('Rejected Course History Item');
        $dashRes->assertSee('Missing syllabus videos for module 3.');

        // Dedicated history page shows all events with Seller ID, Decision, Reason & Reviewer
        $allHistory = $this->actingAs($admin)->get(route('admin.approvals.history'));
        $allHistory->assertStatus(200);
        $allHistory->assertSee('Approved Course History Item');
        $allHistory->assertSee('Rejected Course History Item');
        $allHistory->assertSee('Missing syllabus videos for module 3.');
        $allHistory->assertSee('Rejected Applicant');
        $allHistory->assertSee('Invalid KYC document uploaded.');
        $allHistory->assertSee('Bulk Approved Service Item');
        $allHistory->assertSee('DC-SELL-009100');
        $allHistory->assertSee('DC-SELL-009200');
        $allHistory->assertSee('Root Reviewer');

        // Filter rejected only
        $rejectedOnly = $this->actingAs($admin)->get(route('admin.approvals.history', ['action' => 'rejected']));
        $rejectedOnly->assertStatus(200);
        $rejectedOnly->assertSee('Rejected Course History Item');
        $rejectedOnly->assertSee('Invalid KYC document uploaded.');
        $rejectedOnly->assertDontSee('Approved Course History Item');
        $rejectedOnly->assertDontSee('Bulk Approved Service Item');

        // Export CSV works cleanly
        $export = $this->actingAs($admin)->get(route('admin.approvals.history.export'));
        $export->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('content-type'));
    }
}
