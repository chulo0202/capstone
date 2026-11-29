@extends('layouts.farmer')

@section('page-title', 'My Profile')
@section('page-subtitle', 'View your personal and farm information')

@section('main')

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Please fix the following errors:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
// ---- Derived display values (view-only logic, no schema/route changes) ----
$farmerName   = $farmer?->full_name ?? auth()->user()->name;
$initial      = strtoupper(substr($farmerName ?? 'F', 0, 1));
$hasPhoto     = (bool) ($farmer?->farmer_photo_path);
$hasValidId   = (bool) ($farmer?->valid_id_path);
$photoUrl = $hasPhoto
    ? \Illuminate\Support\Facades\Storage::disk('public')->url($farmer->farmer_photo_path)
    : null;

$fourPsMembership = (bool) ($farmer?->four_ps_membership);

// Profile is considered "complete enough" to show the read-only summary
// when we already have the core fields saved. Falls back gracefully if
// profile_completed hasn't been set on the record yet.
$isComplete = isset($farmer)
    ? ($farmer->profile_completed ?? (bool) ($farmer->address))
    : false;

// Reopen the edit form automatically if validation failed on submit,
// if the profile isn't complete yet, or if ?edit=1 was requested.
$emailVerified = auth()->user()->hasVerifiedEmail();
$changingEmail = request()->boolean('change_email') || $errors->farmerEmail->any();
$startInEdit = $errors->any() || $errors->farmerEmail->any()
    || in_array(session('status'), ['verification-link-sent', 'verification-delivery-failed', 'email-unchanged'], true)
    || request()->boolean('edit') || ! $isComplete;

@endphp

