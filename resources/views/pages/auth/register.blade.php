@extends('layouts.app')
@section('title', 'Register')
@push('styles')
<style>
    body {
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding: 0;
        background: url('{{ asset("assets/images/3.jpg") }}') no-repeat center center/cover;
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        position: relative;
        overflow-x: hidden;
    }
    
    body::before {
        content: "";
        position: absolute;
        top: 0; 
        left: 0; 
        right: 0; 
        bottom: 0;
        background: linear-gradient(to bottom right, rgba(0,80,255,0.7), rgba(0,0,0,0.6));
        z-index: 1;
    }
    
    .register-wrapper {
        position: relative;
        z-index: 2;
        width: 100%;
        max-width: 480px;
        padding: 20px;
        margin: 40px auto;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .register-container {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(15px);
        padding: 35px 40px;
        border-radius: 20px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        width: 100%;
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .logo {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 25px;
        font-size: 50px;
        width: 90px;
        height: 90px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(12px);
        border: 2px solid rgba(255, 255, 255, 0.3);
        color: #fff;
        margin-left: auto;
        margin-right: auto;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }
    
    .register-container h2 {
        text-align: center;
        margin-bottom: 30px;
        font-weight: 700;
        font-size: 1.8rem;
        background: linear-gradient(180deg, #ffffff 20%, #d9f1ff 60%, #a0e0ff 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .form-label {
        font-weight: 500;
        margin-bottom: 8px;
        font-size: 0.95rem;
        color: #fff;
    }
    
    .form-label i {
        margin-right: 6px;
        opacity: 0.9;
    }
    
    .form-control, .form-select {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #fff;
        padding: 12px 15px;
        border-radius: 10px;
        transition: all 0.3s ease;
    }
    
    .form-control:focus, .form-select:focus {
        background: rgba(255, 255, 255, 0.3);
        color: #fff;
        box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.3);
        border-color: rgba(79, 172, 254, 0.5);
    }
    
    .form-control::placeholder { 
        color: rgba(255, 255, 255, 0.7);
    }
    
    .form-select option { 
        background: rgba(0, 0, 50, 0.95); 
        color: #fff; 
    }
    
    .input-group-text {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-left: none;
    }
    
    .mb-3 {
        margin-bottom: 20px !important;
    }
    
    .btn-custom, .btn-cancel {
        width: 100%;
        padding: 13px;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        font-size: 1rem;
    }
    
    .btn-custom {
        background: linear-gradient(135deg, #4facfe 0%, #00a8ff 100%);
        color: #fff;
        box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);
    }
    
    .btn-custom:hover { 
        background: linear-gradient(135deg, #00a8ff 0%, #0066cc 100%);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(79, 172, 254, 0.5);
    }
    
    .btn-cancel {
        background: linear-gradient(135deg, #ff0707ff 0%, #cc0000 100%);
        color: #fff;
        box-shadow: 0 4px 15px rgba(255, 7, 7, 0.4);
    }
    
    .btn-cancel:hover { 
        background: linear-gradient(135deg, #cc0000 0%, #6b0307ff 100%);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255, 7, 7, 0.5);
    }
    
    .d-flex.gap-2 {
        gap: 12px !important;
        margin-top: 25px;
    }
    
    .links { 
        text-align: center; 
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .links p {
        margin: 0;
        font-size: 0.95rem;
        color: rgba(255, 255, 255, 0.9);
    }
    
    .links a { 
        text-decoration: none; 
        transition: all 0.3s ease;
    }
    
    .register-link { 
        color: #ff6b6b !important; 
        font-weight: 600;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }
    
    .register-link:hover {
        color: #ff4757 !important;
        text-decoration: underline;
    }
    
    .alert {
        border-radius: 10px;
        border: none;
        backdrop-filter: blur(10px);
        margin-bottom: 20px;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.9);
        color: #fff;
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.9);
        color: #fff;
    }
    
    .alert ul {
        padding-left: 20px;
    }
    
    .invalid-feedback {
        background: rgba(220, 53, 69, 0.9);
        padding: 5px 10px;
        border-radius: 5px;
        color: #fff;
        margin-top: 5px;
        font-size: 0.875rem;
    }
    
    .is-invalid {
        border-color: rgba(220, 53, 69, 0.8) !important;
        color: #fff;
    }

    /* Responsive Design */
    @media (max-width: 576px) {
        .register-wrapper {
            padding: 15px;
            margin: 30px auto;
        }
        
        .register-container {
            padding: 25px 20px;
        }
        
        .logo {
            width: 75px;
            height: 75px;
            font-size: 40px;
            margin-bottom: 20px;
        }
        
        .register-container h2 {
            font-size: 1.5rem;
            margin-bottom: 20px;
        }
        
        .form-control, .form-select {
            padding: 10px 12px;
        }
        
        .btn-custom, .btn-cancel {
            padding: 11px;
            font-size: 0.95rem;
        }
        
        .d-flex.gap-2 {
            flex-direction: column;
            gap: 10px !important;
        }
    }
    
    @media (min-height: 900px) {
        .register-wrapper {
            margin: 60px auto;
        }
    }
    
    @media (max-height: 700px) {
        .register-wrapper {
            margin: 20px auto;
        }
        
        .register-container {
            padding: 25px 35px;
        }
        
        .logo {
            width: 70px;
            height: 70px;
            font-size: 35px;
            margin-bottom: 15px;
        }
        
        .register-container h2 {
            margin-bottom: 20px;
            font-size: 1.6rem;
        }
        
        .mb-3 {
            margin-bottom: 15px !important;
        }
    }
</style>
@endpush

@section('content')
<div class="register-wrapper" data-aos="fade-up">
    <div class="register-container">
        <div class="logo">
            <i class="fa-solid fa-pills"></i>
        </div>
        <h2>Create Account</h2>
        
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label"><i class="fa-solid fa-user"></i> Full Name</label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                       placeholder="Enter your full name" value="{{ old('name') }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fa-solid fa-envelope"></i> Email</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                       placeholder="Enter your email" value="{{ old('email') }}" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fa-solid fa-lock"></i> Password</label>
                <div class="input-group">
                    <input type="password" id="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Enter your password" required>
                    <span class="input-group-text bg-transparent text-white" onclick="togglePassword()" style="cursor:pointer;">
                        <i class="fa-solid fa-eye" id="eye-icon"></i>
                    </span>
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fa-solid fa-lock"></i> Confirm Password</label>
                <div class="input-group">
                    <input type="password" id="password-confirm" name="password_confirmation"
                           class="form-control @error('password_confirmation') is-invalid @enderror"
                           placeholder="Confirm your password" required>
                    <span class="input-group-text bg-transparent text-white" onclick="togglePasswordConfirm()" style="cursor:pointer;">
                        <i class="fa-solid fa-eye" id="eye-icon-confirm"></i>
                    </span>
                </div>
                @error('password_confirmation')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fa-solid fa-user-shield"></i> Role</label>
                <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                    <option value="" disabled {{ old('role') ? '' : 'selected' }}>Select your role</option>
                    <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Caregiver</option>
                    <option value="user" {{ old('role') == 'user' ? 'selected' : '' }}>Patient</option>
                </select>
                @error('role')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-custom flex-fill">Register</button>
                <a href="{{ route('welcome') }}" class="btn btn-cancel flex-fill">Cancel</a>
            </div>
        </form>
        
        <div class="links">
            <p>Already have an account? <a href="{{ route('login') }}" class="register-link">Login</a></p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    AOS.init({ duration: 1000, once: true });
    
    function togglePassword() {
        const password = document.getElementById("password");
        const eyeIcon = document.getElementById("eye-icon");
        if (password.type === "password") {
            password.type = "text";
            eyeIcon.classList.remove("fa-eye");
            eyeIcon.classList.add("fa-eye-slash");
        } else {
            password.type = "password";
            eyeIcon.classList.remove("fa-eye-slash");
            eyeIcon.classList.add("fa-eye");
        }
    }
    
    function togglePasswordConfirm() {
        const password = document.getElementById("password-confirm");
        const eyeIcon = document.getElementById("eye-icon-confirm");
        if (password.type === "password") {
            password.type = "text";
            eyeIcon.classList.remove("fa-eye");
            eyeIcon.classList.add("fa-eye-slash");
        } else {
            password.type = "password";
            eyeIcon.classList.remove("fa-eye-slash");
            eyeIcon.classList.add("fa-eye");
        }
    }
</script>
@endpush