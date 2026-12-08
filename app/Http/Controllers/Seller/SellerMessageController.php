<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            // Allow Super Admin (or its impersonated/effective view) to open any seller's conversation link directly
            if ($requestedConv && ($requestedConv->seller_id === $seller->id || ($user && $user->isSuperAdmin()))) {
                if ($requestedConv->seller_id !== $seller->id && $requestedConv->seller) {
                    $seller = $requestedConv->seller;
                }
            }
        }

        // Remove any legacy demo conversations seeded from ChatMessagesSeeder for the resolved seller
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
        $search = $request->query('search');

        $counts = [
            'all'       => Conversation::where('seller_id', $seller->id)->count(),
            'orders'    => Conversation::where('seller_id', $seller->id)->where('category', 'orders')->count(),
            'inquiries' => Conversation::where('seller_id', $seller->id)->where('category', 'inquiries')->count(),
            'support'   => Conversation::where('seller_id', $seller->id)->where('category', 'support')->count(),
            'unread'    => (int) Conversation::where('seller_id', $seller->id)->sum('unread_count'),
        ];

        $query = Conversation::where('seller_id', $seller->id);

        if ($tab === 'orders') {
            $query->where('category', 'orders');
        } elseif ($tab === 'inquiries') {
            $query->where('category', 'inquiries');
        } elseif ($tab === 'support') {
            $query->where('category', 'support');
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('subject_title', 'like', "%{$search}%")
                  ->orWhere('last_message', 'like', "%{$search}%");
            });
        }

        // Order strictly by latest activity cleanly (no hardcoded demo ordering)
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
                // Keep collection instance in sync as well
                $conversations->where('id', $activeConversation->id)->each(fn($c) => $c->unread_count = 0);
            }
            Message::where('conversation_id', $activeConversation->id)
                ->where('sender_type', '!=', 'seller')
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        $messages = $activeConversation ? $activeConversation->messages()->get() : collect();

        $customerStats = ['orders_count' => 0, 'total_spent' => 0.0];
        if ($activeConversation && !empty($activeConversation->customer_email)) {
            try {
                $customerOrdersQuery = Order::where('seller_id', $seller->id)
                    ->where('customer_email', $activeConversation->customer_email)
                    ->where('status', '!=', 'cancelled');
                $customerStats['orders_count'] = (int) $customerOrdersQuery->count();
                $customerStats['total_spent'] = (float) $customerOrdersQuery->sum('amount');
            } catch (\Throwable $e) {}
        }

        if ($request->wantsJson()) {
            return response()->json([
                'conversations'      => $conversations,
                'activeConversation' => $activeConversation,
                'messages'           => $messages,
                'counts'             => $counts,
                'customerStats'      => $customerStats,
            ]);
        }

        return view('seller.messages.index', [
            'seller'             => $seller,
            'conversations'      => $conversations,
            'activeConversation' => $activeConversation,
            'messages'           => $messages,
            'currentTab'         => $tab,
            'counts'             => $counts,
            'search'             => $search,
            'customerStats'      => $customerStats,
        ]);
    }

    /**
     * Send a new message in a conversation.
     */
    public function send(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        $user = Auth::user();
        $seller = $this->getEffectiveSeller();
        if (!$seller || ($conversation->seller_id !== $seller->id && !($user && $user->isSuperAdmin()))) {
            abort(403, 'Unauthorized conversation action.');
        }

        $actingSeller = $conversation->seller ?? $seller;
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'seller',
            'sender_id' => $actingSeller->id,
            'sender_name' => $actingSeller->store_name ?: ($actingSeller->user?->name ?: 'Seller'),
            'message' => $request->message,
            'is_read' => true,
        ]);

        $conversation->update([
            'last_message' => $request->message,
            'last_message_at' => now(),
            'total_messages' => $conversation->messages()->count(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'conversation' => $conversation->fresh(),
            ]);
        }

        return redirect()->route('seller.messages.index', [
            'conversation_id' => $conversation->id,
            'tab' => $request->input('tab', 'all'),
        ])->with('success', 'Message sent successfully.');
    }

    /**
     * Trigger a quick action (Send Brochure, Share Coupon, etc.).
     */
    public function quickAction(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $request->validate([
            'action' => 'required|string|in:brochure,coupon,custom_offer,order_status',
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
                $content = "📄 **Course Brochure & Syllabus Shared**\nHere is the complete syllabus and curriculum guide for **" . $conversation->subject_title . "**.\nIncludes syllabus, batch schedules, certification details, and faculty background.";
                $attachmentUrl = '/assets/brochures/course-syllabus.pdf';
                $attachmentType = 'pdf';
                break;
            case 'coupon':
                $content = "🏷️ **Special Discount Coupon!**\nUse coupon code **DIGITAL10** to get an instant **10% OFF** during checkout on **" . $conversation->subject_title . "**.\nValid for the next 48 hours only!";
                $attachmentType = 'coupon';
                break;
            case 'custom_offer':
                $content = "🎁 **Custom Offer Created!**\nSpecial bundle package for **" . $conversation->subject_title . "** + 1-on-1 mentorship session for ₹2,699 (Regular ₹2,999).\nClick to accept and proceed to secure checkout.";
                $attachmentType = 'offer';
                break;
            case 'order_status':
                $content = "📦 **Order Status Update**\nYour order for **" . $conversation->subject_title . "** is active and in progress. Access keys and download links are ready in your account.";
                $attachmentType = 'order';
                break;
        }

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'seller',
            'sender_id' => $actingSeller->id,
            'sender_name' => $actingSeller->store_name ?: ($actingSeller->user?->name ?: 'Seller'),
            'message' => $content,
            'attachment_url' => $attachmentUrl,
            'attachment_type' => $attachmentType,
            'is_read' => true,
        ]);

        $conversation->update([
            'last_message' => $content,
            'last_message_at' => now(),
            'total_messages' => $conversation->messages()->count(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return back()->with('success', 'Action completed.');
    }
}

