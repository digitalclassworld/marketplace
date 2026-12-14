@extends('admin.layouts.admin')

@section('title', 'App Management - Digital Class Super Admin')

@section('content')
@php
    $androidSt = $platformSettings->get('android');
    $iosSt = $platformSettings->get('ios');
    $pwaSt = $platformSettings->get('pwa');

    $defaultIcon = $setting?->icon_url ?: null;
    $defaultSplash = $setting?->splash_url ?: 'https://images.unsplash.com/photo-1550745165-9bc0b252726f?auto=format&fit=crop&w=300&q=80';
    $defaultLogin = $setting?->login_screen_url ?: 'https://images.unsplash.com/photo-1555421689-491a97ff2040?auto=format&fit=crop&w=300&q=80';
    $defaultHome = $setting?->home_screen_url ?: 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=300&q=80';
@endphp
<div class="container-fluid px-3 px-xl-4 py-3">

    <!-- Flash message -->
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

    <!-- Live AJAX Toast -->
    <div id="appToastBox" class="alert alert-dark text-white py-2 px-3 small rounded-3 shadow-sm d-none position-fixed bottom-0 end-0 m-3" style="z-index: 1080;"></div>

    <!-- Page Header & Action Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold text-dark mb-1">App Management</h1>
            <p class="text-muted small mb-0">Manage your Android, iOS and PWA apps. Control branding, modules, store configuration, and live API feeds without code.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ url('/api/app/config?platform=' . $platform) }}" target="_blank" class="btn btn-sm btn-outline-info rounded-3 bg-white text-dark fw-semibold px-3 py-2">
                <i class="fa-solid fa-code me-1 text-info"></i> Live API JSON
            </a>
            <a href="{{ $extraConfig['play_store_url'] ?: 'https://play.google.com/store' }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 bg-white text-dark fw-semibold px-3 py-2">
                <i class="fa-brands fa-google-play me-1 text-success"></i> View on Play Store
            </a>
            <a href="{{ $extraConfig['app_store_url'] ?: 'https://apps.apple.com' }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 bg-white text-dark fw-semibold px-3 py-2">
                <i class="fa-brands fa-apple me-1 text-dark"></i> View on App Store
            </a>
            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold px-3 py-2" onclick="openReleaseModal('publish')">
                <i class="fa-solid fa-plus me-1.5"></i> New App Version
            </button>
        </div>
    </div>

    <!-- 6 KPI Cards Row -->
    <div class="row g-3 mb-4">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #eff6ff; color: #2563eb;">
                        <i class="fa-solid fa-download fs-6"></i>
                    </div>
                    <span class="badge bg-success-subtle text-success fw-semibold rounded-pill small" style="font-size: 0.7rem;">
                        {{ $kpi['downloads_growth'] }}
                    </span>
                </div>
                <div class="text-muted small fw-medium mb-1">Total Downloads</div>
                <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['total_downloads'] }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ $kpi['downloads_sub'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #ecfdf5; color: #10b981;">
                        <i class="fa-solid fa-users fs-6"></i>
                    </div>
                    <span class="badge bg-success-subtle text-success fw-semibold rounded-pill small" style="font-size: 0.7rem;">
                        {{ $kpi['users_growth'] }}
                    </span>
                </div>
                <div class="text-muted small fw-medium mb-1">Active Users</div>
                <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['active_users'] }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ $kpi['users_sub'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #fffbeb; color: #f59e0b;">
                        <i class="fa-solid fa-star fs-6"></i>
                    </div>
                </div>
                <div class="text-muted small fw-medium mb-1">App Rating</div>
                <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['rating'] }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ $kpi['rating_sub'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #fef2f2; color: #ef4444;">
                        <i class="fa-solid fa-shield-halved fs-6"></i>
                    </div>
                    <span class="badge bg-success-subtle text-success fw-semibold rounded-pill small" style="font-size: 0.7rem;">
                        {{ $kpi['crash_growth'] }}
                    </span>
                </div>
                <div class="text-muted small fw-medium mb-1">Crash Rate</div>
                <div class="fs-4 fw-bold text-dark mb-1">{{ $kpi['crash_rate'] }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ $kpi['crash_sub'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #f5f3ff; color: #8b5cf6;">
                        <i class="fa-solid fa-layer-group fs-6"></i>
                    </div>
                </div>
                <div class="text-muted small fw-medium mb-1">App Versions</div>
                <div class="fs-4 fw-bold text-dark mb-1">{{ $setting?->current_version ?? $kpi['current_version'] }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ $kpi['version_sub'] }}</div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #fff7ed; color: #ea580c;">
                        <i class="fa-regular fa-calendar fs-6"></i>
                    </div>
                </div>
                <div class="text-muted small fw-medium mb-1">Last Updated</div>
                <div class="fs-4 fw-bold text-dark mb-1" style="font-size: 1.15rem !important;">{{ $kpi['last_updated'] }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ $kpi['last_updated_time'] }}</div>
            </div>
        </div>
    </div>

    <!-- Interactive Navigation Tabs Bar -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="px-3 pt-2 border-bottom d-flex align-items-center gap-2 overflow-auto scrollbar-none" style="scrollbar-width: none;">
            @php
                $navTabs = [
                    'settings'  => 'App Settings',
                    'features'  => 'Features & Modules',
                    'branding'  => 'Branding & Design',
                    'content'   => 'Content Management',
                    'config'    => 'App Configuration',
                    'versions'  => 'Versions & Releases',
                    'users'     => 'Users & Access',
                    'analytics' => 'Analytics',
                    'support'   => 'Support & Feedback',
                ];
            @endphp
            @foreach($navTabs as $tKey => $tLabel)
                <button type="button"
                        class="btn btn-link tab-link px-3 py-2.5 text-decoration-none fw-semibold small {{ $activeTab === $tKey ? 'active-tab' : 'text-muted' }}"
                        data-studio-tab="{{ $tKey }}"
                        onclick="switchStudioTab('{{ $tKey }}')">
                    {{ $tLabel }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 1: APP SETTINGS (3-COLUMN STUDIO)                        -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'settings' ? '' : 'd-none' }}" id="studio-pane-settings">
        <div class="row g-4">
            <!-- 1. LEFT COLUMN: Platform, Basic Info & Assets -->
            <div class="col-xl-4 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <!-- Select Platform -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark mb-2.5">Select Platform</label>
                        <div class="row g-2">
                            <div class="col-4">
                                <a href="{{ route('admin.app.index', ['platform' => 'android', 'tab' => 'settings']) }}" class="platform-card d-block p-2.5 rounded-3 text-decoration-none border text-center transition-all {{ $platform === 'android' ? 'border-primary bg-primary-subtle' : 'bg-white' }}">
                                    <i class="fa-brands fa-android text-success fs-4 mb-1 d-block"></i>
                                    <div class="fw-bold small text-dark" style="font-size: 0.75rem;">Android App</div>
                                    <div class="text-muted" style="font-size: 0.65rem;">{{ $androidSt?->current_version ?? 'v2.4.0' }} <span class="badge bg-success-subtle text-success p-0.5 px-1 rounded-pill" style="font-size: 0.55rem;">{{ $androidSt?->status ?? 'Live' }}</span></div>
                                </a>
                            </div>
                            <div class="col-4">
                                <a href="{{ route('admin.app.index', ['platform' => 'ios', 'tab' => 'settings']) }}" class="platform-card d-block p-2.5 rounded-3 text-decoration-none border text-center transition-all {{ $platform === 'ios' ? 'border-primary bg-primary-subtle' : 'bg-white' }}">
                                    <i class="fa-brands fa-apple text-dark fs-4 mb-1 d-block"></i>
                                    <div class="fw-bold small text-dark" style="font-size: 0.75rem;">iOS App</div>
                                    <div class="text-muted" style="font-size: 0.65rem;">{{ $iosSt?->current_version ?? 'v2.4.0' }} <span class="badge bg-success-subtle text-success p-0.5 px-1 rounded-pill" style="font-size: 0.55rem;">{{ $iosSt?->status ?? 'Live' }}</span></div>
                                </a>
                            </div>
                            <div class="col-4">
                                <a href="{{ route('admin.app.index', ['platform' => 'pwa', 'tab' => 'settings']) }}" class="platform-card d-block p-2.5 rounded-3 text-decoration-none border text-center transition-all {{ $platform === 'pwa' ? 'border-primary bg-primary-subtle' : 'bg-white' }}">
                                    <i class="fa-solid fa-globe text-primary fs-4 mb-1 d-block"></i>
                                    <div class="fw-bold small text-dark" style="font-size: 0.75rem;">Web App (PWA)</div>
                                    <div class="text-muted" style="font-size: 0.65rem;">{{ $pwaSt?->current_version ?? 'v1.8.0' }} <span class="badge bg-info-subtle text-info p-0.5 px-1 rounded-pill" style="font-size: 0.55rem;">{{ $pwaSt?->status ?? 'Beta' }}</span></div>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Basic Information Form -->
                    <form action="{{ route('admin.app.update-info') }}" method="POST">
                        @csrf
                        <input type="hidden" name="platform" value="{{ $platform }}">
                        <input type="hidden" name="redirect_tab" value="settings">

                        <h2 class="h6 fw-bold text-dark mb-3">Basic Information</h2>

                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label small fw-semibold text-dark mb-0">App Name <span class="text-danger">*</span></label>
                                <span class="text-muted" style="font-size: 0.72rem;" id="appNameCount">{{ strlen($setting->app_name ?? 'Digital Class') }}/50</span>
                            </div>
                            <input type="text" name="app_name" id="appNameInput" value="{{ $setting->app_name ?? 'Digital Class' }}" maxlength="50" required class="form-control form-control-sm bg-light">
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold text-dark mb-1">Package Name (Android)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="package_name" id="pkgNameInput" value="{{ $setting->package_name ?? 'com.digitalclass.app' }}" class="form-control bg-light">
                                    <button type="button" class="btn btn-light border text-muted" title="Copy Package Name" onclick="copyFieldValue('pkgNameInput', 'Package name copied!')">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold text-dark mb-1">Bundle ID (iOS)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="bundle_id" id="bundleIdInput" value="{{ $setting->bundle_id ?? 'com.digitalclass.app' }}" class="form-control bg-light">
                                    <button type="button" class="btn btn-light border text-muted" title="Copy Bundle ID" onclick="copyFieldValue('bundleIdInput', 'Bundle ID copied!')">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label small fw-semibold text-dark mb-0">App Description</label>
                                <span class="text-muted" style="font-size: 0.72rem;" id="descCount">{{ strlen($setting->description ?? '') }}/200</span>
                            </div>
                            <textarea name="description" id="descInput" rows="3" maxlength="200" class="form-control bg-light small" style="font-size: 0.8rem;">{{ $setting->description ?? 'Your complete educational ecosystem - Courses, Services, Marketplace and Institute Management.' }}</textarea>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label small fw-semibold text-dark mb-0">Short Description (Play Store / App Store)</label>
                                <span class="text-muted" style="font-size: 0.72rem;" id="shortDescCount">{{ strlen($setting->short_description ?? '') }}/80</span>
                            </div>
                            <input type="text" name="short_description" id="shortDescInput" value="{{ $setting->short_description ?? 'Learn. Teach. Grow. All in one app - Digital Class.' }}" maxlength="80" class="form-control form-control-sm bg-light">
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100 rounded-3 fw-semibold py-2">
                            <i class="fa-solid fa-floppy-disk me-1.5"></i> Save App Information
                        </button>
                    </form>

                    <!-- App Icons & Screenshots Preview -->
                    <div class="mt-4 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 class="h6 fw-bold text-dark mb-0">App Icons &amp; Screenshots</h2>
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-2" onclick="switchStudioTab('branding')">
                                Edit All
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-2 overflow-auto pb-2 scrollbar-none" style="scrollbar-width: thin;">
                            <div class="text-center flex-shrink-0" style="width: 70px;">
                                @if($defaultIcon)
                                    <img src="{{ $defaultIcon }}" alt="App Icon" class="rounded-3 object-fit-cover shadow-xs mx-auto mb-1 border d-block" style="width: 58px; height: 58px;">
                                @else
                                    <div class="rounded-3 bg-dark text-warning fw-bold d-flex align-items-center justify-content-center shadow-xs mx-auto mb-1 border" style="width: 58px; height: 58px; font-size: 1.15rem; background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
                                        <span style="background: linear-gradient(135deg, #f59e0b, #ef4444); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">DC</span>
                                    </div>
                                @endif
                                <div class="text-muted" style="font-size: 0.62rem;">App Icon</div>
                                <div class="text-muted" style="font-size: 0.56rem;">(1024 x 1024)</div>
                                <button type="button" onclick="openAssetModal('icon')" class="btn btn-link p-0 small text-primary text-decoration-none" style="font-size: 0.65rem;">Change Icon</button>
                            </div>

                            <div class="text-center flex-shrink-0" style="width: 70px;">
                                <img src="{{ $defaultSplash }}" alt="Splash" class="rounded-3 object-fit-cover shadow-xs mx-auto mb-1 border d-block" style="width: 44px; height: 58px;">
                                <div class="text-muted" style="font-size: 0.62rem;">Splash Screen</div>
                                <div class="text-muted" style="font-size: 0.56rem;">(1242 x 2688)</div>
                                <button type="button" onclick="openAssetModal('splash')" class="btn btn-link p-0 small text-primary text-decoration-none" style="font-size: 0.65rem;">Change Image</button>
                            </div>

                            <div class="text-center flex-shrink-0" style="width: 70px;">
                                <img src="{{ $defaultLogin }}" alt="Login" class="rounded-3 object-fit-cover shadow-xs mx-auto mb-1 border d-block" style="width: 44px; height: 58px;">
                                <div class="text-muted" style="font-size: 0.62rem;">Login Screen</div>
                                <div class="text-muted" style="font-size: 0.56rem;">&nbsp;</div>
                                <button type="button" onclick="openAssetModal('login')" class="btn btn-link p-0 small text-primary text-decoration-none" style="font-size: 0.65rem;">Change Image</button>
                            </div>

                            <div class="text-center flex-shrink-0" style="width: 70px;">
                                <img src="{{ $defaultHome }}" alt="Home Screen" class="rounded-3 object-fit-cover shadow-xs mx-auto mb-1 border d-block" style="width: 44px; height: 58px;">
                                <div class="text-muted" style="font-size: 0.62rem;">Home Screen</div>
                                <div class="text-muted" style="font-size: 0.56rem;">&nbsp;</div>
                                <button type="button" onclick="openAssetModal('home')" class="btn btn-link p-0 small text-primary text-decoration-none" style="font-size: 0.65rem;">Change Image</button>
                            </div>

                            <div class="text-center flex-shrink-0" style="width: 70px;">
                                <div class="rounded-3 bg-light d-flex align-items-center justify-content-center shadow-xs mx-auto mb-1 border" style="width: 44px; height: 58px;">
                                    <i class="fa-solid fa-images text-muted fs-6"></i>
                                </div>
                                <div class="text-muted" style="font-size: 0.62rem;">All Screens</div>
                                <div class="text-muted" style="font-size: 0.56rem;">&nbsp;</div>
                                <button type="button" onclick="switchStudioTab('branding')" class="btn btn-link p-0 small text-primary text-decoration-none" style="font-size: 0.65rem;">Manage Screens</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. CENTER COLUMN: App Feature Control -->
            <div class="col-xl-4 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <h2 class="h6 fw-bold text-dark mb-0">App Feature Control</h2>
                        <button type="button" class="btn btn-xs btn-primary rounded-pill px-2.5" onclick="openFeatureCreateModal()">
                            <i class="fa-solid fa-plus me-1"></i> Add Module
                        </button>
                    </div>
                    <p class="text-muted small mb-3" style="font-size: 0.75rem;">Enable, disable, or configure app modules. Changes reflect immediately via <code>/api/app/config</code>.</p>

                    <div class="d-flex flex-column gap-2.5">
                        @foreach($features as $feat)
                        <div class="d-flex align-items-center justify-content-between p-2 rounded-3 hover-bg-light transition-all border border-light">
                            <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                <div class="rounded-2 d-flex align-items-center justify-content-center text-white flex-shrink-0 shadow-xs" style="width: 32px; height: 32px; background-color: {{ $feat->color ?: '#0066ff' }};">
                                    <i class="fa-solid {{ $feat->icon ?: 'fa-shapes' }} fs-7"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <div class="fw-bold text-dark small text-truncate" style="font-size: 0.8rem;">{{ $feat->name }}</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.7rem;">{{ $feat->description }}</div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input feature-toggle-chk" type="checkbox" role="switch"
                                           data-id="{{ $feat->id }}"
                                           data-key="{{ $feat->key }}"
                                           {{ $feat->is_enabled ? 'checked' : '' }}
                                           onchange="toggleAppFeature({{ $feat->id }}, this)">
                                </div>
                                <button type="button"
                                        class="btn btn-sm btn-light border-0 p-1 text-muted"
                                        title="Configure {{ $feat->name }}"
                                        onclick='openFeatureEditModal(@json($feat))'>
                                    <i class="fa-solid fa-gear" style="font-size: 0.75rem;"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 3. RIGHT COLUMN: Live App Preview & Publish Status -->
            <div class="col-xl-4 col-lg-12">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h6 fw-bold text-dark mb-0">Live App Preview</h2>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-sm {{ $platform === 'android' ? 'btn-primary fw-semibold' : 'btn-light text-muted' }} py-0.5 px-2 small" id="prevAndroidBtn" onclick="switchPhonePlatform('android')">
                                <i class="fa-brands fa-android me-1"></i> Android
                            </button>
                            <button type="button" class="btn btn-sm {{ $platform === 'ios' ? 'btn-primary fw-semibold' : 'btn-light text-muted' }} py-0.5 px-2 small" id="prevIosBtn" onclick="switchPhonePlatform('ios')">
                                <i class="fa-brands fa-apple me-1"></i> iOS
                            </button>
                            <button type="button" class="btn btn-sm {{ $platform === 'pwa' ? 'btn-primary fw-semibold' : 'btn-light text-muted' }} py-0.5 px-2 small" id="prevPwaBtn" onclick="switchPhonePlatform('pwa')">
                                <i class="fa-solid fa-globe me-1"></i> PWA
                            </button>
                        </div>
                    </div>

                    <!-- Smartphone Mockup Shell -->
                    <div class="phone-mockup-frame mx-auto shadow-lg bg-dark rounded-4 p-2.5 position-relative" style="max-width: 290px; border: 6px solid #1e293b; border-radius: 36px !important;">
                        <div class="bg-white rounded-4 overflow-hidden position-relative" style="height: 480px; font-size: 0.75rem;">
                            <div class="d-flex align-items-center justify-content-between px-3 pt-1 text-dark small" style="font-size: 0.68rem; height: 24px;">
                                <span class="fw-bold">9:41</span>
                                <div class="notch-pill bg-dark rounded-pill mx-auto" style="width: 70px; height: 12px; margin-top: -6px;"></div>
                                <div class="d-flex align-items-center gap-1">
                                    <span id="mockupPlatformTag" class="badge bg-light text-dark border" style="font-size: 0.55rem;">{{ strtoupper($platform) }}</span>
                                    <i class="fa-solid fa-wifi" style="font-size: 0.6rem;"></i>
                                    <i class="fa-solid fa-battery-full" style="font-size: 0.65rem;"></i>
                                </div>
                            </div>

                            <!-- App Header -->
                            <div class="p-2 border-bottom d-flex align-items-center justify-content-between">
                                <div class="fw-bold text-dark d-flex align-items-center gap-1" style="font-size: 0.85rem;">
                                    <span style="color: {{ $extraConfig['primary_color'] ?? '#0066ff' }};"><i class="fa-solid fa-graduation-cap"></i></span>
                                    <span id="mockupAppTitle">{{ $setting->app_name ?? 'Digital Class' }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-1.5 text-muted">
                                    <i class="fa-solid fa-magnifying-glass" style="font-size: 0.75rem;"></i>
                                    <i class="fa-regular fa-bell" style="font-size: 0.75rem;"></i>
                                </div>
                            </div>

                            <!-- Scrollable Mobile Body -->
                            <div class="overflow-y-auto px-2 py-2" style="height: 405px;">
                                @if(!empty($extraConfig['announcement_text']))
                                    <div class="rounded-2 px-2 py-1 mb-2 bg-warning-subtle text-warning-emphasis fw-semibold text-truncate" style="font-size: 0.62rem;">
                                        <i class="fa-solid fa-bullhorn me-1"></i>{{ $extraConfig['announcement_text'] }}
                                    </div>
                                @endif

                                <div class="bg-light rounded-pill px-2.5 py-1 mb-2 d-flex align-items-center gap-1.5 text-muted border" style="font-size: 0.68rem;">
                                    <i class="fa-solid fa-magnifying-glass text-muted" style="font-size: 0.6rem;"></i>
                                    <span>Search courses, services, institutes...</span>
                                </div>

                                <!-- Hero Banner Card -->
                                <div class="card border-0 rounded-3 text-white p-2.5 mb-2 position-relative overflow-hidden" id="mockupHeroCard" style="background: linear-gradient(135deg, {{ $extraConfig['primary_color'] ?? '#0044bb' }} 0%, #0066ff 100%); min-height: 85px;">
                                    <div class="position-relative z-1" style="max-width: 68%;">
                                        <div class="fw-bold lh-1 mb-1" id="mockupHeroTitle" style="font-size: 0.76rem;">{{ $extraConfig['hero_banner_title'] ?? 'Learn New Skills, Build a Better Future' }}</div>
                                        <span class="btn btn-warning btn-xs rounded-pill py-0.5 px-2 fw-bold text-dark mt-1" id="mockupHeroCta" style="font-size: 0.6rem;">{{ $extraConfig['hero_banner_cta'] ?? 'Explore Courses' }}</span>
                                    </div>
                                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=120&q=80" alt="Student" class="position-absolute end-0 bottom-0 rounded-circle" style="width: 72px; height: 72px; object-fit: cover; margin-right: -10px; margin-bottom: -5px;">
                                </div>

                                <!-- Live Dynamic Feature Modules Grid -->
                                <div class="row g-1.5 text-center mb-2.5">
                                    @foreach($features->take(8) as $feat)
                                        <div class="col-3 feat-node"
                                             id="mockup-{{ $feat->key }}"
                                             data-platforms='@json($feat->platforms ?? ['android','ios','pwa'])'
                                             style="opacity: {{ $feat->is_enabled ? '1' : '0.2' }};">
                                            <div class="p-1 rounded-3 mx-auto mb-1 d-flex align-items-center justify-content-center text-white" style="width: 32px; height: 32px; background-color: {{ $feat->color ?: '#0066ff' }};">
                                                <i class="fa-solid {{ $feat->icon ?: 'fa-shapes' }}"></i>
                                            </div>
                                            <div style="font-size: 0.6rem;" class="fw-semibold text-dark text-truncate">{{ $feat->name }}</div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="d-flex align-items-center justify-content-between mb-1.5 px-0.5">
                                    <span class="fw-bold text-dark" style="font-size: 0.72rem;">Featured Courses</span>
                                    <span class="text-primary fw-semibold" style="font-size: 0.62rem;">See All</span>
                                </div>

                                <div class="row g-1.5">
                                    <div class="col-6">
                                        <div class="card border rounded-3 p-1.5 bg-white shadow-xs">
                                            <img src="{{ $defaultHome }}" alt="Course" class="rounded-2 w-100 object-fit-cover mb-1" style="height: 48px;">
                                            <div class="fw-bold text-dark text-truncate" style="font-size: 0.65rem;">Digital Marketing</div>
                                            <div class="text-muted" style="font-size: 0.58rem;"><i class="fa-solid fa-star text-warning"></i> 4.8 &bull; Live</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="card border rounded-3 p-1.5 bg-white shadow-xs">
                                            <img src="{{ $defaultLogin }}" alt="Course" class="rounded-2 w-100 object-fit-cover mb-1" style="height: 48px;">
                                            <div class="fw-bold text-dark text-truncate" style="font-size: 0.65rem;">Full Stack Dev</div>
                                            <div class="text-muted" style="font-size: 0.58rem;"><i class="fa-solid fa-star text-warning"></i> 4.9 &bull; Live</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Navigation Bar -->
                            <div class="position-absolute bottom-0 start-0 w-100 bg-white border-top d-flex align-items-center justify-content-around py-1.5 text-muted" style="font-size: 0.6rem;">
                                <div class="text-center text-primary fw-semibold"><i class="fa-solid fa-house d-block fs-7"></i><span>Home</span></div>
                                <div class="text-center"><i class="fa-solid fa-book-open d-block fs-7"></i><span>Learn</span></div>
                                <div class="text-center"><i class="fa-solid fa-cart-shopping d-block fs-7"></i><span>Cart</span></div>
                                <div class="text-center"><i class="fa-solid fa-comments d-block fs-7"></i><span>Chat</span></div>
                                <div class="text-center"><i class="fa-regular fa-user d-block fs-7"></i><span>Profile</span></div>
                            </div>
                        </div>
                    </div>

                    <!-- Publish Status Card -->
                    <div class="mt-4 pt-3 border-top">
                        <h3 class="h6 fw-bold text-dark mb-2.5">Publish Status</h3>

                        <div class="d-flex flex-column gap-2 mb-3">
                            <div class="p-2.5 rounded-3 border bg-light d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fa-brands fa-google-play text-success fs-5"></i>
                                    <div>
                                        <div class="fw-semibold small text-dark">Google Play <span class="badge bg-success-subtle text-success ms-1 small">{{ $androidSt?->status ?? 'Live' }} {{ $androidSt?->current_version ?? 'v2.4.0' }}</span></div>
                                        <div class="text-muted" style="font-size: 0.68rem;">Updated: {{ $androidSt?->last_released_at ? $androidSt->last_released_at->format('d M Y') : '12 Oct 2026' }}</div>
                                    </div>
                                </div>
                                <a href="{{ $extraConfig['play_store_url'] ?: 'https://play.google.com/store' }}" target="_blank" class="small text-primary text-decoration-none" style="font-size: 0.72rem;">View Store</a>
                            </div>

                            <div class="p-2.5 rounded-3 border bg-light d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fa-brands fa-apple text-dark fs-5"></i>
                                    <div>
                                        <div class="fw-semibold small text-dark">Apple App Store <span class="badge bg-success-subtle text-success ms-1 small">{{ $iosSt?->status ?? 'Live' }} {{ $iosSt?->current_version ?? 'v2.4.0' }}</span></div>
                                        <div class="text-muted" style="font-size: 0.68rem;">Updated: {{ $iosSt?->last_released_at ? $iosSt->last_released_at->format('d M Y') : '12 Oct 2026' }}</div>
                                    </div>
                                </div>
                                <a href="{{ $extraConfig['app_store_url'] ?: 'https://apps.apple.com' }}" target="_blank" class="small text-primary text-decoration-none" style="font-size: 0.72rem;">View Store</a>
                            </div>

                            <div class="p-2.5 rounded-3 border bg-light d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-globe text-primary fs-5"></i>
                                    <div>
                                        <div class="fw-semibold small text-dark">Web App (PWA) <span class="badge bg-info-subtle text-info ms-1 small">{{ $pwaSt?->status ?? 'Beta' }} {{ $pwaSt?->current_version ?? 'v1.8.0' }}</span></div>
                                        <div class="text-muted" style="font-size: 0.68rem;">Updated: {{ $pwaSt?->last_released_at ? $pwaSt->last_released_at->format('d M Y') : '10 Oct 2026' }}</div>
                                    </div>
                                </div>
                                <a href="{{ $extraConfig['pwa_url'] ?: route('home') }}" target="_blank" class="small text-primary text-decoration-none" style="font-size: 0.72rem;">Open Web App</a>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-outline-secondary w-50 rounded-3 fw-semibold small py-2" onclick="openReleaseModal('schedule')">
                                <i class="fa-regular fa-calendar me-1"></i> Schedule Update
                            </button>
                            <button type="button" class="btn btn-primary w-50 rounded-3 fw-semibold small py-2" onclick="openReleaseModal('publish')">
                                <i class="fa-solid fa-rocket me-1"></i> Publish New Version
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 2: FEATURES & MODULES MANAGER                            -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'features' ? '' : 'd-none' }}" id="studio-pane-features">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0">Mobile Modules &amp; Feature Flags</h2>
                    <p class="text-muted small mb-0">Add, edit, toggle, or remove features across Android, iOS &amp; PWA.</p>
                </div>
                <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" onclick="openFeatureCreateModal()">
                    <i class="fa-solid fa-plus me-1"></i> Add New Module
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Order</th>
                            <th>Module</th>
                            <th>API Key</th>
                            <th>Platforms</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($features as $feat)
                            <tr>
                                <td class="fw-bold">#{{ $feat->order_index }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-2 d-inline-flex align-items-center justify-content-center text-white" style="width: 30px; height: 30px; background-color: {{ $feat->color ?: '#0066ff' }};">
                                            <i class="fa-solid {{ $feat->icon ?: 'fa-shapes' }}"></i>
                                        </span>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $feat->name }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $feat->description }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><code>{{ $feat->key }}</code></td>
                                <td>
                                    @foreach(($feat->platforms ?: ['android', 'ios', 'pwa']) as $pl)
                                        <span class="badge bg-light text-dark border text-uppercase">{{ $pl }}</span>
                                    @endforeach
                                </td>
                                <td>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" {{ $feat->is_enabled ? 'checked' : '' }} onchange="toggleAppFeature({{ $feat->id }}, this)">
                                    </div>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-xs btn-outline-primary rounded-2 me-1" onclick='openFeatureEditModal(@json($feat))'>Edit</button>
                                    <form action="{{ route('admin.app.features.destroy', $feat->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove module {{ addslashes($feat->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="platform" value="{{ $platform }}">
                                        <button type="submit" class="btn btn-xs btn-outline-danger rounded-2">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 3: BRANDING & DESIGN ASSETS                              -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'branding' ? '' : 'd-none' }}" id="studio-pane-branding">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="h6 fw-bold text-dark mb-1">Branding, Icons &amp; Screen Mockups ({{ strtoupper($platform) }})</h2>
            <p class="text-muted small mb-4">Upload custom app icons and screen artwork or link hosted images directly.</p>
            <form action="{{ route('admin.app.update-assets') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="platform" value="{{ $platform }}">
                <input type="hidden" name="redirect_tab" value="branding">

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Primary Brand Color</label>
                        <input type="color" name="primary_color" value="{{ $extraConfig['primary_color'] ?? '#0066ff' }}" class="form-control form-control-color w-100">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Accent Color</label>
                        <input type="color" name="accent_color" value="{{ $extraConfig['accent_color'] ?? '#f59e0b' }}" class="form-control form-control-color w-100">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light">
                            <label class="form-label small fw-bold">App Icon (1024x1024)</label>
                            <input type="file" name="icon_file" class="form-control form-control-sm mb-2" accept="image/*">
                            <input type="text" name="icon_url" value="{{ $setting->icon_url }}" class="form-control form-control-sm" placeholder="https://.../app-icon.png">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light">
                            <label class="form-label small fw-bold">Splash Screen (1242x2688)</label>
                            <input type="file" name="splash_file" class="form-control form-control-sm mb-2" accept="image/*">
                            <input type="text" name="splash_url" value="{{ $setting->splash_url ?? $defaultSplash }}" class="form-control form-control-sm" placeholder="https://.../splash.png">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light">
                            <label class="form-label small fw-bold">Login Screen Artwork</label>
                            <input type="file" name="login_screen_file" class="form-control form-control-sm mb-2" accept="image/*">
                            <input type="text" name="login_screen_url" value="{{ $setting->login_screen_url ?? $defaultLogin }}" class="form-control form-control-sm" placeholder="https://.../login.png">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light">
                            <label class="form-label small fw-bold">Home Screen Banner / Screenshot</label>
                            <input type="file" name="home_screen_file" class="form-control form-control-sm mb-2" accept="image/*">
                            <input type="text" name="home_screen_url" value="{{ $setting->home_screen_url ?? $defaultHome }}" class="form-control form-control-sm" placeholder="https://.../home.png">
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-sm rounded-3 fw-semibold px-4 py-2">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Branding &amp; Assets
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 4: CONTENT MANAGEMENT                                    -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'content' ? '' : 'd-none' }}" id="studio-pane-content">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="h6 fw-bold text-dark mb-1">In-App Home Content &amp; Banner Control</h2>
            <p class="text-muted small mb-4">Manage hero headlines, call-to-action buttons, announcement bars, and featured course limits.</p>
            <form action="{{ route('admin.app.update-config') }}" method="POST">
                @csrf
                <input type="hidden" name="platform" value="{{ $platform }}">
                <input type="hidden" name="redirect_tab" value="content">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">App Hero Banner Headline</label>
                        <input type="text" name="hero_banner_title" value="{{ $extraConfig['hero_banner_title'] }}" class="form-control form-control-sm bg-light" maxlength="120">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Hero Button CTA</label>
                        <input type="text" name="hero_banner_cta" value="{{ $extraConfig['hero_banner_cta'] }}" class="form-control form-control-sm bg-light" maxlength="40">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Featured Carousel Limit</label>
                        <input type="number" name="featured_limit" value="{{ $extraConfig['featured_limit'] }}" min="2" max="20" class="form-control form-control-sm bg-light">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Top Announcement Notice (Optional)</label>
                        <input type="text" name="announcement_text" value="{{ $extraConfig['announcement_text'] }}" class="form-control form-control-sm bg-light" placeholder="e.g. Festive Offer: Flat 30% OFF on All Recorded Courses!">
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-sm rounded-3 fw-semibold px-4 py-2">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Content Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 5: APP CONFIGURATION                                     -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'config' ? '' : 'd-none' }}" id="studio-pane-config">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="h6 fw-bold text-dark mb-1">Store URLs &amp; Remote App Configuration</h2>
            <p class="text-muted small mb-4">Control store links, force-update versions, maintenance lock, and runtime feature flags synced to mobile clients.</p>
            <form action="{{ route('admin.app.update-config') }}" method="POST">
                @csrf
                <input type="hidden" name="platform" value="{{ $platform }}">
                <input type="hidden" name="redirect_tab" value="config">
                <input type="hidden" name="has_config_toggles" value="1">

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Google Play Store URL</label>
                        <input type="url" name="play_store_url" value="{{ $extraConfig['play_store_url'] }}" class="form-control form-control-sm bg-light">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Apple App Store URL</label>
                        <input type="url" name="app_store_url" value="{{ $extraConfig['app_store_url'] }}" class="form-control form-control-sm bg-light">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Web App (PWA) URL</label>
                        <input type="url" name="pwa_url" value="{{ $extraConfig['pwa_url'] }}" class="form-control form-control-sm bg-light">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Minimum Supported App Version</label>
                        <input type="text" name="min_supported_ver" value="{{ $extraConfig['min_supported_ver'] }}" class="form-control form-control-sm bg-light" placeholder="v1.0.0">
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="border rounded-3 p-3 bg-light d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-bold small text-dark">Force App Update</div>
                                <div class="text-muted" style="font-size: 0.7rem;">Require older builds to upgrade</div>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="force_update" value="1" {{ !empty($extraConfig['force_update']) ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded-3 p-3 bg-light d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-bold small text-dark">Maintenance Mode</div>
                                <div class="text-muted" style="font-size: 0.7rem;">Temporarily pause mobile access</div>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="maintenance_mode" value="1" {{ !empty($extraConfig['maintenance_mode']) ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded-3 p-3 bg-light d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-bold small text-dark">Push Notifications</div>
                                <div class="text-muted" style="font-size: 0.7rem;">FCM alerts &amp; class reminders</div>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="push_notifications" value="1" {{ !empty($extraConfig['push_notifications']) ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded-3 p-3 bg-light d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-bold small text-dark">Offline Video Sync</div>
                                <div class="text-muted" style="font-size: 0.7rem;">Allow encrypted lesson saves</div>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="offline_downloads" value="1" {{ !empty($extraConfig['offline_downloads']) ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-sm rounded-3 fw-semibold px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Configuration
                </button>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 6: VERSIONS & RELEASES                                   -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'versions' ? '' : 'd-none' }}" id="studio-pane-versions">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0">Release History &amp; Store Deployments</h2>
                    <p class="text-muted small mb-0">Track published and scheduled app releases across Android, iOS &amp; PWA.</p>
                </div>
                <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" onclick="openReleaseModal('publish')">
                    <i class="fa-solid fa-rocket me-1"></i> Publish New Release
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Version</th>
                            <th>Platform</th>
                            <th>Status</th>
                            <th>Release Notes</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($releaseHistory as $rel)
                            <tr>
                                <td class="fw-bold text-dark">{{ $rel['version'] ?? 'v2.4.0' }}</td>
                                <td><span class="badge bg-light text-dark border text-uppercase">{{ $rel['platform'] ?? $platform }}</span></td>
                                <td><span class="badge {{ ($rel['status'] ?? 'Live') === 'Live' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">{{ $rel['status'] ?? 'Live' }}</span></td>
                                <td class="text-muted">{{ $rel['notes'] ?? 'Release update' }}</td>
                                <td class="text-muted">{{ $rel['released_at'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 7: USERS & ACCESS                                        -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'users' ? '' : 'd-none' }}" id="studio-pane-users">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0">App Users &amp; Role Access</h2>
                    <p class="text-muted small mb-0">Total Registered: <strong>{{ number_format($userStats['total']) }}</strong> ({{ number_format($userStats['customers']) }} Learners &bull; {{ number_format($userStats['sellers']) }} Educators/Sellers)</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold">
                    Open Full Users Directory &rarr;
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>City</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($appUsers as $usr)
                            <tr>
                                <td class="fw-bold text-dark">{{ $usr->name }}</td>
                                <td class="text-muted">{{ $usr->email }}</td>
                                <td><span class="badge bg-primary-subtle text-primary text-uppercase">{{ $usr->role }}</span></td>
                                <td class="text-muted">{{ $usr->city ?: 'India' }}</td>
                                <td class="text-muted">{{ $usr->created_at?->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No registered users yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 8: ANALYTICS                                             -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'analytics' ? '' : 'd-none' }}" id="studio-pane-analytics">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="h6 fw-bold text-dark mb-1">App Engagement &amp; Store Metrics</h2>
            <p class="text-muted small mb-4">Live marketplace catalog telemetry paired with editable store download &amp; quality counters.</p>

            <div class="row g-3 mb-4">
                <div class="col-md-4"><div class="p-3 rounded-3 border bg-light"><div class="small text-muted">Active App Courses</div><div class="fs-4 fw-bold text-dark">{{ number_format($catalogStats['courses']) }}</div></div></div>
                <div class="col-md-4"><div class="p-3 rounded-3 border bg-light"><div class="small text-muted">Active Services</div><div class="fs-4 fw-bold text-dark">{{ number_format($catalogStats['services']) }}</div></div></div>
                <div class="col-md-4"><div class="p-3 rounded-3 border bg-light"><div class="small text-muted">Active Products</div><div class="fs-4 fw-bold text-dark">{{ number_format($catalogStats['products']) }}</div></div></div>
            </div>

            <form action="{{ route('admin.app.update-config') }}" method="POST">
                @csrf
                <input type="hidden" name="platform" value="{{ $platform }}">
                <input type="hidden" name="redirect_tab" value="analytics">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Total Downloads</label>
                        <input type="number" name="total_downloads" value="{{ $setting->total_downloads }}" class="form-control form-control-sm bg-light">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Active Users</label>
                        <input type="number" name="active_users" value="{{ $setting->active_users }}" class="form-control form-control-sm bg-light">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Store Rating (1-5)</label>
                        <input type="number" step="0.1" min="1" max="5" name="rating" value="{{ $setting->rating }}" class="form-control form-control-sm bg-light">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Crash Rate (%)</label>
                        <input type="number" step="0.1" min="0" max="100" name="crash_rate" value="{{ $setting->crash_rate }}" class="form-control form-control-sm bg-light">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-sm rounded-3 fw-semibold px-4 py-2">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Update Store Metrics
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 9: SUPPORT & FEEDBACK                                    -->
    <!-- ============================================================ -->
    <div class="studio-tab-pane {{ $activeTab === 'support' ? '' : 'd-none' }}" id="studio-pane-support">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h2 class="h6 fw-bold text-dark mb-1">In-App Support Channels</h2>
                    <p class="text-muted small mb-3">Served live to mobile apps via <code>/api/app/config</code>.</p>
                    <form action="{{ route('admin.app.update-config') }}" method="POST">
                        @csrf
                        <input type="hidden" name="platform" value="{{ $platform }}">
                        <input type="hidden" name="redirect_tab" value="support">
                        <div class="mb-2.5">
                            <label class="form-label small fw-bold">Support Email</label>
                            <input type="email" name="support_email" value="{{ $extraConfig['support_email'] }}" class="form-control form-control-sm bg-light">
                        </div>
                        <div class="mb-2.5">
                            <label class="form-label small fw-bold">Helpline Phone</label>
                            <input type="text" name="support_phone" value="{{ $extraConfig['support_phone'] }}" class="form-control form-control-sm bg-light">
                        </div>
                        <div class="mb-2.5">
                            <label class="form-label small fw-bold">WhatsApp Number</label>
                            <input type="text" name="support_whatsapp" value="{{ $extraConfig['support_whatsapp'] }}" class="form-control form-control-sm bg-light">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Help Center URL</label>
                            <input type="url" name="support_website" value="{{ $extraConfig['support_website'] }}" class="form-control form-control-sm bg-light">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm rounded-3 fw-semibold px-4 py-2">Save Support Contact Info</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h6 fw-bold text-dark mb-0">Recent User Reviews &amp; Ratings</h2>
                        <a href="{{ route('admin.reviews.index') }}" class="btn btn-xs btn-outline-primary rounded-2">Manage All Reviews</a>
                    </div>
                    @forelse($recentReviews as $rev)
                        <div class="border-bottom py-2.5">
                            <div class="d-flex justify-content-between align-items-center small">
                                <span class="fw-bold text-dark">{{ $rev->user_name ?: 'Student' }}</span>
                                <span class="text-warning fw-bold"><i class="fa-solid fa-star"></i> {{ $rev->rating }}</span>
                            </div>
                            <div class="text-muted small">{{ $rev->review_text }}</div>
                        </div>
                    @empty
                        <div class="text-muted small py-4 text-center">No recent reviews logged yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Publish / Schedule New App Version -->
<div class="modal fade" id="newVersionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark fs-6" id="releaseModalTitle"><i class="fa-solid fa-rocket me-2 text-primary"></i> Deploy New App Version</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.app.publish') }}" method="POST">
                @csrf
                <input type="hidden" name="redirect_tab" value="settings">
                <div class="modal-body px-4 py-3">
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold text-dark">Target Platform</label>
                            <select name="platform" class="form-select form-select-sm bg-light">
                                <option value="android" {{ $platform === 'android' ? 'selected' : '' }}>Android App (Play Store)</option>
                                <option value="ios" {{ $platform === 'ios' ? 'selected' : '' }}>iOS App (Apple App Store)</option>
                                <option value="pwa" {{ $platform === 'pwa' ? 'selected' : '' }}>Web App (PWA)</option>
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold text-dark">Action Type</label>
                            <select name="action_type" id="versionActionTypeSelect" class="form-select form-select-sm bg-light">
                                <option value="publish">Publish Now</option>
                                <option value="schedule">Schedule Rollout</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Release Version</label>
                        <input type="text" name="version" value="v2.4.1" required class="form-control form-control-sm bg-light" placeholder="e.g. v2.4.1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Release Notes</label>
                        <textarea name="notes" rows="3" class="form-control bg-light small" placeholder="Describe new features, performance improvements and bug fixes...">Performance optimizations, payment enhancements and live class stability fixes.</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-sm btn-light fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4" id="releaseSubmitBtn">
                        <i class="fa-solid fa-paper-plane me-1.5"></i> Publish Immediately
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Quick Asset / Image Editor -->
<div class="modal fade" id="assetUploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark fs-6" id="assetModalTitle"><i class="fa-solid fa-image me-2 text-primary"></i> Update App Visual Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.app.update-assets') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="platform" value="{{ $platform }}">
                <input type="hidden" name="redirect_tab" value="settings">
                <div class="modal-body px-4 py-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark" id="assetFileLabel">Upload Image File</label>
                        <input type="file" name="icon_file" id="assetModalFileInput" class="form-control form-control-sm" accept="image/*">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold text-dark">Or Direct Image URL</label>
                        <input type="text" name="icon_url" id="assetModalUrlInput" class="form-control form-control-sm bg-light" placeholder="https://...">
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-sm btn-light fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">Save Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 3: Add / Configure App Feature Module -->
<div class="modal fade" id="featureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark fs-6" id="featureModalTitle"><i class="fa-solid fa-puzzle-piece me-2 text-primary"></i> Configure App Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.app.features.store') }}" method="POST" id="featureModalForm">
                @csrf
                <input type="hidden" name="platform" value="{{ $platform }}">
                <input type="hidden" name="redirect_tab" id="featureRedirectTab" value="settings">
                <input type="hidden" name="has_enabled_field" value="1">
                <div class="modal-body px-4 py-3">
                    <div class="row g-2 mb-3">
                        <div class="col-8">
                            <label class="form-label small fw-semibold text-dark">Module Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="featNameInput" required class="form-control form-control-sm bg-light">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold text-dark">Order</label>
                            <input type="number" name="order_index" id="featOrderInput" value="1" class="form-control form-control-sm bg-light">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Description</label>
                        <input type="text" name="description" id="featDescInput" class="form-control form-control-sm bg-light">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-8">
                            <label class="form-label small fw-semibold text-dark">FontAwesome Icon Class</label>
                            <input type="text" name="icon" id="featIconInput" value="fa-shapes" class="form-control form-control-sm bg-light" placeholder="e.g. fa-graduation-cap">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold text-dark">Badge Color</label>
                            <input type="color" name="color" id="featColorInput" value="#0066ff" class="form-control form-control-color w-100">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark d-block">Visible on Platforms</label>
                        <div class="d-flex gap-3 small">
                            <label><input type="checkbox" name="platforms[]" value="android" id="featPlatAndroid" checked> Android</label>
                            <label><input type="checkbox" name="platforms[]" value="ios" id="featPlatIos" checked> iOS</label>
                            <label><input type="checkbox" name="platforms[]" value="pwa" id="featPlatPwa" checked> PWA</label>
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="featEnabledInput" checked>
                        <label class="form-check-label small fw-semibold" for="featEnabledInput">Module Enabled in Live App</label>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-sm btn-light fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">Save Module</button>
                </div>
            </form>
        </div>
    </div>
</div>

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
.hover-bg-light:hover {
    background-color: #f8fafc;
}
.transition-all {
    transition: all 0.2s ease;
}
.shadow-xs {
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
}
.btn-xs {
    font-size: 0.72rem;
    padding: 0.22rem 0.55rem;
}
</style>

<script>
let currentStudioTab = @json($activeTab);

function showAppToast(msg) {
    const box = document.getElementById('appToastBox');
    if (!box) return;
    box.textContent = msg;
    box.classList.remove('d-none');
    setTimeout(() => box.classList.add('d-none'), 2500);
}

function copyFieldValue(inputId, msg) {
    const val = document.getElementById(inputId)?.value || '';
    if (navigator.clipboard && val) {
        navigator.clipboard.writeText(val).catch(() => {});
    }
    showAppToast(msg);
}

function switchStudioTab(tabKey) {
    currentStudioTab = tabKey;
    document.querySelectorAll('[data-studio-tab]').forEach(btn => {
        const isMatch = btn.dataset.studioTab === tabKey;
        btn.classList.toggle('active-tab', isMatch);
        btn.classList.toggle('text-muted', !isMatch);
    });
    document.querySelectorAll('.studio-tab-pane').forEach(pane => pane.classList.add('d-none'));
    document.getElementById('studio-pane-' + tabKey)?.classList.remove('d-none');
}

function openReleaseModal(actionType) {
    const select = document.getElementById('versionActionTypeSelect');
    const title = document.getElementById('releaseModalTitle');
    const btn = document.getElementById('releaseSubmitBtn');
    if (select) select.value = actionType;
    if (title) {
        title.innerHTML = actionType === 'schedule'
            ? '<i class="fa-regular fa-calendar me-2 text-primary"></i> Schedule App Update'
            : '<i class="fa-solid fa-rocket me-2 text-primary"></i> Deploy New App Version';
    }
    if (btn) {
        btn.innerHTML = actionType === 'schedule'
            ? '<i class="fa-regular fa-calendar-check me-1.5"></i> Schedule Rollout'
            : '<i class="fa-solid fa-paper-plane me-1.5"></i> Publish Immediately';
    }
    new bootstrap.Modal(document.getElementById('newVersionModal')).show();
}

function openAssetModal(type) {
    const map = {
        icon:   { title: 'Update App Icon (1024x1024)', file: 'icon_file', url: 'icon_url', val: @json($setting->icon_url ?? '') },
        splash: { title: 'Update Splash Screen (1242x2688)', file: 'splash_file', url: 'splash_url', val: @json($setting->splash_url ?? '') },
        login:  { title: 'Update Login Screen Artwork', file: 'login_screen_file', url: 'login_screen_url', val: @json($setting->login_screen_url ?? '') },
        home:   { title: 'Update Home Screen Screenshot', file: 'home_screen_file', url: 'home_screen_url', val: @json($setting->home_screen_url ?? '') },
    };
    const cfg = map[type] || map.icon;
    document.getElementById('assetModalTitle').innerHTML = '<i class="fa-solid fa-image me-2 text-primary"></i> ' + cfg.title;
    const fInput = document.getElementById('assetModalFileInput');
    const uInput = document.getElementById('assetModalUrlInput');
    fInput.name = cfg.file;
    fInput.value = '';
    uInput.name = cfg.url;
    uInput.value = cfg.val || '';
    new bootstrap.Modal(document.getElementById('assetUploadModal')).show();
}

function openFeatureCreateModal() {
    document.getElementById('featureModalTitle').innerHTML = '<i class="fa-solid fa-plus-circle me-2 text-primary"></i> Add New Mobile Module';
    document.getElementById('featureModalForm').action = @json(route('admin.app.features.store'));
    document.getElementById('featureRedirectTab').value = currentStudioTab;
    document.getElementById('featNameInput').value = '';
    document.getElementById('featDescInput').value = '';
    document.getElementById('featIconInput').value = 'fa-shapes';
    document.getElementById('featColorInput').value = '#0066ff';
    document.getElementById('featOrderInput').value = '{{ $features->count() + 1 }}';
    document.getElementById('featPlatAndroid').checked = true;
    document.getElementById('featPlatIos').checked = true;
    document.getElementById('featPlatPwa').checked = true;
    document.getElementById('featEnabledInput').checked = true;
    new bootstrap.Modal(document.getElementById('featureModal')).show();
}

function openFeatureEditModal(feat) {
    document.getElementById('featureModalTitle').innerHTML = '<i class="fa-solid fa-gear me-2 text-primary"></i> Configure ' + feat.name;
    document.getElementById('featureModalForm').action = '/admin/app/features/' + feat.id + '/update';
    document.getElementById('featureRedirectTab').value = currentStudioTab;
    document.getElementById('featNameInput').value = feat.name || '';
    document.getElementById('featDescInput').value = feat.description || '';
    document.getElementById('featIconInput').value = feat.icon || 'fa-shapes';
    document.getElementById('featColorInput').value = feat.color || '#0066ff';
    document.getElementById('featOrderInput').value = feat.order_index ?? 1;
    const plats = Array.isArray(feat.platforms) && feat.platforms.length ? feat.platforms : ['android', 'ios', 'pwa'];
    document.getElementById('featPlatAndroid').checked = plats.includes('android');
    document.getElementById('featPlatIos').checked = plats.includes('ios');
    document.getElementById('featPlatPwa').checked = plats.includes('pwa');
    document.getElementById('featEnabledInput').checked = !!feat.is_enabled;
    new bootstrap.Modal(document.getElementById('featureModal')).show();
}

function toggleAppFeature(featureId, checkbox) {
    const isChecked = checkbox.checked;
    const featKey = checkbox.dataset.key;
    const mockupNode = featKey ? document.getElementById('mockup-' + featKey) : null;
    if (mockupNode) {
        mockupNode.style.opacity = isChecked ? '1' : '0.2';
    }

    fetch(`/admin/app/features/${featureId}/toggle`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showAppToast(data.message || 'Module updated.');
        } else {
            checkbox.checked = !isChecked;
            if (mockupNode) mockupNode.style.opacity = !isChecked ? '1' : '0.2';
        }
    })
    .catch(() => {
        checkbox.checked = !isChecked;
    });
}

function switchPhonePlatform(p) {
    ['prevAndroidBtn', 'prevIosBtn', 'prevPwaBtn'].forEach(b => {
        document.getElementById(b).className = 'btn btn-sm btn-light text-muted py-0.5 px-2 small';
    });
    const active = document.getElementById('prev' + p.charAt(0).toUpperCase() + p.slice(1) + 'Btn');
    if (active) active.className = 'btn btn-sm btn-primary py-0.5 px-2 small fw-semibold';

    const tagEl = document.getElementById('mockupPlatformTag');
    if (tagEl) tagEl.textContent = p.toUpperCase();

    document.querySelectorAll('.feat-node[data-platforms]').forEach(node => {
        try {
            const list = JSON.parse(node.dataset.platforms || '[]');
            const key = node.id.replace('mockup-', '');
            const chk = document.querySelector(`.feature-toggle-chk[data-key="${key}"]`);
            const enabled = chk ? chk.checked : true;
            node.classList.toggle('d-none', list.length > 0 && !list.includes(p));
            node.style.opacity = enabled ? '1' : '0.2';
        } catch (e) {}
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const appNameInput = document.getElementById('appNameInput');
    const descInput = document.getElementById('descInput');
    const shortDescInput = document.getElementById('shortDescInput');
    const mockupAppTitle = document.getElementById('mockupAppTitle');

    if (appNameInput) {
        appNameInput.addEventListener('input', function () {
            document.getElementById('appNameCount').textContent = this.value.length + '/50';
            if (mockupAppTitle) mockupAppTitle.textContent = this.value || 'Digital Class';
        });
    }
    if (descInput) {
        descInput.addEventListener('input', function () {
            document.getElementById('descCount').textContent = this.value.length + '/200';
        });
    }
    if (shortDescInput) {
        shortDescInput.addEventListener('input', function () {
            document.getElementById('shortDescCount').textContent = this.value.length + '/80';
        });
    }
});
</script>
@endsection
