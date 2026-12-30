@extends('seller.layouts.seller')

@section('title', 'Edit Course - Digital Class Seller')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold text-dark mb-1">
                <i class="fa-regular fa-pen-to-square text-primary me-2"></i>Edit Course
            </h1>
            <p class="text-muted small mb-0">
                Update course details, pricing, image URLs, and curriculum lectures.
            </p>
        </div>
        <a href="{{ route('seller.courses.index') }}" class="btn btn-outline-secondary btn-sm px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to My Courses
        </a>
    </div>

    @if(($course->status ?? '') === 'rejected' && !empty($course->rejection_reason))
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
            <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> Previous Rejection Reason</div>
            <div>{{ $course->rejection_reason }}</div>
        </div>
    @endif

    <form action="{{ route('seller.courses.update', $course->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="source" value="{{ $source }}">
        @if($source === 'catalog')
            <input type="hidden" name="sections_submitted" value="1">
        @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- Basic Course Details -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="fw-bold text-dark mb-0 fs-6">Basic Information</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Course Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="editTitleInput" class="form-control" value="{{ old('title', $course->title) }}" required oninput="syncEditCoursePreview()">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark">Category <span class="text-danger">*</span></label>
                                <input type="text" name="category" id="editCategoryInput" class="form-control" value="{{ old('category', $course->category) }}" required oninput="syncEditCoursePreview()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark">Level <span class="text-danger">*</span></label>
                                <select name="level" id="editLevelInput" class="form-select" onchange="syncEditCoursePreview()">
                                    @foreach(['Beginner', 'Intermediate', 'Advanced', 'All Levels'] as $lvl)
                                        <option value="{{ $lvl }}" {{ old('level', $course->level) === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark">Language <span class="text-danger">*</span></label>
                                <input type="text" name="language" id="editLanguageInput" class="form-control" value="{{ old('language', $course->language ?: 'English, Hindi') }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Short Description</label>
                            <textarea name="short_description" id="editShortDescInput" rows="2" class="form-control" maxlength="500" oninput="syncEditCoursePreview()">{{ old('short_description', $course->short_description) }}</textarea>
                        </div>

                        <div>
                            <label class="form-label small fw-bold text-dark">Full Course Overview / Description</label>
                            <textarea name="description" rows="5" class="form-control">{{ old('description', $course->description) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Pricing & Settings -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="fw-bold text-dark mb-0 fs-6">Pricing &amp; Access Settings</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_free" value="1" id="editIsFreeCheck" {{ old('is_free', $course->is_free) ? 'checked' : '' }} onchange="syncEditCoursePreview()">
                            <label class="form-check-label small fw-bold text-dark" for="editIsFreeCheck">This is a Free Course</label>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark">Original Price (₹)</label>
                                <input type="number" step="0.01" min="0" name="price" id="editPriceInput" class="form-control" value="{{ old('price', $course->price) }}" oninput="syncEditCoursePreview()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark">Discount / Sale Price (₹)</label>
                                <input type="number" step="0.01" min="0" name="discount_price" id="editDiscountInput" class="form-control" value="{{ old('discount_price', $course->discount_price) }}" oninput="syncEditCoursePreview()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark">Access Type <span class="text-danger">*</span></label>
                                <select name="access_type" class="form-select" required>
                                    @foreach(['lifetime' => 'Lifetime Access', '1_year' => '1 Year Access', '6_months' => '6 Months Access', 'subscription' => 'Subscription'] as $val => $lbl)
                                        <option value="{{ $val }}" {{ old('access_type', $course->access_type ?: 'lifetime') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="certificate_included" value="1" id="editCertCheck" {{ old('certificate_included', $course->certificate_included ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold text-dark" for="editCertCheck">Certificate Included</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="qa_enabled" value="1" id="editQaCheck" {{ old('qa_enabled', $course->qa_enabled ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold text-dark" for="editQaCheck">Q&amp;A Discussion Enabled</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Media URLs & Uploads -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="fw-bold text-dark mb-0 fs-6">Course Image &amp; Promo Video</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Course Thumbnail Image URL</label>
                                <input type="text" name="thumbnail" id="editThumbUrlInput" class="form-control" value="{{ old('thumbnail', method_exists($course, 'getRawOriginal') ? $course->getRawOriginal('thumbnail') : $course->thumbnail) }}" placeholder="https://..." oninput="syncEditCoursePreview()">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Or Upload New Thumbnail Image</label>
                                <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Cover Banner URL</label>
                                <input type="text" name="cover_image" class="form-control" value="{{ old('cover_image', method_exists($course, 'getRawOriginal') ? $course->getRawOriginal('cover_image') : ($course->cover_image ?? '')) }}" placeholder="https://...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Promo Video URL</label>
                                <input type="text" name="video_url" class="form-control" value="{{ old('video_url', method_exists($course, 'getRawOriginal') ? $course->getRawOriginal('video_url') : ($course->video_url ?? '')) }}" placeholder="https://...">
                            </div>
                        </div>
                    </div>
                </div>

                @if($source === 'catalog')
                    <!-- Curriculum Lectures -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold text-dark mb-0 fs-6">Curriculum Sections &amp; Lectures</h5>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="addEditLectureRow()">
                                <i class="fa-solid fa-plus me-1"></i> Add Lecture
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <div id="editCurriculumContainer" class="d-flex flex-column gap-2">
                                @forelse($contents as $idx => $item)
                                    <div class="row g-2 align-items-center border rounded-3 p-2 bg-light edit-lecture-row">
                                        <div class="col-md-3">
                                            <input type="text" name="sections[{{ $idx }}][section_title]" class="form-control form-control-sm" value="{{ $item->section_title }}" placeholder="Section title">
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" name="sections[{{ $idx }}][lecture_title]" class="form-control form-control-sm" value="{{ $item->lecture_title }}" placeholder="Lecture title">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="text" name="sections[{{ $idx }}][duration]" class="form-control form-control-sm" value="{{ $item->duration }}" placeholder="10:00">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="text" name="sections[{{ $idx }}][video_url]" class="form-control form-control-sm" value="{{ $item->video_url }}" placeholder="Video URL">
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.edit-lecture-row').remove()">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    <div class="row g-2 align-items-center border rounded-3 p-2 bg-light edit-lecture-row">
                                        <div class="col-md-3">
                                            <input type="text" name="sections[0][section_title]" class="form-control form-control-sm" value="1. Introduction" placeholder="Section title">
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" name="sections[0][lecture_title]" class="form-control form-control-sm" placeholder="Lecture title">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="text" name="sections[0][duration]" class="form-control form-control-sm" value="10:00" placeholder="10:00">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="text" name="sections[0][video_url]" class="form-control form-control-sm" placeholder="Video URL">
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.edit-lecture-row').remove()">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right Side Live Card Preview -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden sticky-top" style="top: 85px;">
                    <img id="editLiveThumb" src="{{ $course->thumbnail ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800&auto=format&fit=crop&q=80' }}" alt="Course Thumbnail" class="w-100 object-fit-cover" style="height: 190px;" onerror="this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800&auto=format&fit=crop&q=80';">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-primary-subtle text-primary" id="editLiveCategory">{{ $course->category ?: 'General' }}</span>
                            <span class="badge bg-light text-secondary border" id="editLiveLevel">{{ $course->level ?: 'All Levels' }}</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" id="editLiveTitle">{{ $course->title }}</h5>
                        <p class="text-muted small mb-3" id="editLiveShortDesc">{{ $course->short_description ?: 'Course summary preview...' }}</p>
                        <div class="h4 fw-bold text-dark mb-3" id="editLivePrice">
                            @if($course->is_free || (float) $course->price <= 0)
                                FREE
                            @elseif($course->discount_price && $course->discount_price < $course->price)
                                ₹{{ number_format((float) $course->discount_price, 0) }}
                            @else
                                ₹{{ number_format((float) $course->price, 0) }}
                            @endif
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="resubmit_for_approval" value="1" id="resubmitCheck" {{ ($course->status ?? '') === 'rejected' ? 'checked' : '' }}>
                            <label class="form-check-label small text-secondary" for="resubmitCheck">
                                Resubmit to Super Admin for fresh review
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2" style="background-color: #0066ff;">
                            <i class="fa-solid fa-floppy-disk me-1.5"></i> Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    let editLectureIdx = {{ max(1, count($contents ?? [])) }};

    function addEditLectureRow() {
        const box = document.getElementById('editCurriculumContainer');
        if (!box) return;
        const idx = editLectureIdx++;
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-center border rounded-3 p-2 bg-light edit-lecture-row';
        row.innerHTML = `
            <div class="col-md-3"><input type="text" name="sections[${idx}][section_title]" class="form-control form-control-sm" value="1. Course Module" placeholder="Section title"></div>
            <div class="col-md-4"><input type="text" name="sections[${idx}][lecture_title]" class="form-control form-control-sm" placeholder="Lecture title"></div>
            <div class="col-md-2"><input type="text" name="sections[${idx}][duration]" class="form-control form-control-sm" value="10:00" placeholder="10:00"></div>
            <div class="col-md-2"><input type="text" name="sections[${idx}][video_url]" class="form-control form-control-sm" placeholder="Video URL"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.edit-lecture-row').remove()"><i class="fa-solid fa-trash-can"></i></button></div>
        `;
        box.appendChild(row);
    }

    function syncEditCoursePreview() {
        document.getElementById('editLiveTitle').innerText = document.getElementById('editTitleInput')?.value || 'Course Title';
        document.getElementById('editLiveCategory').innerText = document.getElementById('editCategoryInput')?.value || 'General';
        document.getElementById('editLiveLevel').innerText = document.getElementById('editLevelInput')?.value || 'All Levels';
        document.getElementById('editLiveShortDesc').innerText = document.getElementById('editShortDescInput')?.value || 'Course summary preview...';

        const thumbVal = (document.getElementById('editThumbUrlInput')?.value || '').trim();
        if (thumbVal) {
            document.getElementById('editLiveThumb').src = thumbVal;
        }

        const isFree = document.getElementById('editIsFreeCheck')?.checked;
        const price = parseFloat(document.getElementById('editPriceInput')?.value || '0');
        const disc = parseFloat(document.getElementById('editDiscountInput')?.value || '0');
        if (isFree || price <= 0) {
            document.getElementById('editLivePrice').innerText = 'FREE';
        } else if (disc > 0 && disc < price) {
            document.getElementById('editLivePrice').innerText = '₹' + Math.round(disc).toLocaleString();
        } else {
            document.getElementById('editLivePrice').innerText = '₹' + Math.round(price).toLocaleString();
        }
    }
</script>
@endsection
