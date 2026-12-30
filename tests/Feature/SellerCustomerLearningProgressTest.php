<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseContent;
use App\Models\CourseEnrollment;
use App\Models\Seller;
use App\Models\StudentCourseProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SellerCustomerLearningProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_sidebar_shows_customer_students_and_displays_real_course_completion_and_learned_lessons(): void
    {
        $sellerUser = User::create([
            'name'     => 'Academy Owner',
            'email'    => 'academy@example.com',
            'password' => Hash::make('secret123'),
            'role'     => 'seller',
            'status'   => 'active',
        ]);

        $seller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-777001',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        $course = Course::create([
            'seller_id' => $seller->id,
            'title'     => 'Full Stack Laravel Bootcamp',
            'slug'      => 'full-stack-laravel-bootcamp-' . uniqid(),
            'category'  => 'Web Development',
            'level'     => 'Beginner',
            'price'     => 2999,
            'status'    => 'approved',
        ]);

        $lesson1 = CourseContent::create([
            'course_id'     => $course->id,
            'section_title' => 'Module 1: Setup',
            'lecture_title' => 'Routing & Controllers Basics',
            'duration'      => '18 mins',
            'sort_order'    => 1,
        ]);

        $lesson2 = CourseContent::create([
            'course_id'     => $course->id,
            'section_title' => 'Module 2: Database',
            'lecture_title' => 'Eloquent Relationships Deep Dive',
            'duration'      => '25 mins',
            'sort_order'    => 2,
        ]);

        // Student 1: Completed 1 of 2 lessons (50% In Progress)
        $studentInProgress = User::create([
            'name'     => 'Aarav Patel',
            'email'    => 'aarav@example.com',
            'password' => Hash::make('secret123'),
            'role'     => 'customer',
            'status'   => 'active',
        ]);

        CourseEnrollment::create([
            'user_id'                => $studentInProgress->id,
            'course_id'              => $course->id,
            'course_type'            => 'catalog',
            'enrolled_at'            => now()->subDays(4),
            'progress_percent'       => 50,
            'last_watched_lesson_id' => $lesson2->id,
            'status'                 => 'active',
        ]);

        StudentCourseProgress::create([
            'user_id'      => $studentInProgress->id,
            'course_id'    => $course->id,
            'lesson_id'    => $lesson1->id,
            'completed'    => true,
            'completed_at' => now()->subDays(2),
        ]);

        // Student 2: Completed all lessons (100% Completed)
        $studentCompleted = User::create([
            'name'     => 'Priya Sharma',
            'email'    => 'priya.sharma@example.com',
            'password' => Hash::make('secret123'),
            'role'     => 'customer',
            'status'   => 'active',
        ]);

        CourseEnrollment::create([
            'user_id'          => $studentCompleted->id,
            'course_id'        => $course->id,
            'course_type'      => 'catalog',
            'enrolled_at'      => now()->subDays(10),
            'completed_at'     => now()->subDay(),
            'progress_percent' => 100,
            'status'           => 'completed',
        ]);

        StudentCourseProgress::create([
            'user_id'      => $studentCompleted->id,
            'course_id'    => $course->id,
            'lesson_id'    => $lesson1->id,
            'completed'    => true,
            'completed_at' => now()->subDays(5),
        ]);

        StudentCourseProgress::create([
            'user_id'      => $studentCompleted->id,
            'course_id'    => $course->id,
            'lesson_id'    => $lesson2->id,
            'completed'    => true,
            'completed_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($sellerUser, 'web')->get(route('seller.customers.index'));

        $response->assertStatus(200)
            ->assertSee('Customer / Students', false)
            ->assertSee('Course Progress', false)
            ->assertSee('See Progress', false)
            ->assertSee('studentProgressModal', false)
            ->assertSee('openStudentProgressModal', false)
            ->assertSee('Aarav Patel')
            ->assertSee('Priya Sharma')
            ->assertSee('Full Stack Laravel Bootcamp')
            ->assertSee('In Progress (50%)')
            ->assertSee('Completed (100%)')
            ->assertSee('1/2 lessons')
            ->assertSee('2/2 lessons')
            ->assertSee('Routing \u0026 Controllers Basics', false)
            ->assertSee('Eloquent Relationships Deep Dive', false);

        // Searching by learned lesson title filters cleanly
        $this->actingAs($sellerUser, 'web')
            ->get(route('seller.customers.index', ['search' => 'Eloquent Relationships']))
            ->assertStatus(200)
            ->assertSee('Aarav Patel')
            ->assertSee('Priya Sharma');
    }
}
