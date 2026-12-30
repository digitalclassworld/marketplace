@extends('customer.layouts.customer')

@section('title', 'Messages & Support - Digital Class World')

@section('styles')
<style>
    .chat-container-layout {
        display: grid;
        grid-template-columns: 280px minmax(0, 1fr) 265px;
        gap: 1rem;
        height: calc(100vh - 205px);
        min-height: 540px;
        max-height: 780px;
    }

    .cust-info-toggle-btn {
        display: none;
    }

    @media (max-width: 1359px) {
        .chat-container-layout {
            grid-template-columns: 270px minmax(0, 1fr);
        }
        .chat-info-column {
            display: none !important;
        }
        .cust-info-toggle-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
    }

    @media (max-width: 991px) {
        .chat-container-layout {
            grid-template-columns: minmax(0, 1fr);
            height: auto;
            max-height: none;
        }
        .chat-sidebar-column {
            max-height: 320px;
        }
        .chat-main-column {
            height: 68vh;
            min-height: 480px;
        }
    }

    .chat-sidebar-column {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        min-width: 0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }

    .chat-tabs-bar {
        padding: 0.6rem;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.35rem;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
    }

    .chat-tab-pill {
        border: 1px solid transparent;
        background: #f8fafc;
        color: #475569;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.38rem 0.5rem;
        border-radius: 10px;
        white-space: nowrap;
        text-align: center;
        overflow: hidden;
        text-overflow: ellipsis;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s;
    }
    .chat-tab-pill:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .chat-tab-pill.active {
        background: #0066ff;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(0, 102, 255, 0.2);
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

    .chat-main-column {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        min-width: 0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        position: relative;
    }

    .chat-header-bar {
        padding: 0.75rem 1.15rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        background: #ffffff;
        flex-shrink: 0;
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
        max-width: 72%;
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
    .chat-bubble-incoming {
        max-width: 72%;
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
        box-shadow: 0 2px 8px rgba(0, 102, 255, 0.3);
    }
    .chat-send-btn:hover {
        background: #0052cc;
    }

    .chat-info-column {
        overflow-y: auto;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    .chat-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 0.95rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        word-break: break-word;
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
<div class="py-3 bg-light" style="min-height: calc(100vh - 90px);">
    <div class="container-fluid px-3 px-lg-4">
        <!-- Header -->
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <div>
                <h4 class="fw-bold text-dark mb-0">
                    <i class="fa-regular fa-message text-primary me-2"></i> Messages &amp; Support Desk
                </h4>
                <p class="text-muted small mb-0">Direct communication with Digital Class support advisors and verified sellers / instructors</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('customer.dashboard') }}" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3 text-nowrap">
                    <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
                </a>
                <a href="https://wa.me/919876543210?text=Hello%20Digital%20Class%20Support" target="_blank" class="btn btn-success btn-sm fw-semibold rounded-pill px-3 shadow-sm text-nowrap">
                    <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp Support
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 shadow-sm mb-3 py-2" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-3 py-2" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- Message Mode Nav Tabs: 1) Msg to Digital Class Support, 2) Msg to Seller -->
        <div class="card border-0 shadow-sm rounded-4 p-1.5 bg-white mb-3">
            <ul class="nav nav-pills nav-fill gap-2" id="messageHubTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a href="{{ route('customer.messages', ['tab' => 'support']) }}"
                       class="nav-link rounded-3 fw-bold py-2 d-flex align-items-center justify-content-center gap-2 {{ ($activeTab ?? 'support') === 'support' ? 'active bg-primary text-white shadow-sm' : 'text-dark bg-light' }}">
                        <i class="fa-solid fa-headset"></i>
                        <span>Digital Class Support Desk</span>
                        @if(isset($conversations) && $conversations->isNotEmpty())
                            <span class="badge rounded-pill {{ ($activeTab ?? 'support') === 'support' ? 'bg-white text-primary' : 'bg-primary text-white' }} small">
                                {{ $conversations->count() }}
                            </span>
                        @endif
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a href="{{ route('customer.messages', ['tab' => 'sellers']) }}"
                       class="nav-link rounded-3 fw-bold py-2 d-flex align-items-center justify-content-center gap-2 {{ ($activeTab ?? 'support') === 'sellers' ? 'active bg-primary text-white shadow-sm' : 'text-dark bg-light' }}">
                        <i class="fa-solid fa-store"></i>
                        <span>Messages to Sellers &amp; Instructors</span>
                        @if(isset($sellerChats) && $sellerChats->isNotEmpty())
                            <span class="badge rounded-pill {{ ($activeTab ?? 'support') === 'sellers' ? 'bg-white text-primary' : 'bg-primary text-white' }} small">
                                {{ $sellerChats->count() }}
                            </span>
                        @endif
                    </a>
                </li>
            </ul>
        </div>

        @if(($activeTab ?? 'support') === 'support')
            <!-- ===================== SECTION 1: DIGITAL CLASS SUPPORT ===================== -->
            <div class="row g-4 mb-4">
                <!-- Left Col: Support Channels & Advisor Info -->
                <div class="col-lg-4">
                    <!-- Advisor Card -->
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 52px; height: 52px; font-size: 1.25rem;">
                                <i class="fa-solid fa-headset"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Digital Class Support</h6>
                                <span class="badge bg-success-subtle text-success small rounded-pill mt-1">
                                    <i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Online 24/7
                                </span>
                            </div>
                        </div>
                        <p class="text-muted small mb-3" style="line-height: 1.5;">
                            Have questions about course access, certificates, payment receipts, or agency quotes? Send us a ticket and our counselor will assist you.
                        </p>
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="d-flex align-items-center gap-2 mb-2 text-dark small fw-semibold">
                                <i class="fa-regular fa-clock text-primary"></i> Average Response Time:
                            </div>
                            <div class="text-primary fw-bold fs-6">Under 15 Minutes</div>
                        </div>
                    </div>

                    <!-- Contact Channels -->
                    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                        <div class="text-muted small fw-bold text-uppercase mb-3 px-2" style="font-size: 0.72rem; letter-spacing: 0.5px;">Support Channels</div>
                        <div class="list-group list-group-flush">
                            <div class="list-group-item px-2 py-2 border-0 d-flex align-items-center gap-3">
                                <i class="fa-solid fa-envelope text-primary fs-5"></i>
                                <div>
                                    <div class="fw-bold text-dark small">Email Support</div>
                                    <small class="text-muted">support@digitalclassworld.in</small>
                                </div>
                            </div>
                            <div class="list-group-item px-2 py-2 border-0 d-flex align-items-center gap-3">
                                <i class="fa-solid fa-phone text-success fs-5"></i>
                                <div>
                                    <div class="fw-bold text-dark small">Phone Helpline</div>
                                    <small class="text-muted">+91 98765 43210 (9 AM - 7 PM)</small>
                                </div>
                            </div>
                            <div class="list-group-item px-2 py-2 border-0 d-flex align-items-center gap-3">
                                <i class="fa-solid fa-graduation-cap text-info fs-5"></i>
                                <div>
                                    <div class="fw-bold text-dark small">Academic Guidance</div>
                                    <small class="text-muted">Free Career &amp; Course Counseling</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Col: Interactive Message Composer & Sent History -->
                <div class="col-lg-8">
                    <!-- Message Composer Card -->
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                        <h5 class="fw-bold text-dark mb-3">
                            <i class="fa-solid fa-paper-plane text-primary me-2"></i> Send a Message to Support
                        </h5>
                        <form action="{{ route('customer.messages.send') }}" method="POST">
                            @csrf
                            <input type="hidden" name="target" value="support">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Subject / Topic</label>
                                <input type="text" name="subject" class="form-control" placeholder="e.g. Course certificate query, order invoice, or syllabus question" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Your Message</label>
                                <textarea name="message" rows="4" class="form-control" placeholder="Describe your question or requirement in detail..." required></textarea>
                            </div>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <small class="text-muted"><i class="fa-solid fa-shield-halved text-success me-1"></i> Responses will be sent to <strong>{{ $user->email ?? 'your registered contact' }}</strong></small>
                                <button type="submit" class="btn btn-primary px-4 fw-bold rounded-pill shadow-sm">
                                    <i class="fa-solid fa-paper-plane me-1"></i> Send to Support
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Recent Messages / Inquiries Timeline -->
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        <h6 class="fw-bold text-dark mb-3">
                            <i class="fa-solid fa-clock-rotate-left text-muted me-2"></i> Your Support Tickets &amp; Inquiries
                        </h6>

                        @php
                            $hasSupport = (!empty($sessionMessages) && count($sessionMessages) > 0) || (isset($conversations) && $conversations->isNotEmpty());
                        @endphp

                        @if($hasSupport)
                            <div class="list-group list-group-flush">
                                @if(isset($conversations))
                                    @foreach($conversations as $conv)
                                        <div class="list-group-item px-0 py-3 border-bottom">
                                            <div class="d-flex justify-content-between align-items-start mb-1 flex-wrap gap-2">
                                                <div>
                                                    <h6 class="fw-bold text-dark mb-0">Ticket #{{ $conv->ticket_number }}: {{ $conv->category ?: 'Support' }}</h6>
                                                    <small class="text-muted"><i class="fa-regular fa-clock me-1"></i> {{ $conv->created_at ? $conv->created_at->format('M d, Y h:i A') : 'Recently' }}</small>
                                                </div>
                                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $conv->status ?: 'Open' }}</span>
                                            </div>
                                            <p class="text-dark small mb-2 bg-light p-2 rounded-2">{{ $conv->last_message }}</p>
                                            @if($conv->messages && $conv->messages->count() > 1)
                                                <div class="ms-3 ps-2 border-start border-2 border-primary mt-2">
                                                    @foreach($conv->messages->skip(1) as $msg)
                                                        <div class="small mb-1">
                                                            <strong class="{{ $msg->sender_type === 'admin' ? 'text-primary' : 'text-dark' }}">
                                                                {{ $msg->sender_name ?: ucfirst($msg->sender_type) }}:
                                                            </strong>
                                                            <span class="text-muted">{{ $msg->message }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                @endif

                                @if(!empty($sessionMessages))
                                    @foreach(array_reverse($sessionMessages) as $msg)
                                        <div class="list-group-item px-0 py-3 border-bottom">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <h6 class="fw-bold text-dark mb-0">{{ $msg['subject'] }}</h6>
                                                <span class="badge bg-success-subtle text-success rounded-pill px-3">{{ $msg['status'] }}</span>
                                            </div>
                                            <p class="text-muted small mb-2">{{ $msg['message'] }}</p>
                                            <small class="text-muted"><i class="fa-regular fa-clock me-1"></i> {{ $msg['created_at'] }}</small>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fa-regular fa-comments fs-2 text-muted mb-2 d-block"></i>
                                <p class="small mb-0">No past inquiries. Submit your message above to start a conversation with our advisors.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        @else
            <!-- ===================== SECTION 2: 3-COLUMN SELLER & INSTRUCTOR MESSENGER ===================== -->
            @php
                $curFilter = $sellerSubTab ?? 'all';
                $purchasedTargetsCol = collect($purchasedCourseTargets ?? []);
                $sellerProfilesCol = collect($purchasedSellerProfiles ?? []);
                $courseTargetsCol = $purchasedTargetsCol->filter(fn($t) => ($t['item_type'] ?? 'course') === 'course')->values();
                $serviceTargetsCol = $purchasedTargetsCol->filter(fn($t) => ($t['item_type'] ?? 'course') === 'service')->values();
                $chattedSellerIds = $sellerChats->pluck('seller_id')->map(fn($id) => (int) $id)->unique()->all();
                $unstartedSellerProfiles = $sellerProfilesCol->filter(fn($p) => !in_array((int) $p['seller_id'], $chattedSellerIds, true))->values();
                $allSidebarCount = $sellerChats->count() + $unstartedSellerProfiles->count();

                $genericSubjects = ['course inquiry', 'customer inquiry', 'service inquiry', 'general inquiry', 'course / service query', 'order support', 'support'];
                $resolveChatSellerName = static function ($chat) use ($genericSubjects) {
                    $st = trim((string) ($chat->subject_type ?? ''));
                    $useCustom = $st !== ''
                        && !str_starts_with($st, 'Course: #')
                        && !in_array(strtolower($st), $genericSubjects, true);
                    if ($useCustom) {
                        return $st;
                    }
                    return $chat->seller?->businessDetail?->business_name
                        ?: ($chat->seller?->store_name
                        ?: ($chat->seller?->user?->name ?: 'Course Seller'));
                };

                $activeSellerName = $activeSellerChat
                    ? $resolveChatSellerName($activeSellerChat)
                    : ($activeSellerProfile['name'] ?? 'Course Seller');
                $activeSellerAvatar = $activeSellerChat
                    ? \App\Support\ChatAttachmentHelper::resolveAvatarUrl($activeSellerChat->seller?->user?->avatar)
                    : ($activeSellerProfile['avatar_url'] ?? null);
                $activeSellerInitials = \App\Support\ChatAttachmentHelper::initials($activeSellerName);
            @endphp

            <div class="chat-container-layout mb-4">
                <!-- ================= COLUMN 1: PURCHASED SELLER PROFILES & CONVERSATIONS ================= -->
                <div class="chat-sidebar-column">
                    <div class="chat-tabs-bar">
                        <a href="{{ route('customer.messages', ['tab' => 'sellers', 'filter' => 'all']) }}"
                           class="chat-tab-pill {{ $curFilter === 'all' ? 'active' : '' }}">
                            All ({{ $allSidebarCount }})
                        </a>
                        <a href="{{ route('customer.messages', ['tab' => 'sellers', 'filter' => 'profiles']) }}"
                           class="chat-tab-pill {{ $curFilter === 'profiles' ? 'active' : '' }}">
                            Profiles ({{ $sellerProfilesCol->count() }})
                        </a>
                        <a href="{{ route('customer.messages', ['tab' => 'sellers', 'filter' => 'courses']) }}"
                           class="chat-tab-pill {{ $curFilter === 'courses' ? 'active' : '' }}">
                            Courses ({{ $courseTargetsCol->count() }})
                        </a>
                        <a href="{{ route('customer.messages', ['tab' => 'sellers', 'filter' => 'services']) }}"
                           class="chat-tab-pill {{ $curFilter === 'services' ? 'active' : '' }}">
                            Services ({{ $serviceTargetsCol->count() }})
                        </a>
                    </div>

                    <div class="p-2 border-bottom bg-light">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="text" id="custSidebarProfileSearch" class="form-control border-start-0" placeholder="Search seller or course/service..." oninput="filterCustSidebarRows()">
                        </div>
                    </div>

                    <div class="conversation-list-scroll" id="custSidebarList">
                        @if($curFilter === 'profiles')
                            @forelse($sellerProfilesCol as $prof)
                                @php
                                    $profActive = ($activeSellerChat && (int)$activeSellerChat->seller_id === (int)$prof['seller_id']);
                                    $openSellerUrl = !empty($prof['conversation_id'])
                                        ? route('customer.messages', ['tab' => 'sellers', 'chat_id' => $prof['conversation_id']])
                                        : route('customer.messages.open-seller', [
                                            'seller_id'       => $prof['seller_id'],
                                            'course_title'    => $prof['primary_item_title'],
                                            'instructor_name' => $prof['name'],
                                        ]);
                                @endphp
                                <a href="{{ $openSellerUrl }}"
                                   class="conversation-card-item cust-sidebar-row {{ $profActive ? 'active' : '' }}"
                                   data-filter-text="{{ strtolower($prof['name'] . ' ' . $prof['primary_item_title']) }}">
                                    <div class="conv-avatar-wrap">
                                        @if(!empty($prof['avatar_url']))
                                            <img src="{{ $prof['avatar_url'] }}" alt="{{ $prof['name'] }}" class="conv-avatar-img"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                            <div class="conv-avatar-fallback d-none">{{ $prof['initials'] }}</div>
                                        @else
                                            <div class="conv-avatar-fallback">{{ $prof['initials'] }}</div>
                                        @endif
                                        <span class="conv-online-dot"></span>
                                    </div>
                                    <div class="conv-info">
                                        <div class="conv-header-line">
                                            <h6 class="conv-customer-name">{{ $prof['name'] }}</h6>
                                            <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.65rem;">
                                                {{ count($prof['items']) }} bought
                                            </span>
                                        </div>
                                        <p class="conv-snippet fw-medium text-dark">{{ $prof['primary_item_title'] }}</p>
                                        <p class="conv-snippet">{{ $prof['last_snippet'] }}</p>
                                    </div>
                                </a>
                            @empty
                                <div class="p-4 text-center text-secondary small">
                                    <i class="fa-solid fa-lock fs-3 mb-2 text-muted"></i>
                                    <p class="mb-2">Purchase any course or service to message its seller directly.</p>
                                    <a href="{{ route('courses') }}" class="btn btn-sm btn-primary rounded-pill px-3">Browse Courses</a>
                                </div>
                            @endforelse
                        @elseif($curFilter === 'courses' || $curFilter === 'services')
                            @php
                                $listTargets = $curFilter === 'courses' ? $courseTargetsCol : $serviceTargetsCol;
                            @endphp
                            @forelse($listTargets as $tgt)
                                @php
                                    $openTargetUrl = route('customer.messages.open-seller', [
                                        'seller_id'       => $tgt['seller_id'],
                                        'course_title'    => $tgt['course_title'],
                                        'instructor_name' => $tgt['instructor_name'],
                                    ]);
                                    $tgtInitials = \App\Support\ChatAttachmentHelper::initials($tgt['instructor_name']);
                                    $isTargetActive = $activeSellerChat && (int)$activeSellerChat->seller_id === (int)$tgt['seller_id'];
                                @endphp
                                <a href="{{ $openTargetUrl }}"
                                   class="conversation-card-item cust-sidebar-row {{ $isTargetActive ? 'active' : '' }}"
                                   data-filter-text="{{ strtolower($tgt['instructor_name'] . ' ' . $tgt['course_title']) }}">
                                    <div class="conv-avatar-wrap">
                                        <div class="conv-avatar-fallback">{{ $tgtInitials }}</div>
                                        <span class="conv-online-dot"></span>
                                    </div>
                                    <div class="conv-info">
                                        <div class="conv-header-line">
                                            <h6 class="conv-customer-name">{{ $tgt['instructor_name'] }}</h6>
                                            <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.65rem;">
                                                {{ ucfirst($tgt['item_type'] ?? 'course') }}
                                            </span>
                                        </div>
                                        <p class="conv-snippet fw-medium text-dark">{{ $tgt['course_title'] }}</p>
                                        <p class="conv-snippet">Click to open chat</p>
                                    </div>
                                </a>
                            @empty
                                <div class="p-4 text-center text-secondary small">
                                    <i class="fa-solid fa-box-open fs-3 mb-2 text-muted"></i>
                                    <p class="mb-0">No purchased {{ $curFilter }} found yet.</p>
                                </div>
                            @endforelse
                        @else
                            @forelse($sellerChats as $chat)
                                @php
                                    $sellerName = $resolveChatSellerName($chat);
                                    $isActive = isset($activeSellerChat) && $activeSellerChat->id === $chat->id;
                                    $sellerAvatar = \App\Support\ChatAttachmentHelper::resolveAvatarUrl($chat->seller?->user?->avatar);
                                    $sellerInitials = \App\Support\ChatAttachmentHelper::initials($sellerName);
                                    $cleanLastMsg = \App\Support\ChatAttachmentHelper::plainSnippet($chat->last_message ?: $chat->subject_title, 58);
                                    $formattedTime = $chat->last_message_at
                                        ? ($chat->last_message_at->isToday() ? $chat->last_message_at->format('g:i A') : ($chat->last_message_at->isYesterday() ? 'Yesterday' : $chat->last_message_at->diffForHumans(null, true) . ' ago'))
                                        : 'Active';
                                @endphp
                                <a href="{{ route('customer.messages', ['tab' => 'sellers', 'chat_id' => $chat->id]) }}"
                                   class="conversation-card-item cust-sidebar-row {{ $isActive ? 'active' : '' }}"
                                   data-filter-text="{{ strtolower($sellerName . ' ' . $chat->subject_title . ' ' . $cleanLastMsg) }}">
                                    <div class="conv-avatar-wrap">
                                        @if($sellerAvatar)
                                            <img src="{{ $sellerAvatar }}" alt="{{ $sellerName }}" class="conv-avatar-img"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                            <div class="conv-avatar-fallback d-none">{{ $sellerInitials }}</div>
                                        @else
                                            <div class="conv-avatar-fallback">{{ $sellerInitials }}</div>
                                        @endif
                                        <span class="conv-online-dot"></span>
                                    </div>
                                    <div class="conv-info">
                                        <div class="conv-header-line">
                                            <h6 class="conv-customer-name">{{ $sellerName }}</h6>
                                            <span class="conv-time">{{ $formattedTime }}</span>
                                        </div>
                                        <p class="conv-snippet fw-medium text-dark">{{ $chat->subject_title }}</p>
                                        <p class="conv-snippet">{{ $cleanLastMsg }}</p>
                                    </div>
                                </a>
                            @empty
                            @endforelse

                            @foreach($unstartedSellerProfiles as $uProf)
                                <a href="{{ route('customer.messages.open-seller', ['seller_id' => $uProf['seller_id'], 'course_title' => $uProf['primary_item_title'], 'instructor_name' => $uProf['name']]) }}"
                                   class="conversation-card-item cust-sidebar-row"
                                   data-filter-text="{{ strtolower($uProf['name'] . ' ' . $uProf['primary_item_title']) }}">
                                    <div class="conv-avatar-wrap">
                                        @if(!empty($uProf['avatar_url']))
                                            <img src="{{ $uProf['avatar_url'] }}" alt="{{ $uProf['name'] }}" class="conv-avatar-img"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                            <div class="conv-avatar-fallback d-none">{{ $uProf['initials'] }}</div>
                                        @else
                                            <div class="conv-avatar-fallback">{{ $uProf['initials'] }}</div>
                                        @endif
                                        <span class="conv-online-dot"></span>
                                    </div>
                                    <div class="conv-info">
                                        <div class="conv-header-line">
                                            <h6 class="conv-customer-name">{{ $uProf['name'] }}</h6>
                                            <span class="badge bg-info-subtle text-primary rounded-pill" style="font-size: 0.65rem;">Start Chat</span>
                                        </div>
                                        <p class="conv-snippet fw-medium text-dark">{{ $uProf['primary_item_title'] }}</p>
                                        <p class="conv-snippet">Click profile to chat</p>
                                    </div>
                                </a>
                            @endforeach

                            @if($sellerChats->isEmpty() && $unstartedSellerProfiles->isEmpty())
                                <div class="p-4 text-center text-secondary small">
                                    <i class="fa-solid fa-lock fs-3 mb-2 text-muted"></i>
                                    <p class="fw-semibold text-dark mb-1">No Purchased Sellers Yet</p>
                                    <p class="mb-3">Only sellers whose course or service you purchased appear here.</p>
                                    <a href="{{ route('courses') }}" class="btn btn-sm btn-primary rounded-pill px-3">Explore Courses</a>
                                </div>
                            @endif
                        @endif
                    </div>

                    <div class="p-2 border-top d-flex justify-content-between align-items-center bg-white px-3">
                        <a href="{{ route('customer.messages', ['tab' => 'sellers', 'filter' => 'profiles']) }}" class="small fw-semibold text-dark text-decoration-none">
                            <i class="fa-regular fa-address-card me-1 text-primary"></i> Seller Profiles
                        </a>
                        <button type="button" class="btn btn-link p-0 small fw-semibold text-primary text-decoration-none" data-bs-toggle="modal" data-bs-target="#newSellerChatModal">
                            <i class="fa-solid fa-plus me-1"></i> New Query
                        </button>
                    </div>
                </div>

                <!-- ================= COLUMN 2: ACTIVE CHAT AREA ================= -->
                <div class="chat-main-column">
                    @if(isset($activeSellerChat) && $activeSellerChat)
                        <div class="chat-header-bar">
                            <div class="d-flex align-items-center gap-2.5" style="min-width: 0; flex: 1;">
                                @if($activeSellerAvatar)
                                    <img src="{{ $activeSellerAvatar }}" alt="{{ $activeSellerName }}" class="rounded-circle object-fit-cover flex-shrink-0" style="width: 38px; height: 38px;">
                                @else
                                    <div class="chat-header-subject-thumb">
                                        <i class="fa-solid fa-chalkboard-user"></i>
                                    </div>
                                @endif
                                <div style="min-width: 0; flex: 1;">
                                    <div class="d-flex align-items-center gap-2 flex-wrap" style="line-height: 1.25;">
                                        <span class="fw-bold text-dark text-truncate" style="font-size: 0.95rem; max-width: 240px;">{{ $activeSellerName }}</span>
                                        <span class="badge bg-primary-subtle text-primary rounded-pill text-truncate fw-semibold" style="font-size: 0.72rem; max-width: 260px;">
                                            {{ $activeSellerChat->subject_title }}
                                        </span>
                                    </div>
                                    <div class="text-secondary d-flex align-items-center gap-2 mt-1 flex-wrap" style="font-size: 0.75rem;">
                                        <span class="text-nowrap">Verified Educator &amp; Seller</span>
                                        @if($activeSellerChat->last_message_at)
                                            <span>&bull;</span>
                                            <span class="text-success fw-medium text-nowrap">
                                                <span class="chat-header-status-dot"></span>{{ $activeSellerChat->status ?: 'Active' }} &bull; {{ $activeSellerChat->last_message_at->diffForHumans() }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 fw-semibold text-nowrap cust-info-toggle-btn" data-bs-toggle="modal" data-bs-target="#sellerInfoDrawerModal">
                                    <i class="fa-solid fa-circle-info text-primary"></i>
                                    <span>Seller Info</span>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold text-nowrap" data-bs-toggle="modal" data-bs-target="#newSellerChatModal">
                                    <i class="fa-solid fa-plus me-1"></i> New Topic
                                </button>
                                <div class="dropdown flex-shrink-0">
                                    <button class="btn btn-sm btn-light border-0 rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical text-secondary"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <form method="POST" action="{{ route('customer.messages.seller-status', $activeSellerChat->id) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="{{ ($activeSellerChat->status === 'Resolved') ? 'active' : 'resolve' }}">
                                                <button type="submit" class="dropdown-item small">
                                                    <i class="fa-solid fa-circle-check me-2 text-success"></i>
                                                    {{ ($activeSellerChat->status === 'Resolved') ? 'Reopen Chat' : 'Mark as Resolved' }}
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Messages Thread Scroll Area -->
                        <div class="chat-messages-area" id="sellerChatBox">
                            <div class="chat-date-divider">
                                <span class="chat-date-pill">
                                    {{ $activeSellerChat->active_since ? $activeSellerChat->active_since->format('M d, Y') : ($activeSellerChat->created_at ? $activeSellerChat->created_at->format('M d, Y') : now()->format('M d, Y')) }}
                                </span>
                            </div>

                            @forelse($activeSellerChat->messages as $msg)
                                @php
                                    $isCustomer = ($msg->sender_type === 'customer');
                                    $isAdminMsg = ($msg->sender_type === 'admin');
                                    $rawAttUrl = trim((string) ($msg->attachment_url ?? ''));
                                    $attUrl = $rawAttUrl === '/assets/brochures/course-syllabus.pdf'
                                        ? route('messages.brochure.download', $activeSellerChat->id)
                                        : $rawAttUrl;
                                    $attType = $msg->attachment_type;
                                    $attName = \App\Support\ChatAttachmentHelper::attachmentDisplayName($attUrl, $attType);
                                @endphp

                                @if($isAdminMsg)
                                    <div class="chat-bubble-admin">
                                        <div class="fw-bold mb-1"><i class="fa-solid fa-shield-halved me-1"></i> {{ $msg->sender_name ?: 'Super Admin' }}</div>
                                        <div>{!! \App\Support\ChatAttachmentHelper::formatHtml($msg->message) !!}</div>
                                        <div class="small text-muted mt-1">{{ $msg->created_at ? $msg->created_at->format('M d, g:i A') : '' }}</div>
                                    </div>
                                @elseif($isCustomer)
                                    <div class="chat-msg-row-outgoing">
                                        <div class="chat-bubble-outgoing">
                                            <div>{!! \App\Support\ChatAttachmentHelper::formatHtml($msg->message) !!}</div>

                                            @if($attType === 'image' && $attUrl !== '')
                                                <div class="chat-attachment-img-wrap">
                                                    <img src="{{ $attUrl }}" alt="{{ $attName }}" onclick="openCustImageLightbox('{{ $attUrl }}', '{{ e($attName) }}')">
                                                </div>
                                                <a href="{{ $attUrl }}" download="{{ $attName }}" class="small text-white-50 text-decoration-none d-inline-block mt-1">
                                                    <i class="fa-solid fa-download me-1"></i> Download Image
                                                </a>
                                            @elseif(($attType === 'pdf' || $attType === 'document') && $attUrl !== '')
                                                <a href="{{ $attUrl }}" target="_blank" download="{{ $attName }}" class="chat-attachment-file-card">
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
                                @else
                                    <div class="chat-msg-row-incoming">
                                        <div class="conv-avatar-fallback flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.72rem;">{{ $activeSellerInitials }}</div>
                                        <div class="chat-bubble-incoming">
                                            <div class="fw-bold text-primary mb-1" style="font-size: 0.75rem;">
                                                {{ $msg->sender_name ?: $activeSellerName }}
                                            </div>
                                            <div>{!! \App\Support\ChatAttachmentHelper::formatHtml($msg->message) !!}</div>

                                            @if($attType === 'image' && $attUrl !== '')
                                                <div class="chat-attachment-img-wrap">
                                                    <img src="{{ $attUrl }}" alt="{{ $attName }}" onclick="openCustImageLightbox('{{ $attUrl }}', '{{ e($attName) }}')">
                                                </div>
                                                <a href="{{ $attUrl }}" download="{{ $attName }}" class="small text-primary text-decoration-none d-inline-block mt-1">
                                                    <i class="fa-solid fa-download me-1"></i> Download Image
                                                </a>
                                            @elseif(($attType === 'pdf' || $attType === 'document') && $attUrl !== '')
                                                <a href="{{ $attUrl }}" target="_blank" download="{{ $attName }}" class="chat-attachment-file-card">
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
                                <div class="my-auto text-center py-5 px-3 text-muted small">
                                    <div class="rounded-circle bg-white border shadow-sm mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;">
                                        <i class="fa-regular fa-paper-plane text-primary fs-5"></i>
                                    </div>
                                    <div class="fw-semibold text-dark mb-1">No messages yet</div>
                                    <div>Send a message, PDF, or image below to start chatting with {{ $activeSellerName }}.</div>
                                </div>
                            @endforelse
                        </div>

                        <!-- Attachment Preview Strip -->
                        <div class="chat-attachment-preview-bar d-none" id="custAttachmentPreview">
                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                <img id="custPreviewThumb" src="" alt="Preview" class="rounded d-none" style="width: 38px; height: 38px; object-fit: cover;">
                                <i id="custPreviewDocIcon" class="fa-solid fa-file-pdf text-danger fs-5 d-none"></i>
                                <span class="small fw-semibold text-dark text-truncate" id="custPreviewName"></span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2" onclick="clearCustAttachment()">
                                <i class="fa-solid fa-xmark"></i> Remove
                            </button>
                        </div>

                        <!-- Interactive Emoji Picker -->
                        <div class="emoji-picker-popover d-none" id="custEmojiPickerPopover">
                            @foreach(['😊','👍','🙏','🎉','📄','🎓','✅','❤️','🔥','💡','📚','⏰','💬','👏','✨','💯','👇','🤝'] as $em)
                                <button type="button" class="emoji-pick-btn" onclick="insertCustEmoji('{{ $em }}')">{{ $em }}</button>
                            @endforeach
                        </div>

                        <!-- Input Footer Bar matching Seller Messages -->
                        <form action="{{ route('customer.messages.send') }}" method="POST" enctype="multipart/form-data" id="custChatSendForm" class="chat-input-bar" onsubmit="return validateCustSendForm()">
                            @csrf
                            <input type="hidden" name="target" value="seller">
                            <input type="hidden" name="conversation_id" value="{{ $activeSellerChat->id }}">
                            <input type="file" name="attachment" id="custAttachmentInput" class="d-none" onchange="handleCustAttachmentSelect(this)">

                            <button type="button" class="chat-icon-btn" title="Attach PDF or Document" onclick="openCustAttachmentPicker('doc')">
                                <i class="fa-solid fa-paperclip"></i>
                            </button>

                            <input type="text" name="message" id="custChatMsgInput" class="chat-input-control"
                                   placeholder="Type a message to {{ $activeSellerName }}..." autocomplete="off">

                            <button type="button" class="chat-icon-btn" title="Add Emoji" onclick="toggleCustEmojiPicker(event)">
                                <i class="fa-regular fa-face-smile"></i>
                            </button>

                            <button type="button" class="chat-icon-btn" title="Send Image / Photo" onclick="openCustAttachmentPicker('image')">
                                <i class="fa-regular fa-image"></i>
                            </button>

                            <button type="submit" class="chat-send-btn" title="Send Message">
                                <i class="fa-solid fa-paper-plane" style="font-size: 0.95rem; margin-left: -2px;"></i>
                            </button>
                        </form>
                    @else
                        <div class="h-100 d-flex flex-column align-items-center justify-content-center text-secondary p-4 text-center">
                            <div class="rounded-circle bg-primary-subtle text-primary mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px; font-size: 1.8rem;">
                                <i class="fa-solid fa-comments"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-2">Message Purchased Sellers &amp; Educators</h5>
                            @if($sellerProfilesCol->isNotEmpty())
                                <p class="text-muted small mb-3" style="max-width: 420px;">
                                    Click any seller profile on the left to open the chat directly and send messages, PDFs, or images.
                                </p>
                                <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#newSellerChatModal">
                                    <i class="fa-solid fa-plus me-1"></i> Start a New Inquiry
                                </button>
                            @else
                                <p class="text-muted small mb-3" style="max-width: 420px;">
                                    You can message sellers whose courses or services you have purchased.
                                </p>
                                <a href="{{ route('courses') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm">
                                    Browse Courses &rarr;
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- ================= COLUMN 3: SELLER PROFILE & QUICK QUERIES ================= -->
                <div class="chat-info-column">
                    @if(isset($activeSellerChat) && $activeSellerChat)
                        <div class="chat-card text-center">
                            <div class="position-relative d-inline-block mb-2">
                                @if($activeSellerAvatar)
                                    <img src="{{ $activeSellerAvatar }}" alt="{{ $activeSellerName }}" class="rounded-circle shadow-sm" style="width: 60px; height: 60px; object-fit: cover;">
                                @else
                                    <div class="conv-avatar-fallback mx-auto shadow-sm" style="width: 60px; height: 60px; font-size: 1.25rem;">{{ $activeSellerInitials }}</div>
                                @endif
                                <span class="position-absolute bottom-0 end-0 bg-success border border-2 border-white rounded-circle" style="width: 13px; height: 13px;"></span>
                            </div>
                            <h6 class="fw-bold text-dark mb-0 text-truncate">{{ $activeSellerName }}</h6>
                            <div class="text-success small fw-medium mb-2">
                                <span class="chat-header-status-dot"></span>Verified Seller
                            </div>

                            <div class="text-start border-top pt-2 small text-secondary">
                                @if(!empty($activeSellerProfile['city']))
                                    <div class="d-flex align-items-center gap-2 mb-1.5">
                                        <i class="fa-solid fa-location-dot text-muted flex-shrink-0" style="width: 15px;"></i>
                                        <span class="text-truncate">{{ $activeSellerProfile['city'] }}</span>
                                    </div>
                                @endif
                                <div class="d-flex align-items-start gap-2 mb-2">
                                    <i class="fa-solid fa-tag text-muted mt-1 flex-shrink-0" style="width: 15px;"></i>
                                    <span class="fw-medium text-dark">Topic: {{ $activeSellerChat->subject_title }}</span>
                                </div>
                                @if(!empty($activeSellerProfile['items']))
                                    <div class="mt-2 pt-2 border-top">
                                        <div class="fw-semibold text-dark mb-1" style="font-size: 0.76rem;">Your Purchased Items:</div>
                                        @foreach(array_slice($activeSellerProfile['items'], 0, 4) as $pItem)
                                            <div class="small text-muted text-truncate mb-1" title="{{ $pItem['title'] }}">
                                                <i class="fa-solid fa-circle-check text-success me-1"></i>
                                                {{ $pItem['title'] }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @if(!empty($activeSellerProfile['business_slug']))
                                <a href="{{ route('business.profile', ['slug' => $activeSellerProfile['business_slug']]) }}" class="btn btn-outline-primary btn-sm w-100 rounded-3 fw-semibold mt-2">
                                    View Seller Profile &rarr;
                                </a>
                            @endif
                        </div>

                        <div class="chat-card">
                            <h6 class="fw-bold text-dark mb-2" style="font-size: 0.84rem;">Quick Questions</h6>
                            <button type="button" class="quick-action-btn" onclick="insertCustQuickPrompt('Hi, could you please share the updated syllabus / brochure PDF?')">
                                <span>📄</span><span>Request Syllabus / PDF</span>
                            </button>
                            <button type="button" class="quick-action-btn" onclick="insertCustQuickPrompt('Hello, what are the upcoming batch / session timings?')">
                                <span>⏰</span><span>Ask About Batch Timings</span>
                            </button>
                            <button type="button" class="quick-action-btn" onclick="insertCustQuickPrompt('Could you help me with my assignment / project query?')">
                                <span>💬</span><span>Project / Doubt Support</span>
                            </button>
                            <button type="button" class="quick-action-btn mb-0" onclick="insertCustQuickPrompt('Hi, I need assistance with my course / service access and certificate.')">
                                <span>🎓</span><span>Certificate &amp; Access Help</span>
                            </button>
                        </div>

                        <div class="chat-card">
                            <h6 class="fw-bold text-dark mb-2" style="font-size: 0.84rem;">Conversation Summary</h6>
                            <div class="d-flex justify-content-between align-items-center mb-1.5 small">
                                <span class="text-secondary">Total Messages</span>
                                <span class="fw-bold text-dark">{{ $activeSellerChat->messages->count() }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1.5 small">
                                <span class="text-secondary">Active Since</span>
                                <span class="fw-medium text-dark">
                                    {{ $activeSellerChat->active_since ? $activeSellerChat->active_since->format('M d, Y') : ($activeSellerChat->created_at ? $activeSellerChat->created_at->format('M d, Y') : '-') }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1.5 small">
                                <span class="text-secondary">Last Message</span>
                                <span class="fw-medium text-dark">
                                    {{ $activeSellerChat->last_message_at ? $activeSellerChat->last_message_at->format('g:i A') : '-' }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small">
                                <span class="text-secondary">Status</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                    {{ $activeSellerChat->status ?: 'Active' }}
                                </span>
                            </div>
                        </div>
                    @elseif($sellerProfilesCol->isNotEmpty())
                        <div class="chat-card">
                            <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Purchased Sellers</h6>
                            <p class="text-muted small mb-2">Click any profile below to start chatting directly:</p>
                            @foreach($sellerProfilesCol->take(5) as $sp)
                                <a href="{{ route('customer.messages.open-seller', ['seller_id' => $sp['seller_id'], 'course_title' => $sp['primary_item_title'], 'instructor_name' => $sp['name']]) }}"
                                   class="quick-action-btn">
                                    <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 24px; height: 24px; font-size: 0.65rem;">{{ $sp['initials'] }}</span>
                                    <span class="text-truncate">{{ $sp['name'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            @if(isset($activeSellerChat) && $activeSellerChat)
            <!-- Mobile / Laptop Seller Info & Quick Questions Modal -->
            <div class="modal fade" id="sellerInfoDrawerModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow-lg rounded-4">
                        <div class="modal-header border-bottom">
                            <h6 class="modal-title fw-bold mb-0">{{ $activeSellerName }} &bull; Seller Details</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body d-flex flex-column gap-3">
                            <div class="text-center">
                                @if($activeSellerAvatar)
                                    <img src="{{ $activeSellerAvatar }}" alt="{{ $activeSellerName }}" class="rounded-circle shadow-sm mb-2" style="width: 64px; height: 64px; object-fit: cover;">
                                @else
                                    <div class="conv-avatar-fallback mx-auto shadow-sm mb-2" style="width: 64px; height: 64px; font-size: 1.3rem;">{{ $activeSellerInitials }}</div>
                                @endif
                                <h6 class="fw-bold text-dark mb-0">{{ $activeSellerName }}</h6>
                                <small class="text-success fw-semibold">Verified Seller</small>
                            </div>
                            <div class="border-top pt-2 small text-secondary">
                                @if(!empty($activeSellerProfile['city']))
                                    <div class="mb-1"><i class="fa-solid fa-location-dot me-1"></i> {{ $activeSellerProfile['city'] }}</div>
                                @endif
                                <div class="mb-2 text-dark fw-medium"><i class="fa-solid fa-tag me-1 text-muted"></i> Topic: {{ $activeSellerChat->subject_title }}</div>
                                @if(!empty($activeSellerProfile['items']))
                                    <div class="fw-semibold text-dark mb-1">Your Purchased Items:</div>
                                    @foreach($activeSellerProfile['items'] as $pItem)
                                        <div class="small text-muted mb-1"><i class="fa-solid fa-circle-check text-success me-1"></i> {{ $pItem['title'] }} ({{ ucfirst($pItem['type'] ?? 'course') }})</div>
                                    @endforeach
                                @endif
                            </div>
                            <div class="border-top pt-2">
                                <div class="fw-bold small text-dark mb-2">Quick Questions</div>
                                <button type="button" class="quick-action-btn" onclick="insertCustQuickPrompt('Hi, could you please share the updated syllabus / brochure PDF?')"><span>📄</span><span>Request Syllabus / PDF</span></button>
                                <button type="button" class="quick-action-btn" onclick="insertCustQuickPrompt('Hello, what are the upcoming batch / session timings?')"><span>⏰</span><span>Ask About Batch Timings</span></button>
                                <button type="button" class="quick-action-btn" onclick="insertCustQuickPrompt('Could you help me with my assignment / project query?')"><span>💬</span><span>Project / Doubt Support</span></button>
                                <button type="button" class="quick-action-btn mb-0" onclick="insertCustQuickPrompt('Hi, I need assistance with my course / service access and certificate.')"><span>🎓</span><span>Certificate &amp; Access Help</span></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        @endif

    </div>
</div>

<!-- Modal: Start New Seller Chat -->
<div class="modal fade" id="newSellerChatModal" tabindex="-1" aria-labelledby="newSellerChatModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
            <div class="modal-header border-bottom pb-3">
                <div>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="newSellerChatModalLabel">
                        <i class="fa-solid fa-comment-medical text-primary me-2"></i> Message a Seller / Educator
                    </h5>
                    <small class="text-muted">Search or pick from all verified sellers, coaching institutes &amp; course instructors</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('customer.messages.send') }}" method="POST" id="newSellerChatForm">
                @csrf
                <input type="hidden" name="target" value="seller">
                <input type="hidden" name="seller_id" id="selectedSellerIdInput" value="{{ isset($purchasedCourseTargets) && $purchasedCourseTargets->isNotEmpty() ? $purchasedCourseTargets->first()['seller_id'] : '' }}">
                <input type="hidden" name="course_id" id="selectedCourseIdInput" value="{{ isset($purchasedCourseTargets) && $purchasedCourseTargets->isNotEmpty() && (($purchasedCourseTargets->first()['course_type'] ?? '') === 'catalog') ? ($purchasedCourseTargets->first()['course_id'] ?? '') : '' }}">
                <input type="hidden" name="course_title" id="selectedCourseTitleInput" value="{{ isset($purchasedCourseTargets) && $purchasedCourseTargets->isNotEmpty() ? $purchasedCourseTargets->first()['course_title'] : '' }}">
                <input type="hidden" name="instructor_name" id="selectedInstructorNameInput" value="{{ isset($purchasedCourseTargets) && $purchasedCourseTargets->isNotEmpty() ? $purchasedCourseTargets->first()['instructor_name'] : '' }}">
                <div class="modal-body pt-3" style="color: #0f172a;">
                    @if(isset($purchasedCourseTargets) && $purchasedCourseTargets->isNotEmpty())
                        <!-- Purchased Course Instructor Picker: Instructor Name (Course Name) -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1.5">
                                <label class="form-label small fw-bold text-dark mb-0">Select Purchased Course Instructor *</label>
                                <span class="badge bg-primary-subtle text-primary small">{{ $purchasedCourseTargets->count() }} purchased</span>
                            </div>
                            <input type="text" id="sellerFilterInput" class="form-control form-control-sm mb-2 bg-white text-dark border-secondary-subtle" placeholder="Search instructor or course name..." oninput="filterPurchasedTargets()">
                            <div id="purchasedInstructorList" class="border rounded-3 bg-white overflow-y-auto p-1.5 d-flex flex-column gap-1.5" style="max-height: 235px;">
                                @foreach($purchasedCourseTargets as $idx => $target)
                                    @php
                                        $isFirst = ($idx === 0);
                                        $catalogCid = (($target['course_type'] ?? '') === 'catalog') ? ($target['course_id'] ?? '') : '';
                                    @endphp
                                    @php
                                        $tInitials = \App\Support\ChatAttachmentHelper::initials($target['instructor_name']);
                                    @endphp
                                    <button type="button"
                                            class="purchased-target-item btn text-start w-100 px-3 py-2 rounded-3 border d-flex align-items-center justify-content-between gap-2 {{ $isFirst ? 'border-primary bg-primary-subtle' : 'bg-white border-light-subtle' }}"
                                            style="color: #0f172a; transition: all 0.15s ease;"
                                            data-seller-id="{{ $target['seller_id'] }}"
                                            data-course-id="{{ $catalogCid }}"
                                            data-course-title="{{ $target['course_title'] }}"
                                            data-instructor-name="{{ $target['instructor_name'] }}"
                                            data-search-text="{{ strtolower($target['instructor_name'] . ' ' . $target['course_title']) }}"
                                            onclick="selectPurchasedInstructor(this)">
                                        <span class="d-flex align-items-center gap-2 overflow-hidden">
                                            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.72rem;">{{ $tInitials }}</span>
                                            <span class="fw-semibold text-truncate" style="font-size: 0.9rem; line-height: 1.35;">
                                                {{ $target['instructor_name'] }} ({{ $target['course_title'] }})
                                            </span>
                                        </span>
                                        <span class="target-check badge rounded-pill {{ $isFirst ? 'bg-primary text-white' : 'bg-light text-muted border' }}" style="font-size: 0.7rem; flex-shrink: 0;">
                                            {!! $isFirst ? '<i class="fa-solid fa-check me-1"></i>Selected' : 'Select' !!}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                            <small class="text-muted d-block mt-1">Click any row above — formatted as Instructor (Course).</small>
                        </div>
                        <!-- Subject / Inquiry Topic -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Subject / Course Name *</label>
                            <input type="text" name="subject_title" id="subjectTitleInput" class="form-control rounded-3" placeholder="e.g. Question about your course syllabus or schedule" required>
                        </div>

                        <!-- Message Body -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Your Message / Query *</label>
                            <textarea name="message" id="messageBodyInput" rows="4" class="form-control rounded-3" placeholder="Ask about batches, curriculum, prerequisites, project guidance, or assignments..." required></textarea>
                        </div>
                    @else
                        <div class="alert alert-info border-0 rounded-3 mb-3 small">
                            <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-lock me-1 text-primary"></i> Course Purchase Required</div>
                            You can only message instructors whose courses you have bought. Purchase a course first to start a direct chat with its instructor.
                            <div class="mt-2">
                                <a href="{{ route('courses') }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">Browse Courses &rarr;</a>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Close</button>
                    @if(isset($purchasedCourseTargets) && $purchasedCourseTargets->isNotEmpty())
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                            <i class="fa-solid fa-paper-plane me-1"></i> Send Inquiry
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Image Lightbox Preview -->
<div class="modal fade" id="custImageLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white rounded-4 border-0">
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title text-truncate" id="custLightboxTitle">Image Attachment</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img id="custLightboxImg" src="" alt="Preview" class="img-fluid rounded-3" style="max-height: 75vh;">
            </div>
            <div class="modal-footer border-0 pt-1">
                <a id="custLightboxDownload" href="#" download class="btn btn-primary btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-download me-1"></i> Download
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    function filterCustSidebarRows() {
        const q = (document.getElementById('custSidebarProfileSearch')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.cust-sidebar-row').forEach(el => {
            const hay = (el.getAttribute('data-filter-text') || '').toLowerCase();
            el.style.display = (!q || hay.includes(q)) ? 'flex' : 'none';
        });
    }

    function toggleCustEmojiPicker(e) {
        if (e) e.stopPropagation();
        document.getElementById('custEmojiPickerPopover')?.classList.toggle('d-none');
    }

    document.addEventListener('click', function(e) {
        const pop = document.getElementById('custEmojiPickerPopover');
        if (pop && !pop.classList.contains('d-none') && !pop.contains(e.target)) {
            pop.classList.add('d-none');
        }
    });

    function insertCustEmoji(emoji) {
        const input = document.getElementById('custChatMsgInput');
        if (!input) return;
        const start = input.selectionStart ?? input.value.length;
        const end = input.selectionEnd ?? input.value.length;
        input.value = input.value.slice(0, start) + emoji + ' ' + input.value.slice(end);
        input.focus();
        document.getElementById('custEmojiPickerPopover')?.classList.add('d-none');
    }

    function insertCustQuickPrompt(promptText) {
        const drawerEl = document.getElementById('sellerInfoDrawerModal');
        if (drawerEl) {
            const modalInst = bootstrap.Modal.getInstance(drawerEl);
            if (modalInst) modalInst.hide();
        }
        const input = document.getElementById('custChatMsgInput');
        if (!input) return;
        input.value = promptText;
        input.focus();
    }

    function openCustImageLightbox(url, title) {
        document.getElementById('custLightboxImg').src = url;
        document.getElementById('custLightboxTitle').textContent = title || 'Image';
        document.getElementById('custLightboxDownload').href = url;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('custImageLightboxModal')).show();
    }

    function openCustAttachmentPicker(mode) {
        const input = document.getElementById('custAttachmentInput');
        if (!input) return;
        if (mode === 'image') {
            input.setAttribute('accept', 'image/png,image/jpeg,image/webp,image/gif');
        } else {
            input.setAttribute('accept', '.pdf,.doc,.docx,.txt,application/pdf');
        }
        input.click();
    }

    function handleCustAttachmentSelect(input) {
        const file = input.files && input.files[0];
        const bar = document.getElementById('custAttachmentPreview');
        const thumb = document.getElementById('custPreviewThumb');
        const docIcon = document.getElementById('custPreviewDocIcon');
        const nameEl = document.getElementById('custPreviewName');
        if (!file || !bar) return;

        nameEl.textContent = file.name;
        if (file.type && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                thumb.src = e.target.result;
                thumb.classList.remove('d-none');
                docIcon.classList.add('d-none');
            };
            reader.readAsDataURL(file);
        } else {
            thumb.classList.add('d-none');
            docIcon.classList.remove('d-none');
        }
        bar.classList.remove('d-none');
        bar.classList.add('d-flex');
    }

    function clearCustAttachment() {
        const input = document.getElementById('custAttachmentInput');
        const bar = document.getElementById('custAttachmentPreview');
        if (input) input.value = '';
        if (bar) {
            bar.classList.add('d-none');
            bar.classList.remove('d-flex');
        }
    }

    function validateCustSendForm() {
        const txt = (document.getElementById('custChatMsgInput')?.value || '').trim();
        const file = document.getElementById('custAttachmentInput')?.files?.[0];
        if (!txt && !file) {
            document.getElementById('custChatMsgInput')?.focus();
            return false;
        }
        return true;
    }

    function filterPurchasedTargets() {
        const term = (document.getElementById('sellerFilterInput')?.value || '').trim().toLowerCase();
        document.querySelectorAll('#purchasedInstructorList .purchased-target-item').forEach(function(btn) {
            const hay = btn.getAttribute('data-search-text') || '';
            btn.classList.toggle('d-none', term !== '' && !hay.includes(term));
        });
    }

    function selectPurchasedInstructor(btn) {
        if (!btn) return;

        // Clear active state on all options
        document.querySelectorAll('#purchasedInstructorList .purchased-target-item').forEach(function(el) {
            el.classList.remove('border-primary', 'bg-primary-subtle');
            el.classList.add('bg-white', 'border-light-subtle');
            const badge = el.querySelector('.target-check');
            if (badge) {
                badge.className = 'target-check badge rounded-pill bg-light text-muted border';
                badge.textContent = 'Select';
            }
        });

        // Mark clicked item active
        btn.classList.remove('bg-white', 'border-light-subtle');
        btn.classList.add('border-primary', 'bg-primary-subtle');
        const activeBadge = btn.querySelector('.target-check');
        if (activeBadge) {
            activeBadge.className = 'target-check badge rounded-pill bg-primary text-white';
            activeBadge.innerHTML = '<i class="fa-solid fa-check me-1"></i>Selected';
        }

        const sellerId = btn.getAttribute('data-seller-id') || '';
        const courseId = btn.getAttribute('data-course-id') || '';
        const courseTitle = btn.getAttribute('data-course-title') || '';
        const instructorName = btn.getAttribute('data-instructor-name') || '';

        const sidInput = document.getElementById('selectedSellerIdInput');
        if (sidInput) sidInput.value = sellerId;

        const cidInput = document.getElementById('selectedCourseIdInput');
        if (cidInput) cidInput.value = courseId;

        const ctInput = document.getElementById('selectedCourseTitleInput');
        if (ctInput) ctInput.value = courseTitle;

        const inInput = document.getElementById('selectedInstructorNameInput');
        if (inInput) inInput.value = instructorName;

        const subjectInput = document.getElementById('subjectTitleInput');
        if (subjectInput && courseTitle) {
            subjectInput.value = 'Inquiry for ' + courseTitle;
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        const firstBtn = document.querySelector('#purchasedInstructorList .purchased-target-item');
        if (firstBtn && !document.getElementById('subjectTitleInput')?.value) {
            selectPurchasedInstructor(firstBtn);
        }
        var chatBox = document.getElementById("sellerChatBox");
        if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    });
</script>
@endsection
