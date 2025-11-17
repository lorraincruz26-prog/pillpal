@extends('layouts.admin.app')

@section('title', 'Medicine Details')

@push('styles')
<style>
.card-box {
    background: rgba(255,255,255,0.95);
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    margin-top: 20px;
}

.card-box h3 {
    color: #010203ff;
    font-weight: bold;
}

.detail-card {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
}

.detail-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 5px;
}

.detail-value {
    color: #212529;
    font-size: 1.1rem;
}

.badge {
    font-size: 0.9rem;
    padding: 6px 12px;
}

.usage-card {
    background: linear-gradient(135deg, #e3f2fd, #f3e5f5);
    border: 1px solid #bbdefb;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
}

.user-list {
    max-height: 300px;
    overflow-y: auto;
}

.user-item {
    background: white;
    border-radius: 8px;
    padding: 10px 15px;
    margin-bottom: 8px;
    border: 1px solid #e9ecef;
    transition: all 0.2s ease;
}

.user-item:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transform: translateY(-1px);
}

.btn-primary {
    background: linear-gradient(90deg, #0056b3, #00aaff);
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
}

.btn-primary:hover {
    background: linear-gradient(90deg, #003d80, #0088dd);
}

.btn-secondary {
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
}

.btn-warning {
    background: #ffc107;
    border: none;
    color: black;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
}

.btn-warning:hover {
    background: #e0a800;
}

.btn-danger {
    background: #dc3545;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
}

.btn-danger:hover {
    background: #a71d2a;
}
</style>
@endpush

@section('content')
<div class="container">
    <div class="card-box">
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h3 class="mb-1"><i class="fa-solid fa-pills me-2"></i> Medicine Details</h3>
                <p class="text-muted mb-0">Comprehensive information about this medicine</p>
            </div>
            <div>
                <a href="{{ route('admin.medicine-list.edit', $medicineList) }}" class="btn btn-warning me-2">
                    <i class="fa-solid fa-pen me-1"></i> Edit
                </a>
                <a href="{{ route('admin.medicine-list.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to List
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-exclamation-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Basic Information -->
        <div class="detail-card">
            <h5 class="mb-3"><i class="fa-solid fa-info-circle me-2"></i> Basic Information</h5>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <div class="detail-label">Medicine Name</div>
                        <div class="detail-value">{{ $medicineList->name }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="detail-label">Category</div>
                        <div class="detail-value">
                            <span class="badge bg-info">{{ $medicineList->category->category_name }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <div class="detail-label">Created Date</div>
                        <div class="detail-value">{{ $medicineList->created_at->format('F d, Y \a\t H:i') }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="detail-label">Last Updated</div>
                        <div class="detail-value">
                            {{ $medicineList->updated_at->format('F d, Y \a\t H:i') }}
                            @if($medicineList->updated_at->ne($medicineList->created_at))
                                <small class="text-muted">(Modified)</small>
                            @else
                                <small class="text-muted">(Never modified)</small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @if($medicineList->description)
                <div class="mt-3">
                    <div class="detail-label">Description</div>
                    <div class="detail-value">{{ $medicineList->description }}</div>
                </div>
            @endif
        </div>

        <!-- Usage Statistics -->
        <div class="detail-card">
            <h5 class="mb-3"><i class="fa-solid fa-chart-bar me-2"></i> Usage Statistics</h5>
            <div class="row">
                <div class="col-md-3">
                    <div class="text-center">
                        <div class="h4 text-primary">{{ $medicineList->getUsageCount() }}</div>
                        <div class="text-muted">Total Users</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        @if($medicineList->isInUse())
                            <div class="h4 text-success">
                                <i class="fa-solid fa-check-circle"></i>
                            </div>
                            <div class="text-muted">In Use</div>
                        @else
                            <div class="h4 text-secondary">
                                <i class="fa-solid fa-minus-circle"></i>
                            </div>
                            <div class="text-muted">Not Used</div>
                        @endif
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <div class="h4 text-info">{{ $medicineList->medicines()->sum('frequency') ?: 0 }}</div>
                        <div class="text-muted">Total Daily Doses</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <div class="h4 text-warning">
                            {{ $medicineList->medicines()->whereHas('medicineTimes', function($q) {
                                $q->where('status', 'Pending');
                            })->count() }}
                        </div>
                        <div class="text-muted">Pending Reminders</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Usage Details -->
        @if($medicineList->isInUse())
            <div class="usage-card">
                <h5 class="mb-3"><i class="fa-solid fa-users me-2"></i> Users Using This Medicine</h5>
                <p class="text-muted mb-3">The following users have this medicine in their personal medicine lists:</p>

                <div class="user-list">
                    @foreach($medicineList->getUsingUsers() as $user)
                        <div class="user-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>{{ $user->name }}</strong>
                                    <br>
                                    <small class="text-muted">{{ $user->email }}</small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-primary">
                                        {{ $user->medicines()->where('medicine_id', $medicineList->id)->first()->frequency ?? 0 }}x daily
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fa-solid fa-info-circle me-1"></i>
                        Total: {{ $medicineList->getUsageCount() }} user{{ $medicineList->getUsageCount() > 1 ? 's' : '' }}
                        using this medicine across the system.
                    </small>
                </div>
            </div>
        @else
            <div class="detail-card">
                <div class="text-center py-4">
                    <i class="fa-solid fa-minus-circle fa-2x text-secondary mb-3"></i>
                    <h6 class="text-muted">No Active Usage</h6>
                    <p class="text-muted mb-0">This medicine is not currently used by any users in the system.</p>
                </div>
            </div>
        @endif

        <!-- Action Buttons -->
        <div class="d-flex justify-content-center gap-3 mt-4">
            <a href="{{ route('admin.medicine-list.edit', $medicineList) }}" class="btn btn-primary">
                <i class="fa-solid fa-pen me-1"></i> Edit Medicine
            </a>

            @if(!$medicineList->isInUse())
                <form method="POST" action="{{ route('admin.medicine-list.destroy', $medicineList) }}"
                      onsubmit="return confirm('Are you sure you want to move this medicine to trash? This action can be undone.')"
                      class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="fa-solid fa-trash me-1"></i> Move to Trash
                    </button>
                </form>
            @else
                <button type="button" class="btn btn-danger" disabled
                        data-bs-toggle="tooltip" data-bs-placement="top"
                        title="Cannot delete: Medicine is in use by {{ $medicineList->getUsageCount() }} user(s)">
                    <i class="fa-solid fa-trash me-1"></i> Cannot Delete
                </button>
            @endif

            <a href="{{ route('admin.medicine-list.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to List
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
});
</script>
@endpush
