<?php

namespace Tests\Feature;

use App\Models\ApprovalHistory;
use App\Models\Course;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_seller_can_bulk_add_courses_services_and_products_from_dashboard(): void
    {
        [$sellerUser, $seller] = $this->createActiveSeller();

        // Dashboard shows Bulk Add entry point
        $this->actingAs($sellerUser, 'seller')
            ->get(route('seller.dashboard'))
            ->assertStatus(200)
            ->assertSee(route('seller.bulk-import.index'), false)
            ->assertSee('+ Bulk Courses')
            ->assertSee('+ Bulk Services')
            ->assertSee('+ Bulk Products');

        // Template download works for courses, services, products
        foreach (['courses', 'services', 'products'] as $type) {
            $tpl = $this->actingAs($sellerUser, 'seller')->get(route('seller.bulk-import.template', $type));
            $tpl->assertStatus(200);
            $this->assertStringContainsString('text/csv', (string) $tpl->headers->get('content-type'));
        }

        // Bulk add courses (multi-row + CSV text combined)
        $courseRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.bulk-import.store', 'courses'), [
            'items' => [
                [
                    'title'             => 'Bulk Course One',
                    'category'          => 'Programming',
                    'level'             => 'Beginner',
                    'language'          => 'English',
                    'price'             => '2999',
                    'discount_price'    => '1499',
                    'short_description' => 'First bulk course',
                ],
                [
                    'title'             => 'Bulk Course Two',
                    'category'          => 'Marketing',
                    'level'             => 'Intermediate',
                    'language'          => 'Hindi',
                    'price'             => '1999',
                    'short_description' => 'Second bulk course',
                ],
            ],
            'csv_text' => "title,category,level,language,price\nCSV Bulk Course Three,Design,Advanced,English,3999",
        ]);
        $courseRes->assertRedirect(route('seller.courses.index'));
        $this->assertSame(3, Course::where('seller_id', $seller->id)->where('status', 'pending')->count());

        // Bulk add services
        $serviceRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.bulk-import.store', 'services'), [
            'items' => [
                [
                    'title'             => 'Bulk SEO Consulting',
                    'category'          => 'Digital Marketing',
                    'package_name'      => 'Standard Package',
                    'delivery_days'     => '4',
                    'price'             => '2499',
                    'tags'              => 'seo, audit',
                    'short_description' => 'SEO service',
                ],
                [
                    'title'             => 'Bulk UI Audit Service',
                    'category'          => 'Design',
                    'package_name'      => 'Pro Review',
                    'delivery_days'     => '2',
                    'price'             => '1999',
                    'tags'              => 'ui, ux',
                    'short_description' => 'UX review',
                ],
            ],
        ]);
        $serviceRes->assertRedirect(route('seller.services.index'));
        $this->assertSame(2, Service::where('seller_id', $seller->id)->where('status', 'pending')->count());

        // Bulk add products via CSV text
        $productRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.bulk-import.store', 'products'), [
            'csv_text' => "title,category,product_type,price,mrp,stock_quantity,sku,description\n"
                . "Bulk Notes Pack A,Study Material,Digital,199,399,100,SKU-BULK-A,Full PDF notes\n"
                . "Bulk Flashcards Kit B,Books,Physical,499,699,25,SKU-BULK-B,Printed flashcards",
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

    public function test_super_admin_approval_and_rejection_history_records_and_filters_events(): void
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

        // 1. Single approve course
        $this->actingAs($admin)->post(route('admin.catalog.courses.approve', $cApprove->id), ['source' => 'modern'])->assertRedirect();
        // 2. Single reject course with custom reason
        $this->actingAs($admin)->post(route('admin.catalog.courses.reject', $cReject->id), [
            'source' => 'modern',
            'reason' => 'Missing syllabus videos for module 3.',
        ])->assertRedirect();
        // 3. Reject pending seller with custom reason
        $this->actingAs($admin)->post(route('admin.sellers.reject', $pendingSeller->id), [
            'reason' => 'Invalid KYC document uploaded.',
        ])->assertRedirect();
        // 4. Bulk approve pending service
        $this->actingAs($admin)->post(route('admin.approvals.bulk-approve'), [
            'entity' => 'services',
            'ids'    => [$sBulkApprove->id],
            'mode'   => 'selected',
        ])->assertRedirect();

        $this->assertGreaterThanOrEqual(4, ApprovalHistory::count());

        // History page shows all events with Seller ID, Decision, Reason & Reviewer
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
