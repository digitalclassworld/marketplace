@extends('admin.layouts.admin')

@section('title', 'Blog & CMS Management - Super Admin')

@section('styles')
<style>
    .cms-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.15rem 1.35rem;
        height: 100%;
        cursor: pointer;
        position: relative;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .cms-kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
    }
    .cms-kpi-card:focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 2px;
    }
    .cms-kpi-link-hint {
        font-size: 0.72rem;
        font-weight: 600;
        color: #2563eb;
        opacity: 0.85;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .cms-kpi-card:hover .cms-kpi-link-hint {
        opacity: 1;
        transform: translateX(2px);
    }
    .cms-modal-header-blue   { background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); }
    .cms-modal-header-green  { background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); }
    .cms-modal-header-purple { background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%); }
    .cms-modal-header-orange { background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); }
    .cms-icon-circle {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .kpi-icon-blue   { background: #eff6ff; color: #2563eb; }
    .kpi-icon-green  { background: #ecfdf5; color: #059669; }
    .kpi-icon-purple { background: #f5f3ff; color: #7c3aed; }
    .kpi-icon-orange { background: #fff7ed; color: #ea580c; }

    .cms-tabs-nav {
        border-bottom: 2px solid #e2e8f0;
        gap: 0.25rem;
    }
    .cms-tabs-nav .nav-link {
        border: none;
        color: #64748b;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.65rem 1.15rem;
        border-radius: 8px 8px 0 0;
        background: transparent;
        transition: all 0.15s ease;
        text-decoration: none;
        position: relative;
        white-space: nowrap;
    }
    .cms-tabs-nav .nav-link:hover {
        color: #0f172a;
        background: #f8fafc;
    }
    .cms-tabs-nav .nav-link.active {
        color: #0066ff;
        background: transparent;
        font-weight: 700;
    }
    .cms-tabs-nav .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: #0066ff;
    }

    .badge-pill-type {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.22rem 0.6rem;
        border-radius: 6px;
        background: #eff6ff;
        color: #2563eb;
        display: inline-block;
    }

    .cat-badge {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.22rem 0.6rem;
        border-radius: 6px;
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
    }
    .cat-technology { background: #f5f3ff; color: #7c3aed; }
    .cat-business   { background: #fff7ed; color: #c2410c; }
    .cat-marketing  { background: #ecfdf5; color: #047857; }
    .cat-education  { background: #eff6ff; color: #1d4ed8; }
    .cat-career     { background: #eef2ff; color: #4338ca; }
    .cat-software   { background: #fdf4ff; color: #a21caf; }
    .cat-teaching   { background: #fff1f2; color: #be123c; }
    .cat-offers     { background: #fff7ed; color: #ea580c; }
    .cat-trends     { background: #f5f3ff; color: #6d28d9; }

    .status-badge-post {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.24rem 0.7rem;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .status-published { background: #dcfce7; color: #15803d; }
    .status-draft     { background: #fef3c7; color: #b45309; }
    .status-scheduled { background: #ffedd5; color: #c2410c; }

    .cms-table thead th {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.85rem 0.9rem;
        font-size: 0.72rem;
        letter-spacing: 0.04em;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .cms-table tbody td {
        padding: 0.9rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .cms-action-btn {
        font-size: 0.76rem;
        font-weight: 600;
        padding: 0.35rem 0.65rem;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        white-space: nowrap;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-3 px-lg-4 py-3">

    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Blog & CMS</h1>
            <p class="text-muted small mb-0">Create, edit, publish, and manage articles on Digital Class Knowledge Hub.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.cms.create') }}" class="btn btn-primary px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2" style="background-color: #0066ff; border-color: #0066ff;">
                <i class="fa-solid fa-plus"></i> Create Post
            </a>
            <a href="{{ route('blog.index') }}" target="_blank" rel="noopener noreferrer" class="btn btn-white border bg-white text-dark px-3 py-2 fw-medium shadow-sm d-inline-flex align-items-center gap-2">
                <i class="fa-solid fa-arrow-up-right-from-square text-primary"></i> View Live Blog
            </a>
            <button type="button" class="btn btn-white border bg-white text-secondary px-3 py-2 fw-medium shadow-sm d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#categoriesModal">
                <i class="fa-solid fa-folder-tree text-muted"></i> Categories ({{ $categories->count() }})
            </button>
            <a href="{{ route('admin.cms.export') }}" class="btn btn-white border bg-white text-secondary px-3 py-2 fw-medium shadow-sm d-inline-flex align-items-center gap-2">
                <i class="fa-regular fa-file-excel text-success"></i> Export CSV
            </a>
        </div>
    </div>

    {{-- 4 Interactive KPI Cards (Click any card to open its detailed popup) --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="cms-kpi-card shadow-sm d-flex flex-column justify-content-between"
                 role="button"
                 tabindex="0"
                 data-bs-toggle="modal"
                 data-bs-target="#totalPostsModal"
                 aria-label="Open Total Posts details">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted fw-semibold small">Total Posts</span>
                        <div class="cms-icon-circle kpi-icon-blue">
                            <i class="fa-regular fa-newspaper"></i>
                        </div>
                    </div>
                    <h2 class="h3 fw-bold text-dark mb-1" id="cmsTotalPosts">{{ $stats['total_posts'] ?? '0' }}</h2>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 pt-2 mt-2 border-top border-light">
                    <span class="text-muted small">{{ $counts['drafts'] ?? 0 }} drafts • {{ $counts['scheduled'] ?? 0 }} scheduled</span>
                    <span class="cms-kpi-link-hint">Details <i class="fa-solid fa-arrow-right ms-1"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="cms-kpi-card shadow-sm d-flex flex-column justify-content-between"
                 role="button"
                 tabindex="0"
                 data-bs-toggle="modal"
                 data-bs-target="#publishedPostsModal"
                 aria-label="Open Published Live details">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted fw-semibold small">Published Live</span>
                        <div class="cms-icon-circle kpi-icon-green">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>
                    <h2 class="h3 fw-bold text-dark mb-1" id="cmsPublishedPosts">{{ $stats['published_posts'] ?? '0' }}</h2>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 pt-2 mt-2 border-top border-light">
                    <span class="text-muted small">Visible on public blog</span>
                    <span class="cms-kpi-link-hint text-success">Details <i class="fa-solid fa-arrow-right ms-1"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="cms-kpi-card shadow-sm d-flex flex-column justify-content-between"
                 role="button"
                 tabindex="0"
                 data-bs-toggle="modal"
                 data-bs-target="#articleViewsModal"
                 aria-label="Open Total Article Views breakdown">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted fw-semibold small">Total Article Views</span>
                        <div class="cms-icon-circle kpi-icon-purple">
                            <i class="fa-regular fa-eye"></i>
                        </div>
                    </div>
                    <h2 class="h3 fw-bold text-dark mb-1" id="cmsTotalViews">{{ $stats['total_views'] ?? '0' }}</h2>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 pt-2 mt-2 border-top border-light">
                    <span class="text-muted small">Across all articles</span>
                    <span class="cms-kpi-link-hint" style="color: #7c3aed;">Analytics <i class="fa-solid fa-arrow-right ms-1"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="cms-kpi-card shadow-sm d-flex flex-column justify-content-between"
                 role="button"
                 tabindex="0"
                 data-bs-toggle="modal"
                 data-bs-target="#readerCommentsModal"
                 aria-label="Open Reader Comments details">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted fw-semibold small">Reader Comments</span>
                        <div class="cms-icon-circle kpi-icon-orange">
                            <i class="fa-regular fa-comment-dots"></i>
                        </div>
                    </div>
                    <h2 class="h3 fw-bold text-dark mb-1" id="cmsTotalComments">{{ $stats['total_comments'] ?? '0' }}</h2>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 pt-2 mt-2 border-top border-light">
                    <span class="text-muted small">Submitted discussions</span>
                    <span class="cms-kpi-link-hint" style="color: #ea580c;">View All <i class="fa-solid fa-arrow-right ms-1"></i></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Status Tabs --}}
    <div class="d-flex cms-tabs-nav mb-3 overflow-auto">
        <a href="{{ route('admin.cms.index', array_merge(request()->query(), ['tab' => 'all', 'page' => 1])) }}" class="nav-link {{ $currentTab === 'all' ? 'active' : '' }}">
            All Posts ({{ number_format($counts['all'] ?? 0) }})
        </a>
        <a href="{{ route('admin.cms.index', array_merge(request()->query(), ['tab' => 'published', 'page' => 1])) }}" class="nav-link {{ $currentTab === 'published' ? 'active' : '' }}">
            Published ({{ number_format($counts['published'] ?? 0) }})
        </a>
        <a href="{{ route('admin.cms.index', array_merge(request()->query(), ['tab' => 'drafts', 'page' => 1])) }}" class="nav-link {{ $currentTab === 'drafts' ? 'active' : '' }}">
            Drafts ({{ number_format($counts['drafts'] ?? 0) }})
        </a>
        <a href="{{ route('admin.cms.index', array_merge(request()->query(), ['tab' => 'scheduled', 'page' => 1])) }}" class="nav-link {{ $currentTab === 'scheduled' ? 'active' : '' }}">
            Scheduled ({{ number_format($counts['scheduled'] ?? 0) }})
        </a>
        <a href="{{ route('admin.cms.index', array_merge(request()->query(), ['tab' => 'pages', 'page' => 1])) }}" class="nav-link {{ $currentTab === 'pages' ? 'active' : '' }}">
            Pages ({{ number_format($counts['pages'] ?? 0) }})
        </a>
    </div>

    {{-- Dynamic Filter Bar --}}
    <form action="{{ route('admin.cms.index') }}" method="GET" class="card border-0 shadow-sm p-3 mb-4 rounded-3 bg-white">
        <input type="hidden" name="tab" value="{{ $currentTab }}">
        <input type="hidden" name="per_page" value="{{ $perPage ?? 10 }}">

        <div class="row g-2 align-items-center">
            <div class="col-lg-4 col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted ps-3 pe-2"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-1" placeholder="Search by title, keyword or author..." value="{{ $search ?? '' }}">
                    <button type="submit" class="btn btn-primary px-3" style="background-color: #0066ff; border-color: #0066ff;">Search</button>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <select name="type" class="form-select text-secondary" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="Blog" {{ ($typeFilter ?? '') === 'Blog' ? 'selected' : '' }}>Blog Post</option>
                    <option value="Page" {{ ($typeFilter ?? '') === 'Page' ? 'selected' : '' }}>Page</option>
                    <option value="News" {{ ($typeFilter ?? '') === 'News' ? 'selected' : '' }}>News</option>
                    <option value="Announcement" {{ ($typeFilter ?? '') === 'Announcement' ? 'selected' : '' }}>Announcement</option>
                </select>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <select name="category" class="form-select text-secondary" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}" {{ ($categoryFilter ?? '') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-2 col-md-4 col-6">
                <select name="author" class="form-select text-secondary" onchange="this.form.submit()">
                    <option value="">All Authors</option>
                    @foreach($authors as $authorName)
                        <option value="{{ $authorName }}" {{ ($authorFilter ?? '') === $authorName ? 'selected' : '' }}>{{ $authorName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-2 col-md-8 col-6 d-flex gap-2">
                <select name="status" class="form-select text-secondary" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="Published" {{ ($statusFilter ?? '') === 'Published' ? 'selected' : '' }}>Published</option>
                    <option value="Draft" {{ ($statusFilter ?? '') === 'Draft' ? 'selected' : '' }}>Draft</option>
                    <option value="Scheduled" {{ ($statusFilter ?? '') === 'Scheduled' ? 'selected' : '' }}>Scheduled</option>
                </select>
                <a href="{{ route('admin.cms.index') }}" class="btn btn-outline-secondary px-2.5 d-inline-flex align-items-center justify-content-center flex-shrink-0" title="Reset Filters">
                    <i class="fa-solid fa-rotate-right"></i>
                </a>
            </div>
        </div>
    </form>

    {{-- Full-Width Posts Table --}}
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 cms-table" id="postsTable">
                <thead>
                    <tr>
                        <th style="width: 55px;">ID</th>
                        <th style="min-width: 300px;">Article</th>
                        <th style="min-width: 140px;">Category & Type</th>
                        <th style="min-width: 140px;">Author</th>
                        <th style="width: 90px;">Views</th>
                        <th style="width: 115px;">Status</th>
                        <th style="min-width: 130px;">Published At</th>
                        <th class="text-end pe-4" style="min-width: 245px;">Actions</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.84rem;">
                    @forelse($posts as $post)
                        @php
                            $catClass = 'cat-' . strtolower($post->category);
                            $statusClass = 'status-' . strtolower($post->status);
                        @endphp
                        <tr>
                            <td class="text-muted fw-semibold">#{{ $post->id }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <a href="{{ route('admin.cms.edit', $post->id) }}" class="flex-shrink-0">
                                        <img src="{{ $post->featured_image_url }}"
                                             alt="{{ $post->title }}"
                                             class="rounded-3 border"
                                             style="width: 68px; height: 48px; object-fit: cover;"
                                             onerror="this.onerror=null;this.src='{{ \App\Models\Post::placeholderSvg($post->title, $post->category) }}';">
                                    </a>
                                    <div class="min-width-0">
                                        <a href="{{ route('admin.cms.edit', $post->id) }}" class="fw-bold text-dark text-decoration-none d-block text-truncate" style="max-width: 320px;">
                                            {{ $post->title }}
                                        </a>
                                        <div class="d-flex align-items-center gap-2 mt-0.5">
                                            <span class="text-muted text-truncate font-monospace" style="font-size: 0.72rem; max-width: 260px;">/blog/{{ $post->slug }}</span>
                                            @if($post->has_missing_upload)
                                                <span class="badge bg-warning-subtle text-warning-emphasis" style="font-size: 0.65rem;" title="Previous image was lost before persistent storage — click Edit to re-upload">
                                                    <i class="fa-solid fa-triangle-exclamation me-0.5"></i> Re-upload image
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    <span class="cat-badge {{ $catClass }}">{{ $post->category }}</span>
                                    <span class="badge-pill-type">{{ $post->type ?? 'Blog' }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $post->author_avatar_url }}"
                                         alt="{{ $post->author_name }}"
                                         class="rounded-circle border flex-shrink-0"
                                         style="width: 28px; height: 28px; object-fit: cover;"
                                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($post->author_name ?: 'Admin') }}&background=0066ff&color=fff&size=100&bold=true';">
                                    <span class="text-dark fw-medium" style="font-size: 0.8rem;">{{ $post->author_name }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="text-secondary fw-medium d-inline-flex align-items-center gap-1">
                                    <i class="fa-regular fa-eye text-primary" style="font-size: 0.75rem;"></i>
                                    <span data-post-views="{{ $post->id }}">{{ number_format($post->views) }}</span>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge-post {{ $statusClass }}">
                                    <i class="fa-solid fa-circle" style="font-size: 0.4rem;"></i>
                                    {{ $post->status }}
                                </span>
                            </td>
                            <td>
                                @if($post->published_at)
                                    <div class="fw-semibold text-dark">{{ $post->published_at->format('d M Y') }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $post->published_at->format('h:i A') }}</div>
                                @else
                                    <span class="text-muted small">Not published</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center justify-content-end gap-1.5 flex-nowrap">
                                    <a href="{{ route('blog.show', $post->slug) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="btn btn-sm btn-outline-primary cms-action-btn"
                                       title="View Live Post">
                                        <i class="fa-regular fa-eye"></i>
                                        <span>View</span>
                                    </a>
                                    <a href="{{ route('admin.cms.edit', $post->id) }}"
                                       class="btn btn-sm btn-primary cms-action-btn"
                                       style="background-color: #0066ff; border-color: #0066ff;"
                                       title="Edit Post">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                        <span>Edit</span>
                                    </a>
                                    <form action="{{ route('admin.cms.toggle-status', $post->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-secondary cms-action-btn"
                                                title="{{ $post->status === 'Published' ? 'Move to Draft' : 'Publish Now' }}">
                                            <i class="fa-solid {{ $post->status === 'Published' ? 'fa-eye-slash' : 'fa-check' }}"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.cms.destroy', $post->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Permanently delete this blog post?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger cms-action-btn"
                                                title="Delete Post">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-regular fa-newspaper fs-1 text-secondary opacity-50 mb-3 d-block"></i>
                                <h6 class="fw-bold text-dark">No Blog Posts Found</h6>
                                <p class="small mb-3">Create your first blog post or adjust the current filters.</p>
                                <a href="{{ route('admin.cms.create') }}" class="btn btn-sm btn-primary rounded-pill px-4">
                                    <i class="fa-solid fa-plus me-1"></i> Create First Post
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Dynamic Pagination Footer --}}
        @if($posts->total() > 0)
        <div class="card-footer bg-white border-top px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="text-muted small">
                Showing <strong>{{ $posts->firstItem() }}</strong> to <strong>{{ $posts->lastItem() }}</strong> of <strong>{{ number_format($posts->total()) }}</strong> posts
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
                {{ $posts->links('pagination::bootstrap-5') }}

                <form action="{{ route('admin.cms.index') }}" method="GET" class="d-flex align-items-center gap-2 text-muted small">
                    <input type="hidden" name="tab" value="{{ $currentTab }}">
                    @if(!empty($search))<input type="hidden" name="search" value="{{ $search }}">@endif
                    @if(!empty($typeFilter))<input type="hidden" name="type" value="{{ $typeFilter }}">@endif
                    @if(!empty($categoryFilter))<input type="hidden" name="category" value="{{ $categoryFilter }}">@endif
                    @if(!empty($authorFilter))<input type="hidden" name="author" value="{{ $authorFilter }}">@endif
                    @if(!empty($statusFilter))<input type="hidden" name="status" value="{{ $statusFilter }}">@endif
                    <span>Show</span>
                    <select name="per_page" class="form-select form-select-sm" style="width: 72px;" onchange="this.form.submit()">
                        <option value="10" {{ ($perPage ?? 10) == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ ($perPage ?? 10) == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ ($perPage ?? 10) == 50 ? 'selected' : '' }}>50</option>
                    </select>
                    <span>per page</span>
                </form>
            </div>
        </div>
        @endif
    </div>

</div>

{{-- 1. Total Posts Overview Modal --}}
<div class="modal fade" id="totalPostsModal" tabindex="-1" aria-labelledby="totalPostsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 cms-modal-header-blue px-4 py-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="cms-icon-circle bg-white text-primary shadow-sm">
                        <i class="fa-regular fa-newspaper"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="totalPostsModalLabel">Total Posts Overview</h5>
                            <span class="badge bg-primary rounded-pill">{{ $counts['all'] ?? 0 }} Total</span>
                        </div>
                        <p class="text-muted small mb-0">Complete breakdown of all articles and pages in your CMS.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-4">
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-success-subtle text-center">
                            <div class="h5 fw-bold text-success mb-0">{{ $counts['published'] ?? 0 }}</div>
                            <div class="small text-success-emphasis fw-medium">Published</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-warning-subtle text-center">
                            <div class="h5 fw-bold text-warning-emphasis mb-0">{{ $counts['drafts'] ?? 0 }}</div>
                            <div class="small text-warning-emphasis fw-medium">Drafts</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-info-subtle text-center">
                            <div class="h5 fw-bold text-info-emphasis mb-0">{{ $counts['scheduled'] ?? 0 }}</div>
                            <div class="small text-info-emphasis fw-medium">Scheduled</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-light border text-center">
                            <div class="h5 fw-bold text-dark mb-0">{{ $counts['pages'] ?? 0 }}</div>
                            <div class="small text-muted fw-medium">Pages</div>
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold text-dark mb-3 small text-uppercase" style="letter-spacing: 0.04em;">All Articles</h6>
                <div class="d-flex flex-column gap-2">
                    @forelse($allPostsSummary as $item)
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2.5 rounded-3 border bg-light-subtle">
                            <div class="d-flex align-items-center gap-3 min-width-0">
                                <img src="{{ $item->featured_image_url }}" alt="{{ $item->title }}" class="rounded-2 border flex-shrink-0" style="width: 52px; height: 38px; object-fit: cover;">
                                <div class="min-width-0">
                                    <div class="fw-semibold text-dark text-truncate" style="max-width: 340px;">{{ $item->title }}</div>
                                    <div class="d-flex align-items-center gap-2 small text-muted" style="font-size: 0.74rem;">
                                        <span class="badge bg-white border text-dark">{{ $item->category }}</span>
                                        <span class="status-badge-post status-{{ strtolower($item->status) }}" style="font-size: 0.68rem;">{{ $item->status }}</span>
                                        <span>• {{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                                <a href="{{ route('blog.show', $item->slug) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-2 px-2.5">
                                    <i class="fa-regular fa-eye"></i> View
                                </a>
                                <a href="{{ route('admin.cms.edit', $item->id) }}" class="btn btn-sm btn-primary rounded-2 px-2.5" style="background-color: #0066ff; border-color: #0066ff;">
                                    <i class="fa-regular fa-pen-to-square"></i> Edit
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No posts created yet.</div>
                    @endforelse
                </div>
            </div>
            <div class="modal-footer border-top bg-light px-4 py-3 d-flex justify-content-between">
                <a href="{{ route('admin.cms.create') }}" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" style="background-color: #0066ff; border-color: #0066ff;">
                    <i class="fa-solid fa-plus me-1"></i> Create New Post
                </a>
                <button type="button" class="btn btn-light border btn-sm rounded-3 px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- 2. Published Live Modal --}}
<div class="modal fade" id="publishedPostsModal" tabindex="-1" aria-labelledby="publishedPostsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 cms-modal-header-green px-4 py-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="cms-icon-circle bg-white text-success shadow-sm">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="publishedPostsModalLabel">Published Live Articles</h5>
                            <span class="badge bg-success rounded-pill">{{ $counts['published'] ?? 0 }} Live</span>
                        </div>
                        <p class="text-muted small mb-0">Articles currently live and visible to public visitors.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                @php
                    $publishedOnly = $allPostsSummary->where('status', 'Published');
                @endphp
                <div class="d-flex flex-column gap-2.5">
                    @forelse($publishedOnly as $pubItem)
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3 border bg-white shadow-sm">
                            <div class="d-flex align-items-center gap-3 min-width-0">
                                <img src="{{ $pubItem->featured_image_url }}" alt="{{ $pubItem->title }}" class="rounded-3 border flex-shrink-0" style="width: 58px; height: 42px; object-fit: cover;">
                                <div class="min-width-0">
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 340px;">{{ $pubItem->title }}</div>
                                    <div class="small text-muted text-truncate font-monospace" style="font-size: 0.72rem; max-width: 340px;">
                                        /blog/{{ $pubItem->slug }}
                                    </div>
                                    <div class="small text-muted mt-0.5" style="font-size: 0.74rem;">
                                        <span class="text-success fw-semibold"><i class="fa-solid fa-circle me-1" style="font-size: 0.45rem;"></i>Live</span>
                                        • {{ $pubItem->published_at ? $pubItem->published_at->format('d M Y, h:i A') : 'Published' }}
                                        • By {{ $pubItem->author_name }}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                                <a href="{{ route('blog.show', $pubItem->slug) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-2 px-2.5">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open
                                </a>
                                <a href="{{ route('admin.cms.edit', $pubItem->id) }}" class="btn btn-sm btn-outline-secondary rounded-2 px-2.5">
                                    <i class="fa-regular fa-pen-to-square"></i> Edit
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">No articles are currently published.</div>
                    @endforelse
                </div>
            </div>
            <div class="modal-footer border-top bg-light px-4 py-3 d-flex justify-content-between">
                <a href="{{ route('blog.index') }}" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm rounded-3 px-3 fw-semibold">
                    <i class="fa-solid fa-globe me-1"></i> Open Public Blog
                </a>
                <button type="button" class="btn btn-light border btn-sm rounded-3 px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- 3. Total Article Views Analytics Modal --}}
<div class="modal fade" id="articleViewsModal" tabindex="-1" aria-labelledby="articleViewsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 cms-modal-header-purple px-4 py-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="cms-icon-circle bg-white shadow-sm" style="color: #7c3aed;">
                        <i class="fa-regular fa-eye"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="articleViewsModalLabel">Article Views & Real-Time Traffic</h5>
                            <span class="badge rounded-pill text-white" style="background-color: #7c3aed;" id="modalTotalViewsBadge">{{ $stats['total_views'] ?? '0' }} Views</span>
                        </div>
                        <p class="text-muted small mb-0">Live view distribution and recent reader activity across articles.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-4">
                    <div class="col-4">
                        <div class="p-3 rounded-3 border bg-light-subtle text-center">
                            <div class="h5 fw-bold mb-0" style="color: #7c3aed;" id="modalTotalViewsCount">{{ $stats['total_views'] ?? '0' }}</div>
                            <div class="small text-muted fw-medium">Total Reader Views</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 border bg-light-subtle text-center">
                            <div class="h5 fw-bold text-dark mb-0" id="modalViewsTodayCount">{{ $stats['views_today'] ?? '0' }}</div>
                            <div class="small text-muted fw-medium">Views Recorded Today</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 border bg-light-subtle text-center">
                            <div class="h5 fw-bold text-success mb-0">{{ $counts['published'] ?? 0 }}</div>
                            <div class="small text-muted fw-medium">Active Articles</div>
                        </div>
                    </div>
                </div>

                @php
                    $totalViewsRaw = max(1, (int) $allPostsSummary->sum('views'));
                    $rankedPosts = $allPostsSummary->sortByDesc('views')->values();
                @endphp
                <h6 class="fw-bold text-dark mb-3 small text-uppercase" style="letter-spacing: 0.04em;">Views Breakdown by Article</h6>
                <div class="d-flex flex-column gap-3 mb-4" id="articleViewsBreakdownList">
                    @forelse($rankedPosts as $idx => $vp)
                        @php
                            $pct = $allPostsSummary->sum('views') > 0 ? round(($vp->views / $totalViewsRaw) * 100) : 0;
                        @endphp
                        <div class="p-3 rounded-3 border bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-1.5 gap-2">
                                <div class="d-flex align-items-center gap-2 min-width-0">
                                    <span class="badge bg-light text-dark border fw-bold">#{{ $idx + 1 }}</span>
                                    <a href="{{ route('blog.show', $vp->slug) }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-dark text-decoration-none text-truncate" style="max-width: 360px;">{{ $vp->title }}</a>
                                    <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">{{ $vp->category }}</span>
                                </div>
                                <span class="fw-bold small flex-shrink-0" style="color: #7c3aed;">{{ number_format($vp->views) }} {{ $vp->views === 1 ? 'view' : 'views' }} ({{ $pct }}%)</span>
                            </div>
                            <div class="progress rounded-pill" style="height: 8px; background-color: #f3e8ff;">
                                <div class="progress-bar rounded-pill" role="progressbar" style="width: {{ $pct }}%; background-color: #7c3aed;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-3 text-muted small">No articles found.</div>
                    @endforelse
                </div>

                <h6 class="fw-bold text-dark mb-2.5 small text-uppercase" style="letter-spacing: 0.04em;">Recent Reader Activity</h6>
                <div class="list-group list-group-flush border rounded-3 overflow-hidden" id="recentViewLogsList">
                    @forelse($recentViewLogs as $log)
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3 small">
                            <div class="min-width-0">
                                <span class="fw-semibold text-dark text-truncate d-inline-block align-middle" style="max-width: 360px;">{{ $log->title }}</span>
                                <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.68rem;">{{ $log->category }}</span>
                            </div>
                            <span class="text-muted flex-shrink-0" style="font-size: 0.74rem;">
                                <i class="fa-regular fa-clock me-1"></i>{{ \Illuminate\Support\Carbon::parse($log->created_at)->diffForHumans() }}
                            </span>
                        </div>
                    @empty
                        <div class="list-group-item text-center text-muted small py-3">No recent reader visits recorded yet.</div>
                    @endforelse
                </div>
            </div>
            <div class="modal-footer border-top bg-light px-4 py-3 d-flex justify-content-between">
                <span class="text-muted small"><i class="fa-solid fa-tower-broadcast text-success me-1"></i> Updates automatically in real time</span>
                <button type="button" class="btn btn-light border btn-sm rounded-3 px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- 4. Reader Comments Modal --}}
<div class="modal fade" id="readerCommentsModal" tabindex="-1" aria-labelledby="readerCommentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 cms-modal-header-orange px-4 py-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="cms-icon-circle bg-white shadow-sm" style="color: #ea580c;">
                        <i class="fa-regular fa-comment-dots"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="readerCommentsModalLabel">Reader Comments & Discussions</h5>
                            <span class="badge rounded-pill text-white" style="background-color: #ea580c;">{{ $stats['total_comments'] ?? '0' }} Comments</span>
                        </div>
                        <p class="text-muted small mb-0">Submitted comments and moderation controls for your articles.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-column gap-3">
                    @forelse($recentComments as $cmt)
                        <div class="p-3 rounded-3 border bg-white shadow-sm">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-circle text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #ea580c; font-size: 0.85rem;">
                                        {{ strtoupper(substr($cmt->name ?: 'R', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small">{{ $cmt->name }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $cmt->email ?: 'No email provided' }} • {{ $cmt->created_at ? $cmt->created_at->diffForHumans() : 'Recently' }}
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1.5">
                                    <span class="badge {{ $cmt->is_approved ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill">
                                        {{ $cmt->is_approved ? 'Approved' : 'Hidden' }}
                                    </span>
                                    <form action="{{ route('admin.cms.comments.toggle', $cmt->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-2 px-2 py-0.5" style="font-size: 0.72rem;" title="{{ $cmt->is_approved ? 'Hide comment' : 'Approve comment' }}">
                                            {{ $cmt->is_approved ? 'Hide' : 'Approve' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.cms.comments.destroy', $cmt->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this comment permanently?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2 py-0.5" style="font-size: 0.72rem;" title="Delete comment">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <p class="mb-2 text-dark small bg-light rounded-2 p-2.5 border-start border-3 border-warning">
                                "{{ $cmt->comment }}"
                            </p>
                            @if($cmt->post)
                                <div class="small text-muted" style="font-size: 0.74rem;">
                                    On article:
                                    <a href="{{ route('blog.show', $cmt->post->slug) }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-primary text-decoration-none">
                                        {{ $cmt->post->title }} <i class="fa-solid fa-arrow-up-right-from-square ms-0.5" style="font-size: 0.65rem;"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="fa-regular fa-comment-dots fs-2 opacity-50 mb-2 d-block"></i>
                            <div class="fw-semibold text-dark small">No Reader Comments Yet</div>
                            <p class="small mb-0">Comments submitted on published blog articles will appear here for moderation.</p>
                        </div>
                    @endforelse
                </div>
            </div>
            <div class="modal-footer border-top bg-light px-4 py-3 d-flex justify-content-end">
                <button type="button" class="btn btn-light border btn-sm rounded-3 px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Categories Modal --}}
<div class="modal fade" id="categoriesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Blog Categories</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <ul class="list-group list-group-flush mb-0" style="font-size: 0.85rem;">
                    @foreach($categories as $cat)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-1">
                            <span><i class="fa-regular fa-folder me-2 text-primary"></i> {{ $cat->name }}</span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $cat->posts_count ?? 0 }} {{ ($cat->posts_count ?? 0) === 1 ? 'Post' : 'Posts' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const statsUrl = "{{ route('admin.cms.live-stats') }}";
        const blogBase = "{{ url('/blog') }}";

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        document.querySelectorAll('.cms-kpi-card[data-bs-target]').forEach(function (card) {
            card.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    card.click();
                }
            });
        });

        async function refreshCmsLiveStats() {
            try {
                const res = await fetch(statsUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store'
                });
                if (!res.ok) return;
                const data = await res.json();

                const totalPostsEl = document.getElementById('cmsTotalPosts');
                const publishedPostsEl = document.getElementById('cmsPublishedPosts');
                const totalViewsEl = document.getElementById('cmsTotalViews');
                const totalCommentsEl = document.getElementById('cmsTotalComments');

                if (totalPostsEl && data.total_posts !== undefined) totalPostsEl.textContent = data.total_posts;
                if (publishedPostsEl && data.published_posts !== undefined) publishedPostsEl.textContent = data.published_posts;
                if (totalViewsEl && data.total_views !== undefined) totalViewsEl.textContent = data.total_views;
                if (totalCommentsEl && data.total_comments !== undefined) totalCommentsEl.textContent = data.total_comments;

                const modalViewsBadge = document.getElementById('modalTotalViewsBadge');
                const modalViewsCount = document.getElementById('modalTotalViewsCount');
                const modalViewsToday = document.getElementById('modalViewsTodayCount');
                if (modalViewsBadge && data.total_views !== undefined) modalViewsBadge.textContent = data.total_views + ' Views';
                if (modalViewsCount && data.total_views !== undefined) modalViewsCount.textContent = data.total_views;
                if (modalViewsToday && data.views_today !== undefined) modalViewsToday.textContent = data.views_today;

                if (data.post_views) {
                    document.querySelectorAll('[data-post-views]').forEach(function (el) {
                        const id = el.getAttribute('data-post-views');
                        if (data.post_views[id] !== undefined) {
                            el.textContent = data.post_views[id];
                        }
                    });
                }

                const breakdownEl = document.getElementById('articleViewsBreakdownList');
                if (breakdownEl && Array.isArray(data.views_breakdown)) {
                    const totalRaw = Math.max(1, Number(data.total_views_raw || 0));
                    if (data.views_breakdown.length === 0) {
                        breakdownEl.innerHTML = '<div class="text-center py-3 text-muted small">No articles found.</div>';
                    } else {
                        breakdownEl.innerHTML = data.views_breakdown.map(function (vp, idx) {
                            const viewsNum = Number(vp.views || 0);
                            const pct = Number(data.total_views_raw || 0) > 0 ? Math.round((viewsNum / totalRaw) * 100) : 0;
                            const viewLabel = viewsNum === 1 ? 'view' : 'views';
                            return '<div class="p-3 rounded-3 border bg-white">'
                                + '<div class="d-flex justify-content-between align-items-center mb-1.5 gap-2">'
                                + '<div class="d-flex align-items-center gap-2 min-width-0">'
                                + '<span class="badge bg-light text-dark border fw-bold">#' + (idx + 1) + '</span>'
                                + '<a href="' + blogBase + '/' + encodeURIComponent(vp.slug || '') + '" target="_blank" rel="noopener noreferrer" class="fw-semibold text-dark text-decoration-none text-truncate" style="max-width: 360px;">' + escapeHtml(vp.title) + '</a>'
                                + '<span class="badge bg-light text-muted border" style="font-size: 0.68rem;">' + escapeHtml(vp.category) + '</span>'
                                + '</div>'
                                + '<span class="fw-bold small flex-shrink-0" style="color: #7c3aed;">' + viewsNum.toLocaleString() + ' ' + viewLabel + ' (' + pct + '%)</span>'
                                + '</div>'
                                + '<div class="progress rounded-pill" style="height: 8px; background-color: #f3e8ff;">'
                                + '<div class="progress-bar rounded-pill" role="progressbar" style="width: ' + pct + '%; background-color: #7c3aed;" aria-valuenow="' + pct + '" aria-valuemin="0" aria-valuemax="100"></div>'
                                + '</div>'
                                + '</div>';
                        }).join('');
                    }
                }

                const logsEl = document.getElementById('recentViewLogsList');
                if (logsEl && Array.isArray(data.recent_view_logs)) {
                    if (data.recent_view_logs.length === 0) {
                        logsEl.innerHTML = '<div class="list-group-item text-center text-muted small py-3">No recent reader visits recorded yet.</div>';
                    } else {
                        logsEl.innerHTML = data.recent_view_logs.map(function (log) {
                            return '<div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3 small">'
                                + '<div class="min-width-0">'
                                + '<span class="fw-semibold text-dark text-truncate d-inline-block align-middle" style="max-width: 360px;">' + escapeHtml(log.title) + '</span>'
                                + '<span class="badge bg-light text-secondary border ms-1" style="font-size: 0.68rem;">' + escapeHtml(log.category) + '</span>'
                                + '</div>'
                                + '<span class="text-muted flex-shrink-0" style="font-size: 0.74rem;"><i class="fa-regular fa-clock me-1"></i>' + escapeHtml(log.time) + '</span>'
                                + '</div>';
                        }).join('');
                    }
                }
            } catch (e) {
                // Ignore transient network errors
            }
        }

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            } else {
                refreshCmsLiveStats();
            }
        });
        window.addEventListener('focus', refreshCmsLiveStats);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                refreshCmsLiveStats();
            }
        });
        setInterval(refreshCmsLiveStats, 5000);
    })();
</script>
@endpush
@endsection
