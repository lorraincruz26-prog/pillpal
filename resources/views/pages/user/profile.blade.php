@extends('layouts.user.app')

@section('title', 'Patient Profile')

@push('styles')
<style>
:root {
  --primary: #4361ee;
  --primary-light: #4895ef;
  --secondary: #3f37c9;
  --accent: #4cc9f0;
  --dark: #1d3557;
  --success: #4ade80;
  --warning: #f59e0b;
  --danger: #ef4444;
  --gray: #6c757d;
  --card-bg: rgba(255, 255, 255, 0.95);
}

.profile-container {
  max-width: 1100px;
  margin: 0 auto;
  padding: 0 15px;
}

.profile-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}

.profile-header h1 {
  color: white;
  font-weight: 600;
  font-size: 2rem;
  margin: 0;
}

.profile-card {
  background: var(--card-bg);
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
  margin-bottom: 30px;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.profile-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
}

.profile-left {
  background: linear-gradient(135deg, var(--primary), var(--secondary));
  text-align: center;
  padding: 40px 20px;
  color: white;
  position: relative;
  overflow: hidden;
}

.profile-left::before {
  content: "";
  position: absolute;
  top: -50px;
  right: -50px;
  width: 150px;
  height: 150px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.1);
}

.profile-left::after {
  content: "";
  position: absolute;
  bottom: -80px;
  left: -30px;
  width: 120px;
  height: 120px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.1);
}

.profile-avatar {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 20px;
  position: relative;
  z-index: 2;
  border: 3px solid rgba(255, 255, 255, 0.3);
}

.profile-avatar i {
  font-size: 50px;
  color: white;
}

.profile-left h3 {
  font-weight: 600;
  margin: 10px 0 5px;
  position: relative;
  z-index: 2;
}

.profile-role {
  background: rgba(255, 255, 255, 0.2);
  padding: 5px 15px;
  border-radius: 20px;
  display: inline-block;
  font-size: 0.9rem;
  position: relative;
  z-index: 2;
}

.profile-right {
  padding: 40px 30px;
}

.section-title {
  font-size: 1.3rem;
  font-weight: 600;
  color: var(--primary);
  margin-bottom: 25px;
  padding-bottom: 10px;
  border-bottom: 2px solid rgba(67, 97, 238, 0.1);
  display: flex;
  align-items: center;
}

.section-title i {
  margin-right: 10px;
  font-size: 1.2rem;
}

.info-item {
  display: flex;
  margin-bottom: 20px;
  padding-bottom: 15px;
  border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

.info-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  background: rgba(67, 97, 238, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 15px;
  flex-shrink: 0;
}

.info-icon i {
  color: var(--primary);
  font-size: 1.1rem;
}

.info-content {
  flex: 1;
}

.info-label {
  font-size: 0.85rem;
  color: var(--gray);
  margin-bottom: 5px;
}

.info-value {
  font-weight: 500;
  color: var(--dark);
  word-break: break-word;
}

.action-buttons {
  display: flex;
  gap: 15px;
  margin-top: 30px;
  flex-wrap: wrap;
}

.btn-modern {
  padding: 12px 25px;
  border-radius: 12px;
  font-weight: 500;
  display: flex;
  align-items: center;
  transition: all 0.3s ease;
  border: none;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
}

.btn-modern i {
  margin-right: 8px;
  font-size: 1rem;
}

.btn-primary-modern {
  background: var(--primary);
  color: white;
}

.btn-primary-modern:hover {
  background: var(--secondary);
  transform: translateY(-2px);
  box-shadow: 0 6px 12px rgba(67, 97, 238, 0.2);
}

.btn-secondary-modern {
  background: white;
  color: var(--primary);
  border: 1px solid var(--primary);
}

.btn-secondary-modern:hover {
  background: rgba(67, 97, 238, 0.05);
  transform: translateY(-2px);
}

.btn-success-modern {
  background: var(--success);
  color: white;
}

.btn-success-modern:hover {
  background: #22c55e;
  transform: translateY(-2px);
  box-shadow: 0 6px 12px rgba(34, 197, 94, 0.2);
}

.modal-content {
  border-radius: 15px;
  border: none;
  overflow: hidden;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
}

.modal-header {
  background: linear-gradient(135deg, var(--primary), var(--secondary));
  color: white;
  border-bottom: none;
  padding: 20px 25px;
}

.modal-title {
  font-weight: 600;
}

.modal-body {
  padding: 25px;
}

.form-label {
  font-weight: 500;
  color: var(--dark);
  margin-bottom: 8px;
}

.form-control {
  padding: 12px 15px;
  border-radius: 10px;
  border: 1px solid #e0e0e0;
  transition: all 0.3s ease;
}

.form-control:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.15);
}

