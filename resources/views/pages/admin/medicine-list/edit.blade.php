@extends('layouts.admin.app')

@section('title', 'Edit Medicine')

@push('styles')
<style>
.card-box {
    background: rgba(255,255,255,0.95);
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    margin-top: 20px;
    max-width: 800px;
    margin-left: auto;
    margin-right: auto;
}

.card-box h3 {
    color: #010203ff;
    font-weight: bold;
}

.form-label {
    font-weight: 600;
    color: #333;
}

.form-control, .form-select {
    border-radius: 8px;
    border: 2px solid #e9ecef;
    padding: 10px 15px;
    font-size: 1rem;
}

.form-control:focus, .form-select:focus {
    border-color: #0056b3;
    box-shadow: 0 0 0 0.2rem rgba(0, 86, 179, 0.25);
}

.btn-primary {
    background: linear-gradient(90deg, #0056b3, #00aaff);
    border: none;
    padding: 12px 30px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1rem;
}

.btn-primary:hover {
    background: linear-gradient(90deg, #003d80, #0088dd);
}

.btn-secondary {
    padding: 12px 30px;
    border-radius: 8px;
    font-weight: 600;
}

.required-field::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
}

.alert-warning {
    background: rgba(255,193,7,0.1);
    border: 1px solid rgba(255,193,7,0.3);
    color: #856404;
    border-radius: 8px;
}

.usage-info {
    background: rgba(40,167,69,0.1);
    border: 1px solid rgba(40,167,69,0.3);
    color: #155724;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
}

.preview-card {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    margin-top: 20px;
}

.preview-card h6 {
    color: #0056b3;
    margin-bottom: 10px;
}

.preview-field {
    margin-bottom: 8px;
}

.preview-label {
    font-weight: 600;
    color: #495057;
}

.preview-value {
    color: #6c757d;
}
</style>
@endpush

@section('content')
<div class="container">
    <div class="card-box">
        <div class="d-flex align-items-center mb-4">
            <a href="{{ route('admin.medicine-list.index') }}" class="btn btn-secondary me-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            <div>
                <h3 class="mb-1"><i class="fa-solid fa-pen me-2"></i> Edit Medicine</h3>
                <p class="text-muted mb-0">Modify medicine information in the centralized database</p>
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

        @if($medicineList->isInUse())
            <div class="usage-info">
                <i class="fa-solid fa-info-circle me-2"></i>
                <strong>This medicine is currently in use:</strong>
                {{ $medicineList->getUsageCount() }} user{{ $medicineList->getUsageCount() > 1 ? 's' : '' }}
                {{ $medicineList->getUsageCount() > 1 ? 'have' : 'has' }} this medicine in their personal lists.
                Changes will affect all users immediately.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.medicine-list.update', $medicineList) }}" id="medicineForm">
            @csrf
            @method('PUT')

            <div class="row">
                <div class="col-md-8">
                    <div class="mb-4">
                        <label for="name" class="form-label required-field">Medicine Name</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                               id="name" name="name" value="{{ old('name', $medicineList->name) }}"
                               placeholder="Enter medicine name (e.g., Paracetamol, Ibuprofen)"
                               maxlength="100" required>
                        <div class="form-text">This name will be displayed to users when selecting medicines.</div>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="category_id" class="form-label required-field">Category</label>
                        <select class="form-select @error('category_id') is-invalid @enderror"
                                id="category_id" name="category_id" required>
                            <option value="">Select a category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}"
                                        {{ old('category_id', $medicineList->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->category_name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Choose the appropriate category for this medicine.</div>
                        @error('category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror"
                                  id="description" name="description" rows="4"
                                  placeholder="Enter a detailed description of the medicine, its uses, and any important information..."
                                  maxlength="500">{{ old('description', $medicineList->description) }}</textarea>
                        <div class="form-text">Optional but recommended. Maximum 500 characters.</div>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="preview-card">
                        <h6><i class="fa-solid fa-eye me-1"></i> Live Preview</h6>
                        <div class="preview-field">
                            <span class="preview-label">Name:</span>
                            <span class="preview-value" id="preview-name">{{ $medicineList->name }}</span>
                        </div>
                        <div class="preview-field">
                            <span class="preview-label">Category:</span>
                            <span class="preview-value" id="preview-category">{{ $medicineList->category->category_name }}</span>
                        </div>
                        <div class="preview-field">
                            <span class="preview-label">Description:</span>
                            <span class="preview-value" id="preview-description">
                                {{ $medicineList->description ?: 'No description' }}
                            </span>
                        </div>
                        <div class="preview-field">
                            <span class="preview-label">Status:</span>
                            <span class="preview-value">
                                @if($medicineList->isInUse())
                                    <span class="badge bg-success">In Use</span>
                                @else
                                    <span class="badge bg-secondary">Available</span>
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Update Medicine
                            </button>
                            <a href="{{ route('admin.medicine-list.index') }}" class="btn btn-secondary">
                                <i class="fa-solid fa-times me-2"></i> Cancel
                            </a>
                        </div>
                    </div>

                    @if($medicineList->isInUse())
                        <div class="alert alert-info mt-3">
                            <small>
                                <i class="fa-solid fa-exclamation-triangle me-1"></i>
                                <strong>Caution:</strong> This medicine is currently in use by {{ $medicineList->getUsageCount() }} user(s).
                                Any changes will immediately affect their medicine lists.
                            </small>
                        </div>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.getElementById('name');
    const categorySelect = document.getElementById('category_id');
    const descriptionInput = document.getElementById('description');

    const previewName = document.getElementById('preview-name');
    const previewCategory = document.getElementById('preview-category');
    const previewDescription = document.getElementById('preview-description');

    // Update preview in real-time
    function updatePreview() {
        const name = nameInput.value.trim();
        const categoryOption = categorySelect.options[categorySelect.selectedIndex];
        const category = categoryOption ? categoryOption.text : '';
        const description = descriptionInput.value.trim();

        previewName.textContent = name || 'Medicine name will appear here';
        previewCategory.textContent = category || 'Category will appear here';
        previewDescription.textContent = description || 'Description will appear here';
    }

    // Add event listeners
    nameInput.addEventListener('input', updatePreview);
    categorySelect.addEventListener('change', updatePreview);
    descriptionInput.addEventListener('input', updatePreview);

    // Character counter for description
    const maxLength = 500;
    const descriptionCounter = document.createElement('small');
    descriptionCounter.className = 'form-text text-muted';
    descriptionInput.parentNode.appendChild(descriptionCounter);

    descriptionInput.addEventListener('input', function() {
        const remaining = maxLength - this.value.length;
        descriptionCounter.textContent = `${remaining} characters remaining`;

        if (remaining < 50) {
            descriptionCounter.className = 'form-text text-warning';
        } else {
            descriptionCounter.className = 'form-text text-muted';
        }

        if (remaining < 0) {
            descriptionCounter.className = 'form-text text-danger';
            this.value = this.value.substring(0, maxLength);
        }
    });

    // Trigger initial preview update
    updatePreview();
    descriptionInput.dispatchEvent(new Event('input'));

    // Form validation enhancement
    const form = document.getElementById('medicineForm');
    form.addEventListener('submit', function(e) {
        const name = nameInput.value.trim();
        if (name.length < 2) {
            e.preventDefault();
            alert('Medicine name must be at least 2 characters long.');
            nameInput.focus();
            return false;
        }

        if (!categorySelect.value) {
            e.preventDefault();
            alert('Please select a category for the medicine.');
            categorySelect.focus();
            return false;
        }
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
