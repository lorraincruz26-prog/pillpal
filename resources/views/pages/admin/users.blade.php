@extends('layouts.admin.app')

@section('title', 'Manage Users')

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
        <h3 class="mb-3"><i class="fa-solid fa-users me-2"></i> Manage Users</h3>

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

        <!-- Search and Filter Form -->
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-end mb-4">
            <div class="col-md-3">
                <label for="search" class="form-label"><i class="fa-solid fa-search me-1"></i> Search User</label>
                <input type="text" class="form-control" id="search" name="search"
                       placeholder="Search by name or email..."
                       value="{{ request('search') }}">
            </div>

            <div class="col-md-2">
                <label for="role" class="form-label"><i class="fa-solid fa-user-tag me-1"></i> Role</label>
                <select class="form-select" id="role" name="role">
                    <option value="">All Roles</option>
                    <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>Patient</option>
                </select>
            </div>

            <div class="col-md-2">
                <label for="medicines" class="form-label"><i class="fa-solid fa-pills me-1"></i> Medicines</label>
                <select class="form-select" id="medicines" name="medicines">
                    <option value="">All Users</option>
                    <option value="with_medicines" {{ request('medicines') == 'with_medicines' ? 'selected' : '' }}>With Medicines</option>
                    <option value="no_medicines" {{ request('medicines') == 'no_medicines' ? 'selected' : '' }}>No Medicines</option>
                </select>
            </div>

            <div class="col-md-2">
                <label for="sort" class="form-label"><i class="fa-solid fa-sort me-1"></i> Sort By</label>
                <select class="form-select" id="sort" name="sort">
                    <option value="">Role & Date</option>
                    <option value="name_asc" {{ request('sort') == 'name_asc' ? 'selected' : '' }}>Name (A-Z)</option>
                    <option value="name_desc" {{ request('sort') == 'name_desc' ? 'selected' : '' }}>Name (Z-A)</option>
                    <option value="role" {{ request('sort') == 'role' ? 'selected' : '' }}>Role</option>
                    <option value="joined_desc" {{ request('sort') == 'joined_desc' ? 'selected' : '' }}>Joined (Newest)</option>
                    <option value="joined_asc" {{ request('sort') == 'joined_asc' ? 'selected' : '' }}>Joined (Oldest)</option>
                    <option value="medicines_desc" {{ request('sort') == 'medicines_desc' ? 'selected' : '' }}>Most Medicines</option>
                    <option value="medicines_asc" {{ request('sort') == 'medicines_asc' ? 'selected' : '' }}>Least Medicines</option>
                </select>
            </div>

            <div class="col-md-3">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fa-solid fa-search me-1"></i> Apply
                </button>
                @if(request('search') || request('role') || request('medicines') || request('sort'))
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-times me-1"></i> Clear
                </a>
                @endif
            </div>
        </form>

        <!-- Active Filters Display -->
        @if(request('search') || request('role') || request('medicines') || request('sort'))
        <div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
            <span class="text-muted"><i class="fa-solid fa-filter me-1"></i> Active filters:</span>

            @if(request('search'))
            <span class="badge bg-info">
                Search: "{{ request('search') }}"
                <a href="{{ route('admin.users.index', array_diff_key(request()->all(), ['search' => ''])) }}"
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif

            @if(request('role'))
            <span class="badge bg-info">
                Role: {{ ucfirst(request('role')) }}
                <a href="{{ route('admin.users.index', array_diff_key(request()->all(), ['role' => ''])) }}"
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif

            @if(request('medicines'))
            <span class="badge bg-info">
                Medicines: {{ request('medicines') == 'with_medicines' ? 'With Medicines' : 'No Medicines' }}
                <a href="{{ route('admin.users.index', array_diff_key(request()->all(), ['medicines' => ''])) }}"
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif

            @if(request('sort'))
            <span class="badge bg-info">
                Sort: {{ str_replace('_', ' ', ucwords(request('sort'))) }}
                <a href="{{ route('admin.users.index', array_diff_key(request()->all(), ['sort' => ''])) }}"
                   class="text-white ms-1" style="text-decoration: none;">×</a>
            </span>
            @endif
        </div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="text-muted mb-0">Manage all registered users in the system.</p>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fa-solid fa-user-plus me-1"></i> Add New User
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
                <thead class="table-primary">
                    <tr>
                        <th><i class="fas fa-user"></i> Full Name</th>
                        <th><i class="fas fa-envelope"></i> Email</th>
                        <th><i class="fas fa-user-tag"></i> Role</th>
                        <th><i class="fas fa-capsules"></i> Medicines</th>
                        <th><i class="fas fa-calendar-alt"></i> Joined</th>
                        <th width="180"><i class="fas fa-cogs"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if ($user->role === 'admin')
                                    <span class="badge bg-danger"><i class="fa-solid fa-shield-alt me-1"></i>Admin</span>
                                @else
                                    <span class="badge bg-info"><i class="fa-solid fa-user me-1"></i>Patient</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary">{{ $user->medicines_count }}</span>
                            </td>
                            <td>{{ $user->created_at->format('M d, Y') }}</td>
                            <td>
                                @if($user->role !== 'admin')
                                    <!-- Edit button -->
                                    <button class="btn btn-sm btn-warning editBtn me-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editUserModal"
                                            data-id="{{ $user->id }}"
                                            data-name="{{ $user->name }}"
                                            data-email="{{ $user->email }}"
                                            data-role="{{ $user->role }}">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>

                                    <!-- Delete button -->
                                    <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted">
                                        <i class="fa-solid fa-shield-alt me-1"></i>Admin Account
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="fa-solid fa-users fa-2x text-muted mb-2"></i>
                                <br>
                                @if(request('search') || request('role') || request('medicines') || request('sort'))
                                    <strong>No users found matching your filter criteria.</strong>
                                    <br>
                                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="fa-solid fa-times me-1"></i> Clear Filters
                                    </a>
                                @else
                                    <strong>No users found in the system.</strong>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->count() > 0)
            @php
                // Calculate filtered statistics
                $adminCount = $users->filter(fn($u) => $u->role === 'admin')->count();
                $patientCount = $users->filter(fn($u) => $u->role === 'user')->count();
                $totalOriginal = \App\Models\User::count();
            @endphp
            <div class="mt-3">
                <small class="text-muted">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    @if(request('search') || request('role') || request('medicines') || request('sort'))
                        Showing <strong>{{ $users->count() }}</strong> of {{ $totalOriginal }} user{{ $totalOriginal > 1 ? 's' : '' }}
                        ({{ $adminCount }} admin{{ $adminCount > 1 ? 's' : '' }},
                        {{ $patientCount }} patient{{ $patientCount > 1 ? 's' : '' }})
                    @else
                        Showing {{ $users->count() }} user{{ $users->count() > 1 ? 's' : '' }}
                        ({{ $adminCount }} admin{{ $adminCount > 1 ? 's' : '' }},
                        {{ $patientCount }} patient{{ $patientCount > 1 ? 's' : '' }})
                    @endif
                </small>
            </div>
        @endif
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.users.store') }}" class="modal-content">
            @csrf
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fa-solid fa-user-plus me-2"></i> Add New User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select class="form-select @error('role') is-invalid @enderror" name="role" required>
                        <option value="">Select Role</option>
                        <option value="user" {{ old('role') === 'user' ? 'selected' : '' }}>Patient</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Cancel</button>
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="editUserForm" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fa-solid fa-pen me-2"></i> Edit User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="editUserId">
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" id="editName" value="{{ old('name') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" id="editEmail" value="{{ old('email') }}" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select class="form-select @error('role') is-invalid @enderror" name="role" id="editRole" required>
                        <option value="user">Patient</option>
                        <option value="admin">Admin</option>
                    </select>
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit form on filter/sort change
    const roleSelect = document.getElementById('role');
    const medicinesSelect = document.getElementById('medicines');
    const sortSelect = document.getElementById('sort');
    const searchInput = document.getElementById('search');
    const filterForm = roleSelect ? roleSelect.closest('form') : null;

    if (roleSelect && filterForm) {
        roleSelect.addEventListener('change', function() {
            filterForm.submit();
        });
    }

    if (medicinesSelect && filterForm) {
        medicinesSelect.addEventListener('change', function() {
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

    // Handle edit button clicks
    document.querySelectorAll(".editBtn").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            const email = this.dataset.email;
            const role = this.dataset.role;

            // Set form action URL
            const form = document.getElementById('editUserForm');
            form.action = `/admin/users/${id}`;

            // Populate form fields
            document.getElementById("editUserId").value = id;
            document.getElementById("editName").value = name;
            document.getElementById("editEmail").value = email;
            document.getElementById("editRole").value = role;
        });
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
