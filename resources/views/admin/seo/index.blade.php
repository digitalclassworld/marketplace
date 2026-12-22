@extends('admin.layouts.admin')

@section('title', 'SEO Management - Digital Class Super Admin')

@section('content')
@php
    $isStudioTab = in_array($tab, ['dashboard', 'global', 'categories', 'listing'], true);
@endphp
<div class="container-fluid px-3 px-xl-4 py-3">

    <!-- Flash messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 small py-2.5 px-3 mb-3 d-flex align-items-center" role="alert">
            <i class="fa-solid fa-circle-check me-2 fs-6"></i>
            <span>{{ session('success') }}</span>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 small py-2.5 px-3 mb-3" role="alert">
            <strong class="d-block mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Please fix the validation errors:</strong>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Page Header & Action Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold text-dark mb-1">SEO Management</h1>
            <p class="text-muted small mb-0">Configure global SEO, dynamic meta templates, sitemaps, 301 redirects, schema markup, and blog SEO.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.seo.export') }}" class="btn btn-sm btn-outline-secondary rounded-3 bg-white text-dark fw-semibold px-3 py-2">
                <i class="fa-solid fa-download me-1 text-muted"></i> Export CSV
            </a>
            <a href="{{ route('sitemap.xml') }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 bg-white text-dark fw-semibold px-3 py-2">
                <i class="fa-solid fa-sitemap me-1 text-muted"></i> View Sitemap
            </a>
            <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 bg-white text-dark fw-semibold px-3 py-2">
                <i class="fa-solid fa-arrow-up-right-from-square me-1 text-muted"></i> View Website
            </a>
            @if($isStudioTab)
                <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold px-3 py-2" onclick="document.getElementById('seoGlobalForm').submit();">
                    <i class="fa-solid fa-floppy-disk me-1.5"></i> Save Settings
                </button>
            @endif
        </div>
    </div>

    <!-- 6 KPI Metric Cards Row -->
    <div class="row g-3 mb-4">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <a href="{{ route('admin.seo.index', ['tab' => 'dashboard']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100 kpi-seo-card">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div class="rounded-3 d-flex align-items-center justify-content-center bg-white shadow-xs border" style="width: 40px; height: 40px;">
                            <i class="fa-brands fa-google fs-5" style="color: #ea4335;"></i>
                        </div>
                        <span class="badge bg-success-subtle text-success fw-semibold rounded-pill small" style="font-size: 0.7rem;">
                            {{ $kpi['indexed_growth'] }}
                        </span>
                    </div>
                    <div class="text-muted small fw-medium mb-1">Google Index Status</div>
                    <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['indexed_pages'] }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ $kpi['indexed_sub'] }}</div>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <a href="{{ route('admin.seo.index', ['tab' => 'listing']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100 kpi-seo-card">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #eff6ff; color: #2563eb;">
                            <i class="fa-solid fa-file-lines fs-6"></i>
                        </div>
                    </div>
                    <div class="text-muted small fw-medium mb-1">Total SEO Pages</div>
                    <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['total_seo_pages'] }}</div>
                    <div class="text-muted text-truncate" title="{{ $kpi['total_seo_sub'] }}" style="font-size: 0.7rem;">{{ $kpi['total_seo_sub'] }}</div>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <a href="{{ route('admin.seo.index', ['tab' => 'sitemap']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100 kpi-seo-card">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #ecfdf5; color: #10b981;">
                            <i class="fa-solid fa-sitemap fs-6"></i>
                        </div>
                    </div>
                    <div class="text-muted small fw-medium mb-1">Sitemap Status</div>
                    <div class="fs-4 fw-bold text-success mb-1">{{ $kpi['sitemap_status'] }}</div>
                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $kpi['sitemap_sub'] }}</div>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <a href="{{ route('admin.seo.index', ['tab' => 'sitemap']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100 kpi-seo-card">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #eff6ff; color: #0284c7;">
                            <i class="fa-solid fa-robot fs-6"></i>
                        </div>
                    </div>
                    <div class="text-muted small fw-medium mb-1">Robots.txt</div>
                    <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['robots_status'] }}</div>
                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $kpi['robots_sub'] }}</div>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <a href="{{ route('admin.seo.index', ['tab' => 'analytics']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100 kpi-seo-card">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-xs" style="width: 40px; height: 40px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); font-size: 0.85rem;">
                            {{ $kpi['seo_score_num'] }}
                        </div>
                    </div>
                    <div class="text-muted small fw-medium mb-1">SEO Score</div>
                    <div class="fs-4 fw-bold text-success mb-1">{{ $kpi['seo_score'] }}</div>
                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $kpi['seo_score_label'] }}</div>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <a href="{{ route('admin.seo.index', ['tab' => 'redirects']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100 kpi-seo-card">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #fdf2f8; color: #db2777;">
                            <i class="fa-solid fa-route fs-6"></i>
                        </div>
                        <span class="badge bg-primary-subtle text-primary fw-semibold rounded-pill small" style="font-size: 0.7rem;">
                            {{ $redirects->count() }} Rules
                        </span>
                    </div>
                    <div class="text-muted small fw-medium mb-1">301 Redirect Hits</div>
                    <div class="fs-4 fw-bold text-dark mb-1">{{ number_format($redirectHits) }}</div>
                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">Active URL forwarding</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Navigation Tabs Bar (Mirrors 9 Sidebar Sub-Modules) -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="px-3 pt-2 border-bottom d-flex align-items-center gap-2 overflow-auto scrollbar-none" style="scrollbar-width: none;">
            @php
                $seoTabs = [
                    'dashboard'  => ['label' => 'SEO Dashboard',      'icon' => 'fa-gauge-high'],
                    'global'     => ['label' => 'Global Settings',    'icon' => 'fa-gear'],
                    'categories' => ['label' => 'Category SEO',       'icon' => 'fa-folder-tree'],
                    'listing'    => ['label' => 'Listing SEO',        'icon' => 'fa-layer-group'],
                    'sitemap'    => ['label' => 'Sitemap & Robots',   'icon' => 'fa-sitemap'],
                    'redirects'  => ['label' => 'Redirects (301/404)','icon' => 'fa-arrow-turn-down'],
                    'schema'     => ['label' => 'Schema Markup',      'icon' => 'fa-code'],
                    'blog'       => ['label' => 'SEO Blog Templates', 'icon' => 'fa-newspaper'],
                    'analytics'  => ['label' => 'Analytics & Reports','icon' => 'fa-chart-simple'],
                ];
            @endphp
            @foreach($seoTabs as $tKey => $tCfg)
                <a href="{{ route('admin.seo.index', ['tab' => $tKey, 'section' => $tKey === 'categories' ? 'categories' : $section]) }}"
                   class="tab-link px-3 py-2.5 text-decoration-none fw-semibold small {{ $tab === $tKey ? 'active-tab' : 'text-muted' }}">
                    <i class="fa-solid {{ $tCfg['icon'] }} me-1.5"></i> {{ $tCfg['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- SEO DASHBOARD OVERVIEW (Shown when tab === 'dashboard')      -->
    <!-- ============================================================ -->
    @if($tab === 'dashboard')
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <h2 class="h6 fw-bold text-dark mb-0">SEO Health &amp; Readiness Checklist</h2>
                            <p class="text-muted small mb-0">Live automated check of global metadata, templates, schema, and indexing readiness.</p>
                        </div>
                        <span class="badge bg-success-subtle text-success fw-bold px-3 py-1.5 rounded-pill">{{ $kpi['seo_score'] }} {{ $kpi['seo_score_label'] }}</span>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @foreach($auditItems as $audit)
                            <div class="p-2.5 rounded-3 border bg-light d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2 small">
                                    <i class="fa-solid {{ $audit['ok'] ? 'fa-circle-check text-success' : 'fa-triangle-exclamation text-warning' }}"></i>
                                    <span class="fw-semibold text-dark">{{ $audit['label'] }}</span>
                                </div>
                                <a href="{{ route('admin.seo.index', ['tab' => $audit['tab']]) }}" class="btn btn-xs btn-outline-primary rounded-2">Configure</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <h2 class="h6 fw-bold text-dark mb-3">Indexed Marketplace Coverage</h2>
                    <div class="d-flex flex-column gap-2.5 small">
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted"><i class="fa-solid fa-graduation-cap text-primary me-2"></i>Active Courses</span><span class="fw-bold text-dark">{{ number_format($counts['courses']) }}</span></div>
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted"><i class="fa-solid fa-briefcase text-info me-2"></i>Active Services</span><span class="fw-bold text-dark">{{ number_format($counts['services']) }}</span></div>
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted"><i class="fa-solid fa-box-open text-success me-2"></i>Active Products</span><span class="fw-bold text-dark">{{ number_format($counts['products']) }}</span></div>
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted"><i class="fa-solid fa-building text-warning me-2"></i>Business Listings</span><span class="fw-bold text-dark">{{ number_format($counts['businesses']) }}</span></div>
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted"><i class="fa-solid fa-newspaper text-secondary me-2"></i>Published Blog Posts</span><span class="fw-bold text-dark">{{ number_format($counts['posts']) }}</span></div>
                        <div class="d-flex justify-content-between py-2"><span class="text-muted"><i class="fa-solid fa-arrow-turn-down text-danger me-2"></i>Active 301/302 Redirects</span><span class="fw-bold text-dark">{{ $redirects->where('is_active', true)->count() }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================================ -->
    <!-- MAIN 3-COLUMN STUDIO (Global / Category / Listing / Dashboard)-->
    <!-- ============================================================ -->
    @if($isStudioTab)
    <form action="{{ route('admin.seo.update') }}" method="POST" id="seoGlobalForm" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="active_tab" value="{{ $tab }}">
        <input type="hidden" name="active_section" id="activeSectionInput" value="{{ $section }}">
        <input type="hidden" name="has_seo_toggles" value="1">

        <div class="row g-4">
            <!-- 1. COLUMN 1: Global SEO Settings (Styled like screenshot) -->
            <div class="col-xl-4 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <h2 class="h6 fw-bold text-dark mb-1">Global SEO Settings</h2>
                    <p class="text-muted small mb-3" style="font-size: 0.75rem;">Applied marketplace-wide as defaults and merged dynamically with your section templates.</p>

                    <!-- Website Title -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Website Title <span class="text-danger">*</span></label>
                        <input type="text" name="site_title" id="siteTitleInput" value="{{ old('site_title', $seo->site_title) }}" required class="form-control form-control-sm bg-light" oninput="updateSerpPreview()">
                    </div>

                    <!-- Website Tagline -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Website Tagline</label>
                        <input type="text" name="site_tagline" value="{{ old('site_tagline', $seo->site_tagline) }}" class="form-control form-control-sm bg-light">
                    </div>

                    <!-- Meta Description -->
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-semibold text-dark mb-0">Meta Description <span class="text-danger">*</span></label>
                            <span class="text-muted" style="font-size: 0.72rem;" id="metaDescCount">{{ strlen((string) old('meta_description', $seo->meta_description)) }}/200</span>
                        </div>
                        <textarea name="meta_description" id="metaDescInput" rows="3" maxlength="200" required class="form-control bg-light small" style="font-size: 0.8rem;">{{ old('meta_description', $seo->meta_description) }}</textarea>
                    </div>

                    <!-- Default Keywords -->
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-semibold text-dark mb-0">Default Keywords</label>
                            <span class="text-muted" style="font-size: 0.72rem;" id="keywordsCount">{{ strlen((string) old('default_keywords', $seo->default_keywords)) }}/200</span>
                        </div>
                        <textarea name="default_keywords" id="keywordsInput" rows="2" maxlength="200" class="form-control bg-light small" style="font-size: 0.8rem;">{{ old('default_keywords', $seo->default_keywords) }}</textarea>
                    </div>

                    <!-- Default Social Share Image (Matches screenshot layout) -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Default Social Share Image</label>
                        <div class="p-2.5 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $seo->social_image_url }}" id="socialShareThumb" alt="Social Share Preview" class="rounded-2 object-fit-cover shadow-xs border flex-shrink-0" style="width: 145px; height: 54px;">
                                <div class="flex-grow-1">
                                    <label class="btn btn-xs btn-outline-secondary bg-white text-dark fw-semibold py-1 px-2.5 rounded-2 small mb-1" style="cursor: pointer;">
                                        <i class="fa-solid fa-cloud-arrow-up me-1 text-primary"></i> Change Image
                                        <input type="file" name="social_image_file" class="d-none" accept="image/*" onchange="previewSeoUpload(this, 'socialShareThumb', 'ogPreviewImg')">
                                    </label>
                                    <div class="text-muted" style="font-size: 0.65rem;">Recommended size: 1200 x 630 px (PNG/JPG)</div>
                                </div>
                            </div>
                            <input type="text" name="social_image_url" id="socialImageUrlInput" value="{{ old('social_image_url', $seo->social_image_url) }}" class="form-control form-control-sm bg-white mt-2" style="font-size: 0.72rem;" placeholder="Or paste image URL..." oninput="document.getElementById('socialShareThumb').src = this.value || '{{ $seo->social_image_url }}'; document.getElementById('ogPreviewImg').src = this.value || '{{ $seo->social_image_url }}';">
                        </div>
                    </div>

                    <!-- Default Favicon + Robots & Canonical (2-Col Layout Matching Screenshot) -->
                    <div class="row g-2 mb-3 align-items-start">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Default Favicon</label>
                            <div class="p-2 rounded-3 border bg-light bg-opacity-50">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <div class="rounded-2 bg-dark text-warning fw-bold d-flex align-items-center justify-content-center shadow-xs flex-shrink-0 overflow-hidden" style="width: 34px; height: 34px; font-size: 0.78rem;">
                                        @if(!empty($seo->favicon_url) && !str_contains($seo->favicon_url, 'unsplash'))
                                            <img src="{{ $seo->favicon_url }}" id="faviconThumb" class="w-100 h-100 object-fit-cover" alt="Favicon">
                                        @else
                                            <span id="faviconFallbackBadge">DC</span>
                                            <img src="" id="faviconThumb" class="w-100 h-100 object-fit-cover d-none" alt="Favicon">
                                        @endif
                                    </div>
                                    <label class="btn btn-xs btn-outline-secondary bg-white text-dark fw-semibold py-1 px-2 rounded-2 mb-0" style="cursor: pointer; font-size: 0.68rem;">
                                        <i class="fa-solid fa-upload me-1"></i> Change Favicon
                                        <input type="file" name="favicon_file" class="d-none" accept="image/*" onchange="previewSeoFavicon(this)">
                                    </label>
                                </div>
                                <div class="text-muted" style="font-size: 0.62rem;">Recommended size: 32 x 32 px (ICO/PNG)</div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-dark mb-1">Default Meta Robots</label>
                                <select name="meta_robots" class="form-select form-select-sm bg-light">
                                    <option value="Index, Follow" {{ $seo->meta_robots === 'Index, Follow' ? 'selected' : '' }}>Index, Follow</option>
                                    <option value="NoIndex, Follow" {{ $seo->meta_robots === 'NoIndex, Follow' ? 'selected' : '' }}>NoIndex, Follow</option>
                                    <option value="Index, NoFollow" {{ $seo->meta_robots === 'Index, NoFollow' ? 'selected' : '' }}>Index, NoFollow</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label small fw-semibold text-dark mb-1">Default Canonical</label>
                                <select name="canonical_mode" class="form-select form-select-sm bg-light">
                                    <option value="Auto Generated" {{ $seo->canonical_mode === 'Auto Generated' ? 'selected' : '' }}>Auto Generated</option>
                                    <option value="Self Referencing" {{ $seo->canonical_mode === 'Self Referencing' ? 'selected' : '' }}>Self Referencing</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 2x2 Switch Toggles (Matching Screenshot Layout) -->
                    <div class="pt-3 border-top row g-2.5">
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-2">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="enable_open_graph" id="toggleOg" value="1" role="switch" {{ $seo->enable_open_graph ? 'checked' : '' }} onchange="updateSerpPreview()">
                                </div>
                                <label class="small fw-semibold text-dark mb-0" for="toggleOg" style="font-size: 0.76rem;">Enable Open Graph Tags</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-2">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="enable_breadcrumbs" id="toggleBreadcrumbs" value="1" role="switch" {{ $seo->enable_breadcrumbs ? 'checked' : '' }}>
                                </div>
                                <label class="small fw-semibold text-dark mb-0" for="toggleBreadcrumbs" style="font-size: 0.76rem;">Enable Breadcrumbs</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-2">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="enable_twitter_card" id="toggleTwitter" value="1" role="switch" {{ $seo->enable_twitter_card ? 'checked' : '' }} onchange="updateSerpPreview()">
                                </div>
                                <label class="small fw-semibold text-dark mb-0" for="toggleTwitter" style="font-size: 0.76rem;">Enable Twitter Card</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-2">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="enable_json_ld" id="toggleJsonLd" value="1" role="switch" {{ $seo->enable_json_ld ? 'checked' : '' }} onchange="updateSerpPreview()">
                                </div>
                                <label class="small fw-semibold text-dark mb-0" for="toggleJsonLd" style="font-size: 0.76rem;">Enable JSON-LD Schema</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. COLUMN 2: SEO URL & Meta Templates -->
            <div class="col-xl-4 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4" id="templatesCard">
                    <h2 class="h6 fw-bold text-dark mb-1">SEO URL &amp; Meta Templates</h2>
                    <p class="text-muted small mb-3" style="font-size: 0.75rem;">Use dynamic variables to automatically generate SEO meta tags for different pages in real time.</p>

                    <div class="d-flex align-items-center gap-1.5 overflow-auto pb-2 mb-3 scrollbar-none" style="scrollbar-width: none;">
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn {{ $section === 'courses' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="courses" onclick="switchTemplateSection('courses')">Courses ({{ $counts['courses'] }})</button>
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn {{ $section === 'services' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="services" onclick="switchTemplateSection('services')">Services ({{ $counts['services'] }})</button>
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn {{ $section === 'products' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="products" onclick="switchTemplateSection('products')">Products ({{ $counts['products'] }})</button>
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold text-nowrap section-pill-btn {{ $section === 'businesses' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="businesses" onclick="switchTemplateSection('businesses')">Business Listings ({{ $counts['businesses'] }})</button>
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn {{ $section === 'categories' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="categories" onclick="switchTemplateSection('categories')">Categories</button>
                    </div>

                    @php
                        $templateSections = [
                            'courses' => [
                                'heading'    => 'Course Page Template',
                                'badge'      => 'Live on /course/{slug}',
                                'title_name' => 'course_title_template',
                                'desc_name'  => 'course_description_template',
                                'url_name'   => 'course_url_template',
                                'kw_name'    => 'course_focus_keywords',
                                'vars'       => ['{course_name}', '{institute_name}', '{category_name}', '{sub_category_name}', '{duration}', '{price}', '{course_slug}', '{site_title}'],
                            ],
                            'services' => [
                                'heading'    => 'Service Page Template',
                                'badge'      => 'Live on /service/{slug}',
                                'title_name' => 'service_title_template',
                                'desc_name'  => 'service_description_template',
                                'url_name'   => 'service_url_template',
                                'kw_name'    => 'service_focus_keywords',
                                'vars'       => ['{service_name}', '{seller_name}', '{category_name}', '{delivery_days}', '{price}', '{city}', '{service_slug}', '{site_title}'],
                            ],
                            'products' => [
                                'heading'    => 'Product Page Template',
                                'badge'      => 'Live on /product/{slug}',
                                'title_name' => 'product_title_template',
                                'desc_name'  => 'product_description_template',
                                'url_name'   => 'product_url_template',
                                'kw_name'    => 'product_focus_keywords',
                                'vars'       => ['{product_name}', '{brand_name}', '{seller_name}', '{category_name}', '{price}', '{product_type}', '{product_slug}', '{site_title}'],
                            ],
                            'businesses' => [
                                'heading'    => 'Business Listing Template',
                                'badge'      => 'Live on /business-listing/{cat}/{slug}',
                                'title_name' => 'business_title_template',
                                'desc_name'  => 'business_description_template',
                                'url_name'   => 'business_url_template',
                                'kw_name'    => 'business_focus_keywords',
                                'vars'       => ['{business_name}', '{category_name}', '{city}', '{state}', '{business_slug}', '{category_slug}', '{site_title}'],
                            ],
                            'categories' => [
                                'heading'    => 'Category Directory Template',
                                'badge'      => 'Live on filtered listings',
                                'title_name' => 'category_title_template',
                                'desc_name'  => 'category_description_template',
                                'url_name'   => 'category_url_template',
                                'kw_name'    => 'category_focus_keywords',
                                'vars'       => ['{category_name}', '{section_name}', '{city}', '{total_count}', '{category_slug}', '{section_slug}', '{site_title}'],
                            ],
                        ];
                    @endphp

                    @foreach($templateSections as $key => $cfg)
                        <div class="template-section-panel border rounded-3 p-3 bg-light mb-3 {{ $section === $key ? '' : 'd-none' }}" id="tpl-panel-{{ $key }}">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold text-dark small">{{ $cfg['heading'] }}</span>
                                <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.64rem;">{{ $cfg['badge'] }}</span>
                            </div>

                            <div class="mb-2.5">
                                <label class="form-label small fw-semibold text-dark mb-1">Page Title Template <span class="text-danger">*</span></label>
                                <input type="text" name="{{ $cfg['title_name'] }}" id="tplTitle-{{ $key }}" value="{{ old($cfg['title_name'], $seo->{$cfg['title_name']}) }}" class="form-control form-control-sm bg-white font-monospace" style="font-size: 0.75rem;" onfocus="setFocusedTemplateField(this)" oninput="updateSerpPreview()">
                            </div>

                            <div class="mb-2.5">
                                <label class="form-label small fw-semibold text-dark mb-1">Meta Description Template <span class="text-danger">*</span></label>
                                <textarea name="{{ $cfg['desc_name'] }}" id="tplDesc-{{ $key }}" rows="2" class="form-control bg-white font-monospace small" style="font-size: 0.75rem;" onfocus="setFocusedTemplateField(this)" oninput="updateSerpPreview()">{{ old($cfg['desc_name'], $seo->{$cfg['desc_name']}) }}</textarea>
                            </div>

                            <div class="mb-2.5">
                                <label class="form-label small fw-semibold text-dark mb-1">URL Structure</label>
                                <input type="text" name="{{ $cfg['url_name'] }}" id="tplUrl-{{ $key }}" value="{{ old($cfg['url_name'], $seo->{$cfg['url_name']}) }}" class="form-control form-control-sm bg-white font-monospace" style="font-size: 0.75rem;" onfocus="setFocusedTemplateField(this)" oninput="updateSerpPreview()">
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-dark mb-1">Focus Keywords (Auto)</label>
                                <input type="text" name="{{ $cfg['kw_name'] }}" id="tplKw-{{ $key }}" value="{{ old($cfg['kw_name'], $seo->{$cfg['kw_name']}) }}" class="form-control form-control-sm bg-white font-monospace" style="font-size: 0.75rem;" onfocus="setFocusedTemplateField(this)" oninput="updateSerpPreview()">
                            </div>

                            <div class="pt-2 border-top">
                                <div class="text-muted mb-1" style="font-size: 0.66rem;">
                                    <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i>Click variable to insert into focused field:
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($cfg['vars'] as $varToken)
                                        <button type="button" class="btn btn-xs bg-white border text-primary font-monospace px-1.5 py-0 rounded-2" style="font-size: 0.66rem;" onclick="insertSeoVariable('{{ $key }}', '{{ $varToken }}')">{{ $varToken }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <!-- Quick Utility Shortcuts -->
                    <div class="row g-2 pt-2 border-top">
                        <div class="col-6">
                            <a href="{{ route('admin.seo.index', ['tab' => 'sitemap']) }}" class="d-block p-2.5 rounded-3 border bg-light text-decoration-none h-100">
                                <div class="fw-bold small text-dark"><i class="fa-solid fa-sitemap text-primary me-1"></i> XML Sitemap</div>
                                <div class="text-muted" style="font-size: 0.65rem;">Manage sitemap &amp; robots.txt &rarr;</div>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('admin.seo.index', ['tab' => 'redirects']) }}" class="d-block p-2.5 rounded-3 border bg-light text-decoration-none h-100">
                                <div class="fw-bold small text-dark"><i class="fa-solid fa-route text-warning-emphasis me-1"></i> 301 Redirects</div>
                                <div class="text-muted" style="font-size: 0.65rem;">{{ $redirects->count() }} rules active &rarr;</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. COLUMN 3: Dynamic SEO Preview -->
            <div class="col-xl-4 col-lg-12">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h6 fw-bold text-dark mb-0">SEO Preview (<span id="previewSectionLabel">Course Page</span>)</h2>
                        <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.65rem;">LIVE TEMPLATE</span>
                    </div>

                    <div class="d-flex align-items-center gap-1 mb-3">
                        <button type="button" class="btn btn-xs btn-primary rounded-pill px-3 py-1 fw-semibold" id="prevGoogleBtn" onclick="switchPreviewMode('google')">Google Search</button>
                        <button type="button" class="btn btn-xs btn-light text-muted rounded-pill px-3 py-1" id="prevSocialBtn" onclick="switchPreviewMode('social')">Social Share</button>
                        <button type="button" class="btn btn-xs btn-light text-muted rounded-pill px-3 py-1" id="prevSchemaBtn" onclick="switchPreviewMode('schema')">Schema Markup</button>
                    </div>

                    <div id="previewPane-google">
                        <div class="p-3 rounded-3 border bg-white shadow-xs mb-3">
                            <div class="d-flex align-items-center gap-2 mb-1.5">
                                <div class="rounded-circle bg-dark text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 18px; height: 18px; font-size: 0.55rem;">DC</div>
                                <div class="text-muted small text-truncate" style="font-size: 0.72rem;" id="serpUrlDisplay">https://web.digitalclassworld.in</div>
                            </div>
                            <h3 class="fw-medium mb-1 lh-sm" style="color: #1a0dab; font-size: 0.95rem;" id="serpTitleDisplay"></h3>
                            <p class="text-muted mb-2 lh-sm" style="font-size: 0.75rem; color: #4d5156 !important;" id="serpDescDisplay"></p>
                            <div class="d-flex align-items-center justify-content-between pt-2 border-top text-muted" style="font-size: 0.66rem;">
                                <span id="serpTitleLen">Title: 0 chars</span>
                                <span id="serpDescLen">Desc: 0 / 160 chars</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="text-muted fw-semibold mb-1" style="font-size: 0.68rem;">Auto-Generated Meta Keywords:</div>
                            <div class="d-flex flex-wrap gap-1" id="serpKeywordsPreview"></div>
                        </div>
                    </div>

                    <div id="previewPane-social" class="d-none">
                        <div class="rounded-3 border overflow-hidden bg-white shadow-xs mb-3">
                            <img src="{{ $seo->social_image_url }}" id="ogPreviewImg" alt="OG Preview" class="w-100 object-fit-cover" style="height: 150px;">
                            <div class="p-3 bg-light">
                                <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 0.65rem;">web.digitalclassworld.in</div>
                                <div class="fw-bold text-dark small mb-1 lh-sm" id="ogPreviewTitle"></div>
                                <div class="text-muted" style="font-size: 0.72rem;" id="ogPreviewDesc"></div>
                            </div>
                        </div>
                        <div class="small text-muted mb-3" id="ogStatusNote" style="font-size: 0.72rem;"></div>
                    </div>

                    <div id="previewPane-schema" class="d-none">
                        <pre class="p-3 rounded-3 bg-dark text-success border mb-3 font-monospace" style="font-size: 0.68rem; max-height: 240px; overflow: auto;" id="schemaJsonDisplay"></pre>
                    </div>

                    <!-- Dynamic Sample Data Inputs per Active Section -->
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="d-flex align-items-center gap-1.5 text-success small fw-semibold mb-2.5">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Preview with live sample data</span>
                        </div>

                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'courses' ? '' : 'd-none' }}" id="sample-fields-courses">
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Course Name</label><input type="text" id="sample_course_name" value="{{ $sampleData['courses']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Institute Name</label><input type="text" id="sample_course_institute" value="{{ $sampleData['courses']['institute'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category</label><input type="text" id="sample_course_category" value="{{ $sampleData['courses']['category'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Duration</label><input type="text" id="sample_course_duration" value="{{ $sampleData['courses']['duration'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Price</label><input type="text" id="sample_course_price" value="{{ $sampleData['courses']['price'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                        </div>

                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'services' ? '' : 'd-none' }}" id="sample-fields-services">
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Service Name</label><input type="text" id="sample_service_name" value="{{ $sampleData['services']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Seller / Agency</label><input type="text" id="sample_service_seller" value="{{ $sampleData['services']['seller'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category</label><input type="text" id="sample_service_category" value="{{ $sampleData['services']['category'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Days</label><input type="text" id="sample_service_days" value="{{ $sampleData['services']['days'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Price</label><input type="text" id="sample_service_price" value="{{ $sampleData['services']['price'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                        </div>

                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'products' ? '' : 'd-none' }}" id="sample-fields-products">
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Product Name</label><input type="text" id="sample_product_name" value="{{ $sampleData['products']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Brand / Seller</label><input type="text" id="sample_product_brand" value="{{ $sampleData['products']['brand'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category</label><input type="text" id="sample_product_category" value="{{ $sampleData['products']['category'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Type</label><input type="text" id="sample_product_type" value="{{ $sampleData['products']['type'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-4"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Price</label><input type="text" id="sample_product_price" value="{{ $sampleData['products']['price'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                        </div>

                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'businesses' ? '' : 'd-none' }}" id="sample-fields-businesses">
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Business Name</label><input type="text" id="sample_business_name" value="{{ $sampleData['businesses']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category</label><input type="text" id="sample_business_category" value="{{ $sampleData['businesses']['category'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">City</label><input type="text" id="sample_business_city" value="{{ $sampleData['businesses']['city'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">State</label><input type="text" id="sample_business_state" value="{{ $sampleData['businesses']['state'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                        </div>

                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'categories' ? '' : 'd-none' }}" id="sample-fields-categories">
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category Name</label><input type="text" id="sample_cat_name" value="{{ $sampleData['categories']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Section</label><input type="text" id="sample_cat_section" value="{{ $sampleData['categories']['section'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">City / Region</label><input type="text" id="sample_cat_city" value="{{ $sampleData['categories']['city'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                            <div class="col-6"><label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Total Items</label><input type="text" id="sample_cat_count" value="{{ $sampleData['categories']['count'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()"></div>
                        </div>

                        <button type="button" class="btn btn-outline-primary btn-sm w-100 rounded-3 fw-semibold py-1.5" style="font-size: 0.75rem;" onclick="updateSerpPreview()">
                            <i class="fa-solid fa-arrows-rotate me-1"></i> Refresh Preview
                        </button>
                    </div>

                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary w-100 rounded-3 fw-semibold py-2">
                            <i class="fa-solid fa-floppy-disk me-1.5"></i> Save SEO Settings &amp; Templates
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    @endif

    <!-- ============================================================ -->
    <!-- SITEMAP & ROBOTS.TXT WORKSPACE                               -->
    <!-- ============================================================ -->
    @if($tab === 'sitemap')
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <h2 class="h6 fw-bold text-dark mb-1">XML Sitemap Generator</h2>
                    <p class="text-muted small mb-3">Dynamically serves all active Courses, Services, Products, and Business Directory listings at <code>/sitemap.xml</code>.</p>
                    <div class="border rounded-3 p-3 bg-light mb-3 small">
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Indexed Entries:</span><span class="fw-bold text-dark">{{ $kpi['indexed_pages'] }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Last Refreshed:</span><span class="fw-bold text-dark">{{ $seo->sitemap_last_generated ? $seo->sitemap_last_generated->format('d M Y, h:i A') : 'Now' }}</span></div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold" onclick="document.getElementById('sitemapGenForm').submit();">
                            <i class="fa-solid fa-arrows-rotate me-1"></i> Generate / Refresh Sitemap
                        </button>
                        <a href="{{ route('sitemap.xml') }}" target="_blank" class="btn btn-outline-secondary btn-sm px-3 fw-semibold">Open sitemap.xml</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <h2 class="h6 fw-bold text-dark mb-1">Robots.txt Configuration</h2>
                    <p class="text-muted small mb-3">Manage search engine crawl directives and sitemap discovery URL.</p>
                    <form action="{{ route('admin.seo.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="active_tab" value="sitemap">
                        <textarea name="robots_txt_content" rows="7" class="form-control font-monospace small bg-light mb-3">{{ old('robots_txt_content', $seo->robots_txt_content) }}</textarea>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Robots.txt Rules
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================================ -->
    <!-- REDIRECTS (301/404) MANAGER                                  -->
    <!-- ============================================================ -->
    @if($tab === 'redirects')
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h2 class="h6 fw-bold text-dark mb-1">Add 301 / 302 Redirect Rule</h2>
                    <p class="text-muted small mb-3">Automatically forwards incoming paths in real time without losing SEO equity.</p>
                    <form action="{{ route('admin.seo.redirects.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Source Path <span class="text-danger">*</span></label>
                            <input type="text" name="source_path" required class="form-control form-control-sm bg-light font-monospace" placeholder="/old-course-url">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Target URL <span class="text-danger">*</span></label>
                            <input type="text" name="target_url" required class="form-control form-control-sm bg-light font-monospace" placeholder="/courses or https://...">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-5">
                                <label class="form-label small fw-semibold">HTTP Code</label>
                                <select name="status_code" class="form-select form-select-sm bg-light">
                                    <option value="301">301 (Permanent)</option>
                                    <option value="302">302 (Temporary)</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Note (Optional)</label>
                                <input type="text" name="notes" class="form-control form-control-sm bg-light" placeholder="Legacy migration">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold py-2">
                            <i class="fa-solid fa-plus me-1"></i> Create Redirect Rule
                        </button>
                    </form>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold text-dark mb-0">Active URL Redirect Rules ({{ $redirects->count() }})</h2>
                        <span class="badge bg-info-subtle text-info rounded-pill">{{ number_format($redirectHits) }} Total Hits</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Source Path</th>
                                    <th>Target URL</th>
                                    <th>Code</th>
                                    <th>Hits</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($redirects as $rd)
                                    <tr>
                                        <td class="font-monospace text-dark fw-semibold">{{ $rd->source_path }}</td>
                                        <td class="font-monospace text-primary">{{ $rd->target_url }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ $rd->status_code }}</span></td>
                                        <td class="fw-bold">{{ number_format($rd->hits) }}</td>
                                        <td>
                                            <form action="{{ route('admin.seo.redirects.toggle', $rd->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="badge border-0 {{ $rd->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" style="cursor: pointer;">
                                                    {{ $rd->is_active ? 'Active' : 'Paused' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="text-end">
                                            <form action="{{ route('admin.seo.redirects.destroy', $rd->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this redirect rule?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-outline-danger rounded-2">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">No redirect rules created yet. Add one on the left to redirect old/404 paths automatically.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================================ -->
    <!-- SCHEMA MARKUP BUILDER                                        -->
    <!-- ============================================================ -->
    @if($tab === 'schema')
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h2 class="h6 fw-bold text-dark mb-1">Organization &amp; Marketplace Schema (JSON-LD)</h2>
                    <p class="text-muted small mb-3">Controls structured rich-snippet metadata emitted across marketplace pages.</p>
                    <form action="{{ route('admin.seo.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="active_tab" value="schema">
                        <input type="hidden" name="has_seo_toggles" value="1">
                        <input type="hidden" name="enable_open_graph" value="{{ $seo->enable_open_graph ? '1' : '0' }}">
                        <input type="hidden" name="enable_twitter_card" value="{{ $seo->enable_twitter_card ? '1' : '0' }}">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Organization Name</label>
                            <input type="text" name="schema_org_name" value="{{ old('schema_org_name', $seo->schema_org_name) }}" class="form-control form-control-sm bg-light">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Support Phone</label>
                                <input type="text" name="schema_org_phone" value="{{ old('schema_org_phone', $seo->schema_org_phone) }}" class="form-control form-control-sm bg-light">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Support Email</label>
                                <input type="email" name="schema_org_email" value="{{ old('schema_org_email', $seo->schema_org_email) }}" class="form-control form-control-sm bg-light">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Social Profiles (sameAs — one URL per line)</label>
                            <textarea name="schema_same_as" rows="3" class="form-control form-control-sm bg-light font-monospace">{{ old('schema_same_as', $seo->schema_same_as) }}</textarea>
                        </div>
                        <div class="d-flex gap-4 mb-3">
                            <label class="small fw-semibold"><input type="checkbox" name="enable_json_ld" value="1" {{ $seo->enable_json_ld ? 'checked' : '' }}> Enable JSON-LD Schema</label>
                            <label class="small fw-semibold"><input type="checkbox" name="enable_breadcrumbs" value="1" {{ $seo->enable_breadcrumbs ? 'checked' : '' }}> Enable Breadcrumbs</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Schema Settings
                        </button>
                    </form>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <h2 class="h6 fw-bold text-dark mb-2">Live Schema.org Payload</h2>
                    <pre class="p-3 rounded-3 bg-dark text-success font-monospace small mb-0" style="max-height: 360px; overflow: auto;">{!! json_encode([
                        '@' . 'context' => 'https://schema.org',
                        '@' . 'type' => 'Organization',
                        'name' => $seo->schema_org_name,
                        'url' => url('/'),
                        'telephone' => $seo->schema_org_phone,
                        'email' => $seo->schema_org_email,
                        'sameAs' => array_values(array_filter(array_map('trim', preg_split('/\r?\n|,/', (string) $seo->schema_same_as) ?: []))),
                    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</pre>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================================ -->
    <!-- SEO BLOG TEMPLATES                                           -->
    <!-- ============================================================ -->
    @if($tab === 'blog')
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h2 class="h6 fw-bold text-dark mb-1">SEO Blog Article Templates</h2>
                    <p class="text-muted small mb-3">Automatically generates SEO titles, meta descriptions &amp; keywords for all Knowledge Hub articles on <code>/blog/{slug}</code>.</p>
                    <form action="{{ route('admin.seo.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="active_tab" value="blog">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Blog Post Title Template</label>
                            <input type="text" name="blog_title_template" id="blogTplTitle" value="{{ old('blog_title_template', $seo->blog_title_template) }}" class="form-control form-control-sm bg-light font-monospace" oninput="updateBlogSeoPreview()">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Blog Meta Description Template</label>
                            <textarea name="blog_description_template" id="blogTplDesc" rows="3" class="form-control form-control-sm bg-light font-monospace" oninput="updateBlogSeoPreview()">{{ old('blog_description_template', $seo->blog_description_template) }}</textarea>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Blog URL Structure</label>
                                <input type="text" name="blog_url_template" id="blogTplUrl" value="{{ old('blog_url_template', $seo->blog_url_template) }}" class="form-control form-control-sm bg-light font-monospace" oninput="updateBlogSeoPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Blog Focus Keywords</label>
                                <input type="text" name="blog_focus_keywords" value="{{ old('blog_focus_keywords', $seo->blog_focus_keywords) }}" class="form-control form-control-sm bg-light font-monospace">
                            </div>
                        </div>
                        <div class="p-2.5 rounded-3 bg-light border mb-3 small text-muted">
                            Available Variables: <code>{post_title}</code> <code>{category_name}</code> <code>{author_name}</code> <code>{published_year}</code> <code>{post_slug}</code> <code>{site_title}</code>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Blog SEO Templates
                        </button>
                    </form>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <h2 class="h6 fw-bold text-dark mb-3">Live Blog SERP Preview</h2>
                    <div class="p-3 rounded-3 border bg-white shadow-xs mb-3">
                        <div class="text-muted small mb-1" id="blogSerpUrl">https://web.digitalclassworld.in/blog/ai-tools</div>
                        <h3 class="fw-medium mb-1 lh-sm" style="color: #1a0dab; font-size: 0.95rem;" id="blogSerpTitle"></h3>
                        <p class="text-muted mb-0 lh-sm small" id="blogSerpDesc"></p>
                    </div>
                    <div class="small text-muted">Sample Post: <strong>{{ $sampleData['blog']['title'] }}</strong> ({{ $sampleData['blog']['category'] }})</div>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================================ -->
    <!-- ANALYTICS & REPORTS                                          -->
    <!-- ============================================================ -->
    @if($tab === 'analytics')
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0">SEO Coverage &amp; Performance Report</h2>
                    <p class="text-muted small mb-0">Real-time database page inventory, meta template status, and redirect performance.</p>
                </div>
                <a href="{{ route('admin.seo.export') }}" class="btn btn-primary btn-sm fw-semibold px-3">
                    <i class="fa-solid fa-download me-1"></i> Download Full Audit CSV
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Marketplace Section</th>
                            <th>Indexed Pages</th>
                            <th>Active Title Template</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td class="fw-bold">Courses</td><td>{{ number_format($counts['courses']) }}</td><td class="font-monospace text-muted">{{ $seo->course_title_template }}</td><td><span class="badge bg-success-subtle text-success">Live</span></td><td class="text-end"><a href="{{ route('admin.seo.index', ['tab' => 'listing', 'section' => 'courses']) }}" class="btn btn-xs btn-outline-primary">Edit</a></td></tr>
                        <tr><td class="fw-bold">Services</td><td>{{ number_format($counts['services']) }}</td><td class="font-monospace text-muted">{{ $seo->service_title_template }}</td><td><span class="badge bg-success-subtle text-success">Live</span></td><td class="text-end"><a href="{{ route('admin.seo.index', ['tab' => 'listing', 'section' => 'services']) }}" class="btn btn-xs btn-outline-primary">Edit</a></td></tr>
                        <tr><td class="fw-bold">Products</td><td>{{ number_format($counts['products']) }}</td><td class="font-monospace text-muted">{{ $seo->product_title_template }}</td><td><span class="badge bg-success-subtle text-success">Live</span></td><td class="text-end"><a href="{{ route('admin.seo.index', ['tab' => 'listing', 'section' => 'products']) }}" class="btn btn-xs btn-outline-primary">Edit</a></td></tr>
                        <tr><td class="fw-bold">Business Listings</td><td>{{ number_format($counts['businesses']) }}</td><td class="font-monospace text-muted">{{ $seo->business_title_template }}</td><td><span class="badge bg-success-subtle text-success">Live</span></td><td class="text-end"><a href="{{ route('admin.seo.index', ['tab' => 'listing', 'section' => 'businesses']) }}" class="btn btn-xs btn-outline-primary">Edit</a></td></tr>
                        <tr><td class="fw-bold">Categories</td><td>Dynamic</td><td class="font-monospace text-muted">{{ $seo->category_title_template }}</td><td><span class="badge bg-success-subtle text-success">Live</span></td><td class="text-end"><a href="{{ route('admin.seo.index', ['tab' => 'categories', 'section' => 'categories']) }}" class="btn btn-xs btn-outline-primary">Edit</a></td></tr>
                        <tr><td class="fw-bold">Blog Articles</td><td>{{ number_format($counts['posts']) }}</td><td class="font-monospace text-muted">{{ $seo->blog_title_template }}</td><td><span class="badge bg-success-subtle text-success">Live</span></td><td class="text-end"><a href="{{ route('admin.seo.index', ['tab' => 'blog']) }}" class="btn btn-xs btn-outline-primary">Edit</a></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- Hidden Sitemap Form -->
<form action="{{ route('admin.seo.sitemap') }}" method="POST" id="sitemapGenForm" class="d-none">
    @csrf
    <input type="hidden" name="redirect_tab" value="{{ $tab }}">
</form>

<style>
.tab-link {
    border-bottom: 2px solid transparent;
    transition: all 0.2s;
    white-space: nowrap;
}
.tab-link:hover {
    color: #0066ff !important;
}
.tab-link.active-tab {
    color: #0066ff !important;
    border-bottom: 2px solid #0066ff;
}
.btn-xs {
    font-size: 0.72rem;
    padding: 0.22rem 0.55rem;
}
.shadow-xs {
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
}
.kpi-seo-card {
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.kpi-seo-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.1) !important;
}
</style>

<script>
let currentTemplateSection = @json($section);
let lastFocusedField = null;

function slugifySeo(val) {
    return (val || 'item').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '') || 'item';
}

function setFocusedTemplateField(el) {
    lastFocusedField = el;
}

function previewSeoUpload(input, thumbId, ogThumbId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const t = document.getElementById(thumbId);
            const o = document.getElementById(ogThumbId);
            if (t) t.src = e.target.result;
            if (o) o.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function previewSeoFavicon(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.getElementById('faviconThumb');
            const badge = document.getElementById('faviconFallbackBadge');
            if (img) {
                img.src = e.target.result;
                img.classList.remove('d-none');
            }
            if (badge) badge.classList.add('d-none');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function insertSeoVariable(sec, token) {
    let target = lastFocusedField;
    const panel = document.getElementById('tpl-panel-' + sec);
    if (!target || !panel || !panel.contains(target)) {
        target = document.getElementById('tplTitle-' + sec);
    }
    if (!target) return;

    const start = target.selectionStart ?? target.value.length;
    const end = target.selectionEnd ?? target.value.length;
    target.value = target.value.slice(0, start) + token + target.value.slice(end);
    target.focus();
    const pos = start + token.length;
    if (target.setSelectionRange) target.setSelectionRange(pos, pos);
    updateSerpPreview();
}

function switchTemplateSection(sec) {
    currentTemplateSection = sec;
    const activeSecInput = document.getElementById('activeSectionInput');
    if (activeSecInput) activeSecInput.value = sec;

    document.querySelectorAll('.section-pill-btn').forEach(btn => {
        const isMatch = btn.dataset.section === sec;
        btn.className = 'btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn ' +
            (btn.dataset.section === 'businesses' ? 'text-nowrap ' : '') +
            (isMatch ? 'btn-primary' : 'btn-light text-muted');
    });

    document.querySelectorAll('.template-section-panel').forEach(panel => panel.classList.add('d-none'));
    document.getElementById('tpl-panel-' + sec)?.classList.remove('d-none');

    document.querySelectorAll('.sample-fields-group').forEach(grp => grp.classList.add('d-none'));
    document.getElementById('sample-fields-' + sec)?.classList.remove('d-none');

    const labels = {
        courses: 'Course Page',
        services: 'Service Page',
        products: 'Product Page',
        businesses: 'Business Profile',
        categories: 'Category Page',
    };
    const lblEl = document.getElementById('previewSectionLabel');
    if (lblEl) lblEl.textContent = labels[sec] || 'Page';

    lastFocusedField = document.getElementById('tplTitle-' + sec);
    updateSerpPreview();
}

function getSampleVarsForSection(sec) {
    const siteTitle = document.getElementById('siteTitleInput')?.value || 'Digital Class';

    if (sec === 'services') {
        const name = document.getElementById('sample_service_name')?.value || 'Institute Website Design';
        return {
            '{service_name}': name,
            '{seller_name}': document.getElementById('sample_service_seller')?.value || 'Digital Craft Studio',
            '{category_name}': document.getElementById('sample_service_category')?.value || 'Web Development',
            '{delivery_days}': document.getElementById('sample_service_days')?.value || '7',
            '{price}': document.getElementById('sample_service_price')?.value || '₹4,999',
            '{city}': 'Ahmedabad',
            '{service_slug}': slugifySeo(name),
            '{site_title}': siteTitle,
        };
    }
    if (sec === 'products') {
        const name = document.getElementById('sample_product_name')?.value || 'Mathematics Notes';
        const brand = document.getElementById('sample_product_brand')?.value || 'EdTech Publishers';
        return {
            '{product_name}': name,
            '{brand_name}': brand,
            '{seller_name}': brand,
            '{category_name}': document.getElementById('sample_product_category')?.value || 'Study Notes & PDFs',
            '{product_type}': document.getElementById('sample_product_type')?.value || 'Digital',
            '{price}': document.getElementById('sample_product_price')?.value || '₹499',
            '{product_slug}': slugifySeo(name),
            '{site_title}': siteTitle,
        };
    }
    if (sec === 'businesses') {
        const name = document.getElementById('sample_business_name')?.value || 'Vinayak Computer Education Center';
        return {
            '{business_name}': name,
            '{category_name}': document.getElementById('sample_business_category')?.value || 'Coaching Institute',
            '{category_slug}': 'coaching',
            '{city}': document.getElementById('sample_business_city')?.value || 'Ahmedabad',
            '{state}': document.getElementById('sample_business_state')?.value || 'Gujarat',
            '{business_slug}': slugifySeo(name),
            '{site_title}': siteTitle,
        };
    }
    if (sec === 'categories') {
        const name = document.getElementById('sample_cat_name')?.value || 'Digital Marketing';
        const sectionName = document.getElementById('sample_cat_section')?.value || 'Courses';
        return {
            '{category_name}': name,
            '{section_name}': sectionName,
            '{section_slug}': slugifySeo(sectionName),
            '{category_slug}': slugifySeo(name),
            '{city}': document.getElementById('sample_cat_city')?.value || 'India',
            '{total_count}': document.getElementById('sample_cat_count')?.value || '100',
            '{site_title}': siteTitle,
        };
    }

    const cName = document.getElementById('sample_course_name')?.value || 'Full Stack Web Development';
    const cCat = document.getElementById('sample_course_category')?.value || 'Web Development';
    return {
        '{course_name}': cName,
        '{institute_name}': document.getElementById('sample_course_institute')?.value || 'VCEC Academy',
        '{category_name}': cCat,
        '{sub_category_name}': cCat,
        '{duration}': document.getElementById('sample_course_duration')?.value || '3 Months',
        '{price}': document.getElementById('sample_course_price')?.value || '₹2,999',
        '{course_slug}': slugifySeo(cName),
        '{site_title}': siteTitle,
    };
}

function replaceAllTokens(template, vars) {
    let out = template || '';
    Object.keys(vars).forEach(k => {
        out = out.split(k).join(vars[k]);
    });
    return out.replace(/\{[a-z0-9_]+\}/gi, '').replace(/\s{2,}/g, ' ').replace(/\s*\|\s*$/g, '').trim();
}

function updateSerpPreview() {
    if (!document.getElementById('serpTitleDisplay')) return;
    const sec = currentTemplateSection || 'courses';
    const vars = getSampleVarsForSection(sec);

    const renderedTitle = replaceAllTokens(document.getElementById('tplTitle-' + sec)?.value || '', vars) || 'Digital Class Marketplace';
    const renderedDesc = replaceAllTokens(document.getElementById('tplDesc-' + sec)?.value || '', vars);
    const renderedUrlPath = replaceAllTokens(document.getElementById('tplUrl-' + sec)?.value || '', vars).replace(/^\/+/, '');
    const renderedKw = replaceAllTokens(document.getElementById('tplKw-' + sec)?.value || '', vars);
    const fullUrl = 'https://web.digitalclassworld.in/' + renderedUrlPath;

    document.getElementById('serpTitleDisplay').textContent = renderedTitle;
    document.getElementById('serpDescDisplay').textContent = renderedDesc;
    document.getElementById('serpUrlDisplay').textContent = fullUrl;
    document.getElementById('serpTitleLen').textContent = 'Title: ' + renderedTitle.length + ' chars';
    document.getElementById('serpDescLen').textContent = 'Desc: ' + renderedDesc.length + ' / 160 chars';

    const kwContainer = document.getElementById('serpKeywordsPreview');
    if (kwContainer) {
        const kwList = renderedKw.split(',').map(k => k.trim()).filter(Boolean).slice(0, 6);
        kwContainer.innerHTML = kwList.map(k =>
            `<span class="badge bg-light text-secondary border rounded-pill px-2 py-1" style="font-size: 0.65rem;">${k.replace(/</g, '&lt;')}</span>`
        ).join('');
    }

    document.getElementById('ogPreviewTitle').textContent = renderedTitle;
    document.getElementById('ogPreviewDesc').textContent = renderedDesc;
    const ogEnabled = document.getElementById('toggleOg')?.checked;
    const twEnabled = document.getElementById('toggleTwitter')?.checked;
    document.getElementById('ogStatusNote').textContent =
        'Open Graph: ' + (ogEnabled ? 'Enabled' : 'Disabled') + ' • Twitter Card: ' + (twEnabled ? 'Enabled' : 'Disabled');

    const schemaTypes = {
        courses: 'Course',
        services: 'Service',
        products: 'Product',
        businesses: 'EducationalOrganization',
        categories: 'CollectionPage',
    };
    const jsonLd = {
        ['@@context']: 'https://schema.org',
        ['@@type']: schemaTypes[sec] || 'WebPage',
        name: renderedTitle,
        description: renderedDesc,
        url: fullUrl,
        provider: {
            ['@@type']: 'Organization',
            name: @json($seo->schema_org_name ?: 'Digital Class'),
        },
    };
    const jsonEl = document.getElementById('schemaJsonDisplay');
    if (jsonEl) {
        const schemaEnabled = document.getElementById('toggleJsonLd')?.checked;
        jsonEl.textContent = (schemaEnabled ? '' : '// JSON-LD Schema is currently disabled globally\n') + JSON.stringify(jsonLd, null, 2);
    }
}

function updateBlogSeoPreview() {
    const titleEl = document.getElementById('blogSerpTitle');
    if (!titleEl) return;
    const vars = {
        '{post_title}': @json($sampleData['blog']['title']),
        '{category_name}': @json($sampleData['blog']['category']),
        '{author_name}': @json($sampleData['blog']['author']),
        '{published_year}': @json($sampleData['blog']['year']),
        '{post_slug}': slugifySeo(@json($sampleData['blog']['title'])),
        '{site_title}': @json($seo->site_title ?: 'Digital Class'),
    };
    titleEl.textContent = replaceAllTokens(document.getElementById('blogTplTitle')?.value || '', vars);
    document.getElementById('blogSerpDesc').textContent = replaceAllTokens(document.getElementById('blogTplDesc')?.value || '', vars);
    const urlPath = replaceAllTokens(document.getElementById('blogTplUrl')?.value || '', vars).replace(/^\/+/, '');
    document.getElementById('blogSerpUrl').textContent = 'https://web.digitalclassworld.in/' + urlPath;
}

function switchPreviewMode(mode) {
    ['google', 'social', 'schema'].forEach(m => {
        document.getElementById('previewPane-' + m)?.classList.add('d-none');
        const btn = document.getElementById('prev' + m.charAt(0).toUpperCase() + m.slice(1) + 'Btn');
        if (btn) btn.className = 'btn btn-xs btn-light text-muted rounded-pill px-3 py-1';
    });

    document.getElementById('previewPane-' + mode)?.classList.remove('d-none');
    const active = document.getElementById('prev' + mode.charAt(0).toUpperCase() + mode.slice(1) + 'Btn');
    if (active) active.className = 'btn btn-xs btn-primary rounded-pill px-3 py-1 fw-semibold';
    updateSerpPreview();
}

document.addEventListener('DOMContentLoaded', function () {
    const metaDesc = document.getElementById('metaDescInput');
    const keywords = document.getElementById('keywordsInput');

    if (metaDesc) {
        metaDesc.addEventListener('input', function () {
            document.getElementById('metaDescCount').textContent = this.value.length + '/200';
        });
    }
    if (keywords) {
        keywords.addEventListener('input', function () {
            document.getElementById('keywordsCount').textContent = this.value.length + '/200';
        });
    }

    if (document.getElementById('templatesCard')) {
        switchTemplateSection(currentTemplateSection);
    }
    updateBlogSeoPreview();
});
</script>
@endsection
