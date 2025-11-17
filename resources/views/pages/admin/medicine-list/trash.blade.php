@extends('layouts.admin.app')

@section('title', 'Medicine Trash')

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
    background: linear-gradient(90deg, #8b0000, #dc3545);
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

.btn-restore {
    background: #28a745;
    border: none;
    color: white;
}

.btn-restore:hover {
    background: #1e7e34;
}

.btn-force-delete {
    background: #dc3545;
    border: none;
    color: white;
}

.btn-force-delete:hover {
    background: #a71d2a;
}

.btn-view {
    background: #17a2b8;
    border: none;
    color: white;
}

.btn-view:hover {
    background: #138496;
}

.bulk-actions {
    background: rgba(220,53,69,0.1);
    border: 1px solid #dc3545;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
}

.alert-danger {
    background: rgba(220,53,69,0.1);
    border: 1px solid rgba(220,53,69,0.3);
    color: #721c24;
    border-radius: 8px;
}

.trash-icon {
    color: #dc3545;
    margin-right: 5px;
}

/* Responsive table scroll */
.table-responsive {
    overflow-x: auto;
}

.table-responsive::-webkit-scrollbar {
    height: 8px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #dc3545;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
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
}
</style>
@endpush

@section('content')
<div class="container">
    <div class="card-box">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="mb-1"><i class="fa-solid fa-trash trash-icon"></i> Medicine Trash</h3>
                <p class="text-muted mb-0">Manage deleted medicines - restore or permanently delete</p>
            </div>
            <div>
                <a href="{{ route('admin.medicine-list.index') }}" class="btn btn-secondary me-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Active
                </a>
                <a href="{{ route('admin.medicine-list.create') }}" class="btn btn-primary">
                    <i class="fa-solid fa-plus me-1"></i> Add New
                </a>
            </div>
        </div>

        <div class="alert alert-danger">
            <i class="fa-solid fa-exclamation-triangle me-2"></i>
            <strong>Caution:</strong> Medicines in trash are temporarily deleted and can be restored.
            Permanently deleted medicines cannot be recovered. Only medicines not in use can be permanently deleted.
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
                            <option value="restore">Restore Selected</option>
                            <option value="force_delete">Permanently Delete</option>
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
                    <thead class="table-danger">
                        <tr>
                            <th width="50">
                                <input type="checkbox" id="selectAll" class="form-check-input">
                            </th>
                            <th><i class="fas fa-pills"></i> Medicine Name</th>
                            <th><i class="fas fa-tags"></i> Category</th>
                            <th><i class="fas fa-users"></i> Was Used By</th>
                            <th><i class="fas fa-calendar-times"></i> Deleted On</th>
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
                                    @if($medicine->description)
                                        <br>
                                        <small class="text-muted">{{ Str::limit($medicine->description, 40) }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ $medicine->category->category_name }}</span>
                                </td>
                                <td>
                                    @if($medicine->isInUse())
                                        <span class="badge bg-warning">
                                            <i class="fa-solid fa-exclamation-triangle me-1"></i>
                                            {{ $medicine->getUsageCount() }} user{{ $medicine->getUsageCount() > 1 ? 's' : '' }}
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            <i class="fa-solid fa-minus me-1"></i>
                                            Not in use
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    {{ $medicine->deleted_at->format('M d, Y') }}
                                    <br>
                                    <small class="text-muted">{{ $medicine->deleted_at->format('H:i') }}</small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('admin.medicine-list.show', $medicine) }}"
                                           class="btn btn-sm btn-view me-1"
                                           title="View Details">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.medicine-list.restore', $medicine->id) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Restore this medicine? It will be available for users again.')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-restore me-1"
                                                    title="Restore Medicine">
                                                <i class="fa-solid fa-undo"></i>
                                            </button>
                                        </form>

                                        @if(!$medicine->isInUse())
                                            <form method="POST" action="{{ route('admin.medicine-list.force-delete', $medicine->id) }}"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Permanently delete this medicine? This action CANNOT be undone!')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-force-delete"
                                                        title="Permanently Delete">
                                                    <i class="fa-solid fa-times"></i>
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-sm btn-secondary"
                                                    disabled
                                                    title="Cannot delete: Still in use">
                                                <i class="fa-solid fa-ban"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fa-solid fa-trash fa-2x text-muted mb-2"></i>
                                    <br>
                                    <strong>Trash is empty</strong>
                                    <br>
                                    <small class="text-muted">No deleted medicines found.</small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        @if ($medicines->count() > 0)
            <div class="mt-3">
                <small class="text-muted">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    Total in trash: {{ $medicines->count() }} medicine{{ $medicines->count() > 1 ? 's' : '' }} |
                    Can restore: {{ $medicines->count() }} |
                    Can permanently delete: {{ $medicines->where(fn($m) => !$m->isInUse())->count() }}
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
