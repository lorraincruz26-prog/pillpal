@extends('layouts.admin.app')

@section('title', 'Logs / Reminders')

@push('styles')
<style>
.card-box {
    background: rgba(255,255,255,0.95);
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    margin-top: 20px;
}
.table th, .table td {
    color:black;
    vertical-align: middle;
}
.table-responsive {
    overflow-x: auto;
}
.status-badge {
    padding: 6px 10px;
    font-size: 0.8rem;
    border-radius: 10px;
}
@media (max-width: 768px) {
    .card-box {
        padding: 15px;
    }
    .table th, .table td {
        font-size: 0.9rem;
        padding: 6px 8px;
    }
}
</style>
@endpush

@section('content')
<div class="container">
    <div class="card-box">
        <h3><i class="fa-solid fa-bell me-2"></i> Logs / Reminders</h3>
        <p class="mb-4">System-wide medicine reminder logs and status tracking.</p>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle text-center">
                <thead class="table-primary">
                    <tr>
                        <th><i class="fa-solid fa-user"></i> User</th>
                        <th><i class="fa-solid fa-pills"></i> Medicine</th>
                        <th><i class="fa-solid fa-capsules"></i> Dosage</th>
                        <th><i class="fa-solid fa-clock"></i> Frequency</th>
                        <th><i class="fa-solid fa-tag"></i> Category</th>
                        <th><i class="fa-solid fa-clock"></i> Intake Time</th>
                        <th><i class="fa-solid fa-check-circle"></i> Status</th>
                        <th><i class="fa-solid fa-calendar-days"></i> Created</th>
                        <th><i class="fa-solid fa-calendar-check"></i> Updated</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->medicine->user->name }}</td>
                            <td>{{ $log->medicine->medicineList->name }}</td>
                            <td>{{ $log->medicine->dosage }}</td>
                            <td>{{ $log->medicine->frequency }}</td>
                            <td>{{ $log->medicine->medicineList->category->category_name }}</td>
                            <td>{{ \Carbon\Carbon::parse($log->intake_time)->format('H:i') }}</td>
                            <td>
                                @if ($log->status === "Taken")
                                    <span class="badge bg-success status-badge">
                                        <i class="fa-solid fa-check me-1"></i> Taken
                                    </span>
                                @elseif ($log->status === "Missed")
                                    <span class="badge bg-danger status-badge">
                                        <i class="fa-solid fa-xmark me-1"></i> Missed
                                    </span>
                                @else
                                    <span class="badge bg-warning text-dark status-badge">
                                        <i class="fa-solid fa-hourglass-half me-1"></i> Pending
                                    </span>
                                @endif
                            </td>
                            <td>{{ $log->created_at->format('M d, Y H:i') }}</td>
                            <td>
                                @if ($log->updated_at && $log->updated_at != $log->created_at)
                                    {{ $log->updated_at->format('M d, Y H:i') }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center">No medicine logs found in the system.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->count() > 0)
            <div class="mt-3">
                <small class="text-muted">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    Showing {{ $logs->count() }} log{{ $logs->count() > 1 ? 's' : '' }} from the system
                </small>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
// Add some interactive animations
document.addEventListener('DOMContentLoaded', function() {
    // Animate the card on load
    const cardBox = document.querySelector('.card-box');
    cardBox.style.opacity = '0';
    cardBox.style.transform = 'translateY(20px)';

    setTimeout(() => {
        cardBox.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        cardBox.style.opacity = '1';
        cardBox.style.transform = 'translateY(0)';
    }, 100);

    // Add hover effects to table rows
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'rgba(0, 123, 255, 0.1)';
            this.style.transform = 'scale(1.01)';
            this.style.transition = 'all 0.2s ease';
        });

        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
            this.style.transform = 'scale(1)';
        });
    });

    // Auto-refresh functionality (optional)
    let autoRefreshInterval;
    const enableAutoRefresh = false; // Set to true to enable auto-refresh

    if (enableAutoRefresh) {
        autoRefreshInterval = setInterval(() => {
            // You could add AJAX refresh here if needed
            console.log('Auto-refresh would happen here');
        }, 30000); // Refresh every 30 seconds
    }

    // Clean up on page unload
    window.addEventListener('beforeunload', function() {
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
        }
    });
});
</script>
@endpush
