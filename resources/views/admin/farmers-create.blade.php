@extends('layouts.admin')

@section('page-title', 'Add Farmer')

@section('main')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <form method="POST"
              action="{{ route('admin.farmers.store') }}"
              enctype="multipart/form-data">
            @csrf

            <div class="row g-4">
                <div class="col-lg-8"><div class="row g-3">

                {{-- ACCOUNT INFORMATION --}}
                <div class="col-12">
                    <h6 class="text-fams border-bottom pb-2">
                        <i class="bi bi-person-circle me-2"></i>
                        Account Information
                    </h6>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Account Name <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="text" name="name" class="form-control"
                           value="{{ old('name') }}" required>
                    @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="email" name="email" class="form-control"
                           value="{{ old('email') }}" required>
                    @error('email')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="farmer-account-password">Password <span class="text-danger" aria-hidden="true">*</span></label>
                    <div class="input-group">
                        <input type="password" name="password" id="farmer-account-password" autocomplete="new-password"
                               class="form-control" required>
                        @include('partials.password-visibility-button', ['inputId' => 'farmer-account-password'])
                    </div>
                    @error('password')<div class="text-danger small">{{ $message }}</div>@enderror
                    @include('partials.farmer-password-help')
                </div>

                <div class="col-12">
                    <label class="form-label" for="farmer-rsbsa-number">RSBSA Number <span class="text-danger" aria-hidden="true">*</span></label>
                    <div class="input-group">
                        <input type="text" name="rsbsa_number" id="farmer-rsbsa-number" class="form-control"
                            value="{{ old('rsbsa_number') }}" maxlength="50" required>
                        <button type="button" class="btn btn-outline-secondary"
                            data-rsbsa-lookup="{{ route('admin.farmers.rsbsa-lookup') }}">Look up</button>
                    </div>
                    <div class="form-text" data-rsbsa-status role="status">Enter the RSBSA number to fill in the farmer details.</div>
                    @error('rsbsa_number')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                {{-- FARMER INFORMATION --}}
                <div class="col-12 mt-4">
                    <h6 class="text-fams border-bottom pb-2">
                        <i class="bi bi-person-badge me-2"></i>
                        Farmer Information
                    </h6>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Full Name <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="text" name="full_name" class="form-control"
                           value="{{ old('full_name') }}" required>
                    @error('full_name')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Contact Number (optional)</label>
                    <input type="text" name="contact_number" inputmode="numeric" pattern="[0-9]{11}"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)"
                           class="form-control"
                           value="{{ old('contact_number') }}"
                           placeholder="09XXXXXXXXX">
                    @error('contact_number')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label class="form-label">Address <span class="text-danger" aria-hidden="true">*</span></label>
                    <textarea name="address" class="form-control"
                              rows="2" required>{{ old('address') }}</textarea>
                    @error('address')<div class="text-danger small">{{ $message }}</div>@enderror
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
                    <label class="form-label">Barangay <span class="text-danger" aria-hidden="true">*</span></label>
                    <select name="barangay" id="barangay"
                            class="form-select" required>
                        <option value="">Select Barangay</option>

                        @php
                            $barangays = [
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
                                'Namo',
                                'Nasuje',
                                'Montecalvario',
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
                                'Zone VIII Pob.',
                            ];
                        @endphp

                        @foreach($barangays as $barangayOption)
                            <option value="{{ $barangayOption }}"
                                {{ old('barangay') === $barangayOption ? 'selected' : '' }}>
                                {{ $barangayOption }}
                            </option>
                        @endforeach
                    </select>
                    @error('barangay')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Birthdate</label>
                    <input type="date" name="birthdate" max="{{ today()->subDay()->toDateString() }}" class="form-control"
                           value="{{ old('birthdate') }}" required>
                    @error('birthdate')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                {{-- FARM INFORMATION --}}
                <div class="col-12 mt-4">
                    <h6 class="text-fams border-bottom pb-2">
                        <i class="bi bi-tree me-2"></i>
                        Farm Information
                    </h6>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Crop Type <span class="text-danger" aria-hidden="true">*</span></label>
                    <select name="crop_type" class="form-select" required>
                        <option value="">Select Crop</option>

                        @foreach(['Rice','Corn','Vegetables','Fruits','Coconut','Root Crops','Abaca','Other'] as $crop)
                            <option value="{{ $crop }}"
                                {{ old('crop_type') === $crop ? 'selected' : '' }}>
                                {{ $crop }}
                            </option>
                        @endforeach
                    </select>
                    @error('crop_type')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Land Size (hectares) <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="number" name="land_size" class="form-control"
                           value="{{ old('land_size') }}"
                           step="0.01" min="0"
                           placeholder="e.g. 0.50" required>
                    @error('land_size')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <div class="form-check mt-4">
                        <input type="checkbox" name="association_membership"
                               value="1" class="form-check-input"
                               id="association"
                               {{ old('association_membership') ? 'checked' : '' }}>
                        <label class="form-check-label" for="association">
                            Association Member
                        </label>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">4Ps Membership</label>
                    <select name="four_ps_membership" class="form-select">
                        <option value="0"
                            {{ old('four_ps_membership', 0) == 0 ? 'selected' : '' }}>
                            No
                        </option>
                        <option value="1"
                            {{ old('four_ps_membership', 0) == 1 ? 'selected' : '' }}>
                            Yes
                        </option>
                    </select>
                    @error('four_ps_membership')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                {{-- ASSOCIATION DROPDOWN --}}
                <div class="col-md-6" id="association-container"
                     style="display: none;">
                    <label class="form-label">Farmer Association</label>
                    <select name="farmer_association"
                            id="farmer_association"
                            class="form-select"
                            disabled>
                        <option value="">Select Farmer Association</option>
                        @foreach(config('farmer_associations', []) as $association)
                            <option value="{{ $association }}"
                                {{ old('farmer_association') === $association ? 'selected' : '' }}>
                                {{ $association === 'Aguilala' ? 'AQUILALA IA' : mb_strtoupper($association) }}
                            </option>
                        @endforeach
                    </select>
                    @error('farmer_association')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                </div></div>

                <aside class="col-lg-4">
                    <h6 class="text-fams border-bottom pb-2">Upload Documents</h6>
                    @foreach (['valid_id' => 'Valid ID', 'farmer_photo' => 'Farmer Photo'] as $field => $label)
                        <div class="mb-3 rounded border p-3" data-document-preview>
                            <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                            <input type="file" id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror"
                                accept="{{ $field === 'valid_id' ? '.jpg,.jpeg,.png,.pdf' : '.jpg,.jpeg,.png' }}">
                            <small class="form-text">Choose a file or drop it here.</small>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($field === 'valid_id')
                                <button type="button" class="btn btn-outline-secondary btn-sm mt-2"
                                    data-national-id-ocr="{{ route('admin.farmers.national-id.ocr') }}">
                                    Read National ID
                                </button>
                                <div class="form-text" data-ocr-status role="status">Use a clear JPG or PNG of the ID front. Crop close to the card, keep it straight, and avoid glare.</div>
                            @endif
                            <a class="d-none mt-2" target="_blank" rel="noopener">Preview document</a>
                            <img class="d-none img-fluid rounded mt-2" alt="{{ $label }} preview">
                        </div>
                    @endforeach
                </aside>
            </div>

            @foreach ($errors->get('id_comparison') as $message)
                <p class="text-danger mb-1">{{ $message }}</p>
            @endforeach
            @error('id_manually_reviewed')
                <p class="text-danger mb-1" role="alert">{{ $message }}</p>
            @enderror
            <div id="id-comparison" class="alert mt-3" role="status" hidden>
                <strong data-comparison-title></strong>
                <ul data-comparison-details class="mb-0"></ul>
                <label class="form-check mt-2" data-manual-review hidden>
                    <input class="form-check-input" type="checkbox" name="id_manually_reviewed" value="1">
                    <span class="form-check-label">I compared the original Valid ID and RSBSA record and verified the missing or unreadable details.</span>
                </label>
            </div>

            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-fams" id="save-farmer">
                    <i class="bi bi-check-lg me-1"></i>
                    Save Farmer
                </button>

                <a href="{{ route('admin.farmers.index') }}"
                   class="btn btn-secondary">
                    Cancel
                </a>
            </div>

        </form>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-document-preview]').forEach(function (preview) {
        const input = preview.querySelector('input');
        const image = preview.querySelector('img');
        const link = preview.querySelector('a');
        let previewUrl;

        preview.addEventListener('dragover', (event) => {
            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
        });
        preview.addEventListener('drop', (event) => {
            event.preventDefault();
            const files = event.dataTransfer.files;
            if (files.length !== 1) return;
            input.files = files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });

        input.addEventListener('change', function () {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            const file = input.files[0];
            previewUrl = file ? URL.createObjectURL(file) : null;
            const isImage = Boolean(file && file.type.startsWith('image/'));

            link.classList.toggle('d-none', !file || isImage);
            image.classList.toggle('d-none', !isImage);

            link.removeAttribute('href');
            image.removeAttribute('src');
            if (isImage) image.src = previewUrl;
            if (file && !isImage) link.href = previewUrl;
        });
    });

    const lookup = document.querySelector('[data-rsbsa-lookup]');
    const registryNumber = lookup.form.elements.namedItem('rsbsa_number');
    const registryStatus = document.querySelector('[data-rsbsa-status]');
    const registryFields = new Set();
    const idFields = new Set();
    let idDetails = {};
    let registryDetails = null;
    let pendingLookup;

    function setLocked(field, locked) {
        if (field instanceof HTMLSelectElement) {
            field.disabled = locked;
        } else {
            field.readOnly = locked;
        }
    }

    function releaseFields(fields) {
        for (const field of fields) {
            setLocked(field, false);
            field.value = '';
        }
        fields.clear();
    }

    function fillFromId() {
        for (const [name, value] of Object.entries(idDetails)) {
            const field = lookup.form.elements.namedItem(name);
            if (value && !registryFields.has(field)) {
                field.value = value;
                setLocked(field, true);
                idFields.add(field);
            }
        }
    }

    function resetRegistry() {
        pendingLookup?.abort();
        pendingLookup = null;
        releaseFields(registryFields);
        fillFromId();
        lookup.textContent = 'Look up';
        registryStatus.textContent = 'Enter the RSBSA number to fill in the farmer details.';
        registryDetails = null;
        compareSources(true);
    }

    registryNumber.addEventListener('input', resetRegistry);

    async function lookupFarmer() {
        const number = registryNumber.value.trim();
        if (!number || registryNumber.readOnly) return;

        pendingLookup?.abort();
        const request = new AbortController();
        pendingLookup = request;
        registryStatus.textContent = 'Looking up RSBSA number…';

        try {
            const response = await fetch(lookup.dataset.rsbsaLookup, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': lookup.form.elements._token.value,
                },
                body: JSON.stringify({rsbsa_number: number}),
                signal: request.signal,
            });
            const result = await response.json();
            if (request.signal.aborted || registryNumber.value.trim() !== number) return;

            if (!response.ok) {
                registryStatus.textContent = result.message || 'Could not look up the RSBSA number.';
                return;
            }

            registryDetails = result;
            compareSources(true);
            const fields = ['rsbsa_number', 'full_name', 'address', 'barangay', 'birthdate', 'crop_type', 'land_size'];
            const missing = [];

            for (const name of fields) {
                const field = lookup.form.elements.namedItem(name);
                const value = result[name];
                if (value === null || value === undefined || value === '') {
                    missing.push(name);
                    continue;
                }

                if (field instanceof HTMLSelectElement) {
                    const match = [...field.options].find(option => option.value.toLowerCase() === String(value).toLowerCase());
                    if (!match) field.add(new Option(value, value));
                    field.value = match?.value ?? value;
                } else {
                    field.value = value;
                }

                idFields.delete(field);
                registryFields.add(field);
                setLocked(field, true);
            }

            lookup.form.elements.namedItem('barangay').dispatchEvent(new Event('change'));
            lookup.textContent = 'Change number';
            registryStatus.textContent = missing.length
                ? 'Registry details are locked. Enter any missing information manually.'
                : 'Details from the RSBSA registry are locked.';
        } catch (error) {
            if (error.name !== 'AbortError') registryStatus.textContent = 'Could not look up the RSBSA number. Please try again.';
        } finally {
            if (pendingLookup === request) pendingLookup = null;
        }
    }

    lookup.addEventListener('click', () => {
        if (registryNumber.readOnly) {
            resetRegistry();
            registryNumber.focus();
            return;
        }

        lookupFarmer();
    });
    registryNumber.addEventListener('change', lookupFarmer);
    registryNumber.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            lookupFarmer();
        }
    });

    const ocr = document.querySelector('[data-national-id-ocr]');
    const idInput = document.getElementById('valid_id');
    const ocrStatus = document.querySelector('[data-ocr-status]');
    let runningScans = 0;
    const comparison = document.getElementById('id-comparison');
    const comparisonTitle = comparison.querySelector('[data-comparison-title]');
    const comparisonDetails = comparison.querySelector('[data-comparison-details]');
    const reviewLabel = comparison.querySelector('[data-manual-review]');
    const reviewed = reviewLabel.querySelector('input');
    const save = document.getElementById('save-farmer');

    function normalizeName(value) {
        const index = value.indexOf(',');
        if (index >= 0) value = value.slice(index + 1) + ' ' + value.slice(0, index);

        return value.trim().replace(/\s+/g, ' ').toLowerCase();
    }

    function compareSources(resetReview = false) {
        if (resetReview) reviewed.checked = false;

        comparison.hidden = !registryDetails || !idInput.files[0] || runningScans > 0;
        reviewLabel.hidden = true;
        save.disabled = false;
        if (comparison.hidden) return;

        const mismatches = [];
        const missing = [];

        for (const [field, label] of [['full_name', 'Full name'], ['birthdate', 'Birthdate']]) {
            const registryValue = registryDetails[field];
            const idValue = idDetails[field];

            if (!registryValue) missing.push(label + ' is missing from the RSBSA record.');
            if (!idValue) missing.push(label + ' could not be read from the Valid ID.');
            if (!registryValue || !idValue) continue;

            const matches = field === 'full_name'
                ? normalizeName(registryValue) === normalizeName(idValue)
                : registryValue === idValue;

            if (!matches) mismatches.push(label + ' mismatch. RSBSA: ' + registryValue + '. Valid ID: ' + idValue + '.');
        }

        const hasMismatch = mismatches.length > 0;
        const needsReview = !hasMismatch && missing.length > 0;

        comparison.className = 'alert mt-3 ' + (hasMismatch ? 'alert-danger' : needsReview ? 'alert-warning' : 'alert-success');
        comparisonTitle.textContent = hasMismatch ? 'RSBSA and Valid ID details do not match.'
            : needsReview ? 'Review the RSBSA record and original Valid ID.'
                : 'RSBSA and Valid ID details match.';
        comparisonDetails.replaceChildren(...[...mismatches, ...missing].map(message => {
            const item = document.createElement('li');
            item.textContent = message;
            return item;
        }));
        reviewLabel.hidden = !needsReview;
        save.disabled = hasMismatch || (needsReview && !reviewed.checked);
    }

    reviewed.addEventListener('change', () => compareSources());

    lookup.form.addEventListener('submit', event => {
        if (save.disabled) {
            event.preventDefault();
            return;
        }

        if (pendingLookup || runningScans) {
            event.preventDefault();
            (pendingLookup ? registryStatus : ocrStatus).textContent = 'Wait for the lookup or ID scan to finish before saving.';
        }
    });

    async function readNationalId() {
        const file = idInput.files[0];
        if (!file) {
            ocrStatus.textContent = 'Choose a National ID image first.';
            return;
        }

        runningScans++;
        compareSources(true);
        ocr.disabled = true;
        ocrStatus.textContent = 'Reading National ID…';
        const body = new FormData();
        body.append('valid_id', file);

        try {
            const response = await fetch(ocr.dataset.nationalIdOcr, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': ocr.form.elements._token.value,
                },
                body,
            });
            const result = await response.json();

            if (idInput.files[0] !== file) {
                ocrStatus.textContent = 'The file changed. Read the selected ID again.';
                return;
            }

            if (!response.ok) {
                ocrStatus.textContent = result.message || 'Enter the details manually.';
                return;
            }

            releaseFields(idFields);
            idDetails = {name: result.full_name, full_name: result.full_name, birthdate: result.birthdate};
            fillFromId();

            ocrStatus.textContent = result.full_name || result.birthdate
                ? 'Details read from the ID are locked. Replace the image if the scan is incorrect.'
                : 'No name or birthdate was read. Try a clearer photo or enter the details manually.';
        } catch {
            ocrStatus.textContent = 'The ID could not be read. Enter the details manually.';
        } finally {
            runningScans--;
            ocr.disabled = runningScans > 0;
            compareSources();
        }
    }

    ocr.addEventListener('click', readNationalId);
    idInput.addEventListener('change', () => {
        releaseFields(idFields);
        idDetails = {};
        compareSources(true);
        const file = idInput.files[0];
        if (file && /\.(jpe?g|png)$/i.test(file.name)) readNationalId();
    });


    const membershipCheckbox = document.getElementById('association');
    const associationContainer = document.getElementById('association-container');
    const associationSelect = document.getElementById('farmer_association');

    function toggleAssociationField() {
        const isMember = membershipCheckbox.checked;

        associationContainer.style.display = isMember ? '' : 'none';
        associationSelect.disabled = !isMember;
        associationSelect.required = isMember;
    }

    membershipCheckbox.addEventListener('change', toggleAssociationField);

    toggleAssociationField();
    if (registryNumber.value.trim()) lookupFarmer();
});
</script>
@include('partials.farmer-address-autofill')
@endsection