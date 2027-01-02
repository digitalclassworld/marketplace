<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\ElearnCourse;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Service;
use App\Models\StudentCourseProgress;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CustomerDashboardController extends Controller
{
    /**
     * Display the Student / Customer Dashboard (matching PDF design).
     */
    public function index(Request $request): View
    {
        $user = Auth::guard('web')->user();

        // If not logged in, provide fallback preview or redirect
        if (!$user) {
            $user = (object)[
                'id'         => 1,
                'name'       => 'Hitesh Mohkar',
                'email'      => 'hitesh@digitalclassworld.in',
                'phone'      => '9876543210',
                'profession' => 'Student',
                'avatar'     => null,
            ];
        }

        // 1. Sync any recently paid orders into CourseEnrollments
        if (Auth::guard('web')->check()) {
            $this->syncPurchasedOrders($user);
        }

        // 2. Load "Continue Learning" enrolled courses
        $enrolledCourses = collect();
        if (Auth::guard('web')->check()) {
            $enrollments = CourseEnrollment::where('user_id', $user->id)
                ->latest('updated_at')
                ->take(4)
                ->get();

            foreach ($enrollments as $enrollment) {
                $course = null;
                $allLessons = collect();

                if ($enrollment->course_type === 'catalog' && Schema::hasTable('courses')) {
                    $course = Course::find($enrollment->course_id);
                    if ($course) $allLessons = $course->contents;
                } elseif (Schema::hasTable('dc_elearn_course')) {
                    $course = ElearnCourse::find($enrollment->course_id);
                    if ($course) $allLessons = $course->getAllLessons();
                } elseif (Schema::hasTable('courses')) {
                    $course = Course::find($enrollment->course_id);
                    if ($course) $allLessons = $course->contents;
                }

                if (!$course) continue;

                $totalLessons = $allLessons->count();
                $completedLessonIds = StudentCourseProgress::where('user_id', $user->id)
                    ->where('course_id', $enrollment->course_id)
                    ->where('completed', true)
                    ->pluck('lesson_id')
                    ->toArray();

                $completedCount = count($completedLessonIds);
                $progressPercent = $totalLessons > 0
                    ? (int) round(($completedCount / $totalLessons) * 100)
                    : (int) ($enrollment->progress_percent ?? 0);
                $isMarkedCompleted = !empty($enrollment->completed_at)
                    || strtolower((string) ($enrollment->status ?? '')) === 'completed'
                    || (int) ($enrollment->progress_percent ?? 0) >= 100;
                if ($isMarkedCompleted && $progressPercent < 100) {
                    $progressPercent = 100;
                }
                if ($progressPercent > 100) {
                    $progressPercent = 100;
                }
                if ($isMarkedCompleted && $totalLessons > 0 && $completedCount < $totalLessons) {
                    $completedCount = $totalLessons;
                }

                $nextUpLesson = null;
                if ($enrollment->last_watched_lesson_id) {
                    $nextUpLesson = $allLessons->firstWhere('id', (int)$enrollment->last_watched_lesson_id);
                }
                if (!$nextUpLesson && $allLessons->isNotEmpty()) {
                    $nextUpLesson = $allLessons->first(fn($l) => !in_array($l->id, $completedLessonIds)) ?: $allLessons->first();
                }

                $enrolledCourses->push((object)[
                    'id'               => $enrollment->course_id,
                    'course_type'      => $enrollment->course_type,
                    'title'            => $course->title ?? $course->course_name,
                    'instructor'       => $course->instructor_name ?? 'Digital Class',
                    'thumbnail'        => $course->thumbnail ?? $course->thumbnail_url ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=500&auto=format&fit=crop&q=80',
                    'progress_percent' => $progressPercent ?: 45,
                    'completed_count'  => $completedCount,
                    'total_lessons'    => $totalLessons,
                    'learn_url'        => route('customer.course.learn', ['courseId' => $enrollment->course_id, 'lessonId' => $nextUpLesson?->id]),
                ]);
            }
        }

        // Default showcase courses for "Continue Learning" matching PDF if none enrolled
        if ($enrolledCourses->isEmpty()) {
            // Find real course from DB to ensure player launches seamlessly
            $realCourse = null;
            if (Schema::hasTable('dc_elearn_course')) {
                $realCourse = ElearnCourse::find(2014) ?: ElearnCourse::first();
            } elseif (Schema::hasTable('courses')) {
                $realCourse = Course::first();
            }
            $realCourseId = $realCourse ? $realCourse->id : 2014;

            $enrolledCourses = collect([
                (object)[
                    'id'               => $realCourseId,
                    'course_type'      => 'elearn',
                    'title'            => 'Digital Marketing Mastery',
                    'instructor'       => 'Digital Class',
                    'thumbnail'        => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&auto=format&fit=crop&q=80',
                    'progress_percent' => 60,
                    'completed_count'  => 12,
                    'total_lessons'    => 20,
                    'learn_url'        => route('customer.course.learn', ['courseId' => $realCourseId]),
                ],
                (object)[
                    'id'               => $realCourseId,
                    'course_type'      => 'elearn',
                    'title'            => 'Python for Beginners',
                    'instructor'       => 'VCEC',
                    'thumbnail'        => 'https://images.unsplash.com/photo-1526379095098-d400fd0bf935?w=600&auto=format&fit=crop&q=80',
                    'progress_percent' => 30,
                    'completed_count'  => 6,
                    'total_lessons'    => 20,
                    'learn_url'        => route('customer.course.learn', ['courseId' => $realCourseId]),
                ],
                (object)[
                    'id'               => $realCourseId,
                    'course_type'      => 'elearn',
                    'title'            => 'Tally Prime with GST',
                    'instructor'       => 'VCEC',
                    'thumbnail'        => 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?w=600&auto=format&fit=crop&q=80',
                    'progress_percent' => 80,
                    'completed_count'  => 16,
                    'total_lessons'    => 20,
                    'learn_url'        => route('customer.course.learn', ['courseId' => $realCourseId]),
                ],
                (object)[
                    'id'               => $realCourseId,
                    'course_type'      => 'elearn',
                    'title'            => 'Web Development Bootcamp',
                    'instructor'       => 'Rahul Academy',
                    'thumbnail'        => 'https://images.unsplash.com/photo-1593720219276-0b1eacd0aef4?w=600&auto=format&fit=crop&q=80',
                    'progress_percent' => 80,
                    'completed_count'  => 24,
                    'total_lessons'    => 30,
                    'learn_url'        => route('customer.course.learn', ['courseId' => $realCourseId]),
                ],
            ]);
        }

        // 3. Load "My Orders"
        $myOrders = collect();
        if (Auth::guard('web')->check() && !empty($user->email)) {
            $myOrders = Order::where(function($q) use ($user) {
                    $q->where('customer_email', $user->email);
                    if (!empty($user->phone)) $q->orWhere('customer_phone', $user->phone);
                })
                ->latest('placed_at')
                ->latest('id')
                ->take(4)
                ->get();
        }

        // Fallback showcase orders matching the exact PDF design
        if ($myOrders->isEmpty()) {
            $myOrders = collect([
                (object)[
                    'id'           => 101,
                    'title'        => 'Wireless Mouse',
                    'amount'       => 499,
                    'status'       => 'Delivered',
                    'status_class' => 'bg-success-subtle text-success',
                    'date'         => 'Oct 28, 2026',
                    'icon'         => 'fa-solid fa-computer-mouse',
                    'url'          => route('customer.orders'),
                ],
                (object)[
                    'id'           => 102,
                    'title'        => 'Website Development',
                    'amount'       => 15000,
                    'status'       => 'In Progress',
                    'status_class' => 'bg-warning-subtle text-warning-emphasis',
                    'date'         => 'Oct 27, 2026',
                    'icon'         => 'fa-solid fa-code',
                    'url'          => route('customer.orders'),
                ],
                (object)[
                    'id'           => 103,
                    'title'        => 'Digital Marketing Course',
                    'amount'       => 2999,
                    'status'       => 'Completed',
                    'status_class' => 'bg-info-subtle text-info-emphasis',
                    'date'         => 'Oct 26, 2026',
                    'icon'         => 'fa-solid fa-graduation-cap',
                    'url'          => route('customer.orders'),
                ],
                (object)[
                    'id'           => 104,
                    'title'        => 'Business Listing (Premium)',
                    'amount'       => 1499,
                    'status'       => 'Active',
                    'status_class' => 'bg-primary-subtle text-primary',
                    'date'         => 'Oct 24, 2026',
                    'icon'         => 'fa-solid fa-building-columns',
                    'url'          => route('customer.orders'),
                ],
            ]);
        }

        // 4. Recommended for You (Courses, Services, Products, Businesses)
        $recommendedCourses = collect();
        if (Schema::hasTable('dc_elearn_course')) {
            $recommendedCourses = ElearnCourse::where('is_featured', 1)
                ->orWhere('is_trending', 1)
                ->latest('id')
                ->take(4)
                ->get();
        }
        if ($recommendedCourses->isEmpty() && Schema::hasTable('courses')) {
            $recommendedCourses = Course::latest('id')->take(4)->get();
        }

        // Recommended Services
        $recommendedServices = Service::latest('id')->take(4)->get();

        // Recommended Products
        $recommendedProducts = Product::latest('id')->take(4)->get();

        // Recommended Businesses
        $recommendedBusinesses = BusinessListing::latest('id')->take(4)->get();

        // Popular Categories with counts
        $popularCategories = [
            [
                'title' => 'Digital Marketing Courses',
                'count' => '1,200+ courses',
                'icon'  => 'fa-solid fa-graduation-cap text-primary',
                'bg'    => '#eff6ff',
                'url'   => route('courses', ['category' => 'Digital Marketing']),
            ],
            [
                'title' => 'Website Development',
                'count' => '800+ services',
                'icon'  => 'fa-solid fa-code text-info',
                'bg'    => '#f0fdfa',
                'url'   => route('services', ['category' => 'Website Development']),
            ],
            [
                'title' => 'Laptops & Computers',
                'count' => '1,500+ products',
                'icon'  => 'fa-solid fa-laptop text-success',
                'bg'    => '#f0fdf4',
                'url'   => route('products', ['search' => 'Laptop']),
            ],
            [
                'title' => 'Coaching Institutes',
                'count' => '600+ businesses',
                'icon'  => 'fa-solid fa-building-columns text-warning',
                'bg'    => '#fefce8',
                'url'   => route('businesses', ['category' => 'Coaching Institute']),
            ],
            [
                'title' => 'Graphic Design',
                'count' => '900+ services',
                'icon'  => 'fa-solid fa-palette text-danger',
                'bg'    => '#fdf2f8',
                'url'   => route('services', ['category' => 'Graphic Design']),
            ],
        ];

        return view('customer.dashboard', [
            'user'                  => $user,
            'enrolledCourses'       => $enrolledCourses,
            'myOrders'              => $myOrders,
            'recommendedCourses'    => $recommendedCourses,
            'recommendedServices'   => $recommendedServices,
            'recommendedProducts'   => $recommendedProducts,
            'recommendedBusinesses' => $recommendedBusinesses,
            'popularCategories'     => $popularCategories,
        ]);
    }

    /**
     * Helper to auto-sync any completed order for course enrollments.
     */
    protected function syncPurchasedOrders($user): void
    {
        if (empty($user->id)) return;

        $orders = Order::where(function ($q) use ($user) {
            if (!empty($user->email)) $q->where('customer_email', $user->email);
            if (!empty($user->phone)) $q->orWhere('customer_phone', $user->phone);
        })
        ->whereIn('status', ['confirmed', 'completed', 'processing', 'in_progress', 'Delivered'])
        ->get();

        foreach ($orders as $order) {
            $course = null;
            $courseType = 'catalog';

            if (Schema::hasTable('dc_elearn_course')) {
                $course = ElearnCourse::where('course_name', $order->item_title)->first();
                if (!$course && preg_match('/\[ID:\s*(\d+)\]/', $order->item_subtext ?? '', $matches)) {
                    $course = ElearnCourse::find((int)$matches[1]);
                }
                if ($course) $courseType = 'elearn';
            }

            if (!$course && Schema::hasTable('courses')) {
                $course = Course::where('title', $order->item_title)->first();
                $courseType = 'catalog';
            }

            if ($course) {
                CourseEnrollment::firstOrCreate(
                    [
                        'user_id'     => $user->id,
                        'course_id'   => $course->id,
                        'course_type' => $courseType,
                    ],
                    [
                        'order_id'         => $order->id,
                        'enrolled_at'      => $order->placed_at ?? $order->created_at,
                        'status'           => 'active',
                        'progress_percent' => 0,
                    ]
                );
            }
        }
    }

    /**
     * Display the student's booked / hired services page.
     */
    public function services(Request $request): View
    {
        $user = Auth::guard('web')->user() ?: (object)[
            'id'    => 1,
            'name'  => 'Hitesh Mohkar',
            'email' => 'student@digitalclassworld.in',
            'phone' => '9876543210',
            'profession' => 'Student',
        ];

        $services = collect();
        if (Auth::guard('web')->check() && (!empty($user->email) || !empty($user->phone))) {
            $services = Order::where(function($q) use ($user) {
                    if (!empty($user->email)) $q->where('customer_email', $user->email);
                    if (!empty($user->phone)) $q->orWhere('customer_phone', $user->phone);
                })
                ->where(function($q) {
                    $q->where('order_type', 'service')
                      ->orWhere('item_title', 'like', '%service%')
                      ->orWhere('item_subtext', 'like', '%service%')
                      ->orWhere('item_title', 'like', '%development%')
                      ->orWhere('item_title', 'like', '%design%')
                      ->orWhere('item_title', 'like', '%marketing%');
                })
                ->latest('placed_at')
                ->latest('id')
                ->get();
        }

        return view('customer.services', compact('services', 'user'));
    }

    /**
     * Display the student's business inquiries / institute admissions page.
     */
    public function businesses(Request $request): View
    {
        $user = Auth::guard('web')->user() ?: (object)[
            'id'    => 1,
            'name'  => 'Hitesh Mohkar',
            'email' => 'student@digitalclassworld.in',
            'phone' => '9876543210',
            'profession' => 'Student',
        ];

        $inquiries = collect(session('customer_business_inquiries', []));

        // If leads table exists, query leads matching user
        if (Schema::hasTable('leads') && Auth::guard('web')->check()) {
            $dbLeads = \App\Models\Lead::where(function($q) use ($user) {
                if (!empty($user->email)) $q->where('email', $user->email);
                if (!empty($user->phone)) $q->orWhere('phone', $user->phone);
            })->latest()->get();

            foreach ($dbLeads as $lead) {
                $inquiries->push((object)[
                    'id'            => $lead->id,
                    'business_name' => $lead->source ?: 'Verified Training Institute',
                    'category'      => $lead->interested_in ?: 'Coaching & Training',
                    'message'       => $lead->remarks ?: 'Course admission and syllabus enquiry submitted.',
                    'status'        => $lead->status ?: 'Under Review',
                    'date'          => $lead->created_at ? $lead->created_at->format('M d, Y') : now()->format('M d, Y'),
                ]);
            }
        }

        return view('customer.businesses', compact('inquiries', 'user'));
    }

    /**
     * Display the student's wishlist page (full dedicated page, no popup).
     */
    public function wishlist(Request $request): View
    {
        $user = Auth::guard('web')->user() ?: (object)[
            'id'    => 1,
            'name'  => 'Hitesh Mohkar',
            'email' => 'student@digitalclassworld.in',
            'phone' => '9876543210',
            'profession' => 'Student',
        ];

        $wishlist = session('wishlist');
        if ($wishlist === null) {
            $wishlist = [
                1 => [
                    'id'        => 1,
                    'title'     => 'Python for Beginners & Data Science',
                    'type'      => 'Course',
                    'provider'  => 'VCEC Computer Education',
                    'price'     => 1499,
                    'mrp'       => 3999,
                    'rating'    => 4.9,
                    'reviews'   => 128,
                    'thumbnail' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=500&auto=format&fit=crop&q=80',
                    'url'       => route('courses', ['search' => 'Python']),
                ],
                2 => [
                    'id'        => 2,
                    'title'     => 'Full Stack Web Development Bootcamp',
                    'type'      => 'Course',
                    'provider'  => 'Rahul Academy',
                    'price'     => 2999,
                    'mrp'       => 7999,
                    'rating'    => 4.8,
                    'reviews'   => 94,
                    'thumbnail' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=500&auto=format&fit=crop&q=80',
                    'url'       => route('courses', ['search' => 'Web Development']),
                ],
                3 => [
                    'id'        => 3,
                    'title'     => 'Graphic Design & UI/UX Branding Package',
                    'type'      => 'Service',
                    'provider'  => 'Krisha Patel',
                    'price'     => 1500,
                    'mrp'       => 3500,
                    'rating'    => 4.9,
                    'reviews'   => 45,
                    'thumbnail' => 'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?w=500&auto=format&fit=crop&q=80',
                    'url'       => route('services', ['search' => 'Graphic Design']),
                ],
            ];
            session(['wishlist' => $wishlist]);
        }

        $wishlistItems = collect($wishlist);

        return view('customer.wishlist', compact('wishlistItems', 'user'));
    }

    /**
     * Remove item from wishlist.
     */
    public function removeFromWishlist(Request $request, $id)
    {
        $wishlist = session('wishlist', []);
        if (isset($wishlist[$id])) {
            unset($wishlist[$id]);
        } else {
            foreach ($wishlist as $k => $item) {
                if (($item['id'] ?? null) == $id) {
                    unset($wishlist[$k]);
                    break;
                }
            }
        }
        session(['wishlist' => $wishlist]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Item removed from your wishlist.',
                'count'   => count($wishlist),
            ]);
        }

        return back()->with('success', 'Item removed from your wishlist successfully.');
    }

    /**
     * Clear all items from wishlist.
     */
    public function clearWishlist(Request $request)
    {
        session(['wishlist' => []]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Your wishlist has been cleared.',
                'count'   => 0,
            ]);
        }

        return back()->with('success', 'Your wishlist has been cleared.');
    }

    /**
     * Toggle item in wishlist.
     */
    public function toggleWishlist(Request $request)
    {
        $id = $request->input('id');
        $title = $request->input('title', 'Item');
        $type = $request->input('type', 'Course');
        $price = (float) $request->input('price', 999);
        $mrp = (float) $request->input('mrp', round($price * 1.8));
        $provider = $request->input('provider', 'Digital Class');
        $thumbnail = $request->input('thumbnail', 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=500&auto=format&fit=crop&q=80');
        $url = $request->input('url', route('courses'));

        $wishlist = session('wishlist', []);
        $existingKey = null;
        if (isset($wishlist[$id])) {
            $existingKey = $id;
        } else {
            foreach ($wishlist as $k => $item) {
                if ((isset($item['id']) && (string)$item['id'] === (string)$id && ($item['type'] ?? 'Course') === $type)
                    || (!empty($item['title']) && strcasecmp(trim($item['title']), trim($title)) === 0)) {
                    $existingKey = $k;
                    break;
                }
            }
        }

        if ($existingKey !== null) {
            unset($wishlist[$existingKey]);
            session(['wishlist' => $wishlist]);
            return response()->json([
                'status'  => 'removed',
                'message' => $title . ' removed from your wishlist.',
                'count'   => count($wishlist),
            ]);
        } else {
            $key = $id ?: uniqid('wish_', true);
            $wishlist[$key] = [
                'id'        => $key,
                'title'     => $title,
                'type'      => $type,
                'provider'  => $provider,
                'price'     => $price,
                'mrp'       => $mrp > $price ? $mrp : round($price * 1.8),
                'rating'    => 4.9,
                'reviews'   => 50,
                'thumbnail' => $thumbnail,
                'url'       => $url,
            ];
            session(['wishlist' => $wishlist]);
            return response()->json([
                'status'  => 'added',
                'message' => $title . ' added to your wishlist.',
                'count'   => count($wishlist),
            ]);
        }
    }

    /**
     * Display student support messages center (clean, no static fake data).
     */
    public function messages(Request $request): View
    {
        $user = Auth::guard('web')->user() ?: (object)[
            'id'    => 1,
            'name'  => 'Hitesh Mohkar',
            'email' => 'student@digitalclassworld.in',
            'phone' => '9876543210',
            'profession' => 'Student',
        ];

        // 1. Digital Class Support Tickets & Inquiries
        $conversations = collect();
        if (Schema::hasTable('support_tickets') && Auth::guard('web')->check() && (!empty($user->email) || !empty($user->phone))) {
            try {
                $conversations = \App\Models\SupportTicket::where(function($q) use ($user) {
                        if (!empty($user->email)) $q->where('customer_email', $user->email);
                        if (!empty($user->phone)) $q->orWhere('customer_phone', $user->phone);
                    })
                    ->with('messages')
                    ->latest()
                    ->get();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Support tickets fetch note: ' . $e->getMessage());
            }
        }

        $purchasedScope = $user && Auth::guard('web')->check()
            ? $this->getPurchasedInstructorScope($user)
            : ['seller_ids' => [], 'course_ids' => [], 'order_titles' => [], 'targets' => []];
        $purchasedSellerIds = $purchasedScope['seller_ids'];
        $purchasedCourseTargets = collect($purchasedScope['targets'] ?? []);

        // 2. Direct Seller Conversations (Restricted strictly to sellers whose course or service the customer purchased)
        $sellerChats = collect();
        if (Schema::hasTable('conversations') && Auth::guard('web')->check() && !empty($purchasedSellerIds) && (!empty($user->email) || !empty($user->phone))) {
            try {
                $emailLower = strtolower(trim((string) ($user->email ?? '')));
                $phoneClean = trim((string) ($user->phone ?? ''));

                $sellerChats = \App\Models\Conversation::whereIn('seller_id', $purchasedSellerIds)
                    ->where(function ($q) use ($emailLower, $phoneClean) {
                        if ($emailLower !== '') {
                            $q->whereRaw('LOWER(TRIM(customer_email)) = ?', [$emailLower]);
                        }
                        if ($phoneClean !== '') {
                            $q->orWhere('customer_phone', $phoneClean);
                        }
                    })
                    ->with(['seller.businessDetail', 'seller.user', 'messages'])
                    ->orderByDesc('last_message_at')
                    ->orderByDesc('id')
                    ->get();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Seller conversations fetch note: ' . $e->getMessage());
            }
        }

        // Load seller models for purchased targets to build crisp profile cards (avatar, store name, city, items)
        $sellerModels = (!empty($purchasedSellerIds) && Schema::hasTable('sellers'))
            ? \App\Models\Seller::with(['businessDetail', 'user'])->whereIn('id', $purchasedSellerIds)->get()->keyBy('id')
            : collect();

        $sellerProfilesMap = [];
        foreach ($purchasedCourseTargets as $target) {
            $sid = (int) ($target['seller_id'] ?? 0);
            if ($sid <= 0) {
                continue;
            }
            $sellerObj = $sellerModels->get($sid);
            $resolvedName = $sellerObj?->businessDetail?->business_name
                ?: ($sellerObj?->store_name ?: ($sellerObj?->user?->name ?: ($target['instructor_name'] ?: 'Course Seller')));
            $rawAvatar = $sellerObj?->user?->avatar;

            if (!isset($sellerProfilesMap[$sid])) {
                $matchingChats = $sellerChats->where('seller_id', $sid);
                $latestChat = $matchingChats->first();
                $sellerProfilesMap[$sid] = [
                    'seller_id'          => $sid,
                    'name'               => $resolvedName,
                    'avatar_url'         => \App\Support\ChatAttachmentHelper::resolveAvatarUrl($rawAvatar),
                    'initials'           => \App\Support\ChatAttachmentHelper::initials($resolvedName),
                    'city'               => $sellerObj?->businessDetail?->city ?: ($sellerObj?->user?->city ?: ''),
                    'business_slug'      => $sellerObj?->businessDetail?->slug ?? null,
                    'items'              => [],
                    'item_types'         => [],
                    'primary_item_title' => $target['course_title'],
                    'primary_course_id'  => (($target['course_type'] ?? '') === 'catalog') ? ($target['course_id'] ?? null) : null,
                    'conversation_id'    => $latestChat?->id,
                    'last_snippet'       => $latestChat ? \App\Support\ChatAttachmentHelper::plainSnippet($latestChat->last_message, 58) : ('Purchased: ' . $target['course_title']),
                    'last_message_at'    => $latestChat?->last_message_at,
                    'sort_ts'            => ($latestChat?->last_message_at ?? $latestChat?->created_at)?->timestamp ?? 0,
                ];
            }

            $sellerProfilesMap[$sid]['items'][] = [
                'id'    => $target['course_id'] ?? null,
                'type'  => $target['item_type'] ?? 'course',
                'title' => $target['course_title'],
            ];
            $itemType = $target['item_type'] ?? 'course';
            if (!in_array($itemType, $sellerProfilesMap[$sid]['item_types'], true)) {
                $sellerProfilesMap[$sid]['item_types'][] = $itemType;
            }
        }
        $purchasedSellerProfiles = collect(array_values($sellerProfilesMap))->sortByDesc('sort_ts')->values();

        // Available sellers list kept for backward compatibility
        $availableSellers = $purchasedCourseTargets;
        $availableCourses = collect();

        $sessionMessages = session('customer_sent_messages', []);

        $activeTab = $request->query('tab', 'support'); // 'support' or 'sellers'
        $sellerSubTab = $request->query('filter', 'all'); // 'all', 'profiles', 'courses', 'services'
        $activeChatId = $request->query('chat_id');
        $activeSellerChat = null;
        if ($activeChatId && $sellerChats->isNotEmpty()) {
            $activeSellerChat = $sellerChats->firstWhere('id', (int) $activeChatId);
        }
        if (!$activeSellerChat && $sellerChats->isNotEmpty()) {
            $activeSellerChat = $sellerChats->first();
        }

        // Fallback profile items for right sidebar when viewing active chat
        $activeSellerProfile = $activeSellerChat
            ? $purchasedSellerProfiles->firstWhere('seller_id', (int) $activeSellerChat->seller_id)
            : $purchasedSellerProfiles->first();

        return view('customer.messages', compact(
            'user',
            'conversations',
            'sellerChats',
            'purchasedCourseTargets',
            'purchasedSellerProfiles',
            'activeSellerProfile',
            'availableSellers',
            'availableCourses',
            'sessionMessages',
            'activeTab',
            'sellerSubTab',
            'activeSellerChat'
        ));
    }

    /**
     * Send a support message / inquiry or message to a seller.
     */
    public function sendMessage(Request $request)
    {
        $target = $request->input('target', 'support'); // 'support' or 'seller'

        if ($target === 'seller') {
            return $this->sendSellerMessage($request);
        }

        $validated = $request->validate([
            'subject' => 'nullable|string|max:150',
            'message' => 'required|string|max:2000',
        ]);

        $user = Auth::guard('web')->user();
        $createdTicketNumber = 'TICK-' . strtoupper(substr(uniqid(), -6));

        if ($user && Schema::hasTable('support_tickets')) {
            try {
                $ticket = \App\Models\SupportTicket::create([
                    'ticket_number'   => $createdTicketNumber,
                    'customer_name'   => $user->name ?: 'Customer',
                    'customer_email'  => $user->email,
                    'customer_phone'  => $user->phone,
                    'category'        => $validated['subject'] ?: 'General Support',
                    'priority'        => 'Medium',
                    'status'          => 'Open',
                    'last_message'    => $validated['message'],
                    'last_message_at' => now(),
                    'is_unread'       => true,
                ]);

                if (Schema::hasTable('support_ticket_messages')) {
                    \App\Models\SupportTicketMessage::create([
                        'ticket_id'   => $ticket->id,
                        'sender_type' => 'customer',
                        'sender_name' => $user->name ?: 'Customer',
                        'message'     => $validated['message'],
                    ]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Support ticket creation error: ' . $e->getMessage());
            }
        }

        $sessionMessages = session('customer_sent_messages', []);
        $entry = [
            'id'            => count($sessionMessages) + 1,
            'ticket_number' => $createdTicketNumber,
            'subject'       => $validated['subject'] ?: 'General Support Inquiry',
            'message'       => $validated['message'],
            'created_at'    => now()->format('M d, Y h:i A'),
            'status'        => 'Open',
        ];
        $sessionMessages[] = $entry;
        session(['customer_sent_messages' => $sessionMessages]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'       => true,
                'ticket_number' => $createdTicketNumber,
                'subject'       => $entry['subject'],
                'message'       => $entry['message'],
                'created_at'    => $entry['created_at'],
                'support_url'   => route('customer.messages', ['tab' => 'support']),
            ]);
        }

        return redirect()->route('customer.messages', ['tab' => 'support'])
            ->with('success', 'Your message has been sent to Digital Class Support! Our team will respond shortly.');
    }

    /**
     * Resolve purchased course entries formatted as Instructor Name (Course Name)
     * plus allowed seller_ids and course_ids strictly for courses the customer bought/enrolled in.
     */
    protected function getPurchasedInstructorScope($user): array
    {
        $sellerIds = [];
        $courseIds = [];
        $orderTitles = [];
        $targetsByKey = [];

        if (!$user || empty($user->id)) {
            return ['seller_ids' => [], 'course_ids' => [], 'order_titles' => [], 'targets' => []];
        }

        $defaultSellerId = Schema::hasTable('sellers')
            ? ((int) (\App\Models\Seller::value('id') ?? 0))
            : 0;

        $resolveCatalogCourseByTitle = static function (?string $title): ?Course {
            $cleanTitle = strtolower(trim((string) $title));
            if ($cleanTitle === '' || !Schema::hasTable('courses')) {
                return null;
            }
            return Course::with(['seller.businessDetail', 'seller.user'])
                ->whereRaw('LOWER(TRIM(title)) = ?', [$cleanTitle])
                ->first();
        };

        $resolveCatalogServiceByTitle = static function (?string $title): ?Service {
            $cleanTitle = strtolower(trim((string) $title));
            if ($cleanTitle === '' || !Schema::hasTable('services')) {
                return null;
            }
            return Service::with(['seller.businessDetail', 'seller.user'])
                ->whereRaw('LOWER(TRIM(title)) = ?', [$cleanTitle])
                ->first();
        };

        $resolveSellerByName = static function (?string $name): ?int {
            $clean = strtolower(trim((string) $name));
            if ($clean === '' || !Schema::hasTable('sellers')) {
                return null;
            }
            $s = \App\Models\Seller::whereHas('businessDetail', fn($q) => $q->whereRaw('LOWER(TRIM(business_name)) = ?', [$clean]))
                ->orWhereHas('user', fn($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', [$clean]))
                ->first();
            return $s ? (int) $s->id : null;
        };

        $resolveSellerForTutor = static function ($tutor, ?string $fallbackName = null) use ($resolveSellerByName): ?int {
            if ($tutor && Schema::hasTable('sellers')) {
                if (!empty($tutor->email)) {
                    $u = \App\Models\User::whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim((string) $tutor->email))])->first();
                    if ($u && $u->seller) {
                        return (int) $u->seller->id;
                    }
                }
                $names = array_filter([
                    trim((string) ($tutor->company_name ?? '')),
                    trim((string) ($tutor->name ?? '')),
                    trim((string) ($fallbackName ?? '')),
                ]);
                foreach ($names as $nm) {
                    $resolved = $resolveSellerByName($nm);
                    if ($resolved) {
                        return $resolved;
                    }
                }
            } elseif (!empty($fallbackName)) {
                return $resolveSellerByName($fallbackName);
            }
            return null;
        };

        $pushTarget = static function (array $item) use (&$targetsByKey, &$sellerIds, &$courseIds): void {
            $cTitle = trim((string) ($item['course_title'] ?? ''));
            $instName = trim((string) ($item['instructor_name'] ?? ''));
            $itemType = $item['item_type'] ?? 'course';
            if ($cTitle === '') {
                return;
            }
            if ($instName === '') {
                $instName = $itemType === 'service' ? 'Service Provider' : 'Course Instructor';
            }
            $key = $itemType . ':' . strtolower($cTitle);
            if (!isset($targetsByKey[$key])) {
                $targetsByKey[$key] = [
                    'seller_id'       => (int) ($item['seller_id'] ?? 0),
                    'course_id'       => $item['course_id'] ?? null,
                    'course_type'     => $item['course_type'] ?? 'catalog',
                    'item_type'       => $itemType,
                    'course_title'    => $cTitle,
                    'instructor_name' => $instName,
                    'label'           => $instName . ' (' . $cTitle . ')',
                ];
            }
            if (!empty($item['seller_id'])) {
                $sellerIds[] = (int) $item['seller_id'];
            }
            if (!empty($item['course_id']) && ($item['course_type'] ?? '') === 'catalog' && $itemType === 'course') {
                $courseIds[] = (int) $item['course_id'];
            }
        };

        // 1. All active CourseEnrollments (matches My Learning 1-for-1)
        if (Schema::hasTable('course_enrollments')) {
            try {
                $enrollments = CourseEnrollment::where('user_id', $user->id)
                    ->latest('updated_at')
                    ->get();

                foreach ($enrollments as $enr) {
                    $courseObj = null;
                    $type = $enr->course_type === 'catalog' ? 'catalog' : 'elearn';

                    if ($type === 'catalog' && Schema::hasTable('courses')) {
                        $courseObj = Course::with(['seller.businessDetail', 'seller.user'])->find($enr->course_id);
                    } elseif (Schema::hasTable('dc_elearn_course')) {
                        $courseObj = ElearnCourse::with('tutor')->find($enr->course_id);
                    }
                    if (!$courseObj && Schema::hasTable('courses')) {
                        $courseObj = Course::with(['seller.businessDetail', 'seller.user'])->find($enr->course_id);
                        if ($courseObj) {
                            $type = 'catalog';
                        }
                    }

                    if (!$courseObj) {
                        continue;
                    }

                    $cTitle = $courseObj->title ?? ($courseObj->course_name ?? '');
                    $instName = '';
                    $resolvedSellerId = null;

                    if ($courseObj instanceof Course) {
                        $resolvedSellerId = $courseObj->seller_id ? (int) $courseObj->seller_id : null;
                        $instName = $courseObj->seller?->businessDetail?->business_name
                            ?: ($courseObj->seller?->store_name ?: ($courseObj->seller?->user?->name ?: $courseObj->instructor_name));
                    } elseif ($courseObj instanceof ElearnCourse) {
                        $instName = $courseObj->instructor_name;
                        $catMatch = $resolveCatalogCourseByTitle($cTitle);
                        if ($catMatch) {
                            $resolvedSellerId = (int) $catMatch->seller_id;
                        } else {
                            $resolvedSellerId = $resolveSellerForTutor($courseObj->tutor, $instName);
                        }
                    }

                    if (!$resolvedSellerId && $enr->order_id && Schema::hasTable('orders')) {
                        $ord = Order::find($enr->order_id);
                        if ($ord && !empty($ord->seller_id)) {
                            $resolvedSellerId = (int) $ord->seller_id;
                        }
                    }
                    if (!$resolvedSellerId) {
                        $resolvedSellerId = $defaultSellerId;
                    }

                    $pushTarget([
                        'seller_id'       => $resolvedSellerId,
                        'course_id'       => $courseObj->id,
                        'course_type'     => $type,
                        'item_type'       => 'course',
                        'course_title'    => $cTitle,
                        'instructor_name' => $instName,
                    ]);
                }
            } catch (\Throwable $e) {
            }
        }

        // 2. Non-cancelled Course & Service Orders (covers any bought course or service order)
        if (Schema::hasTable('orders')) {
            try {
                $emailLower = strtolower(trim((string) ($user->email ?? '')));
                $phoneClean = trim((string) ($user->phone ?? ''));

                $purchasedOrders = Order::with(['seller.businessDetail', 'seller.user'])
                    ->where(function ($q) use ($emailLower, $phoneClean) {
                        if ($emailLower !== '') {
                            $q->whereRaw('LOWER(TRIM(customer_email)) = ?', [$emailLower]);
                        }
                        if ($phoneClean !== '') {
                            $q->orWhere('customer_phone', $phoneClean);
                        }
                    })
                    ->whereNotIn('status', ['cancelled', 'failed', 'refunded'])
                    ->where(function ($q) {
                        $q->whereRaw("LOWER(COALESCE(order_type, '')) LIKE '%course%'")
                          ->orWhereRaw("LOWER(COALESCE(order_type, '')) LIKE '%service%'");
                    })
                    ->latest('placed_at')
                    ->get();

                foreach ($purchasedOrders as $ord) {
                    if (!empty($ord->item_title)) {
                        $orderTitles[] = $ord->item_title;
                    }

                    $isServiceOrder = str_contains(strtolower((string) ($ord->order_type ?? '')), 'service');

                    if ($isServiceOrder) {
                        $srv = $resolveCatalogServiceByTitle($ord->item_title);
                        if ($srv) {
                            $srvSellerName = $srv->seller?->businessDetail?->business_name
                                ?: ($srv->seller?->store_name ?: ($srv->seller?->user?->name ?: 'Service Provider'));
                            $pushTarget([
                                'seller_id'       => $srv->seller_id,
                                'course_id'       => $srv->id,
                                'course_type'     => 'service',
                                'item_type'       => 'service',
                                'course_title'    => $srv->title,
                                'instructor_name' => $srvSellerName,
                            ]);
                            continue;
                        }

                        $ordSellerName = $ord->seller?->businessDetail?->business_name
                            ?: ($ord->seller?->store_name ?: ($ord->seller?->user?->name ?: 'Service Provider'));
                        $pushTarget([
                            'seller_id'       => $ord->seller_id ?: $defaultSellerId,
                            'course_id'       => null,
                            'course_type'     => 'order',
                            'item_type'       => 'service',
                            'course_title'    => $ord->item_title ?: 'Purchased Service',
                            'instructor_name' => $ordSellerName,
                        ]);
                        continue;
                    }

                    $cat = $resolveCatalogCourseByTitle($ord->item_title);
                    if ($cat) {
                        $instName = $cat->seller?->businessDetail?->business_name
                            ?: ($cat->seller?->store_name ?: ($cat->seller?->user?->name ?: $cat->instructor_name));
                        $pushTarget([
                            'seller_id'       => $cat->seller_id,
                            'course_id'       => $cat->id,
                            'course_type'     => 'catalog',
                            'item_type'       => 'course',
                            'course_title'    => $cat->title,
                            'instructor_name' => $instName,
                        ]);
                        continue;
                    }

                    // Check ElearnCourse by title
                    $el = Schema::hasTable('dc_elearn_course')
                        ? ElearnCourse::with('tutor')->whereRaw('LOWER(TRIM(course_name)) = ?', [strtolower(trim((string) $ord->item_title))])->first()
                        : null;

                    if ($el) {
                        $sid = $resolveSellerForTutor($el->tutor, $el->instructor_name) ?: ((int) $ord->seller_id ?: $defaultSellerId);
                        $pushTarget([
                            'seller_id'       => $sid,
                            'course_id'       => $el->id,
                            'course_type'     => 'elearn',
                            'item_type'       => 'course',
                            'course_title'    => $el->course_name,
                            'instructor_name' => $el->instructor_name,
                        ]);
                        continue;
                    }

                    $ordSellerName = $ord->seller?->businessDetail?->business_name
                        ?: ($ord->seller?->store_name ?: ($ord->seller?->user?->name ?: 'Course Instructor'));
                    $pushTarget([
                        'seller_id'       => $ord->seller_id ?: $defaultSellerId,
                        'course_id'       => null,
                        'course_type'     => 'order',
                        'item_type'       => 'course',
                        'course_title'    => $ord->item_title ?: 'Purchased Course',
                        'instructor_name' => $ordSellerName,
                    ]);
                }
            } catch (\Throwable $e) {
            }
        }

        return [
            'seller_ids'   => array_values(array_unique(array_filter($sellerIds))),
            'course_ids'   => array_values(array_unique(array_filter($courseIds))),
            'order_titles' => array_values(array_unique(array_filter($orderTitles))),
            'targets'      => array_values($targetsByKey),
        ];
    }

    /**
     * Click any purchased seller profile from Customer Messages and open (or initialize) the chat tab directly.
     */
    public function openSellerChat(Request $request)
    {
        $user = Auth::guard('web')->user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login to message sellers.');
        }

        $purchasedScope = $this->getPurchasedInstructorScope($user);
        $purchasedSellerIds = $purchasedScope['seller_ids'];
        $purchasedTargets = collect($purchasedScope['targets'] ?? []);

        $sellerId = (int) $request->query('seller_id', 0);
        $reqTitle = strtolower(trim((string) $request->query('course_title', '')));
        $matchedTarget = $reqTitle !== ''
            ? $purchasedTargets->first(fn($t) => strtolower(trim((string) ($t['course_title'] ?? ''))) === $reqTitle)
            : $purchasedTargets->first(fn($t) => (int) ($t['seller_id'] ?? 0) === $sellerId);

        if ($sellerId <= 0 && $matchedTarget && !empty($matchedTarget['seller_id'])) {
            $sellerId = (int) $matchedTarget['seller_id'];
        }

        if ($sellerId <= 0 || !in_array($sellerId, $purchasedSellerIds, true)) {
            return redirect()->route('customer.messages', ['tab' => 'sellers'])
                ->with('error', 'You can only message sellers whose courses or services you have purchased.');
        }

        $seller = \App\Models\Seller::with(['businessDetail', 'user'])->find($sellerId);
        if (!$seller) {
            return redirect()->route('customer.messages', ['tab' => 'sellers'])
                ->with('error', 'Seller profile not found.');
        }

        $emailLower = strtolower(trim((string) ($user->email ?? '')));
        $phoneClean = trim((string) ($user->phone ?? ''));

        $conversation = \App\Models\Conversation::where('seller_id', $seller->id)
            ->where(function ($q) use ($emailLower, $phoneClean) {
                if ($emailLower !== '') {
                    $q->whereRaw('LOWER(TRIM(customer_email)) = ?', [$emailLower]);
                }
                if ($phoneClean !== '') {
                    $q->orWhere('customer_phone', $phoneClean);
                }
            })
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->first();

        if (!$conversation) {
            $chosenItemTitle = trim((string) $request->query('course_title', $matchedTarget['course_title'] ?? ''));
            $chosenInstName = trim((string) $request->query('instructor_name', $matchedTarget['instructor_name'] ?? ''));
            if ($chosenInstName === '') {
                $chosenInstName = $seller->businessDetail?->business_name ?: ($seller->store_name ?: ($seller->user?->name ?: 'Seller'));
            }
            $subjectTitle = $chosenItemTitle !== '' ? ('Inquiry for ' . $chosenItemTitle) : ('Chat with ' . $chosenInstName);
            $itemType = $matchedTarget['item_type'] ?? 'course';

            $conversation = \App\Models\Conversation::create([
                'seller_id'              => $seller->id,
                'customer_name'          => $user->name ?: 'Customer',
                'customer_email'         => $user->email ?: 'customer@digitalclassworld.in',
                'customer_phone'         => $user->phone,
                'customer_avatar'        => $user->avatar,
                'customer_city'          => $user->city,
                'customer_online_status' => 'Online',
                'subject_title'          => $subjectTitle,
                'subject_type'           => $chosenInstName,
                'category'               => $itemType === 'service' ? 'orders' : 'inquiries',
                'status'                 => 'Active',
                'total_messages'         => 0,
                'unread_count'           => 0,
                'last_message'           => null,
                'last_message_at'        => now(),
                'active_since'           => now(),
            ]);
        }

        return redirect()->route('customer.messages', [
            'tab'     => 'sellers',
            'chat_id' => $conversation->id,
        ]);
    }

    /**
     * Update conversation status from customer chat header menu.
     */
    public function updateSellerChatStatus(Request $request, \App\Models\Conversation $conversation)
    {
        $request->validate(['action' => 'required|string|in:resolve,active']);
        $user = Auth::guard('web')->user();
        if (!$user) {
            abort(403);
        }

        $emailMatch = !empty($user->email) && strtolower(trim($user->email)) === strtolower(trim((string) $conversation->customer_email));
        $phoneMatch = !empty($user->phone) && trim($user->phone) === trim((string) $conversation->customer_phone);
        if (!$emailMatch && !$phoneMatch) {
            abort(403);
        }

        $conversation->update(['status' => $request->action === 'resolve' ? 'Resolved' : 'Active']);

        return redirect()->route('customer.messages', ['tab' => 'sellers', 'chat_id' => $conversation->id])
            ->with('success', $request->action === 'resolve' ? 'Conversation marked as Resolved.' : 'Conversation reopened.');
    }

    /**
     * Send or reply to a message for a purchased course or service's seller/instructor only.
     */
    public function sendSellerMessage(Request $request)
    {
        $validated = $request->validate([
            'seller_id'       => 'nullable|integer',
            'course_id'       => 'nullable|integer',
            'course_title'    => 'nullable|string|max:255',
            'instructor_name' => 'nullable|string|max:255',
            'conversation_id' => 'nullable|integer',
            'subject_title'   => 'nullable|string|max:200',
            'message'         => 'nullable|string|max:3000|required_without:attachment',
            'attachment'      => 'nullable|file|mimes:pdf,doc,docx,txt,jpg,jpeg,png,webp,gif|max:15360',
        ]);

        $user = Auth::guard('web')->user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login to message sellers.');
        }

        $purchasedScope = $this->getPurchasedInstructorScope($user);
        $purchasedSellerIds = $purchasedScope['seller_ids'];
        $purchasedTargets = collect($purchasedScope['targets'] ?? []);

        $course = null;
        if (!empty($validated['course_id']) && Schema::hasTable('courses')) {
            $course = \App\Models\Course::with('seller')->find($validated['course_id']);
            if ($course && empty($validated['seller_id'])) {
                $validated['seller_id'] = $course->seller_id;
            }
        }

        $conversation = null;

        // If replying to existing conversation
        if (!empty($validated['conversation_id']) && Schema::hasTable('conversations')) {
            $candidateConv = \App\Models\Conversation::find($validated['conversation_id']);
            if ($candidateConv) {
                $emailMatch = !empty($user->email) && strtolower(trim($user->email)) === strtolower(trim((string) $candidateConv->customer_email));
                $phoneMatch = !empty($user->phone) && trim($user->phone) === trim((string) $candidateConv->customer_phone);
                if ($emailMatch || $phoneMatch) {
                    $conversation = $candidateConv;
                }
            }
        }

        $targetSellerId = (int) ($conversation?->seller_id ?: ($validated['seller_id'] ?? 0));
        $reqCourseTitle = strtolower(trim((string) ($validated['course_title'] ?? '')));
        $matchedPurchasedByCourse = $reqCourseTitle !== ''
            ? $purchasedTargets->first(fn($t) => strtolower(trim((string) ($t['course_title'] ?? ''))) === $reqCourseTitle)
            : null;

        if ($targetSellerId <= 0 && $matchedPurchasedByCourse && !empty($matchedPurchasedByCourse['seller_id'])) {
            $targetSellerId = (int) $matchedPurchasedByCourse['seller_id'];
            $validated['seller_id'] = $targetSellerId;
        }

        $isAuthorizedBySeller = $targetSellerId > 0 && in_array($targetSellerId, $purchasedSellerIds, true);
        if (!$isAuthorizedBySeller && !$matchedPurchasedByCourse) {
            return redirect()->route('customer.messages', ['tab' => 'sellers'])
                ->with('error', 'You can only message sellers whose courses or services you have purchased.');
        }

        // If starting a new conversation with a seller
        if (!$conversation && $targetSellerId > 0 && Schema::hasTable('conversations')) {
            $seller = \App\Models\Seller::find($targetSellerId);
            if ($seller) {
                $chosenCourseTitle = trim((string) ($validated['course_title'] ?? ($matchedPurchasedByCourse['course_title'] ?? ($course?->title ?? ''))));
                $chosenInstructorName = trim((string) ($validated['instructor_name'] ?? ($matchedPurchasedByCourse['instructor_name'] ?? '')));

                $subjectTitle = trim((string) ($validated['subject_title'] ?? ''));
                if ($subjectTitle === '') {
                    if ($chosenCourseTitle !== '') {
                        $subjectTitle = 'Inquiry for ' . $chosenCourseTitle;
                    } else {
                        $subjectTitle = 'Query for ' . ($chosenInstructorName ?: ($seller->store_name ?: 'Instructor'));
                    }
                }

                // Reuse existing conversation only if subject matches
                $emailLower = strtolower(trim((string) ($user->email ?? '')));
                $phoneClean = trim((string) ($user->phone ?? ''));
                $conversation = \App\Models\Conversation::where('seller_id', $seller->id)
                    ->where(function ($q) use ($emailLower, $phoneClean) {
                        if ($emailLower !== '') {
                            $q->whereRaw('LOWER(TRIM(customer_email)) = ?', [$emailLower]);
                        }
                        if ($phoneClean !== '') {
                            $q->orWhere('customer_phone', $phoneClean);
                        }
                    })
                    ->where('subject_title', $subjectTitle)
                    ->first();

                $subjectTypeLabel = $chosenInstructorName !== ''
                    ? $chosenInstructorName
                    : ($course ? ('Course: #' . $course->id) : 'Course Inquiry');

                if (!$conversation) {
                    $conversation = \App\Models\Conversation::create([
                        'seller_id'              => $seller->id,
                        'customer_name'          => $user->name ?: 'Customer',
                        'customer_email'         => $user->email ?: 'customer@digitalclassworld.in',
                        'customer_phone'         => $user->phone,
                        'customer_avatar'        => $user->avatar,
                        'customer_city'          => $user->city,
                        'customer_online_status' => 'Online',
                        'subject_title'          => $subjectTitle,
                        'subject_type'           => $subjectTypeLabel,
                        'subject_thumbnail'      => $course?->thumbnail,
                        'category'               => 'inquiries',
                        'status'                 => 'Active',
                        'total_messages'         => 0,
                        'unread_count'           => 1,
                        'last_message'           => trim((string) ($validated['message'] ?? '')),
                        'last_message_at'        => now(),
                        'active_since'           => now(),
                    ]);
                } else {
                    $conversation->update([
                        'subject_title'     => $subjectTitle,
                        'subject_type'      => $subjectTypeLabel,
                        'subject_thumbnail' => $course?->thumbnail ?: $conversation->subject_thumbnail,
                    ]);
                }
            }
        }

        if ($conversation && Schema::hasTable('messages')) {
            $attachmentUrl = null;
            $attachmentType = null;
            $origFileName = null;

            if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
                $stored = \App\Support\ChatAttachmentHelper::storeAttachment($request->file('attachment'));
                $attachmentUrl = $stored['url'];
                $attachmentType = $stored['type'];
                $origFileName = $stored['original_name'];
            }

            $messageText = trim((string) ($validated['message'] ?? ''));
            if ($messageText === '' && $origFileName !== null) {
                $messageText = $attachmentType === 'image'
                    ? 'Shared an image: ' . $origFileName
                    : 'Shared attachment: ' . $origFileName;
            }

            \App\Models\Message::create([
                'conversation_id' => $conversation->id,
                'sender_type'     => 'customer',
                'sender_id'       => $user->id,
                'sender_name'     => $user->name ?: 'Customer',
                'message'         => $messageText,
                'attachment_url'  => $attachmentUrl,
                'attachment_type' => $attachmentType,
                'is_read'         => false,
            ]);

            $conversation->update([
                'last_message'    => $messageText,
                'last_message_at' => now(),
                'unread_count'    => ($conversation->unread_count ?? 0) + 1,
                'total_messages'  => $conversation->messages()->count(),
            ]);

            return redirect()->route('customer.messages', [
                'tab'     => 'sellers',
                'chat_id' => $conversation->id,
            ])->with('success', 'Your message has been sent to the seller!');
        }

        return redirect()->route('customer.messages', ['tab' => 'sellers'])
            ->with('error', 'Could not locate seller conversation. Please select a valid seller.');
    }

    /**
     * Customer Reviews & Ratings page.
     */
    public function reviews(Request $request): View|RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if (!$user) {
            return redirect()->route('customer.login')->with('warning', 'Please login to manage your reviews.');
        }

        $myReviews = collect();
        if (Schema::hasTable('reviews')) {
            $myReviews = Review::where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if (!empty($user->email)) {
                        $q->orWhere('user_email', $user->email);
                    }
                })
                ->latest('id')
                ->get();
        }

        // Gather purchased/enrolled items to allow quick review submission
        $reviewableItems = collect();
        if (Schema::hasTable('orders')) {
            $orders = Order::where(function ($q) use ($user) {
                    if (!empty($user->email)) $q->where('customer_email', $user->email);
                    if (!empty($user->phone)) $q->orWhere('customer_phone', $user->phone);
                })
                ->latest('placed_at')
                ->get();
            foreach ($orders as $o) {
                $reviewableItems->push([
                    'type'       => strtolower((string) ($o->order_type ?: 'course')),
                    'item_id'    => $o->id,
                    'item_title' => $o->item_title,
                    'seller_id'  => $o->seller_id,
                ]);
            }
        }
        if (Schema::hasTable('course_enrollments')) {
            try {
                $enrollments = CourseEnrollment::where('user_id', $user->id)->get();
                foreach ($enrollments as $enr) {
                    $courseObj = $enr->course;
                    if ($courseObj) {
                        $cTitle = $courseObj->title ?? ($courseObj->course_name ?? null);
                        if (!empty($cTitle)) {
                            $reviewableItems->push([
                                'type'       => 'course',
                                'item_id'    => $courseObj->id,
                                'item_title' => $cTitle,
                                'seller_id'  => $courseObj->seller_id ?? null,
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }
        if ($reviewableItems->isEmpty() && Schema::hasTable('courses')) {
            foreach (Course::whereIn('status', ['approved', 'active', 'published'])->latest('id')->take(15)->get() as $c) {
                $reviewableItems->push([
                    'type'       => 'course',
                    'item_id'    => $c->id,
                    'item_title' => $c->title,
                    'seller_id'  => $c->seller_id,
                ]);
            }
        }
        $reviewableItems = $reviewableItems->unique('item_title')->values();

        $reviewedTitles = $myReviews->pluck('item_title')->map(fn($t) => strtolower((string) $t))->all();
        $pendingItems = $reviewableItems->filter(fn($i) => !in_array(strtolower((string) $i['item_title']), $reviewedTitles))->values();

        $kpis = [
            'total_written' => $myReviews->count(),
            'avg_rating'    => $myReviews->count() > 0 ? round((float) $myReviews->avg('rating'), 1) : 0.0,
            'pending_count' => $pendingItems->count(),
            'five_star'     => $myReviews->filter(fn($r) => (float) $r->rating >= 4.5)->count(),
        ];

        $kpiPopupsData = [
            'all' => $myReviews->map(fn($r) => [
                'title'  => $r->item_title ?: 'Marketplace Offering',
                'type'   => ucfirst((string) ($r->review_type ?: 'Course')),
                'rating' => number_format((float) $r->rating, 1),
                'text'   => $r->review_text ?: '',
                'date'   => $r->created_at ? $r->created_at->format('d M Y') : '',
            ])->values()->all(),
            'pending' => $pendingItems->map(fn($i) => [
                'title'  => $i['item_title'],
                'type'   => ucfirst((string) $i['type']),
                'rating' => 'Pending',
                'text'   => 'Share your learning or service experience',
                'date'   => 'Ready to review',
            ])->values()->all(),
        ];

        return view('customer.reviews', compact('user', 'myReviews', 'reviewableItems', 'pendingItems', 'kpis', 'kpiPopupsData'));
    }

    public function storeReview(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if (!$user) {
            return redirect()->route('customer.login');
        }

        $validated = $request->validate([
            'review_type' => ['required', 'string', 'max:50'],
            'item_title'  => ['required', 'string', 'max:255'],
            'item_id'     => ['nullable', 'integer'],
            'seller_id'   => ['nullable', 'integer'],
            'rating'      => ['required', 'integer', 'min:1', 'max:5'],
            'review_text' => ['required', 'string', 'max:2000'],
        ]);

        if (Schema::hasTable('reviews')) {
            Review::create([
                'user_id'     => $user->id,
                'user_name'   => $user->name,
                'user_email'  => $user->email,
                'user_city'   => $user->city ?? 'India',
                'rating'      => (int) $validated['rating'],
                'review_text' => $validated['review_text'],
                'review_type' => $validated['review_type'],
                'item_id'     => $validated['item_id'] ?? null,
                'item_title'  => $validated['item_title'],
                'seller_id'   => $validated['seller_id'] ?? null,
                'status'      => 'Published',
            ]);
        }

        return redirect()->route('customer.reviews')->with('success', 'Your review has been published!');
    }

    public function destroyReview(int $id): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if (!$user) {
            return redirect()->route('customer.login');
        }

        if (Schema::hasTable('reviews')) {
            $rev = Review::where('id', $id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if (!empty($user->email)) {
                        $q->orWhere('user_email', $user->email);
                    }
                })
                ->first();
            if ($rev) {
                $rev->delete();
            }
        }

        return redirect()->route('customer.reviews')->with('success', 'Review deleted.');
    }

    public static function ensureSavedBusinessesTable(): void
    {
        if (!Schema::hasTable('saved_businesses')) {
            Schema::create('saved_businesses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('business_listing_id')->nullable()->index();
                $table->string('business_name', 255);
                $table->string('category', 120)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('slug', 255)->nullable();
                $table->string('logo', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    public function savedBusinesses(Request $request): View
    {
        $user = Auth::guard('web')->user();
        static::ensureSavedBusinessesTable();

        $savedList = collect();
        if ($user) {
            $savedList = DB::table('saved_businesses')
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->get();
        } else {
            foreach (session('saved_businesses', []) as $item) {
                $savedList->push((object) $item);
            }
        }

        // Enrich with full BusinessListing model when available
        $listingIds = $savedList->pluck('business_listing_id')->filter()->all();
        $listingsMap = !empty($listingIds) && Schema::hasTable('business_listings')
            ? BusinessListing::whereIn('id', $listingIds)->get()->keyBy('id')
            : collect();

        $savedBusinesses = $savedList->map(function ($row) use ($listingsMap) {
            $listing = $row->business_listing_id ? $listingsMap->get($row->business_listing_id) : null;
            return (object) [
                'id'            => $row->id ?? null,
                'listing_id'    => $row->business_listing_id ?? ($listing?->id),
                'business_name' => $listing?->business_name ?? $row->business_name,
                'category'      => $listing?->category ?? ($row->category ?: 'Coaching Institute'),
                'city'          => $listing?->city ?? ($row->city ?: 'India'),
                'phone'         => $listing?->phone ?? ($row->phone ?? ''),
                'slug'          => $listing?->slug ?? ($row->slug ?? ''),
                'logo'          => $listing?->logo ?? ($row->logo ?? ''),
                'url'           => $listing ? $listing->url : (!empty($row->slug) ? url('/business-listing/coaching/' . $row->slug) : route('businesses')),
                'saved_at'      => isset($row->created_at) ? date('d M Y', strtotime((string) $row->created_at)) : 'Recently',
            ];
        });

        $kpis = [
            'total_saved' => $savedBusinesses->count(),
            'cities_count'=> $savedBusinesses->pluck('city')->filter()->unique()->count(),
            'categories'  => $savedBusinesses->pluck('category')->filter()->unique()->count(),
        ];

        $kpiPopupsData = [
            'all' => $savedBusinesses->map(fn($b) => [
                'business_name' => $b->business_name,
                'category'      => $b->category,
                'city'          => $b->city,
                'url'           => $b->url,
                'saved_at'      => $b->saved_at,
            ])->values()->all(),
        ];

        return view('customer.saved-businesses', compact('user', 'savedBusinesses', 'kpis', 'kpiPopupsData'));
    }

    public function toggleSavedBusiness(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'business_listing_id' => ['nullable', 'integer'],
            'business_name'       => ['required', 'string', 'max:255'],
            'category'            => ['nullable', 'string', 'max:120'],
            'city'                => ['nullable', 'string', 'max:120'],
            'phone'               => ['nullable', 'string', 'max:40'],
            'slug'                => ['nullable', 'string', 'max:255'],
            'logo'                => ['nullable', 'string', 'max:500'],
        ]);

        static::ensureSavedBusinessesTable();
        $user = Auth::guard('web')->user();
        $isSaved = false;

        if ($user) {
            $existing = DB::table('saved_businesses')
                ->where('user_id', $user->id)
                ->where(function ($q) use ($validated) {
                    if (!empty($validated['business_listing_id'])) {
                        $q->where('business_listing_id', $validated['business_listing_id']);
                    } else {
                        $q->where('business_name', $validated['business_name']);
                    }
                })
                ->first();

            if ($existing) {
                DB::table('saved_businesses')->where('id', $existing->id)->delete();
                $isSaved = false;
            } else {
                DB::table('saved_businesses')->insert([
                    'user_id'             => $user->id,
                    'business_listing_id' => $validated['business_listing_id'] ?? null,
                    'business_name'       => $validated['business_name'],
                    'category'            => $validated['category'] ?? 'Coaching Institute',
                    'city'                => $validated['city'] ?? 'India',
                    'phone'               => $validated['phone'] ?? null,
                    'slug'                => $validated['slug'] ?? null,
                    'logo'                => $validated['logo'] ?? null,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
                $isSaved = true;
            }
            $totalCount = DB::table('saved_businesses')->where('user_id', $user->id)->count();
        } else {
            $saved = collect(session('saved_businesses', []));
            $idx = $saved->search(fn($s) => strcasecmp($s['business_name'] ?? '', $validated['business_name']) === 0);
            if ($idx !== false) {
                $saved->forget($idx);
                $isSaved = false;
            } else {
                $saved->push($validated + ['id' => uniqid(), 'created_at' => now()->toDateTimeString()]);
                $isSaved = true;
            }
            session(['saved_businesses' => $saved->values()->all()]);
            $totalCount = $saved->count();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'saved'   => $isSaved,
                'count'   => $totalCount,
                'message' => $isSaved ? 'Saved to your Businesses list.' : 'Removed from Saved Businesses.',
            ]);
        }

        return back()->with('success', $isSaved ? 'Business saved!' : 'Removed from Saved Businesses.');
    }

    public function removeSavedBusiness(string $id): RedirectResponse
    {
        static::ensureSavedBusinessesTable();
        $user = Auth::guard('web')->user();

        if ($user) {
            DB::table('saved_businesses')
                ->where('user_id', $user->id)
                ->where(function ($q) use ($id) {
                    $q->where('id', $id)->orWhere('business_listing_id', $id);
                })
                ->delete();
        } else {
            $saved = collect(session('saved_businesses', []))
                ->reject(fn($s) => (string) ($s['id'] ?? '') === (string) $id)
                ->values()
                ->all();
            session(['saved_businesses' => $saved]);
        }

        return redirect()->route('customer.saved-businesses')->with('success', 'Business removed from Saved Businesses.');
    }
}
