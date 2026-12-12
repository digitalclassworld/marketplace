<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        $page1->assertDontSee('of 15 results');
        $page1->assertSee('aria-label="Move to page"', false);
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

    public function test_admin_courses_includes_legacy_elearn_courses_across_pages(): void
    {
        config(['marketplace.show_dummy_data' => false]);
        [$admin, $seller] = $this->createAdminAndSeller();

        if (!Schema::hasTable('dc_elearn_tutor')) {
            Schema::create('dc_elearn_tutor', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('company_name')->nullable();
                $table->string('city')->nullable();
                $table->string('profile_pic')->nullable();
            });
        }
        if (!Schema::hasTable('dc_elearn_course')) {
            Schema::create('dc_elearn_course', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tutor_id')->nullable();
                $table->string('course_name');
                $table->integer('category_id')->nullable();
                $table->string('course_selling_for')->nullable();
                $table->string('course_price')->nullable();
                $table->string('course_final_amount')->nullable();
                $table->string('course_language')->nullable();
                $table->string('status')->default('active');
                $table->integer('is_featured')->default(0);
                $table->integer('is_trending')->default(0);
                $table->timestamp('created_at')->nullable();
            });
        }

        $tutorId = DB::table('dc_elearn_tutor')->insertGetId([
            'name'         => 'Legacy Tutor',
            'company_name' => 'Legacy Academy',
            'city'         => 'Surat',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            Course::create([
                'seller_id' => $seller->id,
                'title'     => 'Modern Course ' . $i,
                'slug'      => 'modern-course-' . $i,
                'price'     => 1000,
                'status'    => 'approved',
            ]);
        }

        for ($j = 1; $j <= 18; $j++) {
            DB::table('dc_elearn_course')->insert([
                'tutor_id'            => $tutorId,
                'course_name'         => sprintf('Legacy Elearn Course %02d', $j),
                'category_id'         => 2,
                'course_price'        => 2999,
                'course_final_amount' => 1499,
                'course_language'     => 'English',
                'status'              => 'active',
                'created_at'          => now(),
            ]);
        }

        // Legacy not_active/inactive rows must NOT inflate the active/all course count
        for ($k = 1; $k <= 10; $k++) {
            DB::table('dc_elearn_course')->insert([
                'tutor_id'            => $tutorId,
                'course_name'         => sprintf('Inactive Legacy Draft %02d', $k),
                'category_id'         => 2,
                'course_price'        => 999,
                'course_final_amount' => 499,
                'course_language'     => 'English',
                'status'              => 'not_active',
                'created_at'          => now(),
            ]);
        }

        $page1 = $this->actingAs($admin, 'admin')->get('/admin/catalog/courses?per_page=10&page=1');
        $page1->assertStatus(200);
        $page1->assertSee('Showing 1 to 10 of 23 courses');
        $page1->assertDontSee('Inactive Legacy Draft 01');
        $page1->assertSee('Modern Course 5');
        $page1->assertSee('Legacy Elearn Course 18');

        $page3 = $this->actingAs($admin, 'admin')->get('/admin/catalog/courses?per_page=10&page=3');
        $page3->assertStatus(200);
        $page3->assertSee('Showing 21 to 23 of 23 courses');
        $page3->assertSee('Legacy Elearn Course 01');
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

    public function test_admin_courses_kpi_cards_link_and_filter_accurately(): void
    {
        config(['marketplace.show_dummy_data' => false]);
        [$admin, $seller] = $this->createAdminAndSeller();

        Course::create([
            'seller_id'   => $seller->id,
            'title'       => 'Active Featured Course',
            'slug'        => 'active-featured-course',
            'price'       => 1999,
            'is_featured' => true,
            'status'      => 'approved',
        ]);
        Course::create([
            'seller_id' => $seller->id,
            'title'     => 'Pending Review Course',
            'slug'      => 'pending-review-course',
            'price'     => 1499,
            'status'    => 'pending',
        ]);
        Course::create([
            'seller_id' => $seller->id,
            'title'     => 'Rejected Draft Course',
            'slug'      => 'rejected-draft-course',
            'price'     => 999,
            'status'    => 'rejected',
        ]);

        $all = $this->actingAs($admin, 'admin')->get('/admin/catalog/courses');
        $all->assertStatus(200);
        $all->assertSee('tab=active', false);
        $all->assertSee('tab=pending', false);
        $all->assertSee('tab=rejected', false);
        $all->assertSee('tab=featured', false);
        $all->assertSee('tab=top_selling', false);

        $this->actingAs($admin, 'admin')->get('/admin/catalog/courses?tab=pending')
            ->assertStatus(200)
            ->assertSee('Pending Review Course')
            ->assertDontSee('Active Featured Course')
            ->assertDontSee('Rejected Draft Course');

        $this->actingAs($admin, 'admin')->get('/admin/catalog/courses?tab=rejected')
            ->assertStatus(200)
            ->assertSee('Rejected Draft Course')
            ->assertDontSee('Pending Review Course');

        $this->actingAs($admin, 'admin')->get('/admin/catalog/courses?tab=featured')
            ->assertStatus(200)
            ->assertSee('Active Featured Course')
            ->assertDontSee('Pending Review Course');

        $this->actingAs($admin, 'admin')->get('/admin/catalog/courses?tab=top_selling')
            ->assertStatus(200)
            ->assertSee('Active Featured Course')
            ->assertDontSee('Pending Review Course');
    }
}
