<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Course;
use App\Models\ElearnCourse;
use App\Models\Message;
use App\Models\Order;
use App\Models\Seller;
use App\Models\StudentCourseProgress;
use App\Services\SellerLegacyDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SellerCustomerController extends Controller
{
    protected function getSeller(): ?Seller
    {
        return SellerLegacyDataService::resolveSellerForUser(Auth::user());
    }

    public function index(Request $request): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $search = trim((string) $request->query('search', ''));
        $sortBy = $request->query('sort', 'recent');

        $sellerIds = SellerLegacyDataService::relatedSellerIds($seller);
        $orders = SellerLegacyDataService::getUnifiedOrders($seller);
        $enrollments = SellerLegacyDataService::getSellerEnrollments($seller);

        $conversations = collect();
        if (Schema::hasTable('conversations')) {
            $demoEmails = [
                'rimsha.khan@gmail.com', 'amit.patel@gmail.com', 'neha.desai@gmail.com',
                'pooja.patel@gmail.com', 'vikas.mehta@eduhub.in', 'sneha.shah@gmail.com',
                'rahul.joshi@gmail.com', 'priya.singh@gmail.com', 'karan.mehta@studio.com',
                'sunita.sharma@gmail.com', 'rohit.verma@techsolutions.in', 'raj.malhotra@gmail.com',
            ];
            $conversations = Conversation::whereIn('seller_id', $sellerIds)
                ->whereNotIn('customer_email', $demoEmails)
                ->orderByDesc('last_message_at')
                ->get();
        }

        $catalogCoursesById = collect();
        $elearnCoursesById = collect();
        $progressByUserCourse = collect();

        if ($enrollments->isNotEmpty()) {
            $catalogCourseIds = $enrollments
                ->where('course_type', 'catalog')
                ->pluck('course_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (!empty($catalogCourseIds) && Schema::hasTable('courses')) {
                $catalogCoursesById = Course::with('contents')
                    ->whereIn('id', $catalogCourseIds)
                    ->get()
                    ->keyBy('id');
            }

            $elearnCourseIds = $enrollments
                ->where('course_type', '!=', 'catalog')
                ->pluck('course_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (!empty($elearnCourseIds) && Schema::hasTable('dc_elearn_course')) {
                $elearnCoursesById = ElearnCourse::whereIn('id', $elearnCourseIds)
                    ->get()
                    ->keyBy('id');
            }

            $studentUserIds = $enrollments->pluck('user_id')->filter()->unique()->values()->all();
            $allCourseIds = $enrollments->pluck('course_id')->filter()->unique()->values()->all();

            if (Schema::hasTable('student_course_progress') && !empty($studentUserIds) && !empty($allCourseIds)) {
                $progressByUserCourse = StudentCourseProgress::whereIn('user_id', $studentUserIds)
                    ->whereIn('course_id', $allCourseIds)
                    ->where('completed', true)
                    ->orderByDesc('completed_at')
                    ->get()
                    ->groupBy(fn ($p) => $p->user_id . ':' . $p->course_id);
            }
        }

        // Aggregate unified customer & student records keyed by normalized email or slug name
        $map = [];

        $makeCustomerRecord = static function (array $overrides): array {
            return array_merge([
                'name'                      => 'Customer',
                'email'                     => '-',
                'phone'                     => '-',
                'city'                      => '-',
                'orders_count'              => 0,
                'total_spent'               => 0.0,
                'last_item'                 => '-',
                'last_activity_ts'          => 0,
                'last_activity'             => '',
                'first_seen_ts'             => PHP_INT_MAX,
                'conversation_id'           => null,
                'orders'                    => [],
                'enrollments'               => [],
                'enrolled_count'            => 0,
                'completed_courses_count'   => 0,
                'in_progress_courses_count' => 0,
                'completed_lessons_count'   => 0,
                'total_lessons_count'       => 0,
                'avg_progress'              => 0,
                'current_learning'          => '',
            ], $overrides);
        };

        foreach ($orders as $o) {
            $email = strtolower(trim((string) ($o->customer_email ?? '')));
            $key = $email !== '' ? $email : 'name:' . strtolower(trim((string) ($o->customer_name ?? 'customer')));
            if (!isset($map[$key])) {
                $map[$key] = $makeCustomerRecord([
                    'name'      => $o->customer_name ?: 'Customer',
                    'email'     => $o->customer_email ?: '-',
                    'phone'     => $o->customer_phone ?: '-',
                    'city'      => $o->customer_city ?: '-',
                    'last_item' => $o->item_title ?: '-',
                ]);
            }
            $ts = ($o->placed_at ?? $o->created_at)?->timestamp ?? 0;
            if ($o->status !== 'cancelled') {
                $map[$key]['total_spent'] += (float) $o->amount;
            }
            $map[$key]['orders_count']++;
            if ($ts > $map[$key]['last_activity_ts']) {
                $map[$key]['last_activity_ts'] = $ts;
                $map[$key]['last_activity'] = ($o->placed_at ?? $o->created_at)?->format('d M Y') ?? '';
                $map[$key]['last_item'] = $o->item_title ?: '-';
            }
            if ($ts > 0 && $ts < $map[$key]['first_seen_ts']) {
                $map[$key]['first_seen_ts'] = $ts;
            }
            $map[$key]['orders'][] = [
                'order_number' => $o->order_number,
                'item_title'   => $o->item_title,
                'order_type'   => $o->order_type,
                'amount'       => (float) $o->amount,
                'status'       => $o->status,
                'date'         => $o->placed_at ? $o->placed_at->format('d M Y') : '',
            ];
        }

        foreach ($conversations as $conv) {
            $email = strtolower(trim((string) ($conv->customer_email ?? '')));
            $key = $email !== '' ? $email : 'name:' . strtolower(trim((string) ($conv->customer_name ?? 'customer')));
            if (!isset($map[$key])) {
                $map[$key] = $makeCustomerRecord([
                    'name'            => $conv->customer_name ?: 'Customer',
                    'email'           => $conv->customer_email ?: '-',
                    'phone'           => $conv->customer_phone ?: '-',
                    'last_item'       => $conv->subject_title ?: 'Chat Inquiry',
                    'conversation_id' => $conv->id,
                ]);
            } else {
                $map[$key]['conversation_id'] = $map[$key]['conversation_id'] ?? $conv->id;
            }
            $ts = ($conv->last_message_at ?? $conv->created_at)?->timestamp ?? 0;
            if ($ts > $map[$key]['last_activity_ts']) {
                $map[$key]['last_activity_ts'] = $ts;
                $map[$key]['last_activity'] = ($conv->last_message_at ?? $conv->created_at)?->format('d M Y') ?? '';
            }
            if ($conv->created_at && $conv->created_at->timestamp < $map[$key]['first_seen_ts']) {
                $map[$key]['first_seen_ts'] = $conv->created_at->timestamp;
            }
        }

        foreach ($enrollments as $enr) {
            $u = $enr->user;
            if (!$u) {
                continue;
            }
            $email = strtolower(trim((string) ($u->email ?? '')));
            $key = $email !== '' ? $email : 'name:' . strtolower(trim((string) ($u->name ?? 'learner')));
            $courseTitle = $enr->resolved_course_title ?? 'Enrolled Course';
            if (!isset($map[$key])) {
                $map[$key] = $makeCustomerRecord([
                    'name'         => $u->name ?: 'Learner',
                    'email'        => $u->email ?: '-',
                    'phone'        => $u->phone ?: '-',
                    'city'         => $u->city ?: '-',
                    'orders_count' => 1,
                    'total_spent'  => (float) ($enr->order?->amount ?? 0),
                    'last_item'    => $courseTitle,
                ]);
            } else {
                if (($map[$key]['phone'] === '-' || $map[$key]['phone'] === '') && !empty($u->phone)) {
                    $map[$key]['phone'] = $u->phone;
                }
                if (($map[$key]['city'] === '-' || $map[$key]['city'] === '') && !empty($u->city)) {
                    $map[$key]['city'] = $u->city;
                }
            }

            $lessonList = $this->resolveEnrollmentLessons($enr, $catalogCoursesById, $elearnCoursesById);
            $totalLessons = count($lessonList);

            $progressRows = $progressByUserCourse->get($enr->user_id . ':' . $enr->course_id, collect());
            $completedByLessonId = $progressRows->keyBy(fn ($row) => (int) $row->lesson_id);
            $completedLessonIds = $completedByLessonId->keys()->map(fn ($id) => (int) $id)->all();

            $completedLessons = [];
            $remainingLessons = [];

            foreach ($lessonList as $lessonItem) {
                $lid = (int) $lessonItem['id'];
                if ($completedByLessonId->has($lid)) {
                    $pRow = $completedByLessonId->get($lid);
                    $completedLessons[] = [
                        'id'           => $lid,
                        'title'        => $lessonItem['title'],
                        'section'      => $lessonItem['section'],
                        'duration'     => $lessonItem['duration'],
                        'completed_at' => $pRow->completed_at ? $pRow->completed_at->format('d M Y, h:i A') : null,
                    ];
                } else {
                    $remainingLessons[] = [
                        'id'       => $lid,
                        'title'    => $lessonItem['title'],
                        'section'  => $lessonItem['section'],
                        'duration' => $lessonItem['duration'],
                    ];
                }
            }

            $completedCount = $totalLessons > 0 ? count($completedLessons) : count($completedLessonIds);
            if ($totalLessons > 0) {
                $progressPercent = (int) min(100, round(($completedCount / $totalLessons) * 100));
            } else {
                $progressPercent = (int) min(100, max(0, (int) ($enr->progress_percent ?? 0)));
            }

            $isCompleted = $progressPercent >= 100
                || !empty($enr->completed_at)
                || strtolower((string) ($enr->status ?? '')) === 'completed';

            if ($isCompleted && $progressPercent < 100) {
                $progressPercent = 100;
            }

            $statusLabel = $isCompleted
                ? 'Completed'
                : (($completedCount > 0 || $progressPercent > 0 || !empty($enr->last_watched_lesson_id)) ? 'In Progress' : 'Not Started');

            // Identify current or next lesson the student is learning
            $currentLessonTitle = null;
            if ($enr->last_watched_lesson_id) {
                foreach ($lessonList as $lessonItem) {
                    if ((int) $lessonItem['id'] === (int) $enr->last_watched_lesson_id) {
                        $currentLessonTitle = $lessonItem['title'];
                        break;
                    }
                }
            }
            if (!$currentLessonTitle && !empty($remainingLessons)) {
                $currentLessonTitle = $remainingLessons[0]['title'];
            }
            if (!$currentLessonTitle && !empty($completedLessons)) {
                $lastCompleted = end($completedLessons);
                $currentLessonTitle = $lastCompleted['title'] ?? null;
            }

            $latestLearnedAt = $progressRows->first()?->completed_at ?? $enr->completed_at ?? $enr->enrolled_at ?? $enr->created_at;

            $map[$key]['enrollments'][] = [
                'course_id'         => (int) $enr->course_id,
                'course_type'       => (string) ($enr->course_type ?? 'catalog'),
                'course_title'      => $courseTitle,
                'total_lessons'     => $totalLessons,
                'completed_count'   => $completedCount,
                'progress_percent'  => $progressPercent,
                'status'            => $statusLabel,
                'current_lesson'    => $currentLessonTitle ?: ($isCompleted ? 'All course modules completed' : 'Course overview'),
                'completed_lessons' => $completedLessons,
                'remaining_lessons' => $remainingLessons,
                'enrolled_at'       => ($enr->enrolled_at ?? $enr->created_at)?->format('d M Y') ?? '-',
                'completed_at'      => $enr->completed_at ? $enr->completed_at->format('d M Y') : ($isCompleted && $latestLearnedAt ? $latestLearnedAt->format('d M Y') : null),
                'last_learned_at'   => $latestLearnedAt ? $latestLearnedAt->format('d M Y') : null,
            ];

            $ts = ($latestLearnedAt ?? $enr->enrolled_at ?? $enr->created_at)?->timestamp ?? 0;
            if ($ts > $map[$key]['last_activity_ts']) {
                $map[$key]['last_activity_ts'] = $ts;
                $map[$key]['last_activity'] = ($latestLearnedAt ?? $enr->enrolled_at ?? $enr->created_at)?->format('d M Y') ?? '';
                if ($map[$key]['last_item'] === '-') {
                    $map[$key]['last_item'] = $courseTitle;
                }
            }
            if ($ts > 0 && $ts < $map[$key]['first_seen_ts']) {
                $map[$key]['first_seen_ts'] = $ts;
            }
        }

        // Compute per-student rollup metrics
        foreach ($map as $k => $row) {
            $enrs = $row['enrollments'];
            $enrCount = count($enrs);
            if ($enrCount > 0) {
                $completedCourses = 0;
                $inProgressCourses = 0;
                $sumProgress = 0;
                $sumCompletedLessons = 0;
                $sumTotalLessons = 0;
                $activeLearningSummary = '';

                foreach ($enrs as $e) {
                    if ($e['status'] === 'Completed') {
                        $completedCourses++;
                    } elseif ($e['status'] === 'In Progress') {
                        $inProgressCourses++;
                    }
                    $sumProgress += (int) $e['progress_percent'];
                    $sumCompletedLessons += (int) $e['completed_count'];
                    $sumTotalLessons += (int) $e['total_lessons'];

                    if ($activeLearningSummary === '' && $e['status'] === 'In Progress') {
                        $activeLearningSummary = $e['course_title'] . ' — ' . $e['current_lesson'];
                    }
                }
                if ($activeLearningSummary === '') {
                    $first = $enrs[0];
                    $activeLearningSummary = $first['course_title'] . ' (' . $first['progress_percent'] . '%)';
                }

                $map[$k]['enrolled_count']            = $enrCount;
                $map[$k]['completed_courses_count']   = $completedCourses;
                $map[$k]['in_progress_courses_count'] = $inProgressCourses;
                $map[$k]['completed_lessons_count']   = $sumCompletedLessons;
                $map[$k]['total_lessons_count']       = $sumTotalLessons;
                $map[$k]['avg_progress']              = (int) round($sumProgress / $enrCount);
                $map[$k]['current_learning']          = $activeLearningSummary;
            }
        }

        $allCustomers = collect(array_values($map));
        $monthStart = now()->startOfMonth()->timestamp;

        $sorted = match ($sortBy) {
            'spent'    => $allCustomers->sortByDesc('total_spent')->values(),
            'orders'   => $allCustomers->sortByDesc('orders_count')->values(),
            'progress' => $allCustomers->sortByDesc('avg_progress')->values(),
            default    => $allCustomers->sortByDesc('last_activity_ts')->values(),
        };

        $customers = $sorted;
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $customers = $customers->filter(function ($c) use ($needle) {
                $courseHaystack = collect($c['enrollments'] ?? [])->map(function ($e) {
                    $done = collect($e['completed_lessons'] ?? [])->pluck('title')->implode(' ');
                    $rem = collect($e['remaining_lessons'] ?? [])->pluck('title')->implode(' ');
                    return ($e['course_title'] ?? '') . ' ' . ($e['current_lesson'] ?? '') . ' ' . $done . ' ' . $rem;
                })->implode(' ');

                $haystack = $c['name'] . ' ' . $c['email'] . ' ' . $c['phone'] . ' ' . $c['city'] . ' ' . $c['last_item'] . ' ' . $courseHaystack;
                return str_contains(mb_strtolower($haystack), $needle);
            })->values();
        }

        $repeatBuyers = $allCustomers->filter(fn($c) => $c['orders_count'] >= 2)->values();
        $newThisMonth = $allCustomers->filter(fn($c) => $c['first_seen_ts'] >= $monthStart && $c['first_seen_ts'] < PHP_INT_MAX)->values();
        $enrolledStudents = $allCustomers->filter(fn($c) => ($c['enrolled_count'] ?? 0) > 0)->values();
        $totalSpentAll = (float) $allCustomers->sum('total_spent');
        $avgSpent = $allCustomers->count() > 0 ? round($totalSpentAll / $allCustomers->count(), 2) : 0.0;

        $kpis = [
            'total_customers'   => $allCustomers->count(),
            'repeat_buyers'     => $repeatBuyers->count(),
            'new_this_month'    => $newThisMonth->count(),
            'avg_value'         => $avgSpent,
            'enrolled_students' => $enrolledStudents->count(),
            'completed_courses' => (int) $allCustomers->sum('completed_courses_count'),
        ];

        $kpiPopupsData = [
            'all'           => $allCustomers->sortByDesc('total_spent')->values()->all(),
            'repeat'        => $repeatBuyers->sortByDesc('orders_count')->values()->all(),
            'new_month'     => $newThisMonth->sortByDesc('last_activity_ts')->values()->all(),
            'top_spenders'  => $allCustomers->sortByDesc('total_spent')->take(25)->values()->all(),
            'enrolled'      => $enrolledStudents->sortByDesc('avg_progress')->values()->all(),
        ];

        return view('seller.customers.index', compact(
            'seller',
            'customers',
            'kpis',
            'kpiPopupsData',
            'search',
            'sortBy'
        ));
    }

    public function openChat(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        $conv = SellerMessageController::findOrCreateCustomerConversation($seller, [
            'name'    => $request->query('name', 'Customer'),
            'email'   => $request->query('email'),
            'phone'   => $request->query('phone'),
            'city'    => $request->query('city'),
            'subject' => $request->query('subject'),
        ]);

        return redirect()->route('seller.messages.index', [
            'conversation_id' => $conv->id,
            'tab'             => 'all',
        ]);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        $validated = $request->validate([
            'customer_name'  => ['required', 'string', 'max:150'],
            'customer_email' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'subject'        => ['required', 'string', 'max:255'],
            'message'        => ['required', 'string'],
        ]);

        $rawEmail = trim((string) ($validated['customer_email'] ?? ''));
        $email = ($rawEmail !== '' && $rawEmail !== '-')
            ? $rawEmail
            : \Illuminate\Support\Str::slug($validated['customer_name']) . '@customer.local';
        $rawPhone = trim((string) ($validated['customer_phone'] ?? ''));

        $conv = Conversation::firstOrCreate(
            [
                'seller_id'      => $seller->id,
                'customer_email' => $email,
                'subject_title'  => $validated['subject'],
            ],
            [
                'customer_name'   => $validated['customer_name'],
                'customer_phone'  => ($rawPhone !== '' && $rawPhone !== '-') ? $rawPhone : null,
                'category'        => 'support',
                'status'          => 'Active',
                'last_message'    => $validated['message'],
                'last_message_at' => now(),
                'unread_count'    => 0,
                'total_messages'  => 0,
            ]
        );

        Message::create([
            'conversation_id' => $conv->id,
            'sender_type'     => 'seller',
            'sender_id'       => Auth::id(),
            'sender_name'     => $seller->businessDetail?->business_name ?: Auth::user()->name,
            'message'         => $validated['message'],
            'is_read'         => true,
        ]);

        $conv->update([
            'last_message'    => $validated['message'],
            'last_message_at' => now(),
            'total_messages'  => $conv->messages()->count(),
        ]);

        return redirect()->route('seller.messages.index', [
            'conversation_id' => $conv->id,
            'tab'             => 'all',
        ])->with('success', 'Message sent to ' . $validated['customer_name'] . '!');
    }

    /**
     * Extract ordered lessons for either a catalog Course or legacy ElearnCourse.
     */
    protected function resolveEnrollmentLessons($enrollment, $catalogCoursesById, $elearnCoursesById): array
    {
        $lessons = [];

        if (($enrollment->course_type ?? '') === 'catalog') {
            $course = $catalogCoursesById->get($enrollment->course_id);
            if ($course && $course->contents) {
                foreach ($course->contents as $ct) {
                    $lessons[] = [
                        'id'       => (int) $ct->id,
                        'title'    => trim((string) ($ct->lecture_title ?: 'Lecture #' . $ct->id)),
                        'section'  => trim((string) ($ct->section_title ?: 'Course Curriculum')),
                        'duration' => trim((string) ($ct->duration ?: '')),
                    ];
                }
            }
            return $lessons;
        }

        $eCourse = $elearnCoursesById->get($enrollment->course_id);
        if ($eCourse && Schema::hasTable('dc_elearn_course_video') && method_exists($eCourse, 'getAllLessons')) {
            try {
                foreach ($eCourse->getAllLessons() as $lesson) {
                    $title = $lesson->lesson_name
                        ?? $lesson->video_title
                        ?? $lesson->title
                        ?? $lesson->topic_name
                        ?? $lesson->curriculum_title
                        ?? ('Lesson #' . ($lesson->id ?? ''));
                    $lessons[] = [
                        'id'       => (int) ($lesson->id ?? 0),
                        'title'    => trim((string) $title),
                        'section'  => trim((string) ($lesson->chapter_name ?? $lesson->section_title ?? 'Course Module')),
                        'duration' => trim((string) ($lesson->duration ?? $lesson->video_duration ?? '')),
                    ];
                }
            } catch (\Throwable $e) {
            }
        }

        return $lessons;
    }
}
