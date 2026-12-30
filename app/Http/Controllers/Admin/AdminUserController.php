<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Models\UserAdminNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUserController extends Controller
{
    /**
     * Ensure user_admin_notes table exists dynamically.
     */
    public static function ensureNotesTableExists(): void
    {
        if (!Schema::hasTable('user_admin_notes')) {
            Schema::create('user_admin_notes', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('admin_name')->default('Super Admin');
                $table->text('note');
                $table->timestamps();
            });
        }
    }

    /**
     * Display the Users & Members management view matching UI screenshot.
     */
    public function index(Request $request): View
    {
        self::ensureNotesTableExists();
        User::ensureAdminCredentialColumnsExist();

        $tab = $request->input('tab', 'all');
        $search = trim((string)($request->input('search') ?: $request->input('q', '')));
        $userType = $request->input('user_type');
        $status = $request->input('status');
        $location = trim((string)($request->input('location') ?: $request->input('city', '')));
        $dateRange = $request->input('date_range', 'all');
        $perPage = (int) $request->input('per_page', 20);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = 20;
        }

        // Base Query with eager loaded seller & businessDetail relationships
        $query = User::with(['seller.businessDetail'])->latest('id');

        // Apply Tab Filter directly in SQL using unified KPI/category scope
        if (in_array($tab, ['students', 'professionals', 'institutes', 'sellers', 'inactive'], true)) {
            $this->applyKpiCategoryScope($query, $tab);
        }

        // Apply Search Filter directly in SQL
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('profession', 'like', "%{$search}%");

                if (Schema::hasColumn('users', 'customer_code')) {
                    $q->orWhere('customer_code', 'like', "%{$search}%");
                }

                if (preg_match('/^DC-CUST-0*(\d+)$/i', $search, $cm) && (int) $cm[1] > 0) {
                    $q->orWhere('id', (int) $cm[1]);
                }

                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }

                if (Schema::hasTable('sellers')) {
                    $dcSellDigits = null;
                    if (preg_match('/^DC-SELL-0*(\d+)$/i', $search, $sm)) {
                        $dcSellDigits = (int) $sm[1];
                    }
                    $q->orWhereHas('seller', function ($sq) use ($search, $dcSellDigits) {
                        $sq->where('seller_code', 'like', "%{$search}%")
                           ->when($dcSellDigits !== null && $dcSellDigits > 0, fn ($iq) => $iq->orWhere('id', $dcSellDigits));
                    })->orWhereHas('seller.businessDetail', function ($bq) use ($search) {
                        $bq->where('business_name', 'like', "%{$search}%")
                           ->orWhere('city', 'like', "%{$search}%");
                    });
                }
            });
        }

        // Apply User Type Filter directly in SQL
        if (!empty($userType) && $userType !== 'All') {
            $uType = strtolower($userType);
            if ($uType === 'student') {
                $query->where(function ($q) {
                    $q->whereIn('role', ['user', 'student', 'customer'])
                      ->orWhere('profession', 'like', '%student%');
                });
            } elseif ($uType === 'professional') {
                $query->where(function ($q) {
                    $q->whereIn('role', ['professional', 'teacher'])
                      ->orWhere(function ($sub) {
                          $sub->whereNotNull('profession')
                              ->where('profession', '!=', '')
                              ->where('profession', 'not like', '%student%');
                      });
                });
            } elseif ($uType === 'institute') {
                $query->whereHas('seller', function ($q) {
                    $q->where('account_type', 'like', '%Institute%')
                      ->orWhere('account_type', 'like', '%Company%');
                });
            } elseif ($uType === 'seller') {
                $query->where(function ($q) {
                    $q->where('role', 'seller')
                      ->orWhereHas('seller');
                });
            }
        }

        // Apply Status Filter directly in SQL
        if (!empty($status) && $status !== 'All') {
            $st = strtolower($status);
            if ($st === 'inactive' || $st === 'blocked') {
                $query->where(function ($q) {
                    $q->where('is_blocked', true)
                      ->orWhereHas('seller', function ($sq) {
                          $sq->whereIn('seller_status', ['Inactive', 'Suspended', 'inactive', 'suspended']);
                      });
                });
            } elseif ($st === 'pending') {
                $query->whereHas('seller', function ($q) {
                    $q->whereIn('seller_status', [Seller::STATUS_PENDING_APPROVAL, 'Pending', 'pending']);
                });
            } elseif ($st === 'active') {
                $query->where(function ($q) {
                    $q->where('is_blocked', false)->orWhereNull('is_blocked');
                })->where(function ($q) {
                    $q->whereDoesntHave('seller')
                      ->orWhereHas('seller', function ($sq) {
                          $sq->whereNotIn('seller_status', ['Inactive', 'Suspended', 'inactive', 'suspended', 'Pending', Seller::STATUS_PENDING_APPROVAL]);
                      });
                });
            }
        }

        // Apply Date Range Filter
        if (!empty($dateRange) && $dateRange !== 'all') {
            $cutoff = match ($dateRange) {
                'today'      => now()->startOfDay(),
                '7days'      => now()->subDays(7),
                '30days'     => now()->subDays(30),
                'this_month' => now()->startOfMonth(),
                '3months'    => now()->subMonths(3),
                default      => null,
            };
            if ($cutoff) {
                $query->where('created_at', '>=', $cutoff);
            }
        }

        // Apply Location Filter directly in SQL
        if (!empty($location) && strtolower($location) !== 'all') {
            $query->where(function ($q) use ($location) {
                $q->where('city', 'like', "%{$location}%")
                  ->orWhere('state', 'like', "%{$location}%");

                if (Schema::hasTable('seller_business_details')) {
                    $q->orWhereHas('seller.businessDetail', function ($sq) use ($location) {
                        $sq->where('city', 'like', "%{$location}%")
                          ->orWhere('state', 'like', "%{$location}%");
                    });
                }
            });
        }

        // Fast bounded pagination (e.g. 20 users per page)
        $paginatedUsers = $query->paginate($perPage)->withQueryString();

        // Batch fetch orders, reviews, and notes ONLY for users on the current page (eliminates 100k queries)
        $userItems = $paginatedUsers->getCollection();
        $emails = $userItems->pluck('email')->filter()->values();
        $phones = $userItems->pluck('phone')->filter()->values();
        $userIds = $userItems->pluck('id')->values();
        $sellerIds = $userItems->pluck('seller.id')->filter()->values();

        $allCustomerOrders = collect();
        if (Schema::hasTable('orders') && ($emails->isNotEmpty() || $phones->isNotEmpty())) {
            try {
                $allCustomerOrders = Order::where(function ($q) use ($emails, $phones) {
                    if ($emails->isNotEmpty()) {
                        $q->whereIn('customer_email', $emails);
                    }
                    if ($phones->isNotEmpty()) {
                        $q->orWhereIn('customer_phone', $phones);
                    }
                })->latest('placed_at')->latest('id')->get()->groupBy(function ($o) {
                    return strtolower($o->customer_email ?? '');
                });
            } catch (\Throwable $e) {}
        }

        $allSellerOrders = collect();
        if (Schema::hasTable('orders') && $sellerIds->isNotEmpty()) {
            try {
                $allSellerOrders = Order::whereIn('seller_id', $sellerIds)
                    ->latest('placed_at')->latest('id')->get()->groupBy('seller_id');
            } catch (\Throwable $e) {}
        }

        $allReviews = collect();
        if (Schema::hasTable('reviews') && $userIds->isNotEmpty()) {
            try {
                $allReviews = Review::whereIn('user_id', $userIds)
                    ->latest('created_at')->get()->groupBy('user_id');
            } catch (\Throwable $e) {}
        }

        $allNotes = collect();
        if (Schema::hasTable('user_admin_notes') && $userIds->isNotEmpty()) {
            try {
                $allNotes = UserAdminNote::whereIn('user_id', $userIds)
                    ->latest('created_at')->get()->groupBy('user_id');
            } catch (\Throwable $e) {}
        }

        $sellerCatalogCounts = collect();
        if ($sellerIds->isNotEmpty() && Schema::hasTable('sellers')) {
            try {
                $sellerCatalogCounts = Seller::withCount(['courses', 'services', 'products', 'businessListings'])
                    ->whereIn('id', $sellerIds)
                    ->get()
                    ->keyBy('id');
            } catch (\Throwable $e) {}
        }

        // Format each user in the current page collection
        $formattedUsers = $userItems->map(function ($u) use ($allCustomerOrders, $allSellerOrders, $allReviews, $allNotes, $sellerCatalogCounts) {
            $sellerObj = $u->seller;
            $sellerStats = $sellerObj ? $sellerCatalogCounts->get($sellerObj->id) : null;
            $type = 'Student';

            if ($u->role === 'superadmin') {
                $type = 'Super Admin';
            } elseif ($sellerObj) {
                $accType = strtolower($sellerObj->account_type ?? '');
                if (str_contains($accType, 'institute') || str_contains($accType, 'company')) {
                    $type = 'Institute';
                } elseif (str_contains($accType, 'agency')) {
                    $type = 'Professional';
                } else {
                    $type = 'Seller';
                }
            } elseif ($u->role === 'seller') {
                $type = 'Seller';
            } elseif ($u->role === 'professional') {
                $type = 'Professional';
            } elseif (!empty($u->profession)) {
                $type = $u->profession;
            }

            $userEmailLower = strtolower($u->email ?? '');
            $customerOrders = $allCustomerOrders->get($userEmailLower, collect());
            $sellerOrders = $sellerObj ? $allSellerOrders->get($sellerObj->id, collect()) : collect();

            $isSeller = ($u->role === 'seller' || $sellerObj !== null);
            $primaryOrders = $customerOrders->isNotEmpty() ? $customerOrders : ($isSeller ? $sellerOrders : collect());

            $orderCount = $primaryOrders->count();
            $totalAmount = (float) $primaryOrders->where('status', '!=', 'cancelled')->sum('amount');

            if ($customerOrders->isNotEmpty()) {
                $ordersSummary = $orderCount . ' ' . ($orderCount === 1 ? 'Order' : 'Orders');
                $spentSummary  = '₹' . number_format($totalAmount, 2) . ' spent';
            } elseif ($isSeller && $sellerOrders->isNotEmpty()) {
                $ordersSummary = $orderCount . ' ' . ($orderCount === 1 ? 'Sale' : 'Sales');
                $spentSummary  = '₹' . number_format($totalAmount, 2) . ' earned';
            } else {
                $ordersSummary = '0 Orders';
                $spentSummary  = '₹0 spent';
            }

            $formattedOrders = [];
            foreach ($primaryOrders as $ord) {
                $statusStr = ucfirst(strtolower($ord->status ?? 'confirmed'));
                $statusBadge = in_array(strtolower($statusStr), ['completed', 'confirmed', 'delivered', 'active'])
                    ? 'success'
                    : (in_array(strtolower($statusStr), ['cancelled', 'failed', 'rejected']) ? 'danger' : 'warning');

                $formattedOrders[] = [
                    'id'           => $ord->id,
                    'order_number' => $ord->order_number ?: ('#DC-' . str_pad((string)$ord->id, 5, '0', STR_PAD_LEFT)),
                    'type'         => $ord->order_type ?: 'Product',
                    'title'        => $ord->item_title ?: 'Marketplace Order',
                    'thumbnail'    => $ord->item_thumbnail ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=300&auto=format&fit=crop&q=80',
                    'amount'       => '₹' . number_format((float)$ord->amount, 2),
                    'raw_amount'   => (float)$ord->amount,
                    'status'       => $statusStr,
                    'status_badge' => $statusBadge,
                    'date'         => $ord->placed_at ? $ord->placed_at->format('d M Y') : ($ord->created_at ? $ord->created_at->format('d M Y') : now()->format('d M Y')),
                    'time'         => $ord->placed_at ? $ord->placed_at->format('h:i A') : ($ord->created_at ? $ord->created_at->format('h:i A') : ''),
                    'ago'          => $ord->placed_at ? $ord->placed_at->diffForHumans() : ($ord->created_at ? $ord->created_at->diffForHumans() : 'Recently'),
                ];
            }

            $city = $u->city ?: ($sellerObj?->businessDetail?->city ?: 'Ahmedabad');
            $state = $u->state ?: ($sellerObj?->businessDetail?->state ?: 'Gujarat');

            $activities = [];
            $activities[] = [
                'title'       => 'Account Created',
                'description' => "Joined Digital Class Educational World as {$type} ({$u->email}).",
                'date'        => $u->created_at ? $u->created_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A'),
                'ago'         => $u->created_at ? $u->created_at->diffForHumans() : 'Recently',
                'icon'        => 'fa-solid fa-user-check',
                'color'       => 'text-success',
                'bg'          => 'bg-success-subtle',
            ];

            foreach ($primaryOrders as $ord) {
                $isBuyer = $customerOrders->isNotEmpty();
                $actionWord = $isBuyer ? 'Placed order' : 'Received sale';
                $activities[] = [
                    'title'       => "{$actionWord} {$ord->order_number}",
                    'description' => "{$ord->item_title} &bull; ₹" . number_format((float)$ord->amount, 2) . " (" . ucfirst($ord->status) . ")",
                    'date'        => $ord->placed_at ? $ord->placed_at->format('d M Y, h:i A') : ($ord->created_at ? $ord->created_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A')),
                    'ago'         => $ord->placed_at ? $ord->placed_at->diffForHumans() : ($ord->created_at ? $ord->created_at->diffForHumans() : 'Recently'),
                    'icon'        => 'fa-solid fa-bag-shopping',
                    'color'       => 'text-primary',
                    'bg'          => 'bg-primary-subtle',
                ];
            }

            if ($u->email_verified_at) {
                $activities[] = [
                    'title'       => 'Email Verified',
                    'description' => 'Email address verified for authenticated marketplace access.',
                    'date'        => $u->email_verified_at->format('d M Y, h:i A'),
                    'ago'         => $u->email_verified_at->diffForHumans(),
                    'icon'        => 'fa-solid fa-envelope-circle-check',
                    'color'       => 'text-info',
                    'bg'          => 'bg-info-subtle',
                ];
            }

            $activities[] = [
                'title'       => 'Active Session Recorded',
                'description' => "Connected from {$city}, {$state}.",
                'date'        => $u->updated_at ? $u->updated_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A'),
                'ago'         => $u->updated_at ? $u->updated_at->diffForHumans() : 'Recently',
                'icon'        => 'fa-solid fa-clock-rotate-left',
                'color'       => 'text-secondary',
                'bg'          => 'bg-secondary-subtle',
            ];

            $userReviews = $allReviews->get($u->id, collect());
            $reviewsList = [];
            foreach ($userReviews as $rev) {
                $reviewsList[] = [
                    'id'         => $rev->id,
                    'rating'     => (float)($rev->rating ?? 5.0),
                    'item_title' => $rev->item_title ?: 'Platform Item',
                    'text'       => $rev->review_text ?: 'Good product.',
                    'status'     => $rev->status ?: 'Approved',
                    'date'       => $rev->created_at ? $rev->created_at->format('d M Y') : now()->format('d M Y'),
                    'ago'        => $rev->created_at ? $rev->created_at->diffForHumans() : 'Recently',
                ];
            }

            $userNotes = $allNotes->get($u->id, collect());
            $notesList = [];
            foreach ($userNotes as $n) {
                $notesList[] = [
                    'id'         => $n->id,
                    'admin_name' => $n->admin_name ?: 'Super Admin',
                    'note'       => $n->note,
                    'created_at' => $n->created_at ? $n->created_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A'),
                    'ago'        => $n->created_at ? $n->created_at->diffForHumans() : 'Recently',
                ];
            }

            $statusStr = 'Active';
            if (!empty($u->is_blocked)) {
                $statusStr = 'Blocked';
            } elseif ($sellerObj && in_array($sellerObj->seller_status, ['Inactive', 'Suspended'])) {
                $statusStr = 'Inactive';
            } elseif ($sellerObj && in_array($sellerObj->seller_status, [Seller::STATUS_PENDING_APPROVAL, 'Pending'])) {
                $statusStr = 'Pending';
            }

            return [
                'id'                  => $u->id,
                'code'                => $sellerObj?->seller_code ?: $u->customer_code,
                'name'                => $u->name,
                'email'               => $u->email,
                'phone'               => $u->phone ?: 'N/A',
                'raw_phone'           => $u->phone ?: '',
                'role'                => $u->role,
                'is_blocked'          => (bool) ($u->is_blocked ?? false),
                'visible_password'    => $u->getAdminVisiblePassword(),
                'type'                => $type,
                'location'            => "{$city}, {$state}",
                'city'                => $city,
                'state'               => $state,
                'address'             => $sellerObj?->businessDetail?->address ?? '',
                'joined_date'         => $u->created_at ? $u->created_at->format('d M Y') : now()->format('d M Y'),
                'registered_at'       => ($sellerObj?->registration_date ?: $u->created_at) ? ($sellerObj?->registration_date ?: $u->created_at)->format('d M Y, h:i A') : now()->format('d M Y, h:i A'),
                'joined_ago'          => $u->created_at ? $u->created_at->diffForHumans() : 'Recently',
                'status'              => $statusStr,
                'orders_summary'      => $ordersSummary,
                'spent_summary'       => $spentSummary,
                'total_spent'         => $totalAmount,
                'total_orders'        => $orderCount,
                'wishlist_count'      => 0,
                'dob'                 => '01 Jan 2000',
                'gender'              => 'Unspecified',
                'avatar'              => $u->avatar_url ?: ('https://ui-avatars.com/api/?name=' . urlencode($u->name) . '&background=0066ff&color=fff'),
                'recent_orders'       => array_slice($formattedOrders, 0, 3),
                'all_orders'          => $formattedOrders,
                'activities'          => $activities,
                'reviews'             => $reviewsList,
                'notes'               => $notesList,
                'seller_id'           => $sellerObj?->id,
                'seller_code'         => $sellerObj?->seller_code,
                'account_type'        => $sellerObj?->account_type,
                'seller_status'       => $sellerObj?->seller_status,
                'verification_status' => $sellerObj?->verification_status,
                'approved_at'         => $sellerObj?->approved_at ? $sellerObj->approved_at->format('d M Y, h:i A') : ($sellerObj ? 'Pending / Not Approved' : null),
                'approved_at_short'   => $sellerObj?->approved_at ? $sellerObj->approved_at->format('d M Y') : null,
                'business_name'       => $sellerObj?->businessDetail?->business_name,
                'business_email'      => $sellerObj?->businessDetail?->business_email,
                'business_phone'      => $sellerObj?->businessDetail?->business_phone,
                'business_category'   => $sellerObj?->businessDetail?->business_category,
                'website'             => $sellerObj?->businessDetail?->website,
                'courses_count'       => (int) ($sellerStats?->courses_count ?? 0),
                'services_count'      => (int) ($sellerStats?->services_count ?? 0),
                'products_count'      => (int) ($sellerStats?->products_count ?? 0),
                'listings_count'      => (int) ($sellerStats?->business_listings_count ?? 0),
            ];
        });

        $paginatedUsers->setCollection($formattedUsers);
        $firstUser = $formattedUsers->first();

        // Live Real Database KPI Statistics (aligned 1:1 with tab & KPI popup queries)
        $totalUsers = User::count();
        $usersThisMonth = User::where('created_at', '>=', now()->startOfMonth())->count();
        $usersGrowth = $totalUsers > 0 ? max(0, round(($usersThisMonth / $totalUsers) * 100)) : 0;

        $studentsCount = (clone $this->applyKpiCategoryScope(User::query(), 'students'))->count();
        $studentsPct = $totalUsers > 0 ? round(($studentsCount / $totalUsers) * 100) : 0;

        $sellersCount = (clone $this->applyKpiCategoryScope(User::query(), 'sellers'))->count();
        $sellersPct = $totalUsers > 0 ? round(($sellersCount / $totalUsers) * 100) : 0;

        $professionalsCount = (clone $this->applyKpiCategoryScope(User::query(), 'professionals'))->count();
        $professionalsPct = $totalUsers > 0 ? round(($professionalsCount / $totalUsers) * 100) : 0;

        $institutesCount = (clone $this->applyKpiCategoryScope(User::query(), 'institutes'))->count();
        $institutesPct = $totalUsers > 0 ? round(($institutesCount / $totalUsers) * 100) : 0;

        $inactiveCount = (clone $this->applyKpiCategoryScope(User::query(), 'inactive'))->count();
        $activeCount = (clone $this->applyKpiCategoryScope(User::query(), 'active'))->count();
        $activePct = $totalUsers > 0 ? round(($activeCount / $totalUsers) * 100) : 0;
        $inactivePct = $totalUsers > 0 ? round(($inactiveCount / $totalUsers) * 100) : 0;

        $dbCities = User::whereNotNull('city')->where('city', '!=', '')->distinct()->pluck('city')->all();
        if (Schema::hasTable('seller_business_details')) {
            $dbCities = array_merge(
                $dbCities,
                \App\Models\SellerBusinessDetail::whereNotNull('city')->where('city', '!=', '')->distinct()->pluck('city')->all()
            );
        }
        $locationOptions = collect(array_merge(['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Mumbai', 'Bengaluru', 'Delhi', 'Pune', 'Hyderabad'], $dbCities))
            ->map(fn($c) => trim((string)$c))
            ->filter()
            ->unique(fn($c) => strtolower($c))
            ->sort()
            ->values()
            ->all();

        $stats = [
            'total_users'          => number_format($totalUsers),
            'users_growth'         => $usersGrowth . '%',
            'users_sub'            => '+' . number_format($usersThisMonth) . ' this month',

            'students'             => number_format($studentsCount),
            'students_growth'      => $studentsPct . '%',
            'students_sub'         => $studentsPct . '% of total',

            'professionals'        => number_format($professionalsCount),
            'professionals_growth' => $professionalsPct . '%',
            'professionals_sub'    => $professionalsPct . '% of total',

            'institutes'           => number_format($institutesCount),
            'institutes_growth'    => $institutesPct . '%',
            'institutes_sub'       => $institutesPct . '% of total',

            'sellers'              => number_format($sellersCount),
            'sellers_growth'       => $sellersPct . '%',
            'sellers_sub'          => $sellersPct . '% of total',

            'active_users'         => number_format($activeCount),
            'active_growth'        => $activePct . '%',
            'active_sub'           => $activePct . '% active',

            'inactive_users'       => number_format($inactiveCount),
            'inactive_growth'      => $inactivePct . '%',
            'inactive_sub'         => $inactivePct . '% inactive',
        ];

        return view('admin.users.index', [
            'users'             => $paginatedUsers,
            'usersById'         => $formattedUsers->keyBy('id'),
            'firstUser'         => $firstUser,
            'stats'             => $stats,
            'currentTab'        => $tab,
            'searchQuery'       => $search,
            'selectedType'      => $userType,
            'selectedStatus'    => $status,
            'selectedLoc'       => $location,
            'selectedDateRange' => $dateRange,
            'locationOptions'   => $locationOptions,
            'perPage'           => $perPage,
        ]);
    }

    /**
     * Store admin note for a user dynamically.
     */
    public function storeNote(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'note' => 'required|string|max:1000',
        ]);

        self::ensureNotesTableExists();

        $adminUser = Auth::user();
        $adminName = $adminUser ? $adminUser->name : 'Super Admin';

        $note = UserAdminNote::create([
            'user_id'    => $id,
            'admin_id'   => $adminUser?->id,
            'admin_name' => $adminName,
            'note'       => $validated['note'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Admin note added successfully!',
            'note'    => [
                'id'         => $note->id,
                'admin_name' => $note->admin_name,
                'note'       => $note->note,
                'created_at' => $note->created_at->format('d M Y, h:i A'),
                'ago'        => $note->created_at->diffForHumans(),
            ],
        ]);
    }

    /**
     * Delete an admin note dynamically.
     */
    public function deleteNote(int $id): JsonResponse
    {
        self::ensureNotesTableExists();
        UserAdminNote::where('id', $id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Admin note deleted successfully.',
        ]);
    }

    /**
     * Store new user from admin with automatic Seller profile generation if role is seller.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'nullable|string|max:20',
            'role'     => 'required|string|in:user,seller,superadmin',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name'               => $validated['name'],
            'email'              => $validated['email'],
            'phone'              => $validated['phone'] ?? null,
            'role'               => $validated['role'],
            'password'           => Hash::make($validated['password']),
            'encrypted_password' => User::encryptPasswordForAdmin($validated['password']),
            'email_verified_at'  => now(),
        ]);

        // Auto-create Seller record & store details if created as Seller
        if ($validated['role'] === 'seller') {
            $seller = Seller::create([
                'user_id'             => $user->id,
                'seller_code'         => 'DC-SELL-' . str_pad((string)$user->id, 6, '0', STR_PAD_LEFT),
                'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
                'seller_status'       => Seller::STATUS_ACTIVE,
                'verification_status' => Seller::VERIFICATION_VERIFIED,
                'registration_date'   => now(),
                'approved_at'         => now(),
                'approved_by'         => \Illuminate\Support\Facades\Auth::id() ?? 1,
            ]);

            \App\Models\SellerBusinessDetail::create([
                'seller_id'     => $seller->id,
                'business_name' => $user->name . "'s Academy",
                'business_email'=> $user->email,
                'business_phone'=> $user->phone,
                'city'          => 'Ahmedabad',
            ]);
        }

        return redirect()->route('admin.users.index')->with('success', 'Member ' . $validated['name'] . ' created successfully' . ($validated['role'] === 'seller' ? ' with verified seller portal permissions.' : '.'));
    }

    /**
     * Update member profile, role, password, or seller details from Admin panel.
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = User::with('seller.businessDetail')->findOrFail($id);

        $validated = $request->validate([
            'name'               => 'required|string|max:255',
            'email'              => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'              => 'nullable|string|max:30',
            'role'               => 'required|string|in:user,customer,seller,professional,superadmin',
            'city'               => 'nullable|string|max:100',
            'state'              => 'nullable|string|max:100',
            'new_password'       => 'nullable|string|min:6|max:100',
            'business_name'      => 'nullable|string|max:255',
            'business_email'     => 'nullable|email|max:255',
            'business_phone'     => 'nullable|string|max:30',
            'website'            => 'nullable|string|max:255',
            'address'            => 'nullable|string|max:500',
            'seller_status'      => 'nullable|string|in:Pending Approval,Active,Suspended,Rejected,Inactive',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? $user->phone;
        $user->role = $validated['role'];
        $user->city = $validated['city'] ?? $user->city;
        $user->state = $validated['state'] ?? $user->state;

        if (!empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
            $user->encrypted_password = User::encryptPasswordForAdmin($validated['new_password']);
        }
        $user->save();

        if ($user->seller) {
            if (!empty($validated['seller_status'])) {
                $user->seller->seller_status = $validated['seller_status'];
                $user->seller->save();
            }

            if ($user->seller->businessDetail) {
                $user->seller->businessDetail->update([
                    'business_name'  => $validated['business_name'] ?? $user->seller->businessDetail->business_name,
                    'business_email' => $validated['business_email'] ?? $user->seller->businessDetail->business_email,
                    'business_phone' => $validated['business_phone'] ?? $user->seller->businessDetail->business_phone,
                    'website'        => $validated['website'] ?? $user->seller->businessDetail->website,
                    'address'        => $validated['address'] ?? $user->seller->businessDetail->address,
                    'city'           => $validated['city'] ?? $user->seller->businessDetail->city,
                    'state'          => $validated['state'] ?? $user->seller->businessDetail->state,
                ]);
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Member {$user->name} updated successfully.",
                'visible_password' => $user->getAdminVisiblePassword(),
            ]);
        }

        return redirect()->back()->with('success', "Member {$user->name} details updated successfully.");
    }

    /**
     * Resolve and backfill a user's visible password if encrypted_password is missing
     * and the stored hash matches a known legacy/default credential.
     */
    public function resolvePassword(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $resolved = $user->resolveOrBackfillAdminVisiblePassword();

        return response()->json([
            'success'          => true,
            'found'            => $resolved !== null && $resolved !== '',
            'visible_password' => $resolved,
            'message'          => ($resolved !== null && $resolved !== '')
                ? 'Password resolved and stored for Super Admin view.'
                : 'Legacy one-way bcrypt hash — auto-captures when user logs in, or use Set / Generate Password.',
        ]);
    }

    /**
     * Set or reset a user's/seller's password directly by Super Admin.
     */
    public function updatePassword(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'password' => 'required|string|min:6|max:100',
        ]);

        $user->password = Hash::make($validated['password']);
        $user->encrypted_password = User::encryptPasswordForAdmin($validated['password']);
        $user->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'          => true,
                'message'          => "Password updated for {$user->name}.",
                'visible_password' => $user->getAdminVisiblePassword(),
            ]);
        }

        return redirect()->back()->with('success', "Password updated successfully for {$user->name}.");
    }

    /**
     * Toggle blocked status on any user or seller account.
     */
    public function toggleBlock(Request $request, int $id): RedirectResponse|JsonResponse
    {
        User::ensureAdminCredentialColumnsExist();
        $user = User::with('seller')->findOrFail($id);

        if (Auth::id() === $user->id) {
            $msg = 'You cannot block your own active Super Admin account.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $user->is_blocked = !$user->is_blocked;
        $user->save();

        if ($user->seller) {
            $user->seller->seller_status = $user->is_blocked ? Seller::STATUS_SUSPENDED : Seller::STATUS_ACTIVE;
            $user->seller->save();
        }

        $msg = $user->is_blocked
            ? "Account for {$user->name} has been blocked."
            : "Account for {$user->name} has been unblocked.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'    => true,
                'is_blocked' => (bool) $user->is_blocked,
                'status'     => $user->is_blocked ? 'Blocked' : 'Active',
                'message'    => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Send an official admin message to a member or seller and store it in DB.
     */
    public function sendMessage(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = User::with('seller')->findOrFail($id);
        $validated = $request->validate([
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|max:2000',
        ]);

        $admin = Auth::user();
        $subject = trim((string)($validated['subject'] ?? '')) ?: 'Message from Super Admin';

        if ($user->seller && Schema::hasTable('conversations') && Schema::hasTable('messages')) {
            $conv = Conversation::firstOrCreate(
                [
                    'seller_id'      => $user->seller->id,
                    'customer_email' => $admin?->email ?: 'admin@digitalclassworld.in',
                ],
                [
                    'customer_name'          => ($admin?->name ?: 'Super Admin') . ' (Admin)',
                    'customer_avatar'        => $admin?->avatar_url,
                    'customer_online_status' => 'Online',
                    'subject_title'          => $subject,
                    'subject_type'           => 'Admin Support',
                    'category'               => 'support',
                    'status'                 => 'Active',
                    'total_messages'         => 0,
                    'unread_count'           => 0,
                    'active_since'           => now()->toDateString(),
                ]
            );

            Message::create([
                'conversation_id' => $conv->id,
                'sender_type'     => 'admin',
                'sender_id'       => $admin?->id,
                'sender_name'     => $admin?->name ?: 'Super Admin',
                'message'         => $validated['message'],
                'is_read'         => false,
            ]);

            $conv->update([
                'subject_title'   => $subject,
                'last_message'    => Str::limit($validated['message'], 120),
                'last_message_at' => now(),
                'total_messages'  => ($conv->total_messages ?? 0) + 1,
                'unread_count'    => ($conv->unread_count ?? 0) + 1,
            ]);
        } elseif (Schema::hasTable('support_tickets') && Schema::hasTable('support_ticket_messages')) {
            $ticket = SupportTicket::create([
                'ticket_number'   => '#TKT-' . strtoupper(Str::random(6)),
                'customer_name'   => $user->name,
                'customer_email'  => $user->email,
                'customer_phone'  => $user->phone,
                'subject'         => $subject,
                'category'        => 'Admin Notice',
                'priority'        => 'Normal',
                'status'          => 'Open',
                'source'          => 'Admin Panel',
                'last_message'    => Str::limit($validated['message'], 120),
                'last_message_at' => now(),
                'is_unread'       => true,
            ]);

            SupportTicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'sender_type'       => 'admin',
                'sender_name'       => $admin?->name ?: 'Super Admin',
                'message'           => $validated['message'],
            ]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Message sent to {$user->name} successfully.",
            ]);
        }

        return redirect()->back()->with('success', "Message sent to {$user->name} successfully.");
    }

    /**
     * Export users as CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=users_export_' . date('Y-m-d') . '.csv',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Name', 'Email', 'Phone', 'Role', 'Status', 'Created At']);

            User::chunk(200, function ($users) use ($handle) {
                foreach ($users as $u) {
                    fputcsv($handle, [
                        $u->id,
                        $u->name,
                        $u->email,
                        $u->phone,
                        $u->role,
                        'Active',
                        $u->created_at->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Return KPI-related users breakdown & paginated rows for KPI popup modal.
     */
    public function kpiDetails(Request $request): JsonResponse
    {
        $allowedCategories = ['all', 'students', 'professionals', 'institutes', 'sellers', 'active', 'inactive'];
        $category = in_array($request->query('category'), $allowedCategories, true)
            ? $request->query('category')
            : 'all';
        $search = trim((string) $request->query('search', ''));
        $perPage = 12;

        $metaMap = [
            'all'           => ['title' => 'Total Users', 'subtitle' => 'All registered marketplace members', 'filter_url' => route('admin.users.index', ['tab' => 'all'])],
            'students'      => ['title' => 'Students & Learners', 'subtitle' => 'Members with student/customer roles or profiles', 'filter_url' => route('admin.users.index', ['tab' => 'students'])],
            'professionals' => ['title' => 'Professionals & Educators', 'subtitle' => 'Working professionals, teachers & consultants', 'filter_url' => route('admin.users.index', ['tab' => 'professionals'])],
            'institutes'    => ['title' => 'Coaching Institutes & Companies', 'subtitle' => 'Verified institute & company seller accounts', 'filter_url' => route('admin.users.index', ['tab' => 'institutes'])],
            'sellers'       => ['title' => 'Registered Sellers', 'subtitle' => 'All sellers publishing courses, services, products or listings', 'filter_url' => route('admin.users.index', ['tab' => 'sellers'])],
            'active'        => ['title' => 'Active Users', 'subtitle' => 'Active unblocked accounts in good standing', 'filter_url' => route('admin.users.index', ['tab' => 'all', 'status' => 'Active'])],
            'inactive'      => ['title' => 'Inactive / Blocked Users', 'subtitle' => 'Blocked members or inactive/suspended sellers', 'filter_url' => route('admin.users.index', ['tab' => 'inactive'])],
        ];
        $meta = $metaMap[$category];

        $summaryQuery = $this->applyKpiCategoryScope(User::query(), $category);

        $totalInCategory = (clone $summaryQuery)->count();
        $thisMonthCount = (clone $summaryQuery)->where('created_at', '>=', now()->startOfMonth())->count();
        $topCities = collect();
        try {
            $topCities = (clone $summaryQuery)
                ->reorder()
                ->whereNotNull('city')
                ->where('city', '!=', '')
                ->select('city', DB::raw('COUNT(*) as total'))
                ->groupBy('city')
                ->orderByRaw('COUNT(*) DESC')
                ->limit(4)
                ->get()
                ->map(fn ($r) => ['city' => $r->city, 'count' => (int) $r->total])
                ->values();
        } catch (\Throwable $e) {
            $topCities = collect();
        }

        $baseQuery = User::with(['seller.businessDetail'])->latest('id');
        $this->applyKpiCategoryScope($baseQuery, $category);

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('profession', 'like', "%{$search}%");

                if (Schema::hasColumn('users', 'customer_code')) {
                    $q->orWhere('customer_code', 'like', "%{$search}%");
                }

                if (preg_match('/^DC-CUST-0*(\d+)$/i', $search, $cm) && (int) $cm[1] > 0) {
                    $q->orWhere('id', (int) $cm[1]);
                }

                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }

                if (Schema::hasTable('sellers')) {
                    $q->orWhereHas('seller', fn ($sq) => $sq->where('seller_code', 'like', "%{$search}%"))
                      ->orWhereHas('seller.businessDetail', fn ($bq) => $bq->where('business_name', 'like', "%{$search}%"));
                }
            });
        }

        $paginated = $baseQuery->paginate($perPage);

        $users = $paginated->getCollection()->map(function ($u) {
            $sellerObj = $u->seller;
            $statusStr = 'Active';
            if (!empty($u->is_blocked)) {
                $statusStr = 'Blocked';
            } elseif ($sellerObj && in_array($sellerObj->seller_status, ['Inactive', 'Suspended', 'inactive', 'suspended'])) {
                $statusStr = 'Inactive';
            } elseif ($sellerObj && in_array($sellerObj->seller_status, [Seller::STATUS_PENDING_APPROVAL, 'Pending', 'pending'])) {
                $statusStr = 'Pending';
            }

            $city = $u->city ?: ($sellerObj?->businessDetail?->city ?: 'Ahmedabad');
            $state = $u->state ?: ($sellerObj?->businessDetail?->state ?: 'Gujarat');
            $type = $sellerObj
                ? ($sellerObj->account_type ?: 'Seller')
                : ($u->profession ?: (in_array(strtolower((string) $u->role), ['user', 'student', 'customer']) ? 'Student / Learner' : ucfirst((string) $u->role)));

            return [
                'id'            => $u->id,
                'code'          => $sellerObj?->seller_code ?: $u->customer_code,
                'name'          => $u->name,
                'email'         => $u->email,
                'phone'         => $u->phone ?: 'N/A',
                'type'          => $type,
                'business_name' => $sellerObj?->businessDetail?->business_name,
                'city'          => $city,
                'state'         => $state,
                'status'        => $statusStr,
                'joined_date'   => $u->created_at ? $u->created_at->format('d M Y') : '-',
                'joined_ago'    => $u->created_at ? $u->created_at->diffForHumans() : '',
                'avatar'        => $u->avatar_url ?: ('https://ui-avatars.com/api/?name=' . urlencode($u->name) . '&background=0066ff&color=fff'),
                'inspect_url'   => route('admin.users.index', ['search' => $u->email ?: $u->id]),
            ];
        })->values();

        return response()->json([
            'success'    => true,
            'category'   => $category,
            'title'      => $meta['title'],
            'subtitle'   => $meta['subtitle'],
            'filter_url' => $meta['filter_url'],
            'summary'    => [
                'total_in_category' => $totalInCategory,
                'this_month'        => $thisMonthCount,
                'top_cities'        => $topCities,
            ],
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
                'from'         => $paginated->firstItem() ?? 0,
                'to'           => $paginated->lastItem() ?? 0,
            ],
            'users' => $users,
        ]);
    }

    /**
     * Apply unified SQL scope for KPI cards, filter tabs, and KPI details popup.
     */
    private function applyKpiCategoryScope($query, string $category)
    {
        if ($category === 'students') {
            $query->where(function ($q) {
                $q->whereIn('role', ['user', 'student', 'customer'])
                  ->orWhere('profession', 'like', '%student%');
            });
        } elseif ($category === 'professionals') {
            $query->where(function ($q) {
                $q->whereIn('role', ['professional', 'teacher'])
                  ->orWhere(function ($sub) {
                      $sub->whereNotNull('profession')
                          ->where('profession', '!=', '')
                          ->where('profession', 'not like', '%student%');
                  });
            });
        } elseif ($category === 'institutes') {
            if (Schema::hasTable('sellers')) {
                $query->whereHas('seller', function ($q) {
                    $q->where('account_type', 'like', '%Institute%')
                      ->orWhere('account_type', 'like', '%Company%');
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($category === 'sellers') {
            $query->where(function ($q) {
                $q->where('role', 'seller');
                if (Schema::hasTable('sellers')) {
                    $q->orWhereHas('seller');
                }
            });
        } elseif ($category === 'inactive') {
            $query->where(function ($q) {
                $q->where('is_blocked', true);
                if (Schema::hasTable('sellers')) {
                    $q->orWhereHas('seller', function ($sq) {
                        $sq->whereIn('seller_status', ['Inactive', 'Suspended', 'inactive', 'suspended']);
                    });
                }
            });
        } elseif ($category === 'active') {
            $query->where(function ($q) {
                $q->where('is_blocked', false)->orWhereNull('is_blocked');
            });
            if (Schema::hasTable('sellers')) {
                $query->where(function ($q) {
                    $q->whereDoesntHave('seller')
                      ->orWhereHas('seller', function ($sq) {
                          $sq->whereNotIn('seller_status', ['Inactive', 'Suspended', 'inactive', 'suspended', 'Pending', Seller::STATUS_PENDING_APPROVAL]);
                      });
                });
            }
        }

        return $query;
    }
}
