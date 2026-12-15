@extends('layouts.admin')

@section('page-title', 'Schedules')
@section('page-subtitle', 'Manage benefit distribution schedules')

@section('main')
<div class="d-flex flex-wrap gap-2 justify-content-end mb-3">
    <a class="btn btn-outline-secondary" href="{{ route('admin.distributions.index') }}">Distribution Logs</a>
    <a class="btn btn-fams" href="{{ route('admin.distribution-batches.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create Schedule</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th scope="col">Schedule</th><th scope="col">Program</th><th scope="col">Date</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($schedules as $schedule)
                    <tr>
                        <td><a class="fw-semibold" href="{{ route('admin.distribution-batches.show', $schedule->id) }}">{{ $schedule->title }}</a></td>
                        <td>{{ $schedule->program }}<div class="small text-muted">{{ $schedule->detail }}</div></td>
                        <td>{{ \Illuminate\Support\Carbon::parse($schedule->scheduled_date)->format('M j, Y') }}</td>
                        <td><span class="badge {{ $schedule->status === 'published' ? 'text-bg-success' : 'text-bg-light' }}">{{ ucfirst($schedule->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No schedules to display.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($schedules->hasPages())
        <div class="card-footer">{{ $schedules->links() }}</div>
    @endif
</div>
@endsection
