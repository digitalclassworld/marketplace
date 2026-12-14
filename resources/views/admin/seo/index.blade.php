@extends('admin.layouts.admin')

@section('title', 'SEO Management - Digital Class Super Admin')

@section('content')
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
            <p class="text-muted small mb-0">Configure global SEO settings and dynamic variable templates for Courses, Services, Products, Businesses &amp; Categories.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('sitemap.xml') }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 bg-white text-dark fw-semibold px-3 py-2">
                <i class="fa-solid fa-sitemap me-1 text-muted"></i> View Sitemap
            </a>
            <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 bg-white text-dark fw-semibold px-3 py-2">
                <i class="fa-solid fa-arrow-up-right-from-square me-1 text-muted"></i> View Website
            </a>
            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold px-3 py-2" onclick="document.getElementById('seoGlobalForm').submit();">
                <i class="fa-solid fa-floppy-disk me-1.5"></i> Save Settings
            </button>
        </div>
    </div>

    <!-- 6 KPI Metric Cards Row -->
    <div class="row g-3 mb-4">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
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
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #eff6ff; color: #2563eb;">
                        <i class="fa-solid fa-file-lines fs-6"></i>
                    </div>
                </div>
                <div class="text-muted small fw-medium mb-1">Total SEO Pages</div>
                <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['total_seo_pages'] }}</div>
                <div class="text-muted text-truncate" title="{{ $kpi['total_seo_sub'] }}" style="font-size: 0.7rem;">{{ $kpi['total_seo_sub'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #ecfdf5; color: #10b981;">
                        <i class="fa-solid fa-sitemap fs-6"></i>
                    </div>
                </div>
                <div class="text-muted small fw-medium mb-1">Sitemap Status</div>
                <div class="fs-4 fw-bold text-success mb-1">{{ $kpi['sitemap_status'] }}</div>
                <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $kpi['sitemap_sub'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #eff6ff; color: #0284c7;">
                        <i class="fa-solid fa-robot fs-6"></i>
                    </div>
                </div>
                <div class="text-muted small fw-medium mb-1">Robots.txt</div>
                <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['robots_status'] }}</div>
                <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $kpi['robots_sub'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-xs" style="width: 40px; height: 40px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); font-size: 0.85rem;">
                        {{ $kpi['seo_score_num'] }}
                    </div>
                </div>
                <div class="text-muted small fw-medium mb-1">SEO Score</div>
                <div class="fs-4 fw-bold text-success mb-1">{{ $kpi['seo_score'] }}</div>
                <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $kpi['seo_score_label'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #fdf2f8; color: #db2777;">
                        <i class="fa-solid fa-chart-line fs-6"></i>
                    </div>
                    <span class="badge bg-success-subtle text-success fw-semibold rounded-pill small" style="font-size: 0.7rem;">
                        {{ $kpi['traffic_growth'] }}
                    </span>
                </div>
                <div class="text-muted small fw-medium mb-1">Organic Traffic</div>
                <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['organic_traffic'] }}</div>
                <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $kpi['traffic_sub'] }}</div>
            </div>
        </div>
    </div>

    <!-- Navigation Quick Tabs Bar -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="px-3 pt-2 border-bottom d-flex align-items-center gap-2 overflow-auto scrollbar-none" style="scrollbar-width: none;">
            <button type="button" class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small active-tab" data-top-tab="global" onclick="focusTopSection('global', null)">
                <i class="fa-solid fa-gear me-1.5"></i> Global Settings
            </button>
            <button type="button" class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small text-muted" data-top-tab="courses" onclick="focusTopSection('courses', 'courses')">
                <i class="fa-solid fa-graduation-cap me-1.5"></i> Courses SEO
            </button>
            <button type="button" class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small text-muted" data-top-tab="services" onclick="focusTopSection('services', 'services')">
                <i class="fa-solid fa-briefcase me-1.5"></i> Services SEO
            </button>
            <button type="button" class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small text-muted" data-top-tab="products" onclick="focusTopSection('products', 'products')">
                <i class="fa-solid fa-box-open me-1.5"></i> Products SEO
            </button>
            <button type="button" class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small text-muted" data-top-tab="businesses" onclick="focusTopSection('businesses', 'businesses')">
                <i class="fa-solid fa-building me-1.5"></i> Business SEO
            </button>
            <button type="button" class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small text-muted" data-top-tab="categories" onclick="focusTopSection('categories', 'categories')">
                <i class="fa-solid fa-folder-tree me-1.5"></i> Categories SEO
            </button>
            <button type="button" class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small text-muted" data-top-tab="sitemap" onclick="focusTopSection('sitemap', null, 'robotsEditorCollapse')">
                <i class="fa-solid fa-sitemap me-1.5"></i> Sitemap &amp; Robots
            </button>
            <button type="button" class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small text-muted" data-top-tab="schema" onclick="focusTopSection('schema', null); switchPreviewMode('schema');">
                <i class="fa-solid fa-code me-1.5"></i> Schema Markup
            </button>
        </div>
    </div>

    <!-- 3-Column Studio Form Layout -->
    <form action="{{ route('admin.seo.update') }}" method="POST" id="seoGlobalForm">
        @csrf
        <input type="hidden" name="active_section" id="activeSectionInput" value="{{ $section }}">

        <div class="row g-4">
            <!-- 1. COLUMN 1: Global SEO Settings (4 cols) -->
            <div class="col-xl-4 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4" id="globalSettingsCard">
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
                            <span class="text-muted" style="font-size: 0.72rem;" id="keywordsCount">{{ strlen((string) old('default_keywords', $seo->default_keywords)) }}/300</span>
                        </div>
                        <textarea name="default_keywords" id="keywordsInput" rows="2" maxlength="300" class="form-control bg-light small" style="font-size: 0.8rem;">{{ old('default_keywords', $seo->default_keywords) }}</textarea>
                    </div>

                    <!-- Default Social Share Image -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Default Social Share Image</label>
                        <div class="p-2 rounded-3 border bg-light">
                            <div class="d-flex align-items-center gap-2.5">
                                <img src="{{ $seo->social_image_url }}" id="socialShareThumb" alt="Social Share Preview" class="rounded-2 object-fit-cover shadow-xs border flex-shrink-0" style="width: 60px; height: 38px;">
                                <div class="flex-grow-1">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0.5 px-2 rounded-2 small mb-1" data-bs-toggle="collapse" data-bs-target="#socialImgUrlBox">
                                        <i class="fa-solid fa-arrows-rotate me-1"></i> Change Image URL
                                    </button>
                                    <div class="text-muted" style="font-size: 0.65rem;">Recommended size: 1200 x 630 px (PNG/JPG)</div>
                                </div>
                            </div>
                            <div class="collapse mt-2" id="socialImgUrlBox">
                                <input type="text" name="social_image_url" id="socialImageUrlInput" value="{{ old('social_image_url', $seo->social_image_url) }}" class="form-control form-control-sm bg-white" placeholder="https://..." oninput="document.getElementById('socialShareThumb').src = this.value || '{{ $seo->social_image_url }}'; updateSerpPreview();">
                            </div>
                        </div>
                    </div>

                    <!-- Default Favicon -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Default Favicon</label>
                        <div class="p-2 rounded-3 border bg-light">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 bg-dark text-warning fw-bold d-flex align-items-center justify-content-center shadow-xs flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.75rem;">
                                    DC
                                </div>
                                <div class="flex-grow-1">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0.5 px-2 rounded-2 small mb-1" data-bs-toggle="collapse" data-bs-target="#faviconUrlBox">
                                        <i class="fa-solid fa-arrows-rotate me-1"></i> Change Favicon URL
                                    </button>
                                    <div class="text-muted" style="font-size: 0.65rem;">Recommended size: 32 x 32 px (ICO/PNG)</div>
                                </div>
                            </div>
                            <div class="collapse mt-2" id="faviconUrlBox">
                                <input type="text" name="favicon_url" value="{{ old('favicon_url', $seo->favicon_url) }}" class="form-control form-control-sm bg-white" placeholder="https://...">
                            </div>
                        </div>
                    </div>

                    <!-- Meta Robots & Canonical -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Default Meta Robots</label>
                            <select name="meta_robots" class="form-select form-select-sm bg-light">
                                <option value="Index, Follow" {{ $seo->meta_robots === 'Index, Follow' ? 'selected' : '' }}>Index, Follow</option>
                                <option value="NoIndex, Follow" {{ $seo->meta_robots === 'NoIndex, Follow' ? 'selected' : '' }}>NoIndex, Follow</option>
                                <option value="Index, NoFollow" {{ $seo->meta_robots === 'Index, NoFollow' ? 'selected' : '' }}>Index, NoFollow</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Default Canonical</label>
                            <select name="canonical_mode" class="form-select form-select-sm bg-light">
                                <option value="Auto Generated" {{ $seo->canonical_mode === 'Auto Generated' ? 'selected' : '' }}>Auto Generated</option>
                                <option value="Self Referencing" {{ $seo->canonical_mode === 'Self Referencing' ? 'selected' : '' }}>Self Referencing</option>
                            </select>
                        </div>
                    </div>

                    <!-- Toggles -->
                    <div class="pt-2 border-top d-flex flex-column gap-2">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="small fw-semibold text-dark">Enable Open Graph Tags</span>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="enable_open_graph" id="toggleOg" value="1" role="switch" {{ $seo->enable_open_graph ? 'checked' : '' }} onchange="updateSerpPreview()">
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="small fw-semibold text-dark">Enable Twitter Card</span>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="enable_twitter_card" id="toggleTwitter" value="1" role="switch" {{ $seo->enable_twitter_card ? 'checked' : '' }} onchange="updateSerpPreview()">
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="small fw-semibold text-dark">Enable Breadcrumbs</span>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="enable_breadcrumbs" value="1" role="switch" {{ $seo->enable_breadcrumbs ? 'checked' : '' }}>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="small fw-semibold text-dark">Enable JSON-LD Schema</span>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="enable_json_ld" id="toggleJsonLd" value="1" role="switch" {{ $seo->enable_json_ld ? 'checked' : '' }} onchange="updateSerpPreview()">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. COLUMN 2: SEO URL & Meta Templates (4 cols) -->
            <div class="col-xl-4 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4" id="templatesCard">
                    <h2 class="h6 fw-bold text-dark mb-1">SEO URL &amp; Meta Templates</h2>
                    <p class="text-muted small mb-3" style="font-size: 0.75rem;">Use dynamic variables to automatically generate SEO meta tags for different pages in real time.</p>

                    <!-- Section Tabs -->
                    <div class="d-flex align-items-center gap-1.5 overflow-auto pb-2 mb-3 scrollbar-none" style="scrollbar-width: none;">
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn {{ $section === 'courses' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="courses" onclick="switchTemplateSection('courses')">
                            Courses <span class="opacity-75">({{ $counts['courses'] }})</span>
                        </button>
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn {{ $section === 'services' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="services" onclick="switchTemplateSection('services')">
                            Services <span class="opacity-75">({{ $counts['services'] }})</span>
                        </button>
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn {{ $section === 'products' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="products" onclick="switchTemplateSection('products')">
                            Products <span class="opacity-75">({{ $counts['products'] }})</span>
                        </button>
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold text-nowrap section-pill-btn {{ $section === 'businesses' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="businesses" onclick="switchTemplateSection('businesses')">
                            Business Listings <span class="opacity-75">({{ $counts['businesses'] }})</span>
                        </button>
                        <button type="button" class="btn btn-xs rounded-pill px-3 py-1 fw-semibold section-pill-btn {{ $section === 'categories' ? 'btn-primary' : 'btn-light text-muted' }}" data-section="categories" onclick="switchTemplateSection('categories')">
                            Categories
                        </button>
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

                            <!-- Page Title Template -->
                            <div class="mb-2.5">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label small fw-semibold text-dark mb-0">Page Title Template <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-link p-0 text-primary small text-decoration-none" style="font-size: 0.68rem;" onclick="toggleVarsDrawer('{{ $key }}')">
                                        Available Variables <i class="fa-solid fa-code ms-0.5"></i>
                                    </button>
                                </div>
                                <input type="text"
                                       name="{{ $cfg['title_name'] }}"
                                       id="tplTitle-{{ $key }}"
                                       value="{{ old($cfg['title_name'], $seo->{$cfg['title_name']}) }}"
                                       class="form-control form-control-sm bg-white font-monospace tpl-track-focus"
                                       style="font-size: 0.75rem;"
                                       onfocus="setFocusedTemplateField(this)"
                                       oninput="updateSerpPreview()">
                            </div>

                            <!-- Meta Description Template -->
                            <div class="mb-2.5">
                                <label class="form-label small fw-semibold text-dark mb-1">Meta Description Template <span class="text-danger">*</span></label>
                                <textarea name="{{ $cfg['desc_name'] }}"
                                          id="tplDesc-{{ $key }}"
                                          rows="2"
                                          class="form-control bg-white font-monospace small tpl-track-focus"
                                          style="font-size: 0.75rem;"
                                          onfocus="setFocusedTemplateField(this)"
                                          oninput="updateSerpPreview()">{{ old($cfg['desc_name'], $seo->{$cfg['desc_name']}) }}</textarea>
                            </div>

                            <!-- URL Structure -->
                            <div class="mb-2.5">
                                <label class="form-label small fw-semibold text-dark mb-1">URL Structure</label>
                                <input type="text"
                                       name="{{ $cfg['url_name'] }}"
                                       id="tplUrl-{{ $key }}"
                                       value="{{ old($cfg['url_name'], $seo->{$cfg['url_name']}) }}"
                                       class="form-control form-control-sm bg-white font-monospace tpl-track-focus"
                                       style="font-size: 0.75rem;"
                                       onfocus="setFocusedTemplateField(this)"
                                       oninput="updateSerpPreview()">
                            </div>

                            <!-- Focus Keywords (Auto) -->
                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-dark mb-1">Focus Keywords (Auto)</label>
                                <input type="text"
                                       name="{{ $cfg['kw_name'] }}"
                                       id="tplKw-{{ $key }}"
                                       value="{{ old($cfg['kw_name'], $seo->{$cfg['kw_name']}) }}"
                                       class="form-control form-control-sm bg-white font-monospace tpl-track-focus"
                                       style="font-size: 0.75rem;"
                                       onfocus="setFocusedTemplateField(this)"
                                       oninput="updateSerpPreview()">
                            </div>

                            <!-- Clickable Variable Chips -->
                            <div class="pt-2 border-top" id="varsDrawer-{{ $key }}">
                                <div class="text-muted mb-1" style="font-size: 0.66rem;">
                                    <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i>Click a variable to insert into active field:
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($cfg['vars'] as $varToken)
                                        <button type="button"
                                                class="btn btn-xs bg-white border text-primary font-monospace px-1.5 py-0 rounded-2"
                                                style="font-size: 0.66rem;"
                                                onclick="insertSeoVariable('{{ $key }}', '{{ $varToken }}')">
                                            {{ $varToken }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <!-- Quick Section Jump List -->
                    <div class="d-flex flex-column gap-2 mb-3">
                        <div class="p-2 rounded-3 border bg-white d-flex align-items-center justify-content-between" style="cursor: pointer;" onclick="switchTemplateSection('courses')">
                            <span class="small fw-semibold text-dark"><i class="fa-solid fa-graduation-cap text-primary me-1.5"></i>Courses SEO Template</span>
                            <span class="badge bg-light text-dark border">{{ $counts['courses'] }} live</span>
                        </div>
                        <div class="p-2 rounded-3 border bg-white d-flex align-items-center justify-content-between" style="cursor: pointer;" onclick="switchTemplateSection('services')">
                            <span class="small fw-semibold text-dark"><i class="fa-solid fa-briefcase text-info me-1.5"></i>Services SEO Template</span>
                            <span class="badge bg-light text-dark border">{{ $counts['services'] }} live</span>
                        </div>
                        <div class="p-2 rounded-3 border bg-white d-flex align-items-center justify-content-between" style="cursor: pointer;" onclick="switchTemplateSection('products')">
                            <span class="small fw-semibold text-dark"><i class="fa-solid fa-box-open text-success me-1.5"></i>Products SEO Template</span>
                            <span class="badge bg-light text-dark border">{{ $counts['products'] }} live</span>
                        </div>
                        <div class="p-2 rounded-3 border bg-white d-flex align-items-center justify-content-between" style="cursor: pointer;" onclick="switchTemplateSection('businesses')">
                            <span class="small fw-semibold text-dark"><i class="fa-solid fa-building text-warning me-1.5"></i>Business Directory Template</span>
                            <span class="badge bg-light text-dark border">{{ $counts['businesses'] }} live</span>
                        </div>
                    </div>

                    <!-- Utility Cards Row -->
                    <div class="row g-2 pt-2 border-top">
                        <!-- XML Sitemap -->
                        <div class="col-6">
                            <div class="p-2.5 rounded-3 border bg-light h-100">
                                <div class="d-flex align-items-center gap-1.5 mb-1">
                                    <i class="fa-solid fa-sitemap text-primary fs-7"></i>
                                    <span class="fw-bold small text-dark">XML Sitemap</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.65rem;">Includes courses, services, products &amp; businesses.</div>
                                <div class="mt-2 d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0.5 px-2 rounded-2" onclick="document.getElementById('sitemapGenForm').submit();">Generate Sitemap</button>
                                </div>
                            </div>
                        </div>

                        <!-- Robots.txt -->
                        <div class="col-6">
                            <div class="p-2.5 rounded-3 border bg-light h-100">
                                <div class="d-flex align-items-center gap-1.5 mb-1">
                                    <i class="fa-solid fa-robot text-info fs-7"></i>
                                    <span class="fw-bold small text-dark">Robots.txt</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.65rem;">Configure crawler rules &amp; sitemap path.</div>
                                <div class="mt-2 d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0.5 px-2 rounded-2" data-bs-toggle="collapse" data-bs-target="#robotsEditorCollapse">Edit Robots.txt</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="collapse mt-2" id="robotsEditorCollapse">
                        <div class="p-2.5 rounded-3 border bg-light">
                            <label class="form-label small fw-bold text-dark mb-1">robots.txt Rules</label>
                            <textarea name="robots_txt_content" rows="4" class="form-control form-control-sm font-monospace bg-white" style="font-size: 0.72rem;">{{ old('robots_txt_content', $seo->robots_txt_content) }}</textarea>
                            <div class="text-muted mt-1" style="font-size: 0.65rem;">Click <strong>Save Settings</strong> to store updated rules.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. COLUMN 3: Dynamic SEO Preview (4 cols) -->
            <div class="col-xl-4 col-lg-12">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h6 fw-bold text-dark mb-0">SEO Preview (<span id="previewSectionLabel">Course Page</span>)</h2>
                        <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.65rem;">LIVE TEMPLATE</span>
                    </div>

                    <!-- Preview Mode Tabs -->
                    <div class="d-flex align-items-center gap-1 mb-3">
                        <button type="button" class="btn btn-xs btn-primary rounded-pill px-3 py-1 fw-semibold" id="prevGoogleBtn" onclick="switchPreviewMode('google')">Google Search</button>
                        <button type="button" class="btn btn-xs btn-light text-muted rounded-pill px-3 py-1" id="prevSocialBtn" onclick="switchPreviewMode('social')">Social Share</button>
                        <button type="button" class="btn btn-xs btn-light text-muted rounded-pill px-3 py-1" id="prevSchemaBtn" onclick="switchPreviewMode('schema')">Schema Markup</button>
                    </div>

                    <!-- 1. Google SERP Snippet Box -->
                    <div id="previewPane-google">
                        <div class="p-3 rounded-3 border bg-white shadow-xs mb-3">
                            <div class="d-flex align-items-center gap-2 mb-1.5">
                                <div class="rounded-circle bg-dark text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 18px; height: 18px; font-size: 0.55rem;">DC</div>
                                <div class="text-muted small text-truncate" style="font-size: 0.72rem;" id="serpUrlDisplay">
                                    https://web.digitalclassworld.in/course/web-development
                                </div>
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

                    <!-- 2. Social Share (Open Graph / Twitter) Box -->
                    <div id="previewPane-social" class="d-none">
                        <div class="rounded-3 border overflow-hidden bg-white shadow-xs mb-3">
                            <img src="{{ $seo->social_image_url }}" id="ogPreviewImg" alt="OG Preview" class="w-100 object-fit-cover" style="height: 150px;">
                            <div class="p-3 bg-light">
                                <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 0.65rem;" id="ogPreviewDomain">web.digitalclassworld.in</div>
                                <div class="fw-bold text-dark small mb-1 lh-sm" id="ogPreviewTitle"></div>
                                <div class="text-muted" style="font-size: 0.72rem;" id="ogPreviewDesc"></div>
                            </div>
                        </div>
                        <div class="small text-muted mb-3" id="ogStatusNote" style="font-size: 0.72rem;"></div>
                    </div>

                    <!-- 3. JSON-LD Schema Markup Preview -->
                    <div id="previewPane-schema" class="d-none">
                        <pre class="p-3 rounded-3 bg-dark text-success border mb-3 font-monospace" style="font-size: 0.68rem; max-height: 240px; overflow: auto;" id="schemaJsonDisplay"></pre>
                    </div>

                    <!-- Dynamic Sample Data Inputs per Active Section -->
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="d-flex align-items-center justify-content-between mb-2.5">
                            <div class="d-flex align-items-center gap-1.5 text-success small fw-semibold">
                                <i class="fa-solid fa-circle-check"></i>
                                <span>Preview with live sample data</span>
                            </div>
                        </div>

                        <!-- Sample: Courses -->
                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'courses' ? '' : 'd-none' }}" id="sample-fields-courses">
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Course Name</label>
                                <input type="text" id="sample_course_name" value="{{ $sampleData['courses']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Institute Name</label>
                                <input type="text" id="sample_course_institute" value="{{ $sampleData['courses']['institute'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category</label>
                                <input type="text" id="sample_course_category" value="{{ $sampleData['courses']['category'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Duration</label>
                                <input type="text" id="sample_course_duration" value="{{ $sampleData['courses']['duration'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Price</label>
                                <input type="text" id="sample_course_price" value="{{ $sampleData['courses']['price'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                        </div>

                        <!-- Sample: Services -->
                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'services' ? '' : 'd-none' }}" id="sample-fields-services">
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Service Name</label>
                                <input type="text" id="sample_service_name" value="{{ $sampleData['services']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Seller / Agency</label>
                                <input type="text" id="sample_service_seller" value="{{ $sampleData['services']['seller'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category</label>
                                <input type="text" id="sample_service_category" value="{{ $sampleData['services']['category'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Days</label>
                                <input type="text" id="sample_service_days" value="{{ $sampleData['services']['days'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Price</label>
                                <input type="text" id="sample_service_price" value="{{ $sampleData['services']['price'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                        </div>

                        <!-- Sample: Products -->
                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'products' ? '' : 'd-none' }}" id="sample-fields-products">
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Product Name</label>
                                <input type="text" id="sample_product_name" value="{{ $sampleData['products']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Brand / Seller</label>
                                <input type="text" id="sample_product_brand" value="{{ $sampleData['products']['brand'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category</label>
                                <input type="text" id="sample_product_category" value="{{ $sampleData['products']['category'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Type</label>
                                <input type="text" id="sample_product_type" value="{{ $sampleData['products']['type'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-4">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Price</label>
                                <input type="text" id="sample_product_price" value="{{ $sampleData['products']['price'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                        </div>

                        <!-- Sample: Business Listings -->
                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'businesses' ? '' : 'd-none' }}" id="sample-fields-businesses">
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Business Name</label>
                                <input type="text" id="sample_business_name" value="{{ $sampleData['businesses']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category</label>
                                <input type="text" id="sample_business_category" value="{{ $sampleData['businesses']['category'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">City</label>
                                <input type="text" id="sample_business_city" value="{{ $sampleData['businesses']['city'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">State</label>
                                <input type="text" id="sample_business_state" value="{{ $sampleData['businesses']['state'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                        </div>

                        <!-- Sample: Categories -->
                        <div class="row g-2 mb-2 sample-fields-group {{ $section === 'categories' ? '' : 'd-none' }}" id="sample-fields-categories">
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Category Name</label>
                                <input type="text" id="sample_cat_name" value="{{ $sampleData['categories']['name'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Section</label>
                                <input type="text" id="sample_cat_section" value="{{ $sampleData['categories']['section'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">City / Region</label>
                                <input type="text" id="sample_cat_city" value="{{ $sampleData['categories']['city'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small mb-0.5" style="font-size: 0.68rem;">Total Items</label>
                                <input type="text" id="sample_cat_count" value="{{ $sampleData['categories']['count'] }}" class="form-control form-control-sm bg-white" style="font-size: 0.76rem;" oninput="updateSerpPreview()">
                            </div>
                        </div>

                        <button type="button" class="btn btn-outline-primary btn-sm w-100 rounded-3 fw-semibold py-1.5" style="font-size: 0.75rem;" onclick="updateSerpPreview()">
                            <i class="fa-solid fa-arrows-rotate me-1"></i> Refresh Preview
                        </button>
                    </div>

                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary w-100 rounded-3 fw-semibold py-2">
                            <i class="fa-solid fa-floppy-disk me-1.5"></i> Save All SEO Settings &amp; Templates
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Hidden Sitemap Form -->
<form action="{{ route('admin.seo.sitemap') }}" method="POST" id="sitemapGenForm" class="d-none">
    @csrf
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

function toggleVarsDrawer(sec) {
    const el = document.getElementById('varsDrawer-' + sec);
    if (el) el.classList.toggle('d-none');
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

function focusTopSection(topKey, templateSection, collapseId = null) {
    document.querySelectorAll('[data-top-tab]').forEach(btn => {
        btn.classList.remove('active-tab');
        btn.classList.add('text-muted');
    });
    const activeTop = document.querySelector('[data-top-tab="' + topKey + '"]');
    if (activeTop) {
        activeTop.classList.add('active-tab');
        activeTop.classList.remove('text-muted');
    }

    if (templateSection) {
        switchTemplateSection(templateSection);
        document.getElementById('templatesCard')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    if (collapseId) {
        const cEl = document.getElementById(collapseId);
        if (cEl && !cEl.classList.contains('show') && window.bootstrap?.Collapse) {
            new bootstrap.Collapse(cEl, { toggle: true });
        }
    }
}

function switchTemplateSection(sec) {
    currentTemplateSection = sec;
    document.getElementById('activeSectionInput').value = sec;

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
        const seller = document.getElementById('sample_service_seller')?.value || 'Digital Craft Studio';
        const cat = document.getElementById('sample_service_category')?.value || 'Web Development';
        const days = document.getElementById('sample_service_days')?.value || '7';
        const price = document.getElementById('sample_service_price')?.value || '₹4,999';
        return {
            '{service_name}': name,
            '{seller_name}': seller,
            '{category_name}': cat,
            '{delivery_days}': days,
            '{price}': price,
            '{city}': 'Ahmedabad',
            '{service_slug}': slugifySeo(name),
            '{site_title}': siteTitle,
        };
    }

    if (sec === 'products') {
        const name = document.getElementById('sample_product_name')?.value || 'Mathematics Notes';
        const brand = document.getElementById('sample_product_brand')?.value || 'EdTech Publishers';
        const cat = document.getElementById('sample_product_category')?.value || 'Study Notes & PDFs';
        const type = document.getElementById('sample_product_type')?.value || 'Digital';
        const price = document.getElementById('sample_product_price')?.value || '₹499';
        return {
            '{product_name}': name,
            '{brand_name}': brand,
            '{seller_name}': brand,
            '{category_name}': cat,
            '{product_type}': type,
            '{price}': price,
            '{product_slug}': slugifySeo(name),
            '{site_title}': siteTitle,
        };
    }

    if (sec === 'businesses') {
        const name = document.getElementById('sample_business_name')?.value || 'Vinayak Computer Education Center';
        const cat = document.getElementById('sample_business_category')?.value || 'Coaching Institute';
        const city = document.getElementById('sample_business_city')?.value || 'Ahmedabad';
        const state = document.getElementById('sample_business_state')?.value || 'Gujarat';
        return {
            '{business_name}': name,
            '{category_name}': cat,
            '{category_slug}': 'coaching',
            '{city}': city,
            '{state}': state,
            '{business_slug}': slugifySeo(name),
            '{site_title}': siteTitle,
        };
    }

    if (sec === 'categories') {
        const name = document.getElementById('sample_cat_name')?.value || 'Digital Marketing';
        const sectionName = document.getElementById('sample_cat_section')?.value || 'Courses';
        const city = document.getElementById('sample_cat_city')?.value || 'India';
        const count = document.getElementById('sample_cat_count')?.value || '100';
        return {
            '{category_name}': name,
            '{section_name}': sectionName,
            '{section_slug}': slugifySeo(sectionName),
            '{category_slug}': slugifySeo(name),
            '{city}': city,
            '{total_count}': count,
            '{site_title}': siteTitle,
        };
    }

    // Default: courses
    const cName = document.getElementById('sample_course_name')?.value || 'Full Stack Web Development';
    const inst = document.getElementById('sample_course_institute')?.value || 'VCEC Academy';
    const cCat = document.getElementById('sample_course_category')?.value || 'Web Development';
    const dur = document.getElementById('sample_course_duration')?.value || '3 Months';
    const cPrice = document.getElementById('sample_course_price')?.value || '₹2,999';
    return {
        '{course_name}': cName,
        '{institute_name}': inst,
        '{category_name}': cCat,
        '{sub_category_name}': cCat,
        '{duration}': dur,
        '{price}': cPrice,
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
    const sec = currentTemplateSection || 'courses';
    const vars = getSampleVarsForSection(sec);

    const tplTitle = document.getElementById('tplTitle-' + sec)?.value || '';
    const tplDesc = document.getElementById('tplDesc-' + sec)?.value || '';
    const tplUrl = document.getElementById('tplUrl-' + sec)?.value || '';
    const tplKw = document.getElementById('tplKw-' + sec)?.value || '';

    const renderedTitle = replaceAllTokens(tplTitle, vars) || 'Digital Class Marketplace';
    const renderedDesc = replaceAllTokens(tplDesc, vars);
    const renderedUrlPath = replaceAllTokens(tplUrl, vars).replace(/^\/+/, '');
    const renderedKw = replaceAllTokens(tplKw, vars);
    const fullUrl = 'https://web.digitalclassworld.in/' + renderedUrlPath;

    // Update Google Search snippet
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

    // Update Social Share Card
    document.getElementById('ogPreviewTitle').textContent = renderedTitle;
    document.getElementById('ogPreviewDesc').textContent = renderedDesc;
    const ogEnabled = document.getElementById('toggleOg')?.checked;
    const twEnabled = document.getElementById('toggleTwitter')?.checked;
    document.getElementById('ogStatusNote').textContent =
        'Open Graph: ' + (ogEnabled ? 'Enabled' : 'Disabled') + ' • Twitter Card: ' + (twEnabled ? 'Enabled' : 'Disabled');

    // Update Schema Markup Preview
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
            '@type': 'Organization',
            name: 'Digital Class - Educational World',
        },
    };
    const jsonEl = document.getElementById('schemaJsonDisplay');
    if (jsonEl) {
        const schemaEnabled = document.getElementById('toggleJsonLd')?.checked;
        jsonEl.textContent = (schemaEnabled ? '' : '// JSON-LD Schema is currently disabled globally\n') + JSON.stringify(jsonLd, null, 2);
    }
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
            document.getElementById('keywordsCount').textContent = this.value.length + '/300';
        });
    }

    switchTemplateSection(currentTemplateSection);
});
</script>
@endsection
