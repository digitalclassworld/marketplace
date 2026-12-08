@extends('customer.layouts.customer')

@section('title', 'Messages & Support - Digital Class World')

@section('content')
<div class="py-4 bg-light" style="min-height: calc(100vh - 200px);">
    <div class="container">
        <!-- Header -->
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-regular fa-message text-primary me-2"></i> Messages &amp; Support Desk
                </h3>
                <p class="text-muted small mb-0">Direct communication with Digital Class support advisors and verified sellers / instructors</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('customer.dashboard') }}" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
                </a>
                <a href="https://wa.me/919876543210?text=Hello%20Digital%20Class%20Support" target="_blank" class="btn btn-success btn-sm fw-semibold rounded-pill px-3 shadow-sm">
                    <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp Support
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- Message Mode Nav Tabs: 1) Msg to Digital Class Support, 2) Msg to Seller -->
        <div class="card border-0 shadow-sm rounded-4 p-2 bg-white mb-4">
            <ul class="nav nav-pills nav-fill gap-2" id="messageHubTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a href="{{ route('customer.messages', ['tab' => 'support']) }}"
                       class="nav-link rounded-3 fw-bold py-2.5 d-flex align-items-center justify-content-center gap-2 {{ ($activeTab ?? 'support') === 'support' ? 'active bg-primary text-white shadow-sm' : 'text-dark bg-light' }}">
                        <i class="fa-solid fa-headset fs-5"></i>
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
                       class="nav-link rounded-3 fw-bold py-2.5 d-flex align-items-center justify-content-center gap-2 {{ ($activeTab ?? 'support') === 'sellers' ? 'active bg-primary text-white shadow-sm' : 'text-dark bg-light' }}">
                        <i class="fa-solid fa-store fs-5"></i>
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
            <!-- ===================== SECTION 2: SELLER & INSTRUCTOR CHATS ===================== -->
            <div class="row g-4 mb-4">
                <!-- Left Col: Active Conversations List & New Chat Button -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden mb-4">
                        <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="fa-solid fa-comments text-primary me-2"></i> Seller Chats
                            </h6>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#newSellerChatModal">
                                <i class="fa-solid fa-plus me-1"></i> New Query
                            </button>
                        </div>

                        <div class="list-group list-group-flush" style="max-height: 520px; overflow-y: auto;">
                            @if(isset($sellerChats) && $sellerChats->isNotEmpty())
                                @foreach($sellerChats as $chat)
                                    @php
                                        $customSubjectInst = (!empty($chat->subject_type) && !str_starts_with((string)$chat->subject_type, 'Course: #') && $chat->subject_type !== 'Course Inquiry' && $chat->subject_type !== 'Course / Service Query')
                                            ? $chat->subject_type
                                            : null;
                                        $sellerName = $customSubjectInst ?: ($chat->seller?->store_name ?: ($chat->seller?->businessDetail?->business_name ?: 'Course Seller'));
                                        $isActive = isset($activeSellerChat) && $activeSellerChat->id === $chat->id;
                                        $sellerAvatar = \App\Support\ChatAttachmentHelper::resolveAvatarUrl($chat->seller?->user?->avatar);
                                        $sellerInitials = \App\Support\ChatAttachmentHelper::initials($sellerName);
                                        $cleanLastMsg = \App\Support\ChatAttachmentHelper::plainSnippet($chat->last_message, 60);
                                    @endphp
                                    <a href="{{ route('customer.messages', ['tab' => 'sellers', 'chat_id' => $chat->id]) }}"
                                       class="list-group-item list-group-item-action p-3 border-bottom {{ $isActive ? 'bg-primary-subtle border-start border-4 border-primary' : '' }}">
                                        <div class="d-flex align-items-center gap-3">
                                            @if($sellerAvatar)
                                                <img src="{{ $sellerAvatar }}" alt="{{ $sellerName }}" class="rounded-circle object-fit-cover flex-shrink-0" style="width: 44px; height: 44px;"
                                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                                <div class="rounded-circle bg-primary text-white d-none align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 44px; height: 44px; font-size: 0.85rem;">
                                                    {{ $sellerInitials }}
                                                </div>
                                            @else
                                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 44px; height: 44px; font-size: 0.85rem;">
                                                    {{ $sellerInitials }}
                                                </div>
                                            @endif
                                            <div class="flex-grow-1 overflow-hidden">
                                                <div class="d-flex justify-content-between align-items-baseline">
                                                    <h6 class="fw-bold text-dark text-truncate mb-0" style="font-size: 0.9rem;">{{ $sellerName }}</h6>
                                                    <small class="text-muted flex-shrink-0" style="font-size: 0.7rem;">
                                                        {{ $chat->last_message_at ? $chat->last_message_at->diffForHumans() : '' }}
                                                    </small>
                                                </div>
                                                <p class="text-muted small text-truncate mb-0" style="font-size: 0.8rem;">
                                                    {{ $chat->subject_title }}
                                                </p>
                                                <p class="text-secondary small text-truncate mb-0" style="font-size: 0.75rem;">
                                                    {{ $cleanLastMsg }}
                                                </p>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            @else
                                <div class="text-center py-5 px-3 text-muted">
                                    <i class="fa-solid fa-shop fs-1 text-muted mb-3 d-block opacity-50"></i>
                                    <h6 class="fw-bold text-dark mb-1">No seller conversations yet</h6>
                                    <p class="small text-muted mb-3">Have questions regarding a course, syllabus, or live session? Message any instructor directly.</p>
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#newSellerChatModal">
                                        <i class="fa-solid fa-comment-dots me-1"></i> Ask a Seller
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Right Col: Conversation Thread & Message Input -->
                <div class="col-lg-8">
                    @if(isset($activeSellerChat) && $activeSellerChat)
                        @php
                            $activeCustomInst = (!empty($activeSellerChat->subject_type) && !str_starts_with((string)$activeSellerChat->subject_type, 'Course: #') && $activeSellerChat->subject_type !== 'Course Inquiry' && $activeSellerChat->subject_type !== 'Course / Service Query')
                                ? $activeSellerChat->subject_type
                                : null;
                            $activeSellerName = $activeCustomInst ?: ($activeSellerChat->seller?->store_name ?: ($activeSellerChat->seller?->businessDetail?->business_name ?: 'Course Seller'));
                            $activeSellerAvatar = \App\Support\ChatAttachmentHelper::resolveAvatarUrl($activeSellerChat->seller?->user?->avatar);
                            $activeSellerInitials = \App\Support\ChatAttachmentHelper::initials($activeSellerName);
                        @endphp
                        <div class="card border-0 shadow-sm rounded-4 bg-white d-flex flex-column" style="height: 600px;">
                            <!-- Active Chat Header -->
                            <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-white rounded-top-4">
                                <div class="d-flex align-items-center gap-3">
                                    @if($activeSellerAvatar)
                                        <img src="{{ $activeSellerAvatar }}" alt="{{ $activeSellerName }}" class="rounded-circle object-fit-cover flex-shrink-0" style="width: 44px; height: 44px;"
                                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                        <div class="rounded-circle bg-primary text-white d-none align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 44px; height: 44px; font-size: 0.9rem;">
                                            {{ $activeSellerInitials }}
                                        </div>
                                    @else
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 44px; height: 44px; font-size: 0.9rem;">
                                            {{ $activeSellerInitials }}
                                        </div>
                                    @endif
                                    <div>
                                        <h6 class="fw-bold text-dark mb-0">{{ $activeSellerName }}</h6>
                                        <small class="text-muted">{{ $activeSellerChat->subject_title }}</small>
                                    </div>
                                </div>
                                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1.5 small">
                                    <i class="fa-solid fa-circle me-1" style="font-size: 0.45rem;"></i> Active Chat
                                </span>
                            </div>

                            <!-- Messages Thread Scroll Area -->
                            <div class="flex-grow-1 p-4 overflow-y-auto bg-light d-flex flex-column gap-3" id="sellerChatBox">
                                @forelse($activeSellerChat->messages as $msg)
                                    @php
                                        $isCustomer = ($msg->sender_type === 'customer');
                                        $rawAttUrl = trim((string) ($msg->attachment_url ?? ''));
                                        $attUrl = $rawAttUrl === '/assets/brochures/course-syllabus.pdf'
                                            ? route('messages.brochure.download', $activeSellerChat->id)
                                            : $rawAttUrl;
                                        $attType = $msg->attachment_type;
                                        $attName = \App\Support\ChatAttachmentHelper::attachmentDisplayName($attUrl, $attType);
                                    @endphp
                                    <div class="d-flex {{ $isCustomer ? 'justify-content-end' : 'justify-content-start' }}">
                                        <div class="p-3 rounded-4 shadow-sm" style="max-width: 75%; background: {{ $isCustomer ? '#0066ff' : '#ffffff' }}; color: {{ $isCustomer ? '#ffffff' : '#1e293b' }}; border: {{ $isCustomer ? 'none' : '1px solid #e2e8f0' }};">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                                <strong class="small" style="font-size: 0.78rem;">
                                                    {{ $isCustomer ? 'You' : ($msg->sender_name ?: $activeSellerName) }}
                                                </strong>
                                                <small style="font-size: 0.65rem; opacity: 0.8;">
                                                    {{ $msg->created_at ? $msg->created_at->format('h:i A') : '' }}
                                                </small>
                                            </div>
                                            <div style="font-size: 0.88rem; line-height: 1.45;">{!! \App\Support\ChatAttachmentHelper::formatHtml($msg->message) !!}</div>

                                            @if($attType === 'image' && $attUrl !== '')
                                                <div class="mt-2 rounded-3 overflow-hidden" style="max-width: 240px;">
                                                    <a href="{{ $attUrl }}" target="_blank">
                                                        <img src="{{ $attUrl }}" alt="{{ $attName }}" class="img-fluid rounded-3" style="max-height: 200px; object-fit: cover;">
                                                    </a>
                                                </div>
                                                <a href="{{ $attUrl }}" download="{{ $attName }}" class="small {{ $isCustomer ? 'text-white-50' : 'text-primary' }} text-decoration-none d-inline-block mt-1">
                                                    <i class="fa-solid fa-download me-1"></i> Download Image
                                                </a>
                                            @elseif(($attType === 'pdf' || $attType === 'document') && $attUrl !== '')
                                                <a href="{{ $attUrl }}" target="_blank" download="{{ $attName }}"
                                                   class="mt-2 p-2 rounded-3 d-flex align-items-center gap-2 text-decoration-none {{ $isCustomer ? 'bg-white bg-opacity-25 text-white' : 'bg-light border text-dark' }}">
                                                    <i class="fa-solid {{ $attType === 'pdf' ? 'fa-file-pdf text-danger' : 'fa-file-lines text-primary' }} fs-5"></i>
                                                    <span class="small text-truncate flex-grow-1">{{ $attName }}</span>
                                                    <i class="fa-solid fa-download"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-5 text-muted">
                                        <i class="fa-regular fa-comment-dots fs-3 mb-2 d-block"></i>
                                        <p class="small mb-0">No messages yet. Send a message, PDF, or image below to start chatting.</p>
                                    </div>
                                @endforelse
                            </div>

                            <!-- Attachment Preview Strip -->
                            <div class="px-3 py-2 bg-light border-top d-none align-items-center justify-content-between gap-2" id="custAttachmentPreview">
                                <div class="d-flex align-items-center gap-2 overflow-hidden">
                                    <img id="custPreviewThumb" src="" alt="Preview" class="rounded d-none" style="width: 34px; height: 34px; object-fit: cover;">
                                    <i id="custPreviewDocIcon" class="fa-solid fa-file-pdf text-danger fs-5 d-none"></i>
                                    <span class="small fw-semibold text-dark text-truncate" id="custPreviewName"></span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2" onclick="clearCustAttachment()">Remove</button>
                            </div>

                            <!-- Message Input Form -->
                            <div class="p-3 bg-white border-top rounded-bottom-4">
                                <form action="{{ route('customer.messages.send') }}" method="POST" enctype="multipart/form-data" id="custChatSendForm" class="d-flex align-items-center gap-2" onsubmit="return validateCustSendForm()">
                                    @csrf
                                    <input type="hidden" name="target" value="seller">
                                    <input type="hidden" name="conversation_id" value="{{ $activeSellerChat->id }}">
                                    <input type="file" name="attachment" id="custAttachmentInput" class="d-none" onchange="handleCustAttachmentSelect(this)">
                                    <button type="button" class="btn btn-light btn-sm rounded-circle flex-shrink-0" title="Attach PDF / Document" onclick="openCustAttachmentPicker('doc')">
                                        <i class="fa-solid fa-paperclip text-secondary"></i>
                                    </button>
                                    <button type="button" class="btn btn-light btn-sm rounded-circle flex-shrink-0" title="Attach Image" onclick="openCustAttachmentPicker('image')">
                                        <i class="fa-regular fa-image text-secondary"></i>
                                    </button>
                                    <input type="text" name="message" id="custChatMsgInput" class="form-control rounded-pill px-3" placeholder="Type your message to {{ $activeSellerName }}..." autocomplete="off">
                                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm flex-shrink-0">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Send
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <!-- No Active Chat Selected -->
                        <div class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center d-flex align-items-center justify-content-center" style="height: 600px;">
                            <div style="max-width: 420px;">
                                <div class="rounded-circle bg-primary-subtle text-primary mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px; font-size: 1.8rem;">
                                    <i class="fa-solid fa-comments"></i>
                                </div>
                                <h5 class="fw-bold text-dark mb-2">Message Course Sellers &amp; Educators</h5>
                                <p class="text-muted small mb-4">
                                    Connect directly with teachers, institutes, and sellers to ask questions about syllabus, class schedules, discounts, or project guidance.
                                </p>
                                <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#newSellerChatModal">
                                    <i class="fa-solid fa-plus me-1"></i> Start a New Inquiry
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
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

<script>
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