.password-toggle {
  position: absolute;
  right: 15px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--gray);
  cursor: pointer;
}

.password-input-group {
  position: relative;
}

.modal-footer {
  border-top: 1px solid #e9ecef;
  padding: 20px 25px;
}

@media (max-width: 768px) {
  .profile-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 15px;
  }

  .profile-left {
    padding: 30px 15px;
  }

  .profile-right {
    padding: 30px 20px;
  }

  .action-buttons {
    flex-direction: column;
  }

  .btn-modern {
    width: 100%;
    justify-content: center;
  }
}
</style>
@endpush

@section('content')
<div class="profile-container">
  <div class="profile-header">
    <h1><i class="fa-solid fa-user-circle me-2"></i>Patient Profile</h1>
    <a href="{{ route('dashboard') }}" class="btn btn-secondary-modern btn-modern">
      <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
    </a>
  </div>

  <div class="profile-card row g-0">
    <div class="col-md-4 profile-left">
      <div class="profile-avatar">
        <i class="fa-solid fa-user-md"></i>
      </div>
      <h3>{{ $user->name }}</h3>
      <div class="profile-role">Patient</div>
    </div>

    <div class="col-md-8 profile-right">
      <div class="section-title">
        <i class="fa-solid fa-id-card"></i> Personal Information
      </div>

      <div class="info-item">
        <div class="info-icon">
          <i class="fa-solid fa-user"></i>
        </div>
        <div class="info-content">
          <div class="info-label">Full Name</div>
          <div class="info-value">{{ $user->name }}</div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-icon">
          <i class="fa-solid fa-envelope"></i>
        </div>
        <div class="info-content">
          <div class="info-label">Email Address</div>
          <div class="info-value">{{ $user->email }}</div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-icon">
          <i class="fa-solid fa-user-shield"></i>
        </div>
        <div class="info-content">
          <div class="info-label">Account Role</div>
          <div class="info-value">Patient</div>
        </div>
      </div>

      <div class="action-buttons">
        <button class="btn btn-primary-modern btn-modern" data-bs-toggle="modal" data-bs-target="#editModal">
          <i class="fa-solid fa-pen-to-square"></i> Edit Profile
        </button>
        <button class="btn btn-success-modern btn-modern" data-bs-toggle="modal" data-bs-target="#passwordModal">
          <i class="fa-solid fa-key"></i> Change Password
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Profile</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" class="form-control" name="name" value="{{ $user->name }}" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" class="form-control" name="email" value="{{ $user->email }}" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary-modern btn-modern" data-bs-dismiss="modal">
            <i class="fa-solid fa-xmark"></i> Cancel
          </button>
          <button type="submit" class="btn btn-primary-modern btn-modern">
            <i class="fa-solid fa-floppy-disk"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="passwordModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="{{ route('profile.password') }}">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title"><i class="fa-solid fa-key me-2"></i>Change Password</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Current Password</label>
            <div class="password-input-group">
              <input type="password" class="form-control" name="current_password" required>
              <button type="button" class="password-toggle" onclick="togglePassword(this)">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">New Password</label>
            <div class="password-input-group">
              <input type="password" class="form-control" name="new_password" required>
              <button type="button" class="password-toggle" onclick="togglePassword(this)">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <div class="password-input-group">
              <input type="password" class="form-control" name="new_password_confirmation" required>
              <button type="button" class="password-toggle" onclick="togglePassword(this)">
                <i class="fa-solid fa-eye"></i>
              </button>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary-modern btn-modern" data-bs-dismiss="modal">
            <i class="fa-solid fa-xmark"></i> Cancel
          </button>
          <button type="submit" class="btn btn-success-modern btn-modern">
            <i class="fa-solid fa-key"></i> Change Password
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function togglePassword(button) {
  const input = button.parentElement.querySelector('input');
  const icon = button.querySelector('i');
  
  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
}
</script>
@endpush
