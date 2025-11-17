@extends('layouts.app')

@section('title', 'Login')

@push('styles')
<style>
    body {
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding: 0;
        background: url('{{ asset("assets/images/3.jpg") }}') no-repeat center center/cover;
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        position: relative;
    }
    body::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: linear-gradient(to bottom right, rgba(0,80,255,0.7), rgba(0,0,0,0.6));
        z-index: 1;
    }
    .login-container {
        position: relative;
        z-index: 2;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        width: 100%;
        max-width: 420px;
        color: #fff;
    }
    .logo {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 20px;
        font-size: 60px;
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #fff;
        margin-left: auto;
        margin-right: auto;
    }
    .login-container h2 {
        text-align: center;
        margin-bottom: 25px;
        font-weight: 700;
        font-size: 2rem;
        background: linear-gradient(180deg, #ffffff 20%, #d9f1ff 60%, #a0e0ff 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .form-control {
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: #fff;
    }
    .form-control:focus {
        background: rgba(255, 255, 255, 0.3);
        box-shadow: none;
        color: #fff;
    }
    .form-control::placeholder {
        color: #e0e0e0;
    }
    .btn-custom, .btn-cancel {
        width: 100%;
        padding: 12px;
        border-radius: 10px;
        font-weight: 600;
        transition: 0.3s;
    }
    .btn-custom {
        background: #4facfe;
        border: none;
        color: #fff;
    }
    .btn-custom:hover {
        background: #0066cc;
        transform: scale(1.03);
    }
    .btn-cancel {
        background: #ff0707ff;
        border: none;
        color: #fff;
    }
    .btn-cancel:hover {
        background: #6b0307ff;
        transform: scale(1.03);
    }
    .links {
        text-align: center;
        margin-top: 15px;
    }
    .links a {
        color: #fff;
        text-decoration: none;
        transition: 0.3s;
    }
    .links a:hover {
        color: #d9f1ff;
    }
    .register-link {
        color: red !important;
        font-weight: 600;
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
</style>
@endpush

@section('content')
<div class="login-container" data-aos="fade-up">
    <div class="logo">
        <i class="fa-solid fa-pills"></i>
    </div>
    <h2>Login to {{ config('app.name', 'PillPal') }}</h2>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('login.authenticate') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label"><i class="fa-solid fa-user"></i> Email</label>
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
                <span class="input-group-text bg-transparent border-0 text-white" onclick="togglePassword()" style="cursor:pointer;">
                    <i class="fa-solid fa-eye" id="eye-icon"></i>
                </span>
            </div>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3 form-check">
            <input type="checkbox" class="form-check-input" id="remember" name="remember">
            <label class="form-check-label" for="remember">
                Remember me
            </label>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-custom flex-fill">Login</button>
            <a href="{{ route('welcome') }}" class="btn btn-cancel flex-fill">Cancel</a>
        </div>
    </form>
    <div class="links">
        <p>Don't have an account? <a href="{{ route('register') }}" class="register-link">Register</a></p>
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
</script>
@endpush
