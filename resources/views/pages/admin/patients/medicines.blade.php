@extends('layouts.admin.app')

@section('title', 'Manage Medicines - ' . $user->name)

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

.card-box h3 {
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

.btn-edit {
    background:#ffc107;
    border:none;
    color:black;
}
.btn-edit:hover {
    background:#e0a800;
    color:white;
}
.btn-delete {
    background:#dc3545;
    border:none;
    color:white;
}
.btn-delete:hover {
    background:#a71d2a;
}
.btn-history {
    background:#17a2b8;
    border:none;
    color:white;
}
.btn-history:hover {
    background:#138496;
}
.btn-status {
    padding: 2px 6px;
    font-size: 0.75rem;
}
.modal {
    z-index: 1060 !important;
}
.modal-backdrop {
    z-index: 1050 !important;
}
.alert-card {
    background: white;
    border: 1px solid rgba(220,53,69,0.3);
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 20px;
}
.status-badge {
    padding: 3px 8px;
    font-size: 0.75rem;
    border-radius: 12px;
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

/* Visual Alert Styles */
.alert-popup {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    min-width: 300px;
    max-width: 400px;
    padding: 15px 20px;
    border-radius: 10px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
    display: none;
    font-weight: 500;
    border: none;
    animation: slideInRight 0.3s ease-out;
}

.alert-popup.success {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
}

.alert-popup.error {
    background: linear-gradient(135deg, #dc3545, #fd7e14);
    color: white;
}

.alert-popup i {
    margin-right: 10px;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes fadeOut {
    from {
        opacity: 1;
        transform: translateX(0);
    }
    to {
        opacity: 0;
        transform: translateX(100%);
    }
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
    
    /* Stack form elements on mobile */
    .row.g-3 .col-md-3,
    .row.g-3 .col-md-2 {
        width: 100%;
    }
}
</style>
@endpush

@section('content')
<!-- Visual Alert Container -->
<div id="alertContainer"></div>

<div class="container">
    <!-- Patient Info Header -->
    <div class="card-box">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h3><i class="fa-solid fa-user me-2"></i>{{ $user->name }}</h3>
                <p class="mb-0 text-muted">{{ $user->email }}</p>
            </div>
            <div class="text-end">
                <a href="{{ route('admin.patients.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Patients
                </a>
            </div>
        </div>
    </div>

    <!-- Missed Doses Alert -->
    @if($missedDoses->count() > 0)
    <div class="alert-card">
        <div class="d-flex align-items-center">
            <i class="fa-solid fa-exclamation-triangle text-danger me-2"></i>
            <div>
                <strong>Missed Doses Alert:</strong> {{ $user->name }} has {{ $missedDoses->count() }} missed dose{{ $missedDoses->count() > 1 ? 's' : '' }} in the last 7 days.
                <div class="mt-2">
                    @foreach($missedDoses as $dose)
                        <small class="text-danger">
                            • {{ $dose->medicine->medicineList->name }} - {{ $dose->intake_time->format('M d, H:i') }}
                        </small><br>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Medicines Management -->
    <div class="card-box">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4><i class="fa-solid fa-pills me-2"></i>Medicine Schedule</h4>
                <p class="mb-0 text-muted">Manage {{ $user->name }}'s medication schedule</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMedicineModal">
                <i class="fa-solid fa-plus me-1"></i> Add Medicine
            </button>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                <i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Search and Filter Form -->
        <form method="GET" action="{{ route('admin.patients.medicines', $user) }}" class="row g-3 align-items-end mb-4">
            <div class="col-md-3">
                <label for="search" class="form-label"><i class="fa-solid fa-search me-1"></i> Search Medicine</label>
                <input type="text" class="form-control" id="search" name="search" 
                       placeholder="Search by medicine name..." 
                       value="{{ request('search') }}">
            </div>
            
            <div class="col-md-2">
                <label for="category" class="form-label"><i class="fa-solid fa-tag me-1"></i> Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                            {{ ucfirst($cat->category_name) }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="status" class="form-label"><i class="fa-solid fa-filter me-1"></i> Today's Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="taken" {{ request('status') == 'taken' ? 'selected' : '' }}>Taken</option>
                    <option value="missed" {{ request('status') == 'missed' ? 'selected' : '' }}>Missed</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="sort" class="form-label"><i class="fa-solid fa-sort me-1"></i> Sort By</label>
                <select class="form-select" id="sort" name="sort">
                    <option value="">Medicine Name (A-Z)</option>
                    <option value="start_date" {{ request('sort') == 'start_date' ? 'selected' : '' }}>Start Date</option>
                    <option value="category" {{ request('sort') == 'category' ? 'selected' : '' }}>Category</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fa-solid fa-search me-1"></i> Apply
                </button>
                @if(request('search') || request('category') || request('status') || request('sort'))
                <a href="{{ route('admin.patients.medicines', $user) }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-times me-1"></i> Clear
                </a>
                @endif
            </div>
        </form>

        <!-- Active Filters Display -->
        @if(request('search') || request('category') || request('status') || request('sort'))
        <div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
            <span class="text-muted"><i class="fa-solid fa-filter me-1"></i> Active filters:</span>
            
            @if(request('search'))
            <span class="badge bg-info">
                Search: "{{ request('search') }}"
                <a href="{{ route('admin.patients.medicines', array_merge(['user' => $user->id], array_diff_key(request()->all(), ['search' => '']))) }}" 
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
            
            @if(request('category'))
            @php
                $selectedCategory = $categories->firstWhere('id', request('category'));
            @endphp
            <span class="badge bg-info">
                Category: {{ $selectedCategory ? ucfirst($selectedCategory->category_name) : 'Unknown' }}
                <a href="{{ route('admin.patients.medicines', array_merge(['user' => $user->id], array_diff_key(request()->all(), ['category' => '']))) }}" 
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
            
            @if(request('status'))
            <span class="badge bg-info">
                Status: {{ ucfirst(request('status')) }}
                <a href="{{ route('admin.patients.medicines', array_merge(['user' => $user->id], array_diff_key(request()->all(), ['status' => '']))) }}" 
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
            
            @if(request('sort'))
            <span class="badge bg-info">
                Sort: {{ str_replace('_', ' ', ucwords(request('sort'))) }}
                <a href="{{ route('admin.patients.medicines', array_merge(['user' => $user->id], array_diff_key(request()->all(), ['sort' => '']))) }}" 
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
        </div>
        @endif

        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
                <thead class="table-primary">
                    <tr>
                        <th><i class="fa-solid fa-pills"></i> Medicine Name</th>
                        <th><i class="fa-solid fa-capsules"></i> Dosage</th>
                        <th><i class="fa-solid fa-clock"></i> Frequency</th>
                    
                        <th><i class="fa-solid fa-calendar-days"></i> Start Date</th>
                        <th><i class="fa-solid fa-calendar-days"></i> End Date</th>
                        <th><i class="fa-solid fa-tag"></i> Category</th>
                        <th><i class="fa-solid fa-check-circle"></i> Today's Status</th>
                        <th width="220"><i class="fa-solid fa-gear"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $filteredMedicines = $medicines;
                        
                        // Filter by search
                        if (request('search')) {
                            $searchTerm = strtolower(request('search'));
                            $filteredMedicines = $filteredMedicines->filter(function($med) use ($searchTerm) {
                                return str_contains(strtolower($med->medicineList->name), $searchTerm);
                            });
                        }
                        
                        // Filter by category
                        if (request('category')) {
                            $categoryId = request('category');
                            $filteredMedicines = $filteredMedicines->filter(function($med) use ($categoryId) {
                                return $med->medicineList->category_id == $categoryId;
                            });
                        }
                        
                        // Filter by today's status
                        if (request('status')) {
                            $statusFilter = strtolower(request('status'));
                            $filteredMedicines = $filteredMedicines->filter(function($med) use ($statusFilter) {
                                $todayStatus = $med->medicineTimes()->whereDate('intake_time', today())->first();
                                if (!$todayStatus) {
                                    return $statusFilter === 'pending';
                                }
                                return strtolower($todayStatus->status) === $statusFilter;
                            });
                        }
                        
                        // Sort
                        if (request('sort') === 'start_date') {
                            $filteredMedicines = $filteredMedicines->sortBy('start_date');
                        } elseif (request('sort') === 'category') {
                            $filteredMedicines = $filteredMedicines->sortBy(function($med) {
                                return $med->medicineList->category->category_name;
                            });
                        } else {
                            // Default: sort by medicine name
                            $filteredMedicines = $filteredMedicines->sortBy(function($med) {
                                return $med->medicineList->name;
                            });
                        }
                    @endphp
                    
                    @forelse ($filteredMedicines as $medicine)
                        <tr>
                            <td class="text-start">{{ $medicine->medicineList->name }}</td>
                            <td>{{ $medicine->dosage }}</td>
                            <td>{{ $medicine->frequency }}</td>
                           
                            <td>{{ $medicine->start_date->format('M d, Y') }}</td>
                            <td>{{ $medicine->end_date ? $medicine->end_date->format('M d, Y') : '-' }}</td>
                            <td>{{ $medicine->medicineList->category->category_name }}</td>
                            <td>
                                @php
                                    $todayStatus = $medicine->medicineTimes()
                                        ->whereDate('intake_time', today())
                                        ->first();
                                @endphp
                                @if($todayStatus)
                                    <span class="status-badge status-{{ $todayStatus->status }}">
                                        {{ ucfirst($todayStatus->status) }}
                                    </span>
                                @else
                                    <span class="status-badge status-pending">Pending</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <!-- Today's Status Update Buttons -->
                                
                                    <!-- View Schedule Button -->
                                    <a href="{{ route('admin.patients.medicines.schedule', $medicine) }}" class="btn btn-sm btn-info"
                                       title="View Full Schedule">
                                        <i class="fa-solid fa-calendar-days"></i> Schedule
                                    </a>

                                    <!-- Edit Button -->
                                    <button class="btn btn-sm btn-edit" data-bs-toggle="modal" data-bs-target="#editMedicineModal"
                                            data-id="{{ $medicine->id }}"
                                            data-medicine-id="{{ $medicine->medicine_id }}"
                                            data-dosage="{{ $medicine->dosage }}"
                                            data-frequency="{{ $medicine->frequency }}"
                                            data-time="{{ \Carbon\Carbon::parse($medicine->time_of_intake)->format('H:i') }}"
                                            data-start="{{ $medicine->start_date->format('Y-m-d') }}"
                                            data-end="{{ $medicine->end_date ? $medicine->end_date->format('Y-m-d') : '' }}"
                                            data-notes="{{ $medicine->notes }}"
                                            title="Edit Medicine">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <form action="{{ route('admin.patients.medicines.destroy', $medicine) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this medicine? This action cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-delete" title="Delete Medicine">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fa-solid fa-pills fa-2x text-muted mb-2"></i>
                                <p class="text-muted">
                                    @if(request('search') || request('category') || request('status') || request('sort'))
                                        No medicines found matching your filter criteria.
                                        <br>
                                        <a href="{{ route('admin.patients.medicines', $user) }}" class="btn btn-sm btn-outline-primary mt-2">
                                            <i class="fa-solid fa-times me-1"></i> Clear Filters
                                        </a>
                                    @else
                                        No medicines assigned to this patient.
                                        <br>
                                        <small class="text-muted">Click "Add Medicine" to create their first medication schedule.</small>
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($medicines->count() > 0)
        <div class="mt-3">
            <small class="text-muted">
                <i class="fa-solid fa-info-circle me-1"></i>
                @if(request('search') || request('category') || request('status') || request('sort'))
                    Showing <strong>{{ $filteredMedicines->count() }}</strong> of {{ $medicines->count() }} medicine{{ $medicines->count() > 1 ? 's' : '' }} for {{ $user->name }}
                @else
                    Managing {{ $medicines->count() }} medicine{{ $medicines->count() > 1 ? 's' : '' }} for {{ $user->name }}
                @endif
            </small>
        </div>
        @endif
    </div>
</div>

<!-- Add Medicine Modal -->
<div class="modal fade" id="addMedicineModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content text-dark">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fa-solid fa-plus"></i> Add Medicine for {{ $user->name }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ route('admin.patients.medicines.store', $user) }}" id="addMedicineForm">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Medicine Name</label>
                            <select class="form-select" name="medicine_id" id="medicine_select" required>
                                <option value="">-- Select Medicine --</option>
                                @foreach($medicineList as $med)
                                    <option value="{{ $med->id }}">{{ $med->name }} ({{ $med->category->category_name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Description</label>
                            <div class="form-control bg-light" id="medicine_description" readonly style="min-height: 38px;">Select a medicine to view description</div>
                        </div>
                        <div class="col-md-6">
                            <label>Dosage</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="dosage" placeholder="e.g., 500" required>
                                <span class="input-group-text" id="dosage_unit">unit</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label>Frequency</label>
                            <select class="form-select" name="frequency" id="frequency_select" required>
                                <option value="">-- Select Frequency --</option>
                                <option value="1x a day">Once daily (1x a day)</option>
                                <option value="2x a day">Twice daily (2x a day)</option>
                                <option value="3x a day">Three times daily (3x a day)</option>
                                <option value="4x a day">Four times daily (4x a day)</option>
                                <option value="5x a day">Five times daily (5x a day)</option>
                                <option value="as needed">As needed</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label>Intake Times</label>
                            <div id="intake_times_container">
                                <div class="input-group mb-2">
                                    <span class="input-group-text">Time 1</span>
                                    <input type="time" class="form-control intake_time" name="intake_times[]" value="08:00" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label>Start Date</label>
                            <input type="date" class="form-control" name="start_date" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label>End Date (Optional)</label>
                            <input type="date" class="form-control" name="end_date">
                        </div>
                        <div class="col-md-12">
                            <label>Notes (Optional)</label>
                            <textarea class="form-control" name="notes" placeholder="Any notes or instructions"></textarea>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fa-solid fa-floppy-disk"></i> Add Medicine
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Medicine Modal -->
<div class="modal fade" id="editMedicineModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content text-dark">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fa-solid fa-pen"></i> Edit Medicine</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" id="editMedicineForm">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Medicine Name</label>
                            <select class="form-select" name="medicine_id" id="edit_medicine_id" required>
                                <option value="">-- Select Medicine --</option>
                                @foreach($medicineList as $med)
                                    <option value="{{ $med->id }}">{{ $med->name }} ({{ $med->category->category_name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Description</label>
                            <div class="form-control bg-light" id="edit_medicine_description" readonly style="min-height: 38px;">Select a medicine to view description</div>
                        </div>
                        <div class="col-md-6">
                            <label>Dosage</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="dosage" id="edit_dosage" placeholder="e.g., 500" required>
                                <span class="input-group-text" id="edit_dosage_unit">unit</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label>Frequency</label>
                            <select class="form-select" name="frequency" id="edit_frequency_select" required>
                                <option value="">-- Select Frequency --</option>
                                <option value="1x a day">Once daily (1x a day)</option>
                                <option value="2x a day">Twice daily (2x a day)</option>
                                <option value="3x a day">Three times daily (3x a day)</option>
                                <option value="4x a day">Four times daily (4x a day)</option>
                                <option value="5x a day">Five times daily (5x a day)</option>
                                <option value="as needed">As needed</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label>Intake Times</label>
                            <div id="edit_intake_times_container">
                                <div class="input-group mb-2">
                                    <span class="input-group-text">Time 1</span>
                                    <input type="time" class="form-control intake_time" name="intake_times[]" value="08:00" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label>Start Date</label>
                            <input type="date" class="form-control" name="start_date" id="edit_startDate" required>
                        </div>
                        <div class="col-md-6">
                            <label>End Date (Optional)</label>
                            <input type="date" class="form-control" name="end_date" id="edit_endDate">
                        </div>
                        <div class="col-md-12">
                            <label>Notes (Optional)</label>
                            <textarea class="form-control" name="notes" id="edit_notes" placeholder="Any notes or instructions"></textarea>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fa-solid fa-floppy-disk"></i> Update Medicine
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content text-dark">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fa-solid fa-calendar-days"></i> Medicine Intake Schedule</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="historyContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p>Loading medicine schedule...</p>
                    </div>
                </div>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fa-solid fa-info-circle me-1"></i>
                        This shows the complete intake schedule for the medicine. Green badges indicate taken doses, red badges indicate missed doses, and gray badges show pending doses.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Display Laravel validation errors using alert()
@if ($errors->any())
    @foreach ($errors->all() as $error)
        alert("{{ $error }}");
    @endforeach
@endif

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
    const editModal = document.getElementById('editMedicineModal');
    const historyModal = document.getElementById('historyModal');
    
    // Auto-submit form on filter/sort change
    const categorySelect = document.getElementById('category');
    const statusSelect = document.getElementById('status');
    const sortSelect = document.getElementById('sort');
    const searchInput = document.getElementById('search');
    const filterForm = categorySelect ? categorySelect.closest('form') : null;
    
    if (categorySelect && filterForm) {
        categorySelect.addEventListener('change', function() {
            filterForm.submit();
        });
    }
    
    if (statusSelect && filterForm) {
        statusSelect.addEventListener('change', function() {
            filterForm.submit();
        });
    }
    
    if (sortSelect && filterForm) {
        sortSelect.addEventListener('change', function() {
            filterForm.submit();
        });
    }
    
    // Search on Enter key
    if (searchInput && filterForm) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                filterForm.submit();
            }
        });
        
        // Add clear button to search input
        const searchWrapper = searchInput.parentElement;
        if (!searchWrapper.querySelector('.clear-search') && searchInput.value) {
            const clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.className = 'btn btn-link position-absolute end-0 top-50 translate-middle-y clear-search';
            clearBtn.innerHTML = '<i class="fa-solid fa-times"></i>';
            clearBtn.style.cssText = 'z-index: 10; text-decoration: none; color: #6c757d;';
            clearBtn.title = 'Clear search';
            
            searchWrapper.style.position = 'relative';
            searchWrapper.appendChild(clearBtn);
            
            clearBtn.addEventListener('click', function() {
                searchInput.value = '';
                filterForm.submit();
            });
        }
    }

    // Medicine selection handler
    const medicineSelect = document.getElementById('medicine_select');
    const medicineDescription = document.getElementById('medicine_description');
    const dosageUnit = document.getElementById('dosage_unit');

    if (medicineSelect) {
        medicineSelect.addEventListener('change', function() {
            const medicineId = this.value;

            if (medicineId) {
                // Fetch medicine details via AJAX
                fetch(`/admin/patients/medicine-details?medicine_id=${medicineId}`, {
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.error) {
                        medicineDescription.textContent = data.description;
                        dosageUnit.textContent = data.dosage_unit;
                    }
                })
                .catch(error => {
                    console.error('Error fetching medicine details:', error);
                });
            } else {
                medicineDescription.textContent = 'Select a medicine to view description';
                dosageUnit.textContent = 'unit';
            }
        });
    }

    // Frequency selection handler
    const frequencySelect = document.getElementById('frequency_select');
    const intakeTimesContainer = document.getElementById('intake_times_container');

    if (frequencySelect) {
        frequencySelect.addEventListener('change', function() {
            const frequency = this.value;
            const doseCount = parseFrequency(frequency);

            generateIntakeTimeFields(doseCount);
        });
    }

    // Function to parse frequency and return number of doses
    function parseFrequency(frequency) {
        if (!frequency) return 1;

        const match = frequency.match(/(\d+)x/);
        if (match) return parseInt(match[1]);

        if (frequency.includes('once')) return 1;
        if (frequency.includes('twice')) return 2;
        if (frequency.includes('three')) return 3;
        if (frequency.includes('four')) return 4;
        if (frequency.includes('five')) return 5;

        return 1; // Default
    }

    // Function to generate intake time fields
    function generateIntakeTimeFields(count) {
        const container = document.getElementById('intake_times_container');
        container.innerHTML = '';

        const suggestedTimes = {
            1: ['08:00'],
            2: ['08:00', '20:00'],
            3: ['08:00', '14:00', '20:00'],
            4: ['08:00', '12:00', '16:00', '20:00'],
            5: ['08:00', '11:00', '14:00', '17:00', '20:00']
        };

        const times = suggestedTimes[count] || ['08:00'];

        times.forEach((time, index) => {
            const timeGroup = document.createElement('div');
            timeGroup.className = 'input-group mb-2';
            timeGroup.innerHTML = `
                <span class="input-group-text">Time ${index + 1}</span>
                <input type="time" class="form-control intake_time" name="intake_times[]" value="${time}" required>
            `;
            container.appendChild(timeGroup);
        });
    }

    // Handle status update buttons
    document.querySelectorAll('.update-status-btn').forEach(button => {
        button.addEventListener('click', function() {
            const medicineId = this.getAttribute('data-medicine-id');
            const status = this.getAttribute('data-status');
            const buttonElement = this;

            // Disable button during request
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

            // Send AJAX request
            fetch(`/admin/patients/medicines/${medicineId}/intake`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    status: status
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Status updated successfully!', 'success');

                    // Update the status badge in the table
                    const row = buttonElement.closest('tr');
                    const statusCell = row.querySelector('td:nth-child(9)'); // Today's Status column
                    const statusBadge = statusCell.querySelector('.status-badge');

                    // Update badge text and class
                    statusBadge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                    statusBadge.className = `status-badge status-${status}`;

                } else {
                    showAlert('Failed to update status. Please try again.', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'error');
            })
            .finally(() => {
                // Re-enable button and restore icon
                buttonElement.disabled = false;
                buttonElement.innerHTML = status === 'taken'
                    ? '<i class="fa-solid fa-check"></i>'
                    : '<i class="fa-solid fa-times"></i>';
            });
        });
    });

    // Edit Medicine selection handler
    const editMedicineSelect = document.getElementById('edit_medicine_id');
    const editMedicineDescription = document.getElementById('edit_medicine_description');
    const editDosageUnit = document.getElementById('edit_dosage_unit');

    if (editMedicineSelect) {
        editMedicineSelect.addEventListener('change', function() {
            const medicineId = this.value;

            if (medicineId) {
                // Fetch medicine details via AJAX
                fetch(`/admin/patients/medicine-details?medicine_id=${medicineId}`, {
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.error) {
                        editMedicineDescription.textContent = data.description;
                        editDosageUnit.textContent = data.dosage_unit;
                    }
                })
                .catch(error => {
                    console.error('Error fetching medicine details:', error);
                });
            } else {
                editMedicineDescription.textContent = 'Select a medicine to view description';
                editDosageUnit.textContent = 'unit';
            }
        });
    }

    // Edit Frequency selection handler
    const editFrequencySelect = document.getElementById('edit_frequency_select');

    if (editFrequencySelect) {
        editFrequencySelect.addEventListener('change', function() {
            const frequency = this.value;
            const doseCount = parseFrequency(frequency);

            generateEditIntakeTimeFields(doseCount);
        });
    }

    // Function to generate intake time fields for edit modal
    function generateEditIntakeTimeFields(count) {
        const container = document.getElementById('edit_intake_times_container');
        container.innerHTML = '';

        const suggestedTimes = {
            1: ['08:00'],
            2: ['08:00', '20:00'],
            3: ['08:00', '14:00', '20:00'],
            4: ['08:00', '12:00', '16:00', '20:00'],
            5: ['08:00', '11:00', '14:00', '17:00', '20:00']
        };

        const times = suggestedTimes[count] || ['08:00'];

        times.forEach((time, index) => {
            const timeGroup = document.createElement('div');
            timeGroup.className = 'input-group mb-2';
            timeGroup.innerHTML = `
                <span class="input-group-text">Time ${index + 1}</span>
                <input type="time" class="form-control intake_time" name="intake_times[]" value="${time}" required>
            `;
            container.appendChild(timeGroup);
        });
    }

    // Function to generate intake time fields with actual values for edit modal
    function generateEditIntakeTimeFieldsWithValues(times) {
        const container = document.getElementById('edit_intake_times_container');
        container.innerHTML = '';

        if (!times || times.length === 0) {
            times = ['08:00']; // Default fallback
        }

        times.forEach((time, index) => {
            const timeGroup = document.createElement('div');
            timeGroup.className = 'input-group mb-2';
            timeGroup.innerHTML = `
                <span class="input-group-text">Time ${index + 1}</span>
                <input type="time" class="form-control intake_time" name="intake_times[]" value="${time}" required>
            `;
            container.appendChild(timeGroup);
        });
    }

    // Edit Medicine Modal
    editModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const id = button.getAttribute('data-id');
        const medicineId = button.getAttribute('data-medicine-id');
        const dosage = button.getAttribute('data-dosage');
        const frequency = button.getAttribute('data-frequency');
        const startDate = button.getAttribute('data-start');
        const endDate = button.getAttribute('data-end');
        const notes = button.getAttribute('data-notes');

        const form = document.getElementById('editMedicineForm');
        form.action = `/admin/patients/medicines/${id}`;

        // Set form values
        document.getElementById('edit_medicine_id').value = medicineId;
        document.getElementById('edit_dosage').value = dosage;
        document.getElementById('edit_frequency_select').value = frequency;
        document.getElementById('edit_startDate').value = startDate;
        document.getElementById('edit_endDate').value = endDate || '';
        document.getElementById('edit_notes').value = notes || '';

        // Trigger medicine selection to load description and unit
        if (medicineId) {
            fetch(`/admin/patients/medicine-details?medicine_id=${medicineId}`, {
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (!data.error) {
                    editMedicineDescription.textContent = data.description;
                    editDosageUnit.textContent = data.dosage_unit;
                }
            })
            .catch(error => {
                console.error('Error fetching medicine details:', error);
            });
        }

        // Load actual intake times from the database for this medicine
        fetch(`/admin/patients/medicines/${id}/history`, {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data && data.length > 0) {
                // Extract unique times from the schedule (times on the first day)
                const firstDate = data[0].formatted_date;
                const uniqueTimes = data
                    .filter(item => item.formatted_date === firstDate)
                    .map(item => item.intake_time.split(' ')[1].substring(0, 5)); // Extract HH:MM

                // Generate fields with actual times
                generateEditIntakeTimeFieldsWithValues(uniqueTimes);
            } else {
                // Fallback: generate based on frequency if no history
                const doseCount = parseFrequency(frequency);
                generateEditIntakeTimeFields(doseCount);
            }
        })
        .catch(error => {
            console.error('Error loading intake times:', error);
            // Fallback: generate based on frequency
            const doseCount = parseFrequency(frequency);
            generateEditIntakeTimeFields(doseCount);
        });
    });

    // History Modal
    historyModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const medicineId = button.getAttribute('data-medicine-id');
        const medicineName = button.getAttribute('data-medicine-name');

        document.querySelector('#historyModal .modal-title').innerHTML =
            `<i class="fa-solid fa-calendar-days"></i> Medicine Intake Schedule - ${medicineName}`;

        // Load history via AJAX
        fetch(`/admin/patients/medicines/${medicineId}/history`)
            .then(response => response.json())
            .then(data => {
                let html = '';
                if (data.length > 0) {
                    html = `
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;
                    data.forEach(item => {
                        const statusClass = item.status === 'taken' ? 'success' :
                                          item.status === 'missed' ? 'danger' : 'warning';
                        html += `
                            <tr>
                                <td>${item.formatted_date}</td>
                                <td>${item.formatted_time}</td>
                                <td><span class="badge bg-${statusClass}">${item.status}</span></td>
                            </tr>
                        `;
                    });
                    html += `
                                </tbody>
                            </table>
                        </div>
                    `;
                } else {
                    html = '<p class="text-center text-muted">No intake history available.</p>';
                }
                document.getElementById('historyContent').innerHTML = html;
            })
            .catch(error => {
                document.getElementById('historyContent').innerHTML =
                    '<p class="text-center text-danger">Error loading history.</p>';
            });
    });

    // Add animation to the cards
    const cards = document.querySelectorAll('.card-glass');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';

        setTimeout(() => {
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});
</script>
@endpush
