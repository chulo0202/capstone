@extends('layouts.admin')

@section('page-title', 'Create Schedule')
@section('page-subtitle', 'Choose what you want to schedule')

@section('main')
<a href="{{ route('admin.distribution-batches.index') }}" class="btn btn-fams-back mb-3"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Schedules</a>
<div class="row g-3">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <i class="bi bi-box-seam text-success fs-3 mb-2" aria-hidden="true"></i>
                <h2 class="h5">Distribution</h2>
                <p class="text-muted">Schedule a distribution for Seed Subsidies or Fertilizer Subsidies.</p>
                <a class="btn btn-fams" href="{{ route('admin.distribution-batches.create') }}">Create Distribution</a>
            </div>
        </div>
    </div>
</div>
@endsection
