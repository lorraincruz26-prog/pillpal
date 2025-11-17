@extends('layouts.admin.app')

@section('title', 'Manage Patients')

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

.btn-manage {
    background: #28a745;
    border: none;
    color: white;
}

.btn-manage:hover {
    background: #218838;
    color: white;
}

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

/* Alert badge */
.alert-badge {
    background: #dc3545;
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 0.75rem;
    margin-left: 5px;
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
    .row.g-3 .col-md-4,
    .row.g-3 .col-md-3,
    .row.g-3 .col-md-2 {
        width: 100%;
    }
}
</style>
@endpush

@section('content')
<div class="container">
    <div class="card-box">
        <h3 class="mb-3"><i class="fa-solid fa-users me-2"></i> Manage Patients</h3>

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

        <div class="mb-4">
            <p class="text-muted mb-3">Manage patient medicine schedules and monitor adherence.</p>
            
            <!-- Search and Filter Form -->
            <form method="GET" action="{{ route('admin.patients.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label"><i class="fa-solid fa-search me-1"></i> Search Patient</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Search by name or email..." 
                           value="{{ request('search') }}">
                </div>
                
                <div class="col-md-3">
                    <label for="filter" class="form-label"><i class="fa-solid fa-filter me-1"></i> Filter by Status</label>
                    <select class="form-select" id="filter" name="filter">
                        <option value="">All Patients</option>
                        <option value="with_missed" {{ request('filter') == 'with_missed' ? 'selected' : '' }}>
                            With Missed Doses
                        </option>
                        <option value="no_missed" {{ request('filter') == 'no_missed' ? 'selected' : '' }}>
                            No Missed Doses
                        </option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="sort" class="form-label"><i class="fa-solid fa-sort me-1"></i> Sort By</label>
                    <select class="form-select" id="sort" name="sort">
                        <option value="">Name (A-Z)</option>
                        <option value="medicines_desc" {{ request('sort') == 'medicines_desc' ? 'selected' : '' }}>
                            Most Medicines
                        </option>
                        <option value="medicines_asc" {{ request('sort') == 'medicines_asc' ? 'selected' : '' }}>
                            Least Medicines
                        </option>
                        <option value="missed_desc" {{ request('sort') == 'missed_desc' ? 'selected' : '' }}>
                            Most Missed Doses
                        </option>
                        <option value="missed_asc" {{ request('sort') == 'missed_asc' ? 'selected' : '' }}>
                            Least Missed Doses
                        </option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa-solid fa-search me-1"></i> Apply
                    </button>
                </div>
            </form>

            <!-- Active Filters Display -->
            @if(request('search') || request('filter') || request('sort'))
            <div class="mt-3 d-flex align-items-center gap-2">
                <span class="text-muted"><i class="fa-solid fa-filter me-1"></i> Active filters:</span>
                
                @if(request('search'))
                <span class="badge bg-info">
                    Search: "{{ request('search') }}"
                    <a href="{{ route('admin.patients.index', array_diff_key(request()->all(), ['search' => ''])) }}" 
                       class="text-white ms-1" style="text-decoration: none;">×</a>
                </span>
                @endif
                
                @if(request('filter'))
                <span class="badge bg-info">
                    Filter: {{ request('filter') == 'with_missed' ? 'With Missed Doses' : 'No Missed Doses' }}
                    <a href="{{ route('admin.patients.index', array_diff_key(request()->all(), ['filter' => ''])) }}" 
                       class="text-white ms-1" style="text-decoration: none;">×</a>
                </span>
                @endif
                
                @if(request('sort'))
                <span class="badge bg-info">
                    Sort: {{ ucwords(str_replace('_', ' ', request('sort'))) }}
                    <a href="{{ route('admin.patients.index', array_diff_key(request()->all(), ['sort' => ''])) }}" 
                       class="text-white ms-1" style="text-decoration: none;">×</a>
                </span>
                @endif
                
                <a href="{{ route('admin.patients.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-times me-1"></i> Clear All
                </a>
            </div>
            @endif

            <!-- Results Summary -->
            <div class="mt-3 d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    <i class="fa-solid fa-users me-1"></i>
                    Showing {{ $patients->count() }} patient(s)
                </small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
                <thead class="table-primary">
                    <tr>
                        <th><i class="fas fa-user"></i> Patient Name</th>
                        <th><i class="fas fa-envelope"></i> Email</th>
                        <th><i class="fas fa-capsules"></i> Active Medicines</th>
                        <th><i class="fas fa-exclamation-triangle"></i> Missed Doses</th>
                        <th><i class="fas fa-calendar-alt"></i> Joined</th>
                        <th width="200"><i class="fas fa-cogs"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($patients as $patient)
                        <tr>
                            <td class="text-start">
                                <strong>{{ $patient->name }}</strong>
                            </td>
                            <td>{{ $patient->email }}</td>
                            <td>
                                <span class="badge bg-primary">{{ $patient->medicines_count }}</span>
                            </td>
                            <td>
                                @if($patient->missed_doses_count > 0)
                                    <span class="badge bg-danger">
                                        <i class="fa-solid fa-exclamation-triangle me-1"></i>
                                        {{ $patient->missed_doses_count }}
                                    </span>
                                @else
                                    <span class="badge bg-success">
                                        <i class="fa-solid fa-check-circle me-1"></i>
                                        0
                                    </span>
                                @endif
                            </td>
                            <td>{{ $patient->created_at->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('admin.patients.medicines', $patient) }}" class="btn btn-sm btn-manage">
                                    <i class="fa-solid fa-pills me-1"></i> Manage Medicines
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="fa-solid fa-users fa-2x text-muted mb-2"></i>
                                <p class="text-muted">
                                    @if(request('search') || request('filter') || request('sort'))
                                        No patients found matching your search criteria.
                                        <br>
                                        <a href="{{ route('admin.patients.index') }}" class="btn btn-sm btn-outline-primary mt-2">
                                            <i class="fa-solid fa-times me-1"></i> Clear Filters
                                        </a>
                                    @else
                                        No patients found in the system.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($patients->count() > 0)
        <div class="mt-3">
            <small class="text-muted">
                <i class="fa-solid fa-info-circle me-1"></i>
                Click "Manage Medicines" to view and manage each patient's medication schedule.
                @if($patients->sum('missed_doses_count') > 0)
                    <span class="text-danger ms-2">
                        <i class="fa-solid fa-exclamation-triangle me-1"></i>
                        {{ $patients->sum('missed_doses_count') }} missed doses across all patients in the last 7 days.
                    </span>
                @endif
            </small>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit form on filter/sort change
    const filterSelect = document.getElementById('filter');
    const sortSelect = document.getElementById('sort');
    const searchForm = filterSelect ? filterSelect.closest('form') : null;
    
    if (filterSelect && searchForm) {
        filterSelect.addEventListener('change', function() {
            searchForm.submit();
        });
    }
    
    if (sortSelect && searchForm) {
        sortSelect.addEventListener('change', function() {
            searchForm.submit();
        });
    }
    
    // Search on Enter key
    const searchInput = document.getElementById('search');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (searchForm) {
                    searchForm.submit();
                }
            }
        });
    }
    
    // Clear search button
    if (searchInput) {
        // Add clear button to search input
        const searchWrapper = searchInput.parentElement;
        if (!searchWrapper.querySelector('.clear-search')) {
            const clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.className = 'btn btn-link position-absolute end-0 top-50 translate-middle-y clear-search';
            clearBtn.innerHTML = '<i class="fa-solid fa-times"></i>';
            clearBtn.style.cssText = 'z-index: 10; display: none; text-decoration: none; color: #6c757d;';
            clearBtn.title = 'Clear search';
            
            searchWrapper.style.position = 'relative';
            searchWrapper.appendChild(clearBtn);
            
            // Show/hide clear button based on input value
            function toggleClearBtn() {
                clearBtn.style.display = searchInput.value.trim() ? 'block' : 'none';
            }
            
            searchInput.addEventListener('input', toggleClearBtn);
            toggleClearBtn(); // Initial check
            
            // Clear search on button click
            clearBtn.addEventListener('click', function() {
                searchInput.value = '';
                toggleClearBtn();
                if (searchForm) {
                    searchForm.submit();
                }
            });
        }
    }
});
</script>
@endpush