<style>
    /* ---- FAMS Profile Page (scoped, additive styles) ---- */
    .fams-profile-toolbar {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: .5rem;
        margin-bottom: 1.25rem;
    }

    .btn-fams-edit {
        background: linear-gradient(135deg, #2E7D32 0%, #4CAF50 100%);
        color: #fff;
        border: none;
        padding: .55rem 1.3rem;
        border-radius: 10px;
        font-weight: 600;
        font-size: .9rem;
        box-shadow: 0 4px 12px rgba(46, 125, 50, .18);
        transition: all .2s ease;
    }
    .btn-fams-edit:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(46, 125, 50, .26); color: #fff; }

    .btn-fams-cancel {
        background: #fff;
        color: #55605a;
        border: 1.5px solid #dde3df;
        padding: .55rem 1.3rem;
        border-radius: 10px;
        font-weight: 600;
        font-size: .9rem;
        transition: all .2s ease;
    }
    .btn-fams-cancel:hover { background: #f4f6f5; color: #2E7D32; border-color: #c9d6cd; }

    /* Overview card */
    .fams-overview-card {
        background: #fff;
        border: 1px solid #e7ece8;
        border-radius: 18px;
        box-shadow: 0 6px 20px rgba(27, 94, 32, .06);
        padding: 1.75rem;
        margin-bottom: 1.5rem;
    }

    .fams-avatar-wrap {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        flex-shrink: 0;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #2E7D32 0%, #4CAF50 100%);
        box-shadow: 0 4px 14px rgba(46, 125, 50, .25);
        border: 3px solid #fff;
        outline: 1px solid #e7ece8;
    }

    .fams-avatar-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .fams-avatar-initial {
        color: #fff;
        font-size: 2.1rem;
        font-weight: 700;
    }

    .fams-overview-name { font-size: 1.25rem; font-weight: 700; color: #1B5E20; margin-bottom: 2px; }
    .fams-overview-role { font-size: .82rem; font-weight: 600; color: #4CAF50; text-transform: uppercase; letter-spacing: .04em; margin-bottom: .85rem; }

    .fams-overview-meta { display: flex; flex-direction: column; gap: .35rem; margin-bottom: .9rem; }
    .fams-overview-meta span {
        display: flex;
        align-items: center;
        gap: .5rem;
        font-size: .88rem;
        color: #55605a;
    }
    .fams-overview-meta i { color: #2E7D32; font-size: .95rem; width: 16px; text-align: center; }

    .fams-badge-status {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        font-size: .76rem;
        font-weight: 600;
        padding: .32rem .75rem;
        border-radius: 999px;
        margin-right: .4rem;
        margin-bottom: .3rem;
    }
    .fams-badge-on  { background: #E8F5E9; color: #2E7D32; }
    .fams-badge-off { background: #f1f2f0; color: #8a938d; }

    /* Info section cards */
    .fams-info-card {
        background: #fff;
        border: 1px solid #e7ece8;
        border-radius: 18px;
        box-shadow: 0 6px 20px rgba(27, 94, 32, .05);
        padding: 1.6rem 1.75rem;
        margin-bottom: 1.5rem;
    }

    .fams-info-card-title {
        display: flex;
        align-items: center;
        gap: .55rem;
        font-size: .98rem;
        font-weight: 700;
        color: #1B5E20;
        margin-bottom: 1.2rem;
        padding-bottom: .85rem;
        border-bottom: 1px solid #eef2ef;
    }

    .fams-info-card-title i {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #E8F5E9;
        color: #2E7D32;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .fams-info-item { margin-bottom: 1.1rem; }
    .fams-info-label {
        display: block;
        font-size: .72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #8a938d;
        margin-bottom: .2rem;
    }
    .fams-info-value {
        font-size: .95rem;
        font-weight: 600;
        color: #262b27;
        word-break: break-word;
    }
    .profile-email-status {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .3rem .65rem;
        border-radius: 999px;
        font-size: .78rem;
        line-height: 1.3;
        font-weight: 700;
    }
    .profile-email-status.is-verified { background: #e5f4ea; color: #205b3c; }
    .profile-email-status.needs-verification { background: #fce9e9; color: #a2222b; }
    .profile-email-panel {
        background: #f5f9f6;
        border: 1px solid #dce9df;
        border-radius: .875rem;
        padding: clamp(1rem, 2vw, 1.5rem);
    }
    .profile-email-address { overflow-wrap: anywhere; }
    .profile-email-change { max-width: 34rem; }
    @media (max-width: 575.98px) {
        .profile-email-actions > *, .profile-email-actions .btn { width: 100%; }
    }

    .fams-info-value.text-muted-value { color: #a5aca7; font-weight: 500; font-style: italic; }

    /* Documents section */
    .fams-doc-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .75rem;
        padding: .95rem 1.1rem;
        background: #F7FAF7;
        border: 1px solid #eef2ef;
        border-radius: 14px;
        margin-bottom: 1rem;
    }
    .fams-doc-row:last-child { margin-bottom: 0; }

    .fams-doc-info { display: flex; align-items: center; gap: .75rem; }
    .fams-doc-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: #E8F5E9;
        color: #2E7D32;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .fams-doc-title { font-size: .9rem; font-weight: 600; color: #262b27; }
    .fams-doc-sub { font-size: .78rem; color: #8a938d; }

    .fams-doc-photo-thumb {
        width: 84px;
        height: 84px;
        border-radius: 14px;
        object-fit: cover;
        border: 1px solid #e7ece8;
        flex-shrink: 0;
    }

    .btn-view-id {
        background: #fff;
        border: 1.5px solid #2E7D32;
        color: #2E7D32;
        font-weight: 600;
        font-size: .82rem;
        padding: .4rem 1rem;
        border-radius: 9px;
        transition: all .2s ease;
    }
    .btn-view-id:hover { background: #2E7D32; color: #fff; }

    /* Edit-mode current photo preview */
    .fams-edit-photo-current {
        display: flex;
        align-items: center;
        gap: .5rem;
        margin-bottom: .5rem;
    }
    .fams-edit-photo-current .fams-avatar-wrap { width: 76px; height: 76px; }
    .fams-edit-photo-current .fams-avatar-initial { font-size: 1.6rem; }

    .fams-profile-edit-form .form-label { margin-bottom: .4rem; }
    .fams-profile-edit-form .form-check {
        display: flex;
        align-items: center;
        gap: .5rem;
        min-height: 2.375rem;
    }
    .fams-profile-edit-form .form-check-input { margin: 0; flex: 0 0 auto; }
    .fams-profile-edit-form .form-check-label { margin: 0; white-space: nowrap; }

    @media (max-width: 767.98px) {
        .fams-overview-card .d-flex-overview { flex-direction: column; text-align: center; align-items: center !important; }
        .fams-overview-meta span { justify-content: center; }
        .fams-profile-toolbar { justify-content: stretch; }
        .fams-profile-toolbar .btn-fams-edit,
        .fams-profile-toolbar .btn-fams-cancel { flex: 1; }
    }
</style>

<div class="fams-profile-toolbar">
    <button type="button" id="btnEditProfile" class="btn-fams-edit" @if($startInEdit) style="display:none;" @endif>
        <i class="bi bi-pencil-square me-1"></i> Edit Profile
    </button>
</div>

{{-- =========================================================
READ-ONLY VIEW
========================================================= --}}

<div id="profileViewMode" @if($startInEdit) style="display:none;" @endif>

{{-- Profile overview --}}
<div class="fams-overview-card">
    <div class="d-flex d-flex-overview align-items-center gap-4 flex-wrap">
        <div class="fams-avatar-wrap">
            @if($hasPhoto)
                <img src="{{ $photoUrl }}" alt="{{ $farmerName }}">
            @else
                <span class="fams-avatar-initial">{{ $initial }}</span>
            @endif
        </div>

        <div class="flex-grow-1">
            <div class="fams-overview-name">{{ $farmerName }}</div>
            <div class="fams-overview-role">Farmer</div>

            <div class="fams-overview-meta">
                <span><i class="bi bi-telephone"></i> {{ $farmer?->contact_number ?: 'Not provided' }}</span>
                <span><i class="bi bi-envelope"></i> {{ auth()->user()->email }}</span>
                <span><i class="bi bi-geo-alt"></i> @php
                    $address = $farmer?->address ?? '';
                    $barangay = $farmer?->barangay ?? '';
                    $parts = array_map(fn ($part) => mb_strtolower(trim($part)), explode(',', $address));
                    $displayAddress = $barangay && ! in_array(mb_strtolower(trim($barangay)), $parts, true)
                        ? collect([$address, $barangay])->filter()->join(', ')
                        : $address;
                @endphp
                {{ $displayAddress ?: 'Not provided' }}</span>
            </div>

            <div>
                @if($farmer?->rsbsa_status)
                    <span class="fams-badge-status fams-badge-on"><i class="bi bi-patch-check-fill"></i> RSBSA Registered</span>
                @else
                    <span class="fams-badge-status fams-badge-off"><i class="bi bi-patch-check"></i> RSBSA Not Registered</span>
                @endif

                @if($farmer?->association_membership)
                    <span class="fams-badge-status fams-badge-on"><i class="bi bi-people-fill"></i> Association Member</span>
                @else
                    <span class="fams-badge-status fams-badge-off"><i class="bi bi-people"></i> No Association</span>
                @endif

                @if($fourPsMembership)
                    <span class="fams-badge-status fams-badge-on"><i class="bi bi-heart-fill"></i> 4Ps Member</span>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Personal Information --}}
    <div class="col-lg-6">
        <div class="fams-info-card">
            <div class="fams-info-card-title"><i class="bi bi-person-lines-fill"></i> Personal Information</div>

            <div class="row">
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Full Name</span>
                    <span class="fams-info-value">{{ $farmerName }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Contact Number</span>
                    <span class="fams-info-value">{{ $farmer?->contact_number ?: '—' }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Email</span>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fams-info-value profile-email-address">{{ auth()->user()->email }}</span>
                        <span class="profile-email-status {{ $emailVerified ? 'is-verified' : 'needs-verification' }}">
                            <i class="bi {{ $emailVerified ? 'bi-check-circle' : 'bi-exclamation-circle' }}" aria-hidden="true"></i>
                            {{ $emailVerified ? 'Already Verified' : 'Needs Verification' }}
                        </span>
                    </div>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Birthdate</span>
                    <span class="fams-info-value">{{ $farmer?->birthdate?->format('F j, Y') ?? '—' }}</span>
                </div>
                <div class="col-12 fams-info-item">
                    <span class="fams-info-label">Street / Address</span>
                    <span class="fams-info-value">{{ $farmer?->address ?? '—' }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Barangay</span>
                    <span class="fams-info-value">{{ $farmer?->barangay ?? '—' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Farm Information --}}
    <div class="col-lg-6">
        <div class="fams-info-card">
            <div class="fams-info-card-title"><i class="bi bi-tree-fill"></i> Farm Information</div>

            <div class="row">
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Crop Type</span>
                    <span class="fams-info-value">{{ $farmer?->crop_type ?? '—' }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Land Size</span>
                    <span class="fams-info-value">{{ $farmer?->land_size !== null ? number_format($farmer->land_size, 2) . ' hectares' : '—' }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">RSBSA Number</span>
                    <span class="fams-info-value {{ $farmer?->rsbsa_number ? '' : 'text-muted-value' }}">{{ $farmer?->rsbsa_number ?? 'Not provided' }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">RSBSA Status</span>
                    <span class="fams-info-value">{{ $farmer?->rsbsa_status ? 'Registered' : 'Not Registered' }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Association Membership</span>
                    <span class="fams-info-value">{{ $farmer?->association_membership ? 'Yes' : 'No' }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">4Ps Membership</span>
                    <span class="fams-info-value">{{ $fourPsMembership ? 'Yes' : 'No' }}</span>
                </div>
                <div class="col-md-6 fams-info-item">
                    <span class="fams-info-label">Farmer Association</span>
                    <span class="fams-info-value {{ $farmer?->farmer_association ? '' : 'text-muted-value' }}">{{ $farmer?->farmer_association ?? 'Not a member of any association' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Documents & Photo --}}
<div class="fams-info-card mb-0">
    <div class="fams-info-card-title"><i class="bi bi-folder2-open"></i> Documents &amp; Photo</div>

    <div class="fams-doc-row">
        <div class="fams-doc-info">
            <div class="fams-doc-icon"><i class="bi bi-card-image"></i></div>
            <div>
                <div class="fams-doc-title">Valid ID</div>
                <div class="fams-doc-sub">{{ $hasValidId ? 'Valid ID Uploaded' : 'No Valid ID Uploaded' }}</div>
            </div>
        </div>
        @if($hasValidId)
            <a href="{{ route('farmer.profile.valid-id') }}" target="_blank" rel="noopener" class="btn-view-id">
                <i class="bi bi-box-arrow-up-right me-1"></i> View Valid ID
            </a>
        @endif
    </div>

    <div class="fams-doc-row">
        <div class="fams-doc-info">
            <div class="fams-doc-icon"><i class="bi bi-person-square"></i></div>
            <div>
                <div class="fams-doc-title">Farmer Photo</div>
                <div class="fams-doc-sub">{{ $hasPhoto ? 'Photo on file' : 'No photo uploaded' }}</div>
            </div>
        </div>
        @if($hasPhoto)
            <img src="{{ $photoUrl }}" alt="Farmer Photo" class="fams-doc-photo-thumb">
        @endif
    </div>
</div>

</div>

{{-- =========================================================
EDIT MODE
========================================================= --}}

<div id="profileEditMode" @unless($startInEdit) style="display:none;" @endunless>
    <div class="fams-card">
        <div class="fams-card-header">
            <h6><i class="bi bi-person-badge me-2 text-fams"></i>Farmer Profile</h6>
        </div>
        <div class="fams-card-body">
            <section class="profile-email-panel mb-4" aria-labelledby="profile-email-heading">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                    <div>
                        <h6 id="profile-email-heading" class="fw-bold text-fams mb-2">
                            <i class="bi bi-envelope me-2" aria-hidden="true"></i>Email
                        </h6>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="profile-email-address fw-semibold">{{ auth()->user()->email }}</span>
                            <span class="profile-email-status {{ $emailVerified ? 'is-verified' : 'needs-verification' }}">
                                <i class="bi {{ $emailVerified ? 'bi-check-circle' : 'bi-exclamation-circle' }}" aria-hidden="true"></i>
                                {{ $emailVerified ? 'Already Verified' : 'Needs Verification' }}
                            </span>
                        </div>
                    </div>
                    <div class="profile-email-actions d-flex flex-wrap gap-2">
                        @unless ($emailVerified)
                            <form method="POST" action="{{ route('verification.send') }}">
                                @csrf
                                <button type="submit" class="btn btn-fams">Verify Email</button>
                            </form>
                        @endunless
                        @unless ($changingEmail)
                            <a class="btn btn-outline-secondary" href="{{ route('farmer.profile.email.edit') }}">Change Email</a>
                        @endunless
                    </div>
                </div>
                @if ($changingEmail)
                    <form method="POST" action="{{ route('farmer.profile.email.update') }}" class="profile-email-change mt-3">
                        @csrf
                        @method('PATCH')
                        <label for="new-farmer-email" class="form-label fw-semibold">New Gmail address</label>
                        <input id="new-farmer-email" name="email" type="email" autocomplete="email"
                            class="form-control @error('email', 'farmerEmail') is-invalid @enderror"
                            value="{{ old('email') }}" required
                            @error('email', 'farmerEmail') aria-invalid="true" aria-describedby="new-farmer-email-error" @enderror>
                        @error('email', 'farmerEmail')
                            <div id="new-farmer-email-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="profile-email-actions d-flex flex-wrap gap-2 mt-3">
                            <button type="submit" class="btn btn-fams">Save and Verify Email</button>
                            <a class="btn btn-outline-secondary" href="{{ route('farmer.profile', ['edit' => 1]) }}">Cancel Email Change</a>
                        </div>
                    </form>
                @endif
                @switch(session('status'))
                    @case('verification-link-sent')
                        <p class="small text-success mt-3 mb-0" role="status">Verification link sent. Check your email.</p>
                        @break
                    @case('verification-delivery-failed')
                        <p class="small text-danger mt-3 mb-0" role="alert">We could not send the verification email. Select Verify Email to try again.</p>
                        @break
                    @case('email-unchanged')
                        <p class="small text-muted mt-3 mb-0" role="status">Your email address is unchanged.</p>
                        @break
                @endswitch

            </section>

            <form method="POST" action="{{ route('farmer.profile.update') }}" enctype="multipart/form-data" id="famsProfileEditForm" class="fams-profile-edit-form">
                @csrf @method('PUT')
                <div class="row g-4 align-items-stretch">
                    <div class="col-md-6">
                        <label class="form-label" for="profile-full-name">Full Name</label>
                        <output id="profile-full-name" class="form-control bg-light" aria-readonly="true">{{ $farmerName }}</output>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="profile-contact-number">Contact Number (optional)</label>
                        <input type="text" name="contact_number" inputmode="numeric" pattern="[0-9]{11}"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)" id="profile-contact-number" class="form-control @error('contact_number') is-invalid @enderror" value="{{ old('contact_number', $farmer?->contact_number) }}" placeholder="09XXXXXXXXX">
                        @error('contact_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="profile-address">Address <span class="text-danger">*</span></label>
                        <textarea name="address" id="profile-address" class="form-control @error('address') is-invalid @enderror" rows="2" required>{{ old('address', $farmer?->address) }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                <div class="col-md-4">
                    <label class="form-label" for="farmer-province">Province</label>
                    <select class="form-select" id="farmer-province">
                        <option>Sorsogon</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="farmer-municipality">Municipality</label>
                    <select class="form-select" id="farmer-municipality">
                        <option>Bulan</option>
                    </select>
                </div>

                   <div class="col-md-4">
    <label class="form-label" for="profile-barangay">Barangay <span class="text-danger">*</span></label>

    <select name="barangay" id="profile-barangay" class="form-select @error('barangay') is-invalid @enderror" required>
        <option value="">Select Barangay</option>

        @foreach([
            'A. Bonifacio',
            'Abad Santos',
            'Aguinaldo',
            'Antipolo',
            'Beguin',
            'Bical',
            'Bonga',
            'Butag',
            'Cadandanan',
            'Calomagon',
            'Calpi',
            'Cocok-Cabitan',
            'Daganas',
            'Danao',
            'Dolos',
            'E. Quirino',
            'Fabrica',
            'Gate',
            'Benigno S. Aquino',
            'Inararan',
            'J. Gerona',
            'J.P. Laurel',
            'Jamorawon',
            'Lajong',
            'Libertad',
            'Magsaysay',
            'Managanaga',
            'Marinab',
            'Montecalvario',
            'Namo',
            'Nasuje',
            'N. Roque',
            'Obrero',
            'Osmeña',
            'Otavi',
            'Padre Diaz',
            'Palale',
            'Quezon',
            'R. Gerona',
            'Recto',
            'M. Roxas',
            'Sagrada',
            'San Francisco',
            'San Isidro',
            'San Juan Bag-o',
            'San Juan Daan',
            'San Rafael',
            'San Ramon',
            'San Vicente',
            'Santa Remedios',
            'Santa Teresita',
            'Sigad',
            'Somagongsong',
            'G. Del Pilar',
            'Taromata',
            'Zone I Pob.',
            'Zone II Pob.',
            'Zone III Pob.',
            'Zone IV Pob.',
            'Zone V Pob.',
            'Zone VI Pob.',
            'Zone VII Pob.',
            'Zone VIII Pob.'
        ] as $barangay)
            <option value="{{ $barangay }}"
                {{ old('barangay', $farmer?->barangay) === $barangay ? 'selected' : '' }}>
                {{ $barangay }}
            </option>
        @endforeach
    </select>

    @error('barangay')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
                    <div class="col-md-4">
                        <label class="form-label" for="profile-birthdate">Birthdate <span class="text-danger">*</span></label>
                        <input type="date" name="birthdate" max="{{ today()->subDay()->toDateString() }}" id="profile-birthdate" class="form-control @error('birthdate') is-invalid @enderror" value="{{ old('birthdate', $farmer?->birthdate?->format('Y-m-d')) }}" required>
                        @error('birthdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="profile-crop-type">Crop Type</label>
                        <output id="profile-crop-type" class="form-control bg-light" aria-readonly="true">{{ $farmer?->crop_type ?? '—' }}</output>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="profile-land-size">Land Size (hectares) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="land_size" id="profile-land-size" class="form-control @error('land_size') is-invalid @enderror" value="{{ old('land_size', $farmer?->land_size) }}" required>
                        @error('land_size')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="profile-rsbsa-number">RSBSA Number</label>
                        <output id="profile-rsbsa-number" class="form-control bg-light" aria-readonly="true">{{ $farmer?->rsbsa_number ?? 'Not provided' }}</output>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="profile-rsbsa-status">RSBSA Registered Status</label>
                        <output id="profile-rsbsa-status" class="form-control bg-light" aria-readonly="true">{{ $farmer?->rsbsa_status ? 'Registered' : 'Not registered' }}</output>
                    </div>
                    <div class="col-12 d-flex align-items-center">
    <div class="form-check py-2">
        <input
            type="hidden"
            name="association_membership"
            value="0"
        >

        <input
            type="checkbox"
            name="association_membership"
            value="1"
            class="form-check-input"
            id="assoc"
            {{ old('association_membership', $farmer?->association_membership) ? 'checked' : '' }}
        >

        <label class="form-check-label" for="assoc">
            Association Member
        </label>

    </div>
</div>
                    <div class="col-12" id="farmer-association-container" style="display: none;">
                        <label class="form-label" for="farmer_association">Farmer Association</label>
                        <select name="farmer_association" id="farmer_association" class="form-select @error('farmer_association') is-invalid @enderror" disabled>
                            <option value="">Select Farmer Association</option>
                            @foreach(config('farmer_associations', []) as $association)
                                <option value="{{ $association }}" {{ old('farmer_association', $farmer?->farmer_association) === $association ? 'selected' : '' }}>
                                    {{ $association === 'Aguilala' ? 'AQUILALA IA' : mb_strtoupper($association) }}
                                </option>
                            @endforeach
                        </select>
                        @error('farmer_association')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="profile-four-ps">4Ps Membership</label>
                        <select name="four_ps_membership" id="profile-four-ps" class="form-select">
                            <option value="0" {{ old('four_ps_membership', $fourPsMembership ? 1 : 0) == 0 ? 'selected' : '' }}>No</option>
                            <option value="1" {{ old('four_ps_membership', $fourPsMembership ? 1 : 0) == 1 ? 'selected' : '' }}>Yes</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label mb-2" for="profile-farmer-photo">Farmer Photo</label>

                    <div class="fams-edit-photo-current gap-2 mb-2">
                        <div class="fams-avatar-wrap">
                            @if($hasPhoto)
                                <img src="{{ $photoUrl }}" alt="Current Farmer Photo">
                            @else
                                <span class="fams-avatar-initial">{{ $initial }}</span>
                            @endif
                        </div>
                        <div>
                            <p class="mb-0 text-muted small">{{ $hasPhoto ? 'Current Profile Photo' : 'No photo uploaded yet' }}</p>
                        </div>
                    </div>
                    <input
                        type="file"
                        name="farmer_photo"
                        id="profile-farmer-photo"
                        class="form-control mt-2 @error('farmer_photo') is-invalid @enderror"
                        accept=".jpg,.jpeg,.png"
                    >

                    @error('farmer_photo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                    <div class="col-12">
                        <label class="form-label" for="profile-valid-id">Valid ID Upload</label>
                        <input type="file" name="valid_id" id="profile-valid-id" class="form-control mt-2 @error('valid_id') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf">
                        @error('valid_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if($farmer?->valid_id_path)
                        <small class="text-muted mt-1 d-block">Current file: <a href="{{ route('farmer.profile.valid-id') }}" target="_blank" class="auth-link">View uploaded ID</a></small>
                        @endif
                    </div>
            </div>
            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-fams"><i class="bi bi-check-lg me-1"></i>Save Profile</button>
                <button type="button" id="btnCancelEdit" class="btn-fams-cancel"><i class="bi bi-x-lg me-1"></i>Cancel</button>
            </div>
        </form>
    </div>
</div>

</div>

<script>
    (function () {
        var viewMode = document.getElementById('profileViewMode');
        var editMode = document.getElementById('profileEditMode');
        var btnEdit = document.getElementById('btnEditProfile');
        var btnCancel = document.getElementById('btnCancelEdit');
        var form = document.getElementById('famsProfileEditForm');

        var associationCheckbox = document.getElementById('assoc');
        var associationContainer = document.getElementById('farmer-association-container');
        var associationSelect = document.getElementById('farmer_association');

        function showEdit() {
            if (viewMode) viewMode.style.display = 'none';
            if (editMode) editMode.style.display = 'block';
            if (btnEdit) btnEdit.style.display = 'none';

            toggleFarmerAssociation();
        }

        function showView() {
            if (editMode) editMode.style.display = 'none';
            if (viewMode) viewMode.style.display = 'block';
            if (btnEdit) btnEdit.style.display = 'inline-flex';
        }

        function toggleFarmerAssociation() {
            if (!associationCheckbox || !associationContainer || !associationSelect) return;

            var isMember = associationCheckbox.checked;
            associationContainer.style.display = isMember ? '' : 'none';
            associationSelect.disabled = !isMember;
            associationSelect.required = isMember;
        }

        if (btnEdit) {
            btnEdit.addEventListener('click', showEdit);
        }

        if (btnCancel) {
            btnCancel.addEventListener('click', function () {
                if (form) form.reset();

                showView();
            });
        }

        if (associationCheckbox) {
            associationCheckbox.addEventListener('change', toggleFarmerAssociation);
        }

        // Set initial state
        toggleFarmerAssociation();
    })();
</script>

@include('partials.farmer-address-autofill')
@endsection
