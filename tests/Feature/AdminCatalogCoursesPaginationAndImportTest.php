<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminCatalogCoursesPaginationAndImportTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdminAndSeller(): array
    {
        $admin = User::factory()->create([
            'role'  => 'superadmin',
            'email' => 'superadmin.courses@example.com',
        ]);

        $sellerUser = User::factory()->create([
            'name'  => 'Academy Owner',
            'email' => 'academy.owner@example.com',
            'role'  => 'seller',
        ]);

        $seller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-007700',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        SellerBusinessDetail::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Academy Owner Institute',
            'city'          => 'Ahmedabad',
        ]);

        return [$admin, $seller];
    }

    public function test_admin_courses_pagination_renders_real_links_and_switches_pages(): void
    {
        config(['marketplace.show_dummy_data' => false]);
        [$admin, $seller] = $this->createAdminAndSeller();

        for ($i = 1; $i <= 15; $i++) {
            Course::create([
                'seller_id' => $seller->id,
                'title'     => sprintf('Course Item %02d', $i),
                'slug'      => 'course-item-' . $i,
                'category'  => 'Development',
                'level'     => 'Beginner',
                'language'  => 'English',
                'price'     => 1000 + $i * 100,
                'status'    => 'approved',
                'created_at'=> now()->subMinutes(20 - $i),
            ]);
        }

        $page1 = $this->actingAs($admin, 'admin')->get('/admin/catalog/courses?per_page=10&page=1');
        $page1->assertStatus(200);
        $page1->assertSee('Showing 1 to 10 of 15 courses');
        $page1->assertSee('page=2');
        $page1->assertSee('Course Item 15');
        $page1->assertDontSee('Course Item 01');

        $page2 = $this->actingAs($admin, 'admin')->get('/admin/catalog/courses?per_page=10&page=2');
        $page2->assertStatus(200);
        $page2->assertSee('Showing 11 to 15 of 15 courses');
        $page2->assertSee('Course Item 05');
        $page2->assertSee('Course Item 01');
        $page2->assertDontSee('Course Item 15');
    }

    public function test_admin_can_download_template_import_courses_via_csv_and_export(): void
    {
        config(['marketplace.show_dummy_data' => false]);
        [$admin, $seller] = $this->createAdminAndSeller();

        // 1. Sample template download
        $tplRes = $this->actingAs($admin, 'admin')->get(route('admin.catalog.courses.import-template'));
        $tplRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $tplRes->headers->get('Content-Type'));
        $tplContent = $tplRes->streamedContent();
        $this->assertStringContainsString('title,category,level,language,price', $tplContent);

        // 2. CSV File Import
        $csvBody = implode("\n", [
            'title,category,level,language,price,discount_price,seller_email_or_code,status,short_description',
            'Laravel Enterprise Mastery,Development,Advanced,English,4999,1999,DC-SELL-007700,approved,Deep dive into Laravel architecture',
            'Free Spoken English Basics,Language,Beginner,Hindi,0,0,,pending,Starter communication course',
        ]);
        $csvFile = UploadedFile::fake()->createWithContent('courses.csv', $csvBody);

        $importRes = $this->actingAs($admin, 'admin')->post(route('admin.catalog.courses.import'), [
            'csv_file'          => $csvFile,
            'default_seller_id' => $seller->id,
            'default_status'    => 'approved',
        ]);

        $importRes->assertRedirect(route('admin.catalog.courses'));
        $importRes->assertSessionHas('success');

        $this->assertDatabaseHas('courses', [
            'title'          => 'Laravel Enterprise Mastery',
            'seller_id'      => $seller->id,
            'category'       => 'Development',
            'level'          => 'Advanced',
            'status'         => 'approved',
            'price'          => 4999,
            'discount_price' => 1999,
        ]);

        $this->assertDatabaseHas('courses', [
            'title'     => 'Free Spoken English Basics',
            'seller_id' => $seller->id,
            'status'    => 'pending',
            'is_free'   => true,
        ]);

        // 3. Export CSV
        $exportRes = $this->actingAs($admin, 'admin')->get(route('admin.catalog.courses.export'));
        $exportRes->assertStatus(200);
        $exported = $exportRes->streamedContent();
        $this->assertStringContainsString('Laravel Enterprise Mastery', $exported);
        $this->assertStringContainsString('Free Spoken English Basics', $exported);
    }
}
