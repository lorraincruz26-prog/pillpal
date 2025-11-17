@extends('layouts.admin.app')

@section('title', 'Medicine Database')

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

.btn-view {
    background: #17a2b8;
    border: none;
    color: white;
}

.btn-view:hover {
    background: #138496;
}

.btn-edit {
    background: #ffc107;
    border: none;
    color: black;
}

.btn-edit:hover {
    background: #e0a800;
    color: white;
}

.btn-delete {
    background: #dc3545;
    border: none;
    color: white;
}

.btn-delete:hover {
    background: #a71d2a;
}

.bulk-actions {
    background: rgba(0,123,255,0.1);
    border: 1px solid #0056b3;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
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
<div class="container">
    <div class="card-box">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="mb-1"><i class="fa-solid fa-pills me-2"></i> Medicine Database</h3>
                <p class="text-muted mb-0">Manage the centralized medicine catalog for the entire system</p>
            </div>
            <div>
                <a href="{{ route('admin.medicine-list.create') }}" class="btn btn-primary me-2">
                    <i class="fa-solid fa-plus me-1"></i> Add Medicine
                </a>
                <a href="{{ route('admin.medicine-list.trash') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-trash me-1"></i> Trash ({{ $deletedCount }})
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

        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-exclamation-triangle me-2"></i>{{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Search and Filter Form -->
        <form method="GET" action="{{ route('admin.medicine-list.index') }}" class="row g-3 align-items-end mb-4">
            <div class="col-md-3">
                <label for="search" class="form-label"><i class="fa-solid fa-search me-1"></i> Search Medicine</label>
                <input type="text" class="form-control" id="search" name="search"
                       placeholder="Search by name or description..."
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
                <label for="usage" class="form-label"><i class="fa-solid fa-users me-1"></i> Usage Status</label>
                <select class="form-select" id="usage" name="usage">
                    <option value="">All Medicines</option>
                    <option value="in_use" {{ request('usage') == 'in_use' ? 'selected' : '' }}>In Use</option>
                    <option value="not_in_use" {{ request('usage') == 'not_in_use' ? 'selected' : '' }}>Not in Use</option>
                </select>
            </div>

            <div class="col-md-2">
                <label for="sort" class="form-label"><i class="fa-solid fa-sort me-1"></i> Sort By</label>
                <select class="form-select" id="sort" name="sort">
                    <option value="">Name (A-Z)</option>
                    <option value="category" {{ request('sort') == 'category' ? 'selected' : '' }}>Category</option>
                    <option value="date_added" {{ request('sort') == 'date_added' ? 'selected' : '' }}>Date Added</option>
                </select>
            </div>

            <div class="col-md-3">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fa-solid fa-search me-1"></i> Apply
                </button>
                @if(request('search') || request('category') || request('usage') || request('sort'))
                <a href="{{ route('admin.medicine-list.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-times me-1"></i> Clear
                </a>
                @endif
            </div>
        </form>

        <!-- Active Filters Display -->
        @if(request('search') || request('category') || request('usage') || request('sort'))
        <div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
            <span class="text-muted"><i class="fa-solid fa-filter me-1"></i> Active filters:</span>

            @if(request('search'))
            <span class="badge bg-info">
                Search: "{{ request('search') }}"
                <a href="{{ route('admin.medicine-list.index', array_diff_key(request()->all(), ['search' => ''])) }}"
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif

            @if(request('category'))
            @php
                $selectedCategory = $categories->firstWhere('id', request('category'));
            @endphp
            <span class="badge bg-info">
                Category: {{ $selectedCategory ? ucfirst($selectedCategory->category_name) : 'Unknown' }}
                <a href="{{ route('admin.medicine-list.index', array_diff_key(request()->all(), ['category' => ''])) }}"
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif

            @if(request('usage'))
            <span class="badge bg-info">
                Usage: {{ request('usage') == 'in_use' ? 'In Use' : 'Not in Use' }}
                <a href="{{ route('admin.medicine-list.index', array_diff_key(request()->all(), ['usage' => ''])) }}"
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif

            @if(request('sort'))
            <span class="badge bg-info">
                Sort: {{ str_replace('_', ' ', ucwords(request('sort'))) }}
                <a href="{{ route('admin.medicine-list.index', array_diff_key(request()->all(), ['sort' => ''])) }}"
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
        </div>
        @endif

        <!-- Bulk Actions -->
        <form id="bulkActionForm" method="POST" action="{{ route('admin.medicine-list.bulk-action') }}">
            @csrf
            <div class="bulk-actions d-none" id="bulkActions">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <span id="selectedCount">0</span> medicine(s) selected
                    </div>
                    <div class="col-md-6 text-end">
                        <select name="action" class="form-select d-inline-block w-auto me-2" required>
                            <option value="">Choose Action</option>
                            <option value="delete">Move to Trash</option>
                        </select>
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="fa-solid fa-check me-1"></i> Apply
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm ms-2" onclick="clearSelection()">
                            <i class="fa-solid fa-times me-1"></i> Clear
                        </button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th width="50">
                                <input type="checkbox" id="selectAll" class="form-check-input">
                            </th>
                            <th><i class="fas fa-pills"></i> Medicine Name</th>
                            <th><i class="fas fa-tags"></i> Category</th>
                            <th><i class="fas fa-file-alt"></i> Description</th>
                            <th><i class="fas fa-users"></i> Usage</th>
                            <th><i class="fas fa-calendar-alt"></i> Added</th>
                            <th width="200"><i class="fas fa-cogs"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($medicines as $medicine)
                            <tr>
                                <td>
                                    <input type="checkbox" name="medicine_ids[]" value="{{ $medicine->id }}"
                                           class="form-check-input medicine-checkbox">
                                </td>
                                <td class="text-start">
                                    <strong>{{ $medicine->name }}</strong>
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ $medicine->category->category_name }}</span>
                                </td>
                                <td class="text-start">
                                    {{ $medicine->description ? Str::limit($medicine->description, 50) : 'No description' }}
                                </td>
                                <td>
                                    @if($medicine->isInUse())
                                        <span class="badge bg-success">
                                            <i class="fa-solid fa-check me-1"></i>
                                            Used by {{ $medicine->getUsageCount() }} user{{ $medicine->getUsageCount() > 1 ? 's' : '' }}
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            <i class="fa-solid fa-minus me-1"></i>
                                            Not in use
                                        </span>
                                    @endif
                                </td>
                                <td>{{ $medicine->created_at->format('M d, Y') }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('admin.medicine-list.show', $medicine) }}"
                                           class="btn btn-sm btn-view me-1"
                                           title="View Details">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.medicine-list.edit', $medicine) }}"
                                           class="btn btn-sm btn-edit me-1"
                                           title="Edit Medicine">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.medicine-list.destroy', $medicine) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to move this medicine to trash?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-delete"
                                                    title="Move to Trash">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <i class="fa-solid fa-pills fa-2x text-muted mb-2"></i>
                                    <br>
                                    @if(request('search') || request('category') || request('usage') || request('sort'))
                                        <strong>No medicines found matching your filter criteria.</strong>
                                        <br>
                                        <a href="{{ route('admin.medicine-list.index') }}" class="btn btn-sm btn-outline-primary mt-2">
                                            <i class="fa-solid fa-times me-1"></i> Clear Filters
                                        </a>
                                    @else
                                        <strong>No medicines found in the database.</strong>
                                        <br>
                                        <a href="{{ route('admin.medicine-list.create') }}" class="btn btn-primary btn-sm mt-2">
                                            <i class="fa-solid fa-plus me-1"></i> Add First Medicine
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        @if ($medicines->count() > 0)
            @php
                // Calculate filtered statistics
                $inUseCount = $medicines->filter(fn($m) => $m->isInUse())->count();
                $availableCount = $medicines->filter(fn($m) => !$m->isInUse())->count();
                $totalOriginal = \App\Models\MedicineList::active()->count();
            @endphp
            <div class="mt-3">
                <small class="text-muted">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    @if(request('search') || request('category') || request('usage') || request('sort'))
                        Showing <strong>{{ $medicines->count() }}</strong> of {{ $totalOriginal }} medicine{{ $totalOriginal > 1 ? 's' : '' }} |
                        In use: {{ $inUseCount }} |
                        Available: {{ $availableCount }}
                    @else
                        Total: {{ $medicines->count() }} medicine{{ $medicines->count() > 1 ? 's' : '' }} |
                        In use: {{ $inUseCount }} |
                        Available: {{ $availableCount }} |
                        Categories: {{ $categories->count() }}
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
    const selectAllCheckbox = document.getElementById('selectAll');
    const medicineCheckboxes = document.querySelectorAll('.medicine-checkbox');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');

    // Auto-submit form on filter/sort change
    const categorySelect = document.getElementById('category');
    const usageSelect = document.getElementById('usage');
    const sortSelect = document.getElementById('sort');
    const searchInput = document.getElementById('search');
    const filterForm = categorySelect ? categorySelect.closest('form') : null;

    if (categorySelect && filterForm) {
        categorySelect.addEventListener('change', function() {
            filterForm.submit();
        });
    }

    if (usageSelect && filterForm) {
        usageSelect.addEventListener('change', function() {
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

    // Handle select all checkbox
    selectAllCheckbox.addEventListener('change', function() {
        const isChecked = this.checked;
        medicineCheckboxes.forEach(checkbox => {
            checkbox.checked = isChecked;
        });
        updateBulkActions();
    });

    // Handle individual checkboxes
    medicineCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateBulkActions();
            updateSelectAllState();
        });
    });

    function updateBulkActions() {
        const checkedBoxes = document.querySelectorAll('.medicine-checkbox:checked');
        const count = checkedBoxes.length;

        selectedCount.textContent = count;

        if (count > 0) {
            bulkActions.classList.remove('d-none');
        } else {
            bulkActions.classList.add('d-none');
        }
    }

    function updateSelectAllState() {
        const totalCheckboxes = medicineCheckboxes.length;
        const checkedBoxes = document.querySelectorAll('.medicine-checkbox:checked').length;

        selectAllCheckbox.checked = totalCheckboxes > 0 && checkedBoxes === totalCheckboxes;
        selectAllCheckbox.indeterminate = checkedBoxes > 0 && checkedBoxes < totalCheckboxes;
    }

    // Clear selection function
    window.clearSelection = function() {
        medicineCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
        selectAllCheckbox.checked = false;
        updateBulkActions();
    };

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
