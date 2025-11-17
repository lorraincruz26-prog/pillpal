@extends('layouts.admin.app')

@section('title', 'Medicine Schedule - ' . $medicine->medicineList->name)

@push('head')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@push('styles')
<style>
.card-box {
    background: rgba(255,255,255,0.95);
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    margin-top: 20px;
}

.card-box h3, .card-box h4 {
    color: #010203ff;
    font-weight: bold;
}

.table {
    border-radius: 12px;
    overflow: hidden;
}

.table thead {
    background: linear-gradient(90deg, #0056b3, #00aaff);
    color: #fff;
}

.table tbody tr:hover {
    background-color: #f1f7ff;
    transition: 0.3s;
}

.badge {
    padding: 6px 10px;
    font-size: 0.8rem;
    border-radius: 10px;
}

.btn-sm {
    padding: 4px 8px;
    font-size: 0.85rem;
}

.btn-taken {
    background: #28a745;
    border: none;
    color: white;
}

.btn-taken:hover {
    background: #218838;
}

.btn-missed {
    background: #dc3545;
    border: none;
    color: white;
}

.btn-missed:hover {
    background: #c82333;
}

.btn-pending {
    background: #ffc107;
    border: none;
    color: black;
}

.btn-pending:hover {
    background: #e0a800;
}

.status-pending { background: #ffc107; color: black; }
.status-taken { background: #28a745; color: white; }
.status-missed { background: #dc3545; color: white; }

/* Responsive table scroll */
.table-responsive {
    overflow-x: auto;
}

.table-responsive::-webkit-scrollbar {
    height: 8px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #0056b3;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.audit-card {
    background: rgba(248,249,250,0.8);
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 10px;
}

.audit-card small {
    color: #6c757d;
}

/* Time Taken column styling */
.time-taken-column {
    min-width: 120px;
}

/* Search and filter form styling */
.form-label {
    font-weight: 600;
    color: #333;
    margin-bottom: 0.5rem;
}

.form-control:focus, .form-select:focus {
    border-color: #0056b3;
    box-shadow: 0 0 0 0.2rem rgba(0, 86, 179, 0.25);
}

.badge.bg-info {
    background-color: #17a2b8 !important;
    font-weight: 500;
}

.badge.bg-info a {
    cursor: pointer;
    font-weight: bold;
    font-size: 1.2rem;
    line-height: 1;
}

.badge.bg-info a:hover {
    opacity: 0.8;
}

/* Adjust table font on small screens */
@media (max-width: 768px) {
    .table th, .table td {
        font-size: 0.85rem;
        padding: 6px 8px;
    }
    .btn-sm {
        padding: 2px 6px;
        font-size: 0.8rem;
    }
    .time-taken-column {
        min-width: 100px;
        font-size: 0.8rem;
    }
    
    /* Stack form elements on mobile */
    .row.g-3 .col-md-3,
    .row.g-3 .col-md-4,
    .row.g-3 .col-md-8 {
        width: 100%;
    }
}
</style>
@endpush

@section('content')
<div class="container">
    <!-- Medicine Info Header -->
    <div class="card-box">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h3><i class="fa-solid fa-calendar-days me-2"></i>{{ $medicine->medicineList->name }} Schedule</h3>
                <p class="mb-1"><strong>Patient:</strong> {{ $medicine->user->name }} ({{ $medicine->user->email }})</p>
                <p class="mb-1"><strong>Dosage:</strong> {{ $medicine->dosage }}</p>
                <p class="mb-1"><strong>Frequency:</strong> {{ $medicine->frequency }}</p>
                <p class="mb-1"><strong>Category:</strong> {{ $medicine->medicineList->category->category_name }}</p>
                <p class="mb-1"><strong>Period:</strong> {{ $medicine->start_date->format('M d, Y') }} to {{ $medicine->end_date ? $medicine->end_date->format('M d, Y') : 'Ongoing' }}</p>
                @if($medicine->notes)
                    <p class="mb-0"><strong>Notes:</strong> {{ $medicine->notes }}</p>
                @endif
            </div>
            <div class="text-end">
                <a href="{{ route('admin.patients.medicines', $medicine->user) }}" class="btn btn-outline-primary btn-sm mb-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Medicines
                </a>
                <br>
                <small class="text-muted">{{ $medicine->medicineTimes->count() }} scheduled intakes</small>
            </div>
        </div>
    </div>

    <!-- Medicine Schedule Table -->
    <div class="card-box">
        <h4><i class="fa-solid fa-clock me-2"></i>Daily Intake Schedule</h4>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                <i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Search and Filter Form -->
        <form method="GET" action="{{ route('admin.patients.medicines.schedule', $medicine) }}" class="row g-3 align-items-end mb-4">
            <div class="col-md-3">
                <label for="status_filter" class="form-label"><i class="fa-solid fa-filter me-1"></i> Filter by Status</label>
                <select class="form-select" id="status_filter" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="taken" {{ request('status') == 'taken' ? 'selected' : '' }}>Taken</option>
                    <option value="missed" {{ request('status') == 'missed' ? 'selected' : '' }}>Missed</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="date_from" class="form-label"><i class="fa-solid fa-calendar me-1"></i> From Date</label>
                <input type="date" class="form-control" id="date_from" name="date_from" value="{{ request('date_from') }}">
            </div>
            
            <div class="col-md-3">
                <label for="date_to" class="form-label"><i class="fa-solid fa-calendar me-1"></i> To Date</label>
                <input type="date" class="form-control" id="date_to" name="date_to" value="{{ request('date_to') }}">
            </div>
            
            <div class="col-md-3">
                <label for="sort" class="form-label"><i class="fa-solid fa-sort me-1"></i> Sort By</label>
                <select class="form-select" id="sort" name="sort">
                    <option value="">Date (Oldest First)</option>
                    <option value="date_desc" {{ request('sort') == 'date_desc' ? 'selected' : '' }}>Date (Newest First)</option>
                    <option value="time_asc" {{ request('sort') == 'time_asc' ? 'selected' : '' }}>Time (Earliest First)</option>
                    <option value="time_desc" {{ request('sort') == 'time_desc' ? 'selected' : '' }}>Time (Latest First)</option>
                </select>
            </div>
            
            <div class="col-md-8">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fa-solid fa-search me-1"></i> Apply Filters
                </button>
                @if(request('status') || request('date_from') || request('date_to') || request('sort'))
                <a href="{{ route('admin.patients.medicines.schedule', $medicine) }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-times me-1"></i> Clear All
                </a>
                @endif
            </div>
            
            <div class="col-md-4 text-end">
                @php
                    // Calculate filtered count for display
                    $previewFilteredTimes = $medicine->medicineTimes;
                    
                    if (request('status')) {
                        $previewFilteredTimes = $previewFilteredTimes->filter(function($time) {
                            return strtolower($time->status) === strtolower(request('status'));
                        });
                    }
                    
                    if (request('date_from')) {
                        $dateFrom = \Carbon\Carbon::parse(request('date_from'))->startOfDay();
                        $previewFilteredTimes = $previewFilteredTimes->filter(function($time) use ($dateFrom) {
                            return $time->intake_time >= $dateFrom;
                        });
                    }
                    
                    if (request('date_to')) {
                        $dateTo = \Carbon\Carbon::parse(request('date_to'))->endOfDay();
                        $previewFilteredTimes = $previewFilteredTimes->filter(function($time) use ($dateTo) {
                            return $time->intake_time <= $dateTo;
                        });
                    }
                @endphp
                <small class="text-muted">
                    <i class="fa-solid fa-list me-1"></i>
                    Showing <strong>{{ $previewFilteredTimes->count() }}</strong> intake(s)
                    @if(request('status') || request('date_from') || request('date_to'))
                        of {{ $medicine->medicineTimes->count() }} total
                    @endif
                </small>
            </div>
        </form>

        <!-- Active Filters Display -->
        @if(request('status') || request('date_from') || request('date_to') || request('sort'))
        <div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
            <span class="text-muted"><i class="fa-solid fa-filter me-1"></i> Active filters:</span>
            
            @if(request('status'))
            <span class="badge bg-info">
                Status: {{ ucfirst(request('status')) }}
                <a href="{{ route('admin.patients.medicines.schedule', array_merge(['medicine' => $medicine->id], array_diff_key(request()->all(), ['status' => '']))) }}" 
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
            
            @if(request('date_from'))
            <span class="badge bg-info">
                From: {{ \Carbon\Carbon::parse(request('date_from'))->format('M d, Y') }}
                <a href="{{ route('admin.patients.medicines.schedule', array_merge(['medicine' => $medicine->id], array_diff_key(request()->all(), ['date_from' => '']))) }}" 
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
            
            @if(request('date_to'))
            <span class="badge bg-info">
                To: {{ \Carbon\Carbon::parse(request('date_to'))->format('M d, Y') }}
                <a href="{{ route('admin.patients.medicines.schedule', array_merge(['medicine' => $medicine->id], array_diff_key(request()->all(), ['date_to' => '']))) }}" 
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
            
            @if(request('sort'))
            <span class="badge bg-info">
                Sort: {{ str_replace('_', ' ', ucwords(request('sort'))) }}
                <a href="{{ route('admin.patients.medicines.schedule', array_merge(['medicine' => $medicine->id], array_diff_key(request()->all(), ['sort' => '']))) }}" 
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
        </div>
        @endif

        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
                <thead class="table-primary">
                    <tr>
                        <th><i class="fa-solid fa-calendar-day"></i> Date</th>
                        <th><i class="fa-solid fa-clock"></i> Time</th>
                        <th><i class="fa-solid fa-info-circle"></i> Status</th>
                        <th class="time-taken-column"><i class="fa-solid fa-check-circle"></i> Time Taken</th>
                        <th width="200"><i class="fa-solid fa-gear"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $filteredTimes = $medicine->medicineTimes;
                        
                        // Filter by status
                        if (request('status')) {
                            $filteredTimes = $filteredTimes->filter(function($time) {
                                return strtolower($time->status) === strtolower(request('status'));
                            });
                        }
                        
                        // Filter by date range
                        if (request('date_from')) {
                            $dateFrom = \Carbon\Carbon::parse(request('date_from'))->startOfDay();
                            $filteredTimes = $filteredTimes->filter(function($time) use ($dateFrom) {
                                return $time->intake_time >= $dateFrom;
                            });
                        }
                        
                        if (request('date_to')) {
                            $dateTo = \Carbon\Carbon::parse(request('date_to'))->endOfDay();
                            $filteredTimes = $filteredTimes->filter(function($time) use ($dateTo) {
                                return $time->intake_time <= $dateTo;
                            });
                        }
                        
                        // Sort
                        if (request('sort') === 'date_desc') {
                            $filteredTimes = $filteredTimes->sortByDesc('intake_time');
                        } elseif (request('sort') === 'time_asc') {
                            $filteredTimes = $filteredTimes->sortBy(function($time) {
                                return $time->intake_time->format('H:i');
                            });
                        } elseif (request('sort') === 'time_desc') {
                            $filteredTimes = $filteredTimes->sortByDesc(function($time) {
                                return $time->intake_time->format('H:i');
                            });
                        } else {
                            // Default: date ascending (oldest first)
                            $filteredTimes = $filteredTimes->sortBy('intake_time');
                        }
                    @endphp
                    
                    @forelse ($filteredTimes as $medicineTime)
                        <tr>
                            <td>{{ $medicineTime->intake_time->format('M d, Y') }}</td>
                            <td>{{ $medicineTime->intake_time->format('h:i A') }}</td>
                            <td>
                                <span class="status-badge status-{{ $medicineTime->status }}">
                                    {{ ucfirst($medicineTime->status) }}
                                </span>
                            </td>
                            <td class="time-taken-column">
                                @if($medicineTime->status === 'Taken' && $medicineTime->time_taken)
                                    <small class="text-success">
                                        <i class="fa-solid fa-check-circle me-1"></i>
                                        {{ $medicineTime->time_taken->format('M d, Y h:i A') }}
                                    </small>
                                @elseif($medicineTime->status === 'Missed')
                                    <small class="text-muted">
                                        <i class="fa-solid fa-times-circle me-1"></i>
                                        Not taken
                                    </small>
                                @else
                                    <small class="text-muted">
                                        <i class="fa-solid fa-clock me-1"></i>
                                        Pending
                                    </small>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    @if($medicineTime->status !== 'Taken')
                                        <button type="button" class="btn btn-sm btn-taken update-time-status-btn"
                                                data-medicine-time-id="{{ $medicineTime->id }}"
                                                data-status="taken"
                                                title="Mark as Taken">
                                            <i class="fa-solid fa-check"></i> Taken
                                        </button>
                                    @endif
                                    @if($medicineTime->status !== 'Missed')
                                        <button type="button" class="btn btn-sm btn-missed update-time-status-btn"
                                                data-medicine-time-id="{{ $medicineTime->id }}"
                                                data-status="missed"
                                                title="Mark as Missed">
                                            <i class="fa-solid fa-times"></i> Missed
                                        </button>
                                    @endif
                                    @if($medicineTime->status !== 'Pending')
                                        <button type="button" class="btn btn-sm btn-pending update-time-status-btn"
                                                data-medicine-time-id="{{ $medicineTime->id }}"
                                                data-status="pending"
                                                title="Mark as Pending">
                                            <i class="fa-solid fa-clock"></i> Pending
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">
                                <i class="fa-solid fa-calendar-xmark fa-2x text-muted mb-2"></i>
                                <p class="text-muted">
                                    @if(request('status') || request('date_from') || request('date_to') || request('sort'))
                                        No intake schedules found matching your filter criteria.
                                        <br>
                                        <a href="{{ route('admin.patients.medicines.schedule', $medicine) }}" class="btn btn-sm btn-outline-primary mt-2">
                                            <i class="fa-solid fa-times me-1"></i> Clear Filters
                                        </a>
                                    @else
                                        No intake schedules found for this medicine.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($medicine->medicineTimes->count() > 0)
        <div class="mt-3">
            <div class="row text-center">
                <div class="col-md-4">
                    <span class="badge bg-success me-2">
                        {{ $filteredTimes->filter(function($t) { return strtolower($t->status) === 'taken'; })->count() }}
                    </span>
                    <small class="text-muted">Taken</small>
                </div>
                <div class="col-md-4">
                    <span class="badge bg-danger me-2">
                        {{ $filteredTimes->filter(function($t) { return strtolower($t->status) === 'missed'; })->count() }}
                    </span>
                    <small class="text-muted">Missed</small>
                </div>
                <div class="col-md-4">
                    <span class="badge bg-warning me-2">
                        {{ $filteredTimes->filter(function($t) { return strtolower($t->status) === 'pending'; })->count() }}
                    </span>
                    <small class="text-muted">Pending</small>
                </div>
            </div>
            @if(request('status') || request('date_from') || request('date_to') || request('sort'))
            <div class="text-center mt-2">
                <small class="text-muted fst-italic">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    Statistics shown for filtered results ({{ $filteredTimes->count() }} of {{ $medicine->medicineTimes->count() }} total intakes)
                </small>
            </div>
            @endif
        </div>
        @endif
    </div>

    <!-- Audit Trail -->
    <div class="card-box">
        <h4><i class="fa-solid fa-history me-2"></i>Audit Trail</h4>
        <p class="text-muted">Recent administrative actions for this medicine</p>

        @if($auditLogs->count() > 0)
            <div style="max-height: 400px; overflow-y: auto;">
                @foreach($auditLogs as $log)
                    <div class="audit-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong>{{ $log->action }}</strong>
                                <br>
                                <small>{{ $log->description }}</small>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">
                                    {{ $log->admin->name ?? 'System' }}<br>
                                    {{ $log->created_at->format('M d, Y H:i') }}
                                </small>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-4">
                <i class="fa-solid fa-file-alt fa-2x text-muted mb-2"></i>
                <p class="text-muted">No audit logs available for this medicine.</p>
            </div>
        @endif
    </div>
</div>

<!-- Visual Alert Container -->
<div id="alertContainer"></div>
@endsection

@push('scripts')
<script>
// Visual Alert Functions
function showAlert(message, type = 'success') {
    const alertContainer = document.getElementById('alertContainer');

    // Remove any existing alerts
    const existingAlerts = alertContainer.querySelectorAll('.alert-popup');
    existingAlerts.forEach(alert => alert.remove());

    // Create new alert
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert-popup ${type}`;
    alertDiv.innerHTML = `
        <i class="fa-solid ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i>
        ${message}
    `;

    alertContainer.appendChild(alertDiv);

    // Show the alert
    setTimeout(() => {
        alertDiv.style.display = 'block';
    }, 10);

    // Auto-hide after 3 seconds
    setTimeout(() => {
        alertDiv.style.animation = 'fadeOut 0.3s ease-out forwards';
        setTimeout(() => {
            alertDiv.remove();
        }, 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit form on filter/sort change
    const statusFilter = document.getElementById('status_filter');
    const sortSelect = document.getElementById('sort');
    const dateFrom = document.getElementById('date_from');
    const dateTo = document.getElementById('date_to');
    const filterForm = statusFilter ? statusFilter.closest('form') : null;
    
    if (statusFilter && filterForm) {
        statusFilter.addEventListener('change', function() {
            filterForm.submit();
        });
    }
    
    if (sortSelect && filterForm) {
        sortSelect.addEventListener('change', function() {
            filterForm.submit();
        });
    }
    
    // Auto-submit on date change
    if (dateFrom && filterForm) {
        dateFrom.addEventListener('change', function() {
            // Only auto-submit if both dates are selected or clearing a date
            if (this.value === '' || (dateTo && dateTo.value)) {
                filterForm.submit();
            }
        });
    }
    
    if (dateTo && filterForm) {
        dateTo.addEventListener('change', function() {
            // Only auto-submit if both dates are selected or clearing a date
            if (this.value === '' || (dateFrom && dateFrom.value)) {
                filterForm.submit();
            }
        });
    }
    
    // Handle medicine time status update buttons
    document.querySelectorAll('.update-time-status-btn').forEach(button => {
        button.addEventListener('click', function() {
            const medicineTimeId = this.getAttribute('data-medicine-time-id');
            const status = this.getAttribute('data-status');
            const buttonElement = this;

            // Disable button during request
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

            // Capitalize status for backend compatibility
            const capitalizedStatus = status.charAt(0).toUpperCase() + status.slice(1);

            // Send AJAX request
            fetch(`/admin/patients/medicines/${medicineTimeId}/update-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    status: capitalizedStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Status updated successfully!', 'success');

                    // Update the status badge in the table
                    const row = buttonElement.closest('tr');
                    const statusCell = row.querySelector('td:nth-child(3)'); // Status column
                    const statusBadge = statusCell.querySelector('.status-badge');

                    // Update badge text and class
                    statusBadge.textContent = capitalizedStatus;
                    statusBadge.className = `status-badge status-${status.toLowerCase()}`;

                    // Immediately update the Time Taken column based on status
                    const timeTakenCell = row.querySelector('td:nth-child(4)'); // Time Taken column (4th column)
                    const currentTime = new Date();

                    if (timeTakenCell) { // Make sure the cell exists
                        if (status === 'taken') {
                            // Format the current time to match the backend format (M d, Y h:i A)
                            const month = currentTime.toLocaleString('en-US', { month: 'short' });
                            const day = currentTime.getDate();
                            const year = currentTime.getFullYear();
                            const time = currentTime.toLocaleString('en-US', {
                                hour: 'numeric',
                                minute: '2-digit',
                                hour12: true
                            });
                            const formattedTime = `${month} ${day}, ${year} ${time}`;

                            timeTakenCell.innerHTML = `
                                <small class="text-success">
                                    <i class="fa-solid fa-check-circle me-1"></i>
                                    ${formattedTime}
                                </small>
                            `;
                        } else if (status === 'missed') {
                            timeTakenCell.innerHTML = `
                                <small class="text-muted">
                                    <i class="fa-solid fa-times-circle me-1"></i>
                                    Not taken
                                </small>
                            `;
                        } else {
                            timeTakenCell.innerHTML = `
                                <small class="text-muted">
                                    <i class="fa-solid fa-clock me-1"></i>
                                    Pending
                                </small>
                            `;
                        }
                    }

                    // Reload the page to update button visibility and counts (but now with immediate UI feedback)
                    setTimeout(() => {
                        location.reload();
                    }, 1000);

                } else {
                    showAlert('Failed to update status. Please try again.', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'error');
            })
            .finally(() => {
                // Re-enable button
                buttonElement.disabled = false;
                const icon = status === 'taken' ? 'fa-check' :
                           status === 'missed' ? 'fa-times' : 'fa-clock';
                const text = status.charAt(0).toUpperCase() + status.slice(1);
                buttonElement.innerHTML = `<i class="fa-solid ${icon}"></i> ${text}`;
            });
        });
    });
});
</script>
@endpush
