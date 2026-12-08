@extends('seller.layouts.seller')

@section('title', 'Messages - Seller Dashboard')

@section('styles')
<style>
    .chat-container-layout {
        display: grid;
        grid-template-columns: 330px 1fr 310px;
        gap: 1.25rem;
        height: calc(100vh - 165px);
        min-height: 660px;
    }

    @media (max-width: 1200px) {
        .chat-container-layout {
            grid-template-columns: 300px 1fr;
        }
        .chat-info-column {
            display: none;
        }
    }

    @media (max-width: 900px) {
        .chat-container-layout {
            grid-template-columns: 1fr;
            height: auto;
        }
        .chat-sidebar-column {
            max-height: 360px;
        }
    }

    /* Col 1: Sidebar Contacts & Profiles */
    .chat-sidebar-column {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
    }

    .chat-tabs-bar {
        padding: 0.75rem 0.75rem 0.5rem;
        display: flex;
        gap: 0.3rem;
        border-bottom: 1px solid #f1f5f9;
        overflow-x: auto;
    }

    .chat-tab-pill {
        border: none;
        background: transparent;
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.35rem 0.65rem;
        border-radius: 20px;
        white-space: nowrap;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s;
    }
    .chat-tab-pill:hover {
        background: #f1f5f9;
        color: #1e293b;
    }
    .chat-tab-pill.active {
        background: #0066ff;
        color: #ffffff;
    }

    .conversation-list-scroll {
        flex: 1;
        overflow-y: auto;
    }

    .conversation-card-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.85rem 1rem;
        border-bottom: 1px solid #f8fafc;
        cursor: pointer;
        text-decoration: none;
        color: inherit;
        position: relative;
        transition: background-color 0.15s;
    }
    .conversation-card-item:hover {
        background-color: #f8fafc;
    }
    .conversation-card-item.active {
        background-color: #f0fdf4;
        border-left: 3px solid #10b981;
    }

    .conv-avatar-wrap {
        position: relative;
        flex-shrink: 0;
        width: 44px;
        height: 44px;
    }
    .conv-avatar-img {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        display: block;
    }
    .conv-avatar-fallback {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0066ff, #3b82f6);
        color: #ffffff;
        font-weight: 700;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .conv-online-dot {
        position: absolute;
        bottom: 1px;
        right: 1px;
        width: 10px;
        height: 10px;
        background-color: #10b981;
        border: 2px solid #ffffff;
        border-radius: 50%;
    }

    .conv-info {
        flex: 1;
        min-width: 0;
    }
    .conv-header-line {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2px;
        gap: 6px;
    }
    .conv-customer-name {
        font-weight: 700;
        font-size: 0.875rem;
        color: #0f172a;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .conv-time {
        font-size: 0.72rem;
        color: #64748b;
        flex-shrink: 0;
    }
    .conversation-card-item.active .conv-time {
        color: #10b981;
        font-weight: 600;
    }
    .conv-snippet {
        font-size: 0.775rem;
        color: #64748b;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .conv-unread-badge {
        font-size: 0.65rem;
        background-color: #ef4444;
        color: #ffffff;
        font-weight: 700;
        border-radius: 999px;
        padding: 0.15rem 0.45rem;
        margin-left: 0.35rem;
    }

    /* Col 2: Chat Main Box */
    .chat-main-column {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        position: relative;
    }

    .chat-header-bar {
        padding: 0.85rem 1.25rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #ffffff;
    }

    .chat-header-subject-thumb {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        object-fit: cover;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .chat-header-status-dot {
        width: 8px;
        height: 8px;
        background: #10b981;
        border-radius: 50%;
        display: inline-block;
        margin-right: 4px;
    }

    .chat-messages-area {
        flex: 1;
        overflow-y: auto;
        padding: 1.25rem 1.5rem;
        background-color: #f8fafc;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .chat-date-divider {
        text-align: center;
        margin: 0.25rem 0;
        position: relative;
    }
    .chat-date-pill {
        display: inline-block;
        background: #e2e8f0;
        color: #64748b;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.2rem 0.75rem;
        border-radius: 20px;
    }

    .chat-msg-row-outgoing {
        display: flex;
        justify-content: flex-end;
        align-items: flex-end;
        gap: 0.5rem;
    }
    .chat-bubble-outgoing {
        max-width: 68%;
        background-color: #0066ff;
        color: #ffffff;
        padding: 0.75rem 1rem;
        border-radius: 16px 16px 4px 16px;
        font-size: 0.85rem;
        line-height: 1.45;
        box-shadow: 0 2px 6px rgba(0, 102, 255, 0.15);
    }
    .chat-bubble-outgoing .chat-meta {
        font-size: 0.68rem;
        color: rgba(255, 255, 255, 0.78);
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 4px;
        margin-top: 6px;
    }

    .chat-msg-row-incoming {
        display: flex;
        justify-content: flex-start;
        align-items: flex-start;
        gap: 0.65rem;
    }
    .chat-msg-incoming-avatar-wrap {
        width: 32px;
        height: 32px;
        flex-shrink: 0;
        margin-top: 2px;
    }
    .chat-msg-incoming-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
        display: block;
    }
    .chat-bubble-incoming {
        max-width: 68%;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        color: #1e293b;
        padding: 0.75rem 1rem;
        border-radius: 16px 16px 16px 4px;
        font-size: 0.85rem;
        line-height: 1.45;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .chat-bubble-incoming .chat-meta {
        font-size: 0.68rem;
        color: #94a3b8;
        display: flex;
        align-items: center;
        margin-top: 6px;
    }

    .chat-bubble-admin {
        max-width: 78%;
        background-color: #fef2f2;
        border: 1px dashed #ef4444;
        color: #991b1b;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        font-size: 0.825rem;
        margin: 0.5rem auto;
        text-align: center;
    }

    .chat-attachment-file-card {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.55rem 0.75rem;
        border-radius: 10px;
        text-decoration: none;
        margin-top: 0.5rem;
        transition: opacity 0.15s;
    }
    .chat-attachment-file-card:hover {
        opacity: 0.9;
    }
    .chat-bubble-outgoing .chat-attachment-file-card {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.28);
    }
    .chat-bubble-incoming .chat-attachment-file-card,
    .chat-bubble-admin .chat-attachment-file-card {
        background: #f1f5f9;
        color: #0f172a;
        border: 1px solid #e2e8f0;
    }

    .chat-attachment-img-wrap {
        margin-top: 0.5rem;
        border-radius: 10px;
        overflow: hidden;
        position: relative;
        max-width: 260px;
    }
    .chat-attachment-img-wrap img {
        display: block;
        width: 100%;
        max-height: 220px;
        object-fit: cover;
        cursor: pointer;
    }

    .chat-attachment-preview-bar {
        padding: 0.55rem 1rem;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .emoji-picker-popover {
        position: absolute;
        bottom: 70px;
        right: 95px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.5rem;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 4px;
        z-index: 40;
    }
    .emoji-pick-btn {
        border: none;
        background: transparent;
        font-size: 1.15rem;
        padding: 0.3rem;
        border-radius: 8px;
        cursor: pointer;
    }
    .emoji-pick-btn:hover {
        background: #f1f5f9;
    }

    .chat-input-bar {
        padding: 0.75rem 1rem;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .chat-input-control {
        border: 1px solid #e2e8f0;
        border-radius: 24px;
        padding: 0.55rem 1.15rem;
        font-size: 0.875rem;
        flex: 1;
        background: #f8fafc;
        outline: none;
        transition: all 0.2s;
    }
    .chat-input-control:focus {
        background: #ffffff;
        border-color: #0066ff;
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
    }

    .chat-icon-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 1rem;
    }
    .chat-icon-btn:hover {
        background: #f1f5f9;
        color: #1e293b;
    }

    .chat-send-btn {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #0066ff;
        color: #ffffff;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        cursor: pointer;
        transition: transform 0.15s, background-color 0.2s;
        box-shadow: 0 2px 8px rgba(0, 102, 255, 0.3);
    }
    .chat-send-btn:hover {
        background: #0052cc;
        transform: scale(1.04);
    }

    /* Col 3: Customer Details & Info */
    .chat-info-column {
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .chat-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 1.15rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
    }

    .quick-action-btn {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.55rem 0.75rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        color: #334155;
        font-size: 0.8rem;
        font-weight: 500;
        margin-bottom: 0.5rem;
        cursor: pointer;
        text-align: left;
        transition: all 0.2s;
        text-decoration: none;
    }
    .quick-action-btn:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #0f172a;
    }
</style>
@endsection

@section('content')
@php
    $activeAvatarUrl = $activeConversation ? \App\Support\ChatAttachmentHelper::resolveAvatarUrl($activeConversation->customer_avatar) : null;
    $activeInitials = $activeConversation ? \App\Support\ChatAttachmentHelper::initials($activeConversation->customer_name) : 'U';
@endphp
<div class="position-relative">
    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1" style="letter-spacing: -0.02em;">Messages</h1>
            <p class="text-secondary small mb-0">Chat with customers, share PDF brochures or images, and click any profile to open their chat directly.</p>
        </div>
        @if(session('success'))
            <div class="alert alert-success py-1 px-3 mb-0 small rounded-pill shadow-sm">
                <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger py-1 px-3 mb-0 small rounded-pill shadow-sm">
                <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
            </div>
        @endif
    </div>

    <!-- 3-Column Interactive Messenger Layout -->
    <div class="chat-container-layout">

        <!-- ================= COLUMN 1: PROFILES & CONVERSATION LIST ================= -->
        <div class="chat-sidebar-column">
            <!-- Tabs Bar -->
            <div class="chat-tabs-bar">
                <a href="{{ route('seller.messages.index', ['tab' => 'all']) }}"
                   class="chat-tab-pill {{ $currentTab === 'all' ? 'active' : '' }}">
                    All ({{ $counts['all'] }})
                </a>
                <a href="{{ route('seller.messages.index', ['tab' => 'profiles']) }}"
                   class="chat-tab-pill {{ $currentTab === 'profiles' ? 'active' : '' }}">
                    Profiles ({{ $counts['profiles'] ?? 0 }})
                </a>
                <a href="{{ route('seller.messages.index', ['tab' => 'orders']) }}"
                   class="chat-tab-pill {{ $currentTab === 'orders' ? 'active' : '' }}">
                    Orders ({{ $counts['orders'] }})
                </a>
                <a href="{{ route('seller.messages.index', ['tab' => 'inquiries']) }}"
                   class="chat-tab-pill {{ $currentTab === 'inquiries' ? 'active' : '' }}">
                    Inquiries ({{ $counts['inquiries'] }})
                </a>
                <a href="{{ route('seller.messages.index', ['tab' => 'support']) }}"
                   class="chat-tab-pill {{ $currentTab === 'support' ? 'active' : '' }}">
                    Support ({{ $counts['support'] }})
                </a>
            </div>

            <!-- Sidebar Quick Search -->
            <div class="p-2 border-bottom bg-light">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="sidebarProfileSearch" class="form-control border-start-0" placeholder="Search name or course..." value="{{ $search }}" oninput="filterSidebarProfiles()">
                </div>
            </div>

            <!-- Scroll List -->
            <div class="conversation-list-scroll" id="sidebarContactsContainer">
                @if($currentTab === 'profiles')
                    @forelse($customerProfiles as $prof)
                        @php
                            $profActive = ($activeConversation && !empty($prof['conversation_id']) && $activeConversation->id === $prof['conversation_id']);
                            $openUrl = !empty($prof['conversation_id'])
                                ? route('seller.messages.index', ['conversation_id' => $prof['conversation_id'], 'tab' => 'all'])
                                : route('seller.messages.open-customer', [
                                    'name'    => $prof['name'],
                                    'email'   => $prof['email'],
                                    'phone'   => $prof['phone'],
                                    'city'    => $prof['city'],
                                    'subject' => $prof['subject'],
                                ]);
                        @endphp
                        <a href="{{ $openUrl }}"
                           class="conversation-card-item sidebar-filterable-row {{ $profActive ? 'active' : '' }}"
                           data-filter-text="{{ strtolower($prof['name'] . ' ' . $prof['email'] . ' ' . $prof['subject']) }}">
                            <div class="conv-avatar-wrap">
                                @if(!empty($prof['avatar_url']))
                                    <img src="{{ $prof['avatar_url'] }}" alt="{{ $prof['name'] }}" class="conv-avatar-img"
                                         onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                    <div class="conv-avatar-fallback d-none">{{ $prof['initials'] }}</div>
                                @else
                                    <div class="conv-avatar-fallback">{{ $prof['initials'] }}</div>
                                @endif
                                @if(!empty($prof['online']))
                                    <span class="conv-online-dot"></span>
                                @endif
                            </div>
                            <div class="conv-info">
                                <div class="conv-header-line">
                                    <h6 class="conv-customer-name">{{ $prof['name'] }}</h6>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.65rem;">
                                        {{ $prof['orders_count'] > 0 ? ($prof['orders_count'] . ' orders') : 'Message' }}
                                    </span>
                                </div>
                                <p class="conv-snippet fw-medium text-dark">{{ $prof['subject'] }}</p>
                                <p class="conv-snippet">{{ $prof['email'] ?: ($prof['last_snippet'] ?: 'Click to open chat') }}</p>
                            </div>
                        </a>
                    @empty
                        <div class="p-4 text-center text-secondary small">
                            <i class="fa-solid fa-users-slash fs-3 mb-2 text-muted"></i>
                            <p class="mb-0">No customer profiles yet.</p>
                        </div>
                    @endforelse
                @else
                    @forelse($conversations as $conv)
                        @php
                            $isActive = ($activeConversation && $activeConversation->id === $conv->id);
                            $formattedTime = $conv->last_message_at
                                ? ($conv->last_message_at->isToday() ? $conv->last_message_at->format('g:i A') : ($conv->last_message_at->isYesterday() ? 'Yesterday' : $conv->last_message_at->diffForHumans(null, true) . ' ago'))
                                : 'Recent';
                            $convAvatar = \App\Support\ChatAttachmentHelper::resolveAvatarUrl($conv->customer_avatar);
                            $convInitials = \App\Support\ChatAttachmentHelper::initials($conv->customer_name);
                            $cleanSnippet = \App\Support\ChatAttachmentHelper::plainSnippet($conv->last_message ?: $conv->subject_title, 58);
                        @endphp
                        <a href="{{ route('seller.messages.index', ['conversation_id' => $conv->id, 'tab' => $currentTab]) }}"
                           class="conversation-card-item sidebar-filterable-row {{ $isActive ? 'active' : '' }}"
                           data-filter-text="{{ strtolower($conv->customer_name . ' ' . $conv->subject_title . ' ' . $cleanSnippet) }}">
                            <div class="conv-avatar-wrap">
                                @if($convAvatar)
                                    <img src="{{ $convAvatar }}" alt="{{ $conv->customer_name }}" class="conv-avatar-img"
                                         onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                    <div class="conv-avatar-fallback d-none">{{ $convInitials }}</div>
                                @else
                                    <div class="conv-avatar-fallback">{{ $convInitials }}</div>
                                @endif
                                @if($conv->customer_online_status === 'Online')
                                    <span class="conv-online-dot"></span>
                                @endif
                            </div>
                            <div class="conv-info">
                                <div class="conv-header-line">
                                    <h6 class="conv-customer-name">{{ $conv->customer_name }}</h6>
                                    <span class="conv-time">{{ $formattedTime }}</span>
                                </div>
                                <p class="conv-snippet">{{ $cleanSnippet }}</p>
                            </div>
                            @if($conv->unread_count > 0)
                                <span class="conv-unread-badge">{{ $conv->unread_count }}</span>
                            @endif
                        </a>
                    @empty
                        <div class="p-4 text-center text-secondary small">
                            <i class="fa-solid fa-comment-slash fs-3 mb-2 text-muted"></i>
                            <p class="mb-2">No conversations found in this tab.</p>
                            <a href="{{ route('seller.messages.index', ['tab' => 'profiles']) }}" class="btn btn-sm btn-outline-primary rounded-pill">
                                Browse Profiles ({{ $counts['profiles'] ?? 0 }})
                            </a>
                        </div>
                    @endforelse
                @endif
            </div>

            <div class="p-2 border-top d-flex justify-content-between align-items-center bg-white px-3">
                <a href="{{ route('seller.messages.index', ['tab' => 'profiles']) }}" class="small fw-semibold text-dark text-decoration-none">
                    <i class="fa-regular fa-address-card me-1 text-primary"></i> Customer Profiles
                </a>
                <a href="{{ route('seller.messages.index', ['tab' => 'all']) }}" class="small fw-semibold text-primary text-decoration-none">
                    View All &rarr;
                </a>
            </div>
        </div>

        <!-- ================= COLUMN 2: ACTIVE CHAT AREA ================= -->
        <div class="chat-main-column">
            @if($activeConversation)
                <!-- Chat Top Header -->
                <div class="chat-header-bar">
                    <div class="d-flex align-items-center gap-2">
                        @if($activeConversation->subject_thumbnail && \App\Support\ChatAttachmentHelper::resolveAvatarUrl($activeConversation->subject_thumbnail))
                            <img src="{{ \App\Support\ChatAttachmentHelper::resolveAvatarUrl($activeConversation->subject_thumbnail) }}" alt="Item" class="chat-header-subject-thumb">
                        @else
                            <div class="chat-header-subject-thumb">
                                <i class="fa-solid fa-book-open"></i>
                            </div>
                        @endif
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.95rem; line-height: 1.2;">
                                {{ $activeConversation->customer_name }}
                                <span class="text-muted fw-normal small">&bull; {{ $activeConversation->subject_title }}</span>
                            </div>
                            <div class="text-secondary small d-flex align-items-center gap-2 mt-1">
                                <span>{{ $activeConversation->subject_type ?: 'Direct Message' }}</span>
                                @if($activeConversation->last_message_at)
                                    <span>&bull;</span>
                                    <span class="text-success fw-medium">
                                        <span class="chat-header-status-dot"></span>{{ $activeConversation->status ?: 'Active' }} &bull; {{ $activeConversation->last_message_at->diffForHumans() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border-0 rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-ellipsis-vertical text-secondary"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li>
                                <form method="POST" action="{{ route('seller.messages.status', $activeConversation->id) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="unread">
                                    <button type="submit" class="dropdown-item small"><i class="fa-solid fa-envelope me-2 text-primary"></i> Mark as Unread</button>
                                </form>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('seller.messages.status', $activeConversation->id) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="resolve">
                                    <button type="submit" class="dropdown-item small"><i class="fa-solid fa-circle-check me-2 text-success"></i> Mark as Resolved</button>
                                </form>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('seller.messages.status', $activeConversation->id) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="archive">
                                    <button type="submit" class="dropdown-item small"><i class="fa-solid fa-box-archive me-2 text-secondary"></i> Archive Chat</button>
                                </form>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('seller.messages.status', $activeConversation->id) }}" onsubmit="return confirm('Flag this conversation for Super Admin review?');">
                                    @csrf
                                    <input type="hidden" name="action" value="report">
                                    <button type="submit" class="dropdown-item small text-danger"><i class="fa-solid fa-flag me-2"></i> Report Conversation</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Messages Stream Body -->
                <div class="chat-messages-area" id="chatMessagesArea">
                    <div class="chat-date-divider">
                        <span class="chat-date-pill">
                            {{ $activeConversation->active_since ? $activeConversation->active_since->format('M d, Y') : ($activeConversation->created_at ? $activeConversation->created_at->format('M d, Y') : now()->format('M d, Y')) }}
                        </span>
                    </div>

                    @forelse($messages as $msg)
                        @php
                            $rawUrl = trim((string) ($msg->attachment_url ?? ''));
                            $resolvedAttachmentUrl = $rawUrl;
                            if ($rawUrl === '/assets/brochures/course-syllabus.pdf') {
                                $resolvedAttachmentUrl = route('messages.brochure.download', $activeConversation->id);
                            }
                            $attType = $msg->attachment_type;
                            $attName = \App\Support\ChatAttachmentHelper::attachmentDisplayName($resolvedAttachmentUrl, $attType);
                        @endphp

                        @if($msg->sender_type === 'seller')
                            <div class="chat-msg-row-outgoing">
                                <div class="chat-bubble-outgoing">
                                    <div>{!! \App\Support\ChatAttachmentHelper::formatHtml($msg->message) !!}</div>

                                    @if($attType === 'image' && $resolvedAttachmentUrl !== '')
                                        <div class="chat-attachment-img-wrap">
                                            <img src="{{ $resolvedAttachmentUrl }}" alt="{{ $attName }}" onclick="openImageLightbox('{{ $resolvedAttachmentUrl }}', '{{ e($attName) }}')">
                                        </div>
                                        <a href="{{ $resolvedAttachmentUrl }}" download="{{ $attName }}" class="small text-white-50 text-decoration-none d-inline-block mt-1">
                                            <i class="fa-solid fa-download me-1"></i> Download Image
                                        </a>
                                    @elseif(($attType === 'pdf' || $attType === 'document') && $resolvedAttachmentUrl !== '')
                                        <a href="{{ $resolvedAttachmentUrl }}" target="_blank" download="{{ $attName }}" class="chat-attachment-file-card">
                                            <i class="fa-solid {{ $attType === 'pdf' ? 'fa-file-pdf' : 'fa-file-lines' }} fs-5"></i>
                                            <div class="flex-grow-1 small text-truncate">{{ $attName }}</div>
                                            <i class="fa-solid fa-download"></i>
                                        </a>
                                    @endif

                                    <div class="chat-meta">
                                        <span>{{ $msg->created_at ? $msg->created_at->format('g:i A') : '' }}</span>
                                        <i class="fa-solid fa-check-double ms-1" style="font-size: 0.7rem;"></i>
                                    </div>
                                </div>
                            </div>
                        @elseif($msg->sender_type === 'admin')
                            <div class="chat-bubble-admin">
                                <div class="fw-bold mb-1"><i class="fa-solid fa-shield-halved me-1"></i> {{ $msg->sender_name ?: 'Super Admin' }}</div>
                                <div>{!! \App\Support\ChatAttachmentHelper::formatHtml($msg->message) !!}</div>
                                @if($attType === 'image' && $resolvedAttachmentUrl !== '')
                                    <div class="chat-attachment-img-wrap mx-auto">
                                        <img src="{{ $resolvedAttachmentUrl }}" alt="{{ $attName }}" onclick="openImageLightbox('{{ $resolvedAttachmentUrl }}', '{{ e($attName) }}')">
                                    </div>
                                @elseif($resolvedAttachmentUrl !== '')
                                    <a href="{{ $resolvedAttachmentUrl }}" target="_blank" download="{{ $attName }}" class="chat-attachment-file-card">
                                        <i class="fa-solid fa-file-pdf fs-5 text-danger"></i>
                                        <div class="flex-grow-1 small text-truncate">{{ $attName }}</div>
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                @endif
                                <div class="small text-muted mt-1">{{ $msg->created_at ? $msg->created_at->format('M d, g:i A') : '' }}</div>
                            </div>
                        @else
                            <div class="chat-msg-row-incoming">
                                <div class="chat-msg-incoming-avatar-wrap">
                                    @if($activeAvatarUrl)
                                        <img src="{{ $activeAvatarUrl }}" alt="{{ $activeConversation->customer_name }}" class="chat-msg-incoming-avatar"
                                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                        <div class="conv-avatar-fallback d-none" style="width: 32px; height: 32px; font-size: 0.72rem;">{{ $activeInitials }}</div>
                                    @else
                                        <div class="conv-avatar-fallback" style="width: 32px; height: 32px; font-size: 0.72rem;">{{ $activeInitials }}</div>
                                    @endif
                                </div>
                                <div class="chat-bubble-incoming">
                                    <div>{!! \App\Support\ChatAttachmentHelper::formatHtml($msg->message) !!}</div>

                                    @if($attType === 'image' && $resolvedAttachmentUrl !== '')
                                        <div class="chat-attachment-img-wrap">
                                            <img src="{{ $resolvedAttachmentUrl }}" alt="{{ $attName }}" onclick="openImageLightbox('{{ $resolvedAttachmentUrl }}', '{{ e($attName) }}')">
                                        </div>
                                        <a href="{{ $resolvedAttachmentUrl }}" download="{{ $attName }}" class="small text-primary text-decoration-none d-inline-block mt-1">
                                            <i class="fa-solid fa-download me-1"></i> Download Image
                                        </a>
                                    @elseif(($attType === 'pdf' || $attType === 'document') && $resolvedAttachmentUrl !== '')
                                        <a href="{{ $resolvedAttachmentUrl }}" target="_blank" download="{{ $attName }}" class="chat-attachment-file-card">
                                            <i class="fa-solid {{ $attType === 'pdf' ? 'fa-file-pdf text-danger' : 'fa-file-lines text-primary' }} fs-5"></i>
                                            <div class="flex-grow-1 small text-truncate">{{ $attName }}</div>
                                            <i class="fa-solid fa-download text-primary"></i>
                                        </a>
                                    @endif

                                    <div class="chat-meta">
                                        <span>{{ $msg->created_at ? $msg->created_at->format('g:i A') : '' }}</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="text-center text-muted small py-4">No messages in this conversation yet. Send a message, PDF, or image below.</div>
                    @endforelse
                </div>

                <!-- Attachment Preview Strip -->
                <div class="chat-attachment-preview-bar d-none" id="chatAttachmentPreview">
                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                        <img id="chatPreviewThumb" src="" alt="Preview" class="rounded d-none" style="width: 38px; height: 38px; object-fit: cover;">
                        <div id="chatPreviewDocIcon" class="rounded bg-danger-subtle text-danger d-none align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="fa-solid fa-file-pdf fs-5"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-semibold small text-dark text-truncate" id="chatPreviewName"></div>
                            <div class="text-muted" style="font-size: 0.7rem;" id="chatPreviewSize"></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0" onclick="clearChatAttachment()">
                        <i class="fa-solid fa-xmark"></i> Remove
                    </button>
                </div>

                <!-- Interactive Emoji Picker -->
                <div class="emoji-picker-popover d-none" id="emojiPickerPopover">
                    @foreach(['😊','👍','🙏','🎉','📄','🎓','✅','❤️','🔥','💡','📚','⏰','💬','👏','✨','💯','👇','🤝'] as $em)
                        <button type="button" class="emoji-pick-btn" onclick="insertEmoji('{{ $em }}')">{{ $em }}</button>
                    @endforeach
                </div>

                <!-- Input Footer Bar -->
                <form action="{{ route('seller.messages.send', $activeConversation->id) }}" method="POST" enctype="multipart/form-data" id="chatSendForm" class="chat-input-bar" onsubmit="return validateChatSendForm()">
                    @csrf
                    <input type="hidden" name="tab" value="{{ $currentTab }}">
                    <input type="file" name="attachment" id="chatAttachmentInput" class="d-none" onchange="handleChatAttachmentSelect(this)">

                    <button type="button" class="chat-icon-btn" title="Attach PDF or Document" onclick="openAttachmentPicker('doc')">
                        <i class="fa-solid fa-paperclip"></i>
                    </button>

                    <input type="text" name="message" id="chatMessageInput" class="chat-input-control"
                           placeholder="Type a message or attach a PDF / image..." autocomplete="off">

                    <button type="button" class="chat-icon-btn" title="Add Emoji" onclick="toggleEmojiPicker(event)">
                        <i class="fa-regular fa-face-smile"></i>
                    </button>

                    <button type="button" class="chat-icon-btn" title="Send Image / Photo" onclick="openAttachmentPicker('image')">
                        <i class="fa-regular fa-image"></i>
                    </button>

                    <button type="submit" class="chat-send-btn" title="Send Message">
                        <i class="fa-solid fa-paper-plane" style="font-size: 0.95rem; margin-left: -2px;"></i>
                    </button>
                </form>
            @else
                <div class="h-100 d-flex flex-column align-items-center justify-content-center text-secondary p-4 text-center">
                    <i class="fa-regular fa-comments display-4 mb-3 text-muted"></i>
                    <h5>No Conversation Selected</h5>
                    <p class="small mb-3">Click any customer profile on the left to directly open a message tab with them.</p>
                    <a href="{{ route('seller.messages.index', ['tab' => 'profiles']) }}" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">
                        <i class="fa-regular fa-address-card me-1"></i> View Customer Profiles
                    </a>
                </div>
            @endif
        </div>

        <!-- ================= COLUMN 3: CUSTOMER DETAILS & QUICK ACTIONS ================= -->
        <div class="chat-info-column">
            @if($activeConversation)
                <!-- Customer Profile Card -->
                <div class="chat-card text-center">
                    <div class="position-relative d-inline-block mb-2">
                        @if($activeAvatarUrl)
                            <img src="{{ $activeAvatarUrl }}" alt="{{ $activeConversation->customer_name }}"
                                 class="rounded-circle shadow-sm" style="width: 72px; height: 72px; object-fit: cover;"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                            <div class="conv-avatar-fallback d-none mx-auto shadow-sm" style="width: 72px; height: 72px; font-size: 1.45rem;">{{ $activeInitials }}</div>
                        @else
                            <div class="conv-avatar-fallback mx-auto shadow-sm" style="width: 72px; height: 72px; font-size: 1.45rem;">{{ $activeInitials }}</div>
                        @endif
                        @if($activeConversation->customer_online_status === 'Online')
                            <span class="position-absolute bottom-0 end-0 bg-success border border-2 border-white rounded-circle" style="width: 14px; height: 14px;"></span>
                        @endif
                    </div>
                    <h5 class="fw-bold text-dark mb-0">{{ $activeConversation->customer_name }}</h5>
                    <div class="text-success small fw-medium mb-3">
                        <span class="chat-header-status-dot"></span>Online
                    </div>

                    <div class="text-start border-top pt-3 small text-secondary">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="fa-regular fa-envelope text-muted" style="width: 16px;"></i>
                            <span class="text-truncate">{{ $activeConversation->customer_email }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="fa-solid fa-phone text-muted" style="width: 16px;"></i>
                            <span>{{ $activeConversation->customer_phone ?: 'Not provided' }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="fa-solid fa-location-dot text-muted" style="width: 16px;"></i>
                            <span>{{ $activeConversation->customer_city ?: 'Not provided' }}</span>
                        </div>
                        <div class="d-flex align-items-start gap-2 mb-3">
                            <i class="fa-solid fa-tag text-muted mt-1" style="width: 16px;"></i>
                            <span class="fw-medium text-dark">Interested in: {{ $activeConversation->subject_title }}</span>
                        </div>
                    </div>

                    <button type="button" class="btn btn-outline-primary btn-sm w-100 rounded-3 fw-semibold py-1.5" onclick="showCustomerModal()">
                        View Customer Profile &rarr;
                    </button>
                </div>

                <!-- Quick Actions Card -->
                <div class="chat-card">
                    <h6 class="fw-bold text-dark mb-3" style="font-size: 0.85rem;">Quick Actions</h6>

                    <!-- 1. Send Brochure / PDF -->
                    <button type="button" class="quick-action-btn" data-bs-toggle="modal" data-bs-target="#sendBrochureModal">
                        <span class="text-primary fs-6">📄</span>
                        <span>Send Brochure / PDF</span>
                    </button>

                    <!-- 2. Share Discount Coupon -->
                    <button type="button" class="quick-action-btn" data-bs-toggle="modal" data-bs-target="#shareCouponModal">
                        <span class="text-purple fs-6">🏷️</span>
                        <span>Share Discount Coupon</span>
                    </button>

                    <!-- 3. Create Custom Offer -->
                    <button type="button" class="quick-action-btn" data-bs-toggle="modal" data-bs-target="#customOfferModal">
                        <span class="text-warning fs-6">🎁</span>
                        <span>Create Custom Offer</span>
                    </button>

                    <!-- 4. View Order Details -->
                    <a href="{{ route('seller.orders.index', array_filter(['search' => $activeConversation->customer_email])) }}" class="quick-action-btn">
                        <span class="text-info fs-6">📦</span>
                        <span>View Order Details ({{ $customerStats['orders_count'] ?? 0 }})</span>
                    </a>

                    <!-- 5. Report User -->
                    <form method="POST" action="{{ route('seller.messages.status', $activeConversation->id) }}" onsubmit="return confirm('Are you sure you want to flag or report this user for administrative review?');">
                        @csrf
                        <input type="hidden" name="action" value="report">
                        <button type="submit" class="quick-action-btn text-danger border-danger-subtle mb-0">
                            <span class="fs-6">⚠️</span>
                            <span class="fw-semibold">Report User</span>
                        </button>
                    </form>
                </div>

                <!-- Conversation Summary Card -->
                <div class="chat-card">
                    <h6 class="fw-bold text-dark mb-3" style="font-size: 0.85rem;">Conversation Summary</h6>

                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span class="text-secondary">Total Messages</span>
                        <span class="fw-bold text-dark">{{ $activeConversation->total_messages }}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span class="text-secondary">Active Since</span>
                        <span class="fw-medium text-dark">
                            {{ $activeConversation->active_since ? $activeConversation->active_since->format('M d, Y') : ($activeConversation->created_at ? $activeConversation->created_at->format('M d, Y') : '-') }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span class="text-secondary">Last Message</span>
                        <span class="fw-medium text-dark">
                            {{ $activeConversation->last_message_at ? $activeConversation->last_message_at->format('g:i A') : '-' }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center small">
                        <span class="text-secondary">Status</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                            {{ $activeConversation->status }}
                        </span>
                    </div>
                </div>

                <!-- Quick Replies Card -->
                <div class="chat-card bg-primary bg-opacity-10 border-primary border-opacity-25">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="fs-5">💡</span>
                        <span class="fw-bold text-primary small">Quick Replies</span>
                    </div>
                    <p class="text-secondary mb-2" style="font-size: 0.75rem; line-height: 1.4;">
                        Insert ready-to-send answers for batch schedules, fees, and demo class details.
                    </p>
                    <button type="button" class="btn btn-link p-0 small fw-semibold text-primary text-decoration-none" data-bs-toggle="modal" data-bs-target="#autoRepliesModal">
                        Insert Quick Reply &rarr;
                    </button>
                </div>
            @endif
        </div>

    </div>
</div>

<!-- Modal: Customer Profile Details -->
<div class="modal fade" id="customerProfileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Customer Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center pt-2">
                @if($activeConversation)
                    @if($activeAvatarUrl)
                        <img src="{{ $activeAvatarUrl }}" alt="{{ $activeConversation->customer_name }}" class="rounded-circle mb-3" style="width: 80px; height: 80px; object-fit: cover;">
                    @else
                        <div class="conv-avatar-fallback mx-auto mb-3" style="width: 80px; height: 80px; font-size: 1.65rem;">{{ $activeInitials }}</div>
                    @endif
                    <h5 class="fw-bold mb-1">{{ $activeConversation->customer_name }}</h5>
                    <span class="badge bg-success-subtle text-success mb-3">Verified Marketplace Buyer</span>

                    <div class="text-start bg-light rounded-3 p-3 small mb-3">
                        <div class="row g-2">
                            <div class="col-4 text-secondary">Email:</div>
                            <div class="col-8 fw-medium">{{ $activeConversation->customer_email }}</div>
                            <div class="col-4 text-secondary">Phone:</div>
                            <div class="col-8 fw-medium">{{ $activeConversation->customer_phone ?: 'Not provided' }}</div>
                            <div class="col-4 text-secondary">City:</div>
                            <div class="col-8 fw-medium">{{ $activeConversation->customer_city ?: 'Not provided' }}</div>
                            <div class="col-4 text-secondary">Interests:</div>
                            <div class="col-8 fw-medium">{{ $activeConversation->subject_title }}</div>
                            <div class="col-4 text-secondary">Total Orders:</div>
                            <div class="col-8 fw-medium">{{ ($customerStats['orders_count'] ?? 0) }} Orders (₹{{ number_format((float)($customerStats['total_spent'] ?? 0), 2) }})</div>
                        </div>
                    </div>
                @endif
                <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@if($activeConversation)
<!-- Modal: Send Brochure / PDF -->
<div class="modal fade" id="sendBrochureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-file-pdf text-danger me-2"></i> Send Brochure / PDF</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('seller.messages.quick-action', $activeConversation->id) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="action" value="brochure">
                <div class="modal-body">
                    <p class="small text-muted mb-3">Upload a custom PDF/Document brochure from your device, or leave empty to send an auto-generated downloadable Course Syllabus PDF for <strong>{{ $activeConversation->subject_title }}</strong>.</p>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Upload Custom PDF / Document (Optional)</label>
                        <input type="file" name="attachment" accept=".pdf,.doc,.docx,application/pdf" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">Send Brochure Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Share Discount Coupon -->
<div class="modal fade" id="shareCouponModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-ticket text-primary me-2"></i> Share Discount Coupon</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('seller.messages.quick-action', $activeConversation->id) }}">
                @csrf
                <input type="hidden" name="action" value="coupon">
                <div class="modal-body">
                    @if(isset($sellerCoupons) && $sellerCoupons->isNotEmpty())
                        <label class="form-label small fw-bold">Your Store Coupons (Click to Fill)</label>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @foreach($sellerCoupons as $sc)
                                @php
                                    $scLabel = $sc->discount_type === 'percentage' ? ($sc->discount_value . '% OFF') : ('₹' . number_format((float)$sc->discount_value) . ' OFF');
                                @endphp
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill"
                                        onclick="document.getElementById('modalCouponCode').value='{{ $sc->coupon_code }}'; document.getElementById('modalDiscountLabel').value='{{ $scLabel }}';">
                                    {{ $sc->coupon_code }} ({{ $scLabel }})
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Coupon Code</label>
                        <input type="text" name="coupon_code" id="modalCouponCode" class="form-control form-control-sm" value="DIGITAL10" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Discount Label</label>
                        <input type="text" name="discount_label" id="modalDiscountLabel" class="form-control form-control-sm" value="10% OFF" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Note</label>
                        <input type="text" name="coupon_note" class="form-control form-control-sm" value="Valid for the next 48 hours!">
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">Share Coupon</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Create Custom Offer -->
<div class="modal fade" id="customOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-gift text-warning me-2"></i> Create Custom Offer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('seller.messages.quick-action', $activeConversation->id) }}">
                @csrf
                <input type="hidden" name="action" value="custom_offer">
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Offer / Package Title</label>
                        <input type="text" name="offer_title" class="form-control form-control-sm" value="{{ $activeConversation->subject_title }}" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Special Offer Price (₹)</label>
                            <input type="number" name="offer_price" class="form-control form-control-sm" value="2699" min="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Regular Price (₹)</label>
                            <input type="number" name="regular_price" class="form-control form-control-sm" value="2999" min="0">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">What's Included</label>
                        <textarea name="offer_notes" rows="2" class="form-control form-control-sm">Includes full course access, study materials, and 1-on-1 doubt support.</textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">Send Custom Offer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Quick Replies -->
<div class="modal fade" id="autoRepliesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Insert Quick Reply</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-2">
                @php
                    $templates = [
                        'Welcome! Thank you for contacting us. Let us know what doubts you have about the syllabus or batch timings.',
                        'Our upcoming live batch starts this Monday at 7:00 PM IST. Recordings and PDF notes are also included.',
                        'You will receive a verified completion certificate upon finishing the course modules.',
                    ];
                @endphp
                @foreach($templates as $tpl)
                    <button type="button" class="btn btn-light text-start border small p-2 rounded-3"
                            onclick="insertTemplateText(@js($tpl))">
                        {{ $tpl }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

<!-- Modal: Image Lightbox Preview -->
<div class="modal fade" id="imageLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white rounded-4 border-0">
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title text-truncate" id="lightboxTitle">Image Attachment</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img id="lightboxImg" src="" alt="Preview" class="img-fluid rounded-3" style="max-height: 75vh;">
            </div>
            <div class="modal-footer border-0 pt-1">
                <a id="lightboxDownload" href="#" download class="btn btn-primary btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-download me-1"></i> Download
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function scrollChatToBottom() {
        const chatArea = document.getElementById('chatMessagesArea');
        if (chatArea) {
            chatArea.scrollTop = chatArea.scrollHeight;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        scrollChatToBottom();
        const msgInput = document.getElementById('chatMessageInput');
        if (msgInput) {
            msgInput.focus();
        }
    });

    function filterSidebarProfiles() {
        const q = (document.getElementById('sidebarProfileSearch')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.sidebar-filterable-row').forEach(el => {
            const txt = (el.getAttribute('data-filter-text') || '').toLowerCase();
            el.style.display = (!q || txt.includes(q)) ? 'flex' : 'none';
        });
    }

    function openAttachmentPicker(mode) {
        const input = document.getElementById('chatAttachmentInput');
        if (!input) return;
        if (mode === 'image') {
            input.setAttribute('accept', 'image/png,image/jpeg,image/webp,image/gif');
        } else {
            input.setAttribute('accept', '.pdf,.doc,.docx,.txt,application/pdf');
        }
        input.click();
    }

    function handleChatAttachmentSelect(input) {
        const file = input.files && input.files[0];
        const previewBar = document.getElementById('chatAttachmentPreview');
        const thumb = document.getElementById('chatPreviewThumb');
        const docIcon = document.getElementById('chatPreviewDocIcon');
        const nameEl = document.getElementById('chatPreviewName');
        const sizeEl = document.getElementById('chatPreviewSize');

        if (!file || !previewBar) {
            return;
        }

        nameEl.textContent = file.name;
        const sizeKb = Math.max(1, Math.round(file.size / 1024));
        sizeEl.textContent = sizeKb >= 1024 ? (sizeKb / 1024).toFixed(1) + ' MB' : sizeKb + ' KB';

        if (file.type && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                thumb.src = e.target.result;
                thumb.classList.remove('d-none');
                docIcon.classList.add('d-none');
                docIcon.classList.remove('d-flex');
            };
            reader.readAsDataURL(file);
        } else {
            thumb.classList.add('d-none');
            thumb.src = '';
            docIcon.classList.remove('d-none');
            docIcon.classList.add('d-flex');
        }

        previewBar.classList.remove('d-none');
    }

    function clearChatAttachment() {
        const input = document.getElementById('chatAttachmentInput');
        const previewBar = document.getElementById('chatAttachmentPreview');
        if (input) input.value = '';
        if (previewBar) previewBar.classList.add('d-none');
    }

    function validateChatSendForm() {
        const msg = (document.getElementById('chatMessageInput')?.value || '').trim();
        const file = document.getElementById('chatAttachmentInput')?.files?.[0];
        if (!msg && !file) {
            document.getElementById('chatMessageInput')?.focus();
            return false;
        }
        return true;
    }

    function toggleEmojiPicker(e) {
        if (e) e.stopPropagation();
        const pop = document.getElementById('emojiPickerPopover');
        if (pop) pop.classList.toggle('d-none');
    }

    document.addEventListener('click', function(e) {
        const pop = document.getElementById('emojiPickerPopover');
        if (pop && !pop.classList.contains('d-none') && !pop.contains(e.target)) {
            pop.classList.add('d-none');
        }
    });

    function insertEmoji(emoji) {
        const input = document.getElementById('chatMessageInput');
        if (!input) return;
        const start = input.selectionStart ?? input.value.length;
        const end = input.selectionEnd ?? input.value.length;
        input.value = input.value.slice(0, start) + emoji + ' ' + input.value.slice(end);
        input.focus();
        document.getElementById('emojiPickerPopover')?.classList.add('d-none');
    }

    function insertTemplateText(text) {
        const input = document.getElementById('chatMessageInput');
        if (input) {
            input.value = text;
            input.focus();
        }
        bootstrap.Modal.getInstance(document.getElementById('autoRepliesModal'))?.hide();
    }

    function showCustomerModal() {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('customerProfileModal')).show();
    }

    function openImageLightbox(url, title) {
        document.getElementById('lightboxImg').src = url;
        document.getElementById('lightboxTitle').textContent = title || 'Image';
        document.getElementById('lightboxDownload').href = url;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('imageLightboxModal')).show();
    }
</script>
@endsection
