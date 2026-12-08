<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Course;
use App\Models\DiscountCoupon;
use App\Models\Message;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use App\Support\ChatAttachmentHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerMessageController extends Controller
{
    /**
     * Get the active seller for this session.
     */
    protected function getEffectiveSeller(): ?Seller
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if ($user->seller) {
            return $user->seller;
        }

        // Fallback for Super Admin viewing seller area
        return Seller::first();
    }

    /**
     * Find an existing conversation or create a clean active one for a seller + customer profile.
     *
     * @param  array{name: string, email?: string|null, phone?: string|null, city?: string|null, subject?: string|null}  $customer
     */
    public static function findOrCreateCustomerConversation(Seller $seller, array $customer): Conversation
    {
        $name = trim((string) ($customer['name'] ?? '')) ?: 'Customer';
        $rawEmail = trim((string) ($customer['email'] ?? ''));
        $email = ($rawEmail !== '' && $rawEmail !== '-')
            ? $rawEmail
            : (Str::slug($name) ?: 'customer') . '@customer.local';
        $rawPhone = trim((string) ($customer['phone'] ?? ''));
        $phone = ($rawPhone !== '' && $rawPhone !== '-') ? $rawPhone : null;
        $rawCity = trim((string) ($customer['city'] ?? ''));
        $city = ($rawCity !== '' && $rawCity !== '-') ? $rawCity : null;
        $subject = trim((string) ($customer['subject'] ?? '')) ?: 'Course / Store Inquiry';

        $conv = Conversation::where('seller_id', $seller->id)
            ->whereRaw('LOWER(TRIM(customer_email)) = ?', [strtolower($email)])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->first();

        if (!$conv && $phone) {
            $conv = Conversation::where('seller_id', $seller->id)
                ->where('customer_phone', $phone)
                ->orderByDesc('last_message_at')
                ->orderByDesc('id')
                ->first();
        }

        if ($conv) {
            return $conv;
        }

        $matchedUser = User::whereRaw('LOWER(TRIM(email)) = ?', [strtolower($email)])->first();

        return Conversation::create([
            'seller_id'              => $seller->id,
            'customer_name'          => $name,
            'customer_email'         => $email,
            'customer_phone'         => $phone ?: $matchedUser?->phone,
            'customer_avatar'        => $matchedUser?->avatar,
            'customer_city'          => $city ?: $matchedUser?->city,
            'customer_online_status' => 'Online',
            'subject_title'          => $subject,
            'subject_type'           => 'Customer Inquiry',
            'category'               => 'inquiries',
            'status'                 => 'Active',
            'total_messages'         => 0,
            'unread_count'           => 0,
            'last_message'           => null,
            'last_message_at'        => now(),
            'active_since'           => now()->toDateString(),
        ]);
    }

    /**
     * Display seller messages interface.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = Auth::user();
        $seller = $this->getEffectiveSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $activeConversationId = $request->query('conversation_id');
        if ($activeConversationId) {
            $requestedConv = Conversation::find((int) $activeConversationId);
            if ($requestedConv && ($requestedConv->seller_id === $seller->id || ($user && $user->isSuperAdmin()))) {
                if ($requestedConv->seller_id !== $seller->id && $requestedConv->seller) {
                    $seller = $requestedConv->seller;
                }
            }
        }

        $demoEmails = [
            'rimsha.khan@gmail.com', 'amit.patel@gmail.com', 'neha.desai@gmail.com',
            'pooja.patel@gmail.com', 'vikas.mehta@eduhub.in', 'sneha.shah@gmail.com',
            'rahul.joshi@gmail.com', 'priya.singh@gmail.com', 'karan.mehta@studio.com',
            'sunita.sharma@gmail.com', 'rohit.verma@techsolutions.in', 'raj.malhotra@gmail.com',
        ];
        $demoIds = Conversation::where('seller_id', $seller->id)
            ->whereIn('customer_email', $demoEmails)
            ->pluck('id');
        if ($demoIds->isNotEmpty()) {
            Message::whereIn('conversation_id', $demoIds)->delete();
            Conversation::whereIn('id', $demoIds)->delete();
        }

        $tab = $request->query('tab', 'all');
        $search = trim((string) $request->query('search', ''));

        $allSellerConversations = Conversation::where('seller_id', $seller->id)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        // Build unified customer profiles (conversations + real order buyers)
        $profileMap = [];
        foreach ($allSellerConversations as $c) {
            $eKey = strtolower(trim((string) ($c->customer_email ?? '')));
            $key = $eKey !== '' ? $eKey : 'conv:' . $c->id;
            $profileMap[$key] = [
                'name'            => $c->customer_name ?: 'Customer',
                'email'           => $c->customer_email ?: '',
                'phone'           => $c->customer_phone ?: '',
                'city'            => $c->customer_city ?: '',
                'avatar_url'      => ChatAttachmentHelper::resolveAvatarUrl($c->customer_avatar),
                'initials'        => ChatAttachmentHelper::initials($c->customer_name),
                'subject'         => $c->subject_title ?: 'Direct Message',
                'last_snippet'    => ChatAttachmentHelper::plainSnippet($c->last_message, 60),
                'conversation_id' => $c->id,
                'orders_count'    => 0,
                'online'          => ($c->customer_online_status === 'Online'),
                'sort_ts'         => ($c->last_message_at ?? $c->created_at)?->timestamp ?? 0,
            ];
        }

        if (Schema::hasTable('orders')) {
            try {
                $ordersForProfiles = Order::where('seller_id', $seller->id)
                    ->whereNotIn('customer_email', $demoEmails)
                    ->latest('placed_at')
                    ->latest('id')
                    ->get();
                foreach ($ordersForProfiles as $ord) {
                    $eKey = strtolower(trim((string) ($ord->customer_email ?? '')));
                    $key = $eKey !== '' ? $eKey : 'name:' . strtolower(trim((string) ($ord->customer_name ?? 'customer')));
                    if (!isset($profileMap[$key])) {
                        $matchedUser = $eKey !== '' ? User::whereRaw('LOWER(TRIM(email)) = ?', [$eKey])->first() : null;
                        $profileMap[$key] = [
                            'name'            => $ord->customer_name ?: ($matchedUser?->name ?: 'Customer'),
                            'email'           => $ord->customer_email ?: '',
                            'phone'           => $ord->customer_phone ?: ($matchedUser?->phone ?: ''),
                            'city'            => $ord->customer_city ?: ($matchedUser?->city ?: ''),
                            'avatar_url'      => ChatAttachmentHelper::resolveAvatarUrl($matchedUser?->avatar),
                            'initials'        => ChatAttachmentHelper::initials($ord->customer_name ?: ($matchedUser?->name ?: 'Customer')),
                            'subject'         => $ord->item_title ?: 'Purchased Item',
                            'last_snippet'    => 'Ordered: ' . ($ord->item_title ?: 'Store item'),
                            'conversation_id' => null,
                            'orders_count'    => 1,
                            'online'          => true,
                            'sort_ts'         => ($ord->placed_at ?? $ord->created_at)?->timestamp ?? 0,
                        ];
                    } else {
                        $profileMap[$key]['orders_count']++;
                        if (empty($profileMap[$key]['phone']) && !empty($ord->customer_phone)) {
                            $profileMap[$key]['phone'] = $ord->customer_phone;
                        }
                        if (empty($profileMap[$key]['city']) && !empty($ord->customer_city)) {
                            $profileMap[$key]['city'] = $ord->customer_city;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $customerProfiles = collect(array_values($profileMap))
            ->sortByDesc('sort_ts')
            ->values();

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $customerProfiles = $customerProfiles->filter(function ($p) use ($needle) {
                return str_contains(mb_strtolower($p['name'] . ' ' . $p['email'] . ' ' . $p['subject']), $needle);
            })->values();
        }

        $counts = [
            'all'       => $allSellerConversations->count(),
            'orders'    => $allSellerConversations->where('category', 'orders')->count(),
            'inquiries' => $allSellerConversations->where('category', 'inquiries')->count(),
            'support'   => $allSellerConversations->where('category', 'support')->count(),
            'profiles'  => $customerProfiles->count(),
            'unread'    => (int) $allSellerConversations->sum('unread_count'),
        ];

        $query = Conversation::where('seller_id', $seller->id);

        if ($tab === 'orders') {
            $query->where('category', 'orders');
        } elseif ($tab === 'inquiries') {
            $query->where('category', 'inquiries');
        } elseif ($tab === 'support') {
            $query->where('category', 'support');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('subject_title', 'like', "%{$search}%")
                  ->orWhere('last_message', 'like', "%{$search}%");
            });
        }

        $conversations = $query->orderByDesc('last_message_at')
                               ->orderByDesc('id')
                               ->get();

        if ($activeConversationId) {
            $activeConversation = Conversation::where('seller_id', $seller->id)
                ->where('id', $activeConversationId)
                ->first()
                ?? $conversations->first();
        } else {
            $activeConversation = $conversations->first();
        }

        if ($activeConversation) {
            if (($activeConversation->unread_count ?? 0) > 0) {
                $activeConversation->update(['unread_count' => 0]);
                $conversations->where('id', $activeConversation->id)->each(fn($c) => $c->unread_count = 0);
            }
            Message::where('conversation_id', $activeConversation->id)
                ->where('sender_type', '!=', 'seller')
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        $messages = $activeConversation ? $activeConversation->messages()->get() : collect();

        $customerStats = ['orders_count' => 0, 'total_spent' => 0.0, 'latest_order' => null];
        if ($activeConversation && !empty($activeConversation->customer_email)) {
            try {
                $customerOrdersQuery = Order::where('seller_id', $seller->id)
                    ->whereRaw('LOWER(TRIM(customer_email)) = ?', [strtolower(trim((string) $activeConversation->customer_email))])
                    ->where('status', '!=', 'cancelled');
                $customerStats['orders_count'] = (int) $customerOrdersQuery->count();
                $customerStats['total_spent'] = (float) $customerOrdersQuery->sum('amount');
                $customerStats['latest_order'] = $customerOrdersQuery->latest('placed_at')->first();
            } catch (\Throwable $e) {
            }
        }

        $sellerCoupons = collect();
        if (Schema::hasTable('discount_coupons')) {
            try {
                $sellerCoupons = DiscountCoupon::where('seller_id', $seller->id)->active()->latest('id')->get();
            } catch (\Throwable $e) {
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'conversations'      => $conversations,
                'customerProfiles'   => $customerProfiles,
                'activeConversation' => $activeConversation,
                'messages'           => $messages,
                'counts'             => $counts,
                'customerStats'      => $customerStats,
            ]);
        }

        return view('seller.messages.index', [
            'seller'             => $seller,
            'conversations'      => $conversations,
            'customerProfiles'   => $customerProfiles,
            'activeConversation' => $activeConversation,
            'messages'           => $messages,
            'currentTab'         => $tab,
            'counts'             => $counts,
            'search'             => $search,
            'customerStats'      => $customerStats,
            'sellerCoupons'      => $sellerCoupons,
        ]);
    }

    /**
     * Click any customer profile and directly open (or create) their message thread.
     */
    public function openCustomerChat(Request $request): RedirectResponse
    {
        $seller = $this->getEffectiveSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $conv = self::findOrCreateCustomerConversation($seller, [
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

    /**
     * Send a new message (text and/or PDF, document, or image attachment) in a conversation.
     */
    public function send(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $request->validate([
            'message'    => 'nullable|string|max:5000|required_without:attachment',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,txt,jpg,jpeg,png,webp,gif|max:15360',
        ]);

        $user = Auth::user();
        $seller = $this->getEffectiveSeller();
        if (!$seller || ($conversation->seller_id !== $seller->id && !($user && $user->isSuperAdmin()))) {
            abort(403, 'Unauthorized conversation action.');
        }

        $attachmentUrl = null;
        $attachmentType = null;
        $origFileName = null;

        if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
            $stored = ChatAttachmentHelper::storeAttachment($request->file('attachment'));
            $attachmentUrl = $stored['url'];
            $attachmentType = $stored['type'];
            $origFileName = $stored['original_name'];
        }

        $messageText = trim((string) $request->input('message', ''));
        if ($messageText === '' && $origFileName !== null) {
            $messageText = $attachmentType === 'image'
                ? 'Shared an image: ' . $origFileName
                : 'Shared attachment: ' . $origFileName;
        }

        $actingSeller = $conversation->seller ?? $seller;
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_type'     => 'seller',
            'sender_id'       => $actingSeller->id,
            'sender_name'     => $actingSeller->store_name ?: ($actingSeller->user?->name ?: 'Seller'),
            'message'         => $messageText,
            'attachment_url'  => $attachmentUrl,
            'attachment_type' => $attachmentType,
            'is_read'         => true,
        ]);

        $snippetText = $messageText !== '' ? $messageText : ('[' . ucfirst($attachmentType ?: 'File') . '] ' . $origFileName);
        $conversation->update([
            'last_message'    => $snippetText,
            'last_message_at' => now(),
            'total_messages'  => $conversation->messages()->count(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => $message,
                'conversation' => $conversation->fresh(),
            ]);
        }

        return redirect()->route('seller.messages.index', [
            'conversation_id' => $conversation->id,
            'tab'             => $request->input('tab', 'all'),
        ])->with('success', 'Message sent successfully.');
    }

    /**
     * Trigger a quick action (Send Brochure/PDF, Share Coupon, Custom Offer, Order Status).
     */
    public function quickAction(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $request->validate([
            'action'         => 'required|string|in:brochure,coupon,custom_offer,order_status',
            'attachment'     => 'nullable|file|mimes:pdf,doc,docx|max:15360',
            'coupon_code'    => 'nullable|string|max:50',
            'discount_label' => 'nullable|string|max:60',
            'coupon_note'    => 'nullable|string|max:500',
            'offer_title'    => 'nullable|string|max:200',
            'offer_price'    => 'nullable|numeric|min:0',
            'regular_price'  => 'nullable|numeric|min:0',
            'offer_notes'    => 'nullable|string|max:800',
        ]);

        $user = Auth::user();
        $seller = $this->getEffectiveSeller();
        if (!$seller || ($conversation->seller_id !== $seller->id && !($user && $user->isSuperAdmin()))) {
            abort(403, 'Unauthorized quick action.');
        }
        $actingSeller = $conversation->seller ?? $seller;

        $action = $request->action;
        $content = '';
        $attachmentUrl = null;
        $attachmentType = null;

        switch ($action) {
            case 'brochure':
                if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
                    $stored = ChatAttachmentHelper::storeAttachment($request->file('attachment'));
                    $attachmentUrl = $stored['url'];
                    $attachmentType = $stored['type'];
                    $content = "Course Brochure & Syllabus Shared\nAttached document: " . $stored['original_name'] . "\nIncludes complete curriculum details, schedule, and guidance for " . $conversation->subject_title . '.';
                } else {
                    $attachmentUrl = route('messages.brochure.download', $conversation->id, false);
                    $attachmentType = 'pdf';
                    $content = "Course Brochure & Syllabus Shared\nHere is the complete syllabus and curriculum guide for " . $conversation->subject_title . ".\nIncludes syllabus, batch schedules, certification details, and faculty background.";
                }
                break;

            case 'coupon':
                $code = strtoupper(trim((string) $request->input('coupon_code', 'DIGITAL10'))) ?: 'DIGITAL10';
                $discLabel = trim((string) $request->input('discount_label', '10% OFF')) ?: '10% OFF';
                $note = trim((string) $request->input('coupon_note', 'Valid for the next 48 hours!'));
                $content = "Special Discount Coupon Shared\nUse coupon code " . $code . " to get " . $discLabel . " during checkout on " . $conversation->subject_title . ".\n" . $note;
                $attachmentType = 'coupon';
                break;

            case 'custom_offer':
                $offerTitle = trim((string) $request->input('offer_title', $conversation->subject_title)) ?: $conversation->subject_title;
                $offerPrice = $request->filled('offer_price') ? number_format((float) $request->input('offer_price')) : '2,699';
                $regularPrice = $request->filled('regular_price') ? number_format((float) $request->input('regular_price')) : '2,999';
                $offerNotes = trim((string) $request->input('offer_notes', 'Includes full access and 1-on-1 mentorship guidance.'));
                $content = "Custom Offer Created\nSpecial offer for " . $offerTitle . ": ₹" . $offerPrice . " (Regular ₹" . $regularPrice . ").\n" . $offerNotes;
                $attachmentType = 'offer';
                break;

            case 'order_status':
                $latestOrder = Order::where('seller_id', $actingSeller->id)
                    ->whereRaw('LOWER(TRIM(customer_email)) = ?', [strtolower(trim((string) $conversation->customer_email))])
                    ->latest('placed_at')
                    ->first();
                if ($latestOrder) {
                    $content = "Order Status Update (" . $latestOrder->order_number . ")\nItem: " . ($latestOrder->item_title ?: $conversation->subject_title) . "\nCurrent Status: " . ucfirst((string) $latestOrder->status) . " | Amount: ₹" . number_format((float) $latestOrder->amount, 2);
                } else {
                    $content = "Order Status Update\nYour inquiry for " . $conversation->subject_title . " is active. Let us know if you need enrollment assistance!";
                }
                $attachmentType = 'order';
                break;
        }

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_type'     => 'seller',
            'sender_id'       => $actingSeller->id,
            'sender_name'     => $actingSeller->store_name ?: ($actingSeller->user?->name ?: 'Seller'),
            'message'         => $content,
            'attachment_url'  => $attachmentUrl,
            'attachment_type' => $attachmentType,
            'is_read'         => true,
        ]);

        $conversation->update([
            'last_message'    => ChatAttachmentHelper::plainSnippet($content, 120),
            'last_message_at' => now(),
            'total_messages'  => $conversation->messages()->count(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return back()->with('success', 'Action sent to conversation!');
    }

    /**
     * Download a dynamically generated Course / Store Brochure PDF for the given conversation.
     */
    public function downloadBrochure(Conversation $conversation): Response
    {
        /** @var \App\Models\User|null $sellerUser */
        $sellerUser = Auth::guard('seller')->user();
        /** @var \App\Models\User|null $webUser */
        $webUser = Auth::guard('web')->user();
        /** @var \App\Models\User|null $adminUser */
        $adminUser = Auth::guard('admin')->user();

        $candidates = array_filter([$sellerUser, $webUser, $adminUser]);
        if (empty($candidates)) {
            abort(403);
        }

        $isAuthorized = false;
        foreach ($candidates as $user) {
            if (
                $user->isSuperAdmin()
                || ($user->seller && (int) $user->seller->id === (int) $conversation->seller_id)
                || (!empty($user->email) && strtolower(trim($user->email)) === strtolower(trim((string) $conversation->customer_email)))
                || (!empty($user->phone) && trim($user->phone) === trim((string) $conversation->customer_phone))
            ) {
                $isAuthorized = true;
                break;
            }
        }

        if (!$isAuthorized) {
            abort(403, 'Unauthorized brochure access.');
        }

        $seller = $conversation->seller;
        $storeName = $seller?->businessDetail?->business_name ?: ($seller?->store_name ?: 'Digital Class Educator');
        $cleanSubject = trim((string) preg_replace('/^Inquiry for\s+/i', '', (string) $conversation->subject_title));

        $course = Course::where('seller_id', $conversation->seller_id)
            ->when($cleanSubject !== '', fn($q) => $q->whereRaw('LOWER(TRIM(title)) LIKE ?', ['%' . strtolower($cleanSubject) . '%']))
            ->first();

        $lines = [
            'Offered by: ' . $storeName,
            'Prepared for: ' . ($conversation->customer_name ?: 'Student'),
            'Date: ' . now()->format('d M Y'),
            '-----------------------------------------------------------------',
            'Course / Program: ' . ($course?->title ?: $conversation->subject_title),
        ];

        if ($course) {
            $lines[] = 'Category: ' . ($course->category ?: 'General') . ' | Level: ' . ($course->level ?: 'All Levels');
            if ($course->is_free) {
                $lines[] = 'Fee: Free Enrollment';
            } else {
                $effPrice = $course->discount_price ?: $course->price;
                $lines[] = 'Course Fee: INR ' . number_format((float) $effPrice, 2);
            }
            if (!empty($course->short_description)) {
                $lines[] = 'Overview: ' . strip_tags((string) $course->short_description);
            }
            if ($course->contents()->exists()) {
                $lines[] = 'Curriculum Highlights:';
                foreach ($course->contents()->limit(10)->get() as $idx => $item) {
                    $lines[] = '  ' . ($idx + 1) . '. ' . ($item->lecture_title ?: $item->section_title);
                }
            }
        } else {
            $lines[] = 'Includes live batch guidance, structured study material, and doubt support.';
        }

        $lines[] = '-----------------------------------------------------------------';
        $lines[] = 'Digital Class World Marketplace - Direct Educator Brochure';

        $pdfBytes = ChatAttachmentHelper::buildBrochurePdf(
            $storeName . ' - Course Brochure',
            $lines
        );

        $safeSlug = Str::slug($cleanSubject ?: 'course-curriculum-brochure') ?: 'course-curriculum-brochure';

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $safeSlug . '-brochure.pdf"',
        ]);
    }

    /**
     * Update conversation status actions (mark unread, resolve, archive, report).
     */
    public function updateStatus(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $request->validate([
            'action' => 'required|string|in:unread,resolve,archive,active,report',
        ]);

        $user = Auth::user();
        $seller = $this->getEffectiveSeller();
        if (!$seller || ($conversation->seller_id !== $seller->id && !($user && $user->isSuperAdmin()))) {
            abort(403, 'Unauthorized status update.');
        }

        $msg = 'Conversation updated.';
        switch ($request->action) {
            case 'unread':
                $conversation->update(['unread_count' => max(1, (int) $conversation->unread_count)]);
                $msg = 'Marked conversation as unread.';
                break;
            case 'resolve':
                $conversation->update(['status' => 'Resolved']);
                $msg = 'Conversation marked as Resolved.';
                break;
            case 'archive':
                $conversation->update(['status' => 'Archived']);
                $msg = 'Conversation archived.';
                break;
            case 'active':
                $conversation->update(['status' => 'Active']);
                $msg = 'Conversation restored to Active.';
                break;
            case 'report':
                $conversation->update(['status' => 'Reported']);
                $msg = 'Conversation flagged for Super Admin review.';
                break;
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'status' => $conversation->status]);
        }

        return back()->with('success', $msg);
    }
}
