<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">

    <title>{{ config('app.name', 'PillPal') }} | @yield('title', 'Dashboard')</title>

    <!-- Bootstrap & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Medicine Reminder System CSS -->
    @vite('resources/css/medicine-reminders.css')

    <style>
        /* Ensure SweetAlert has highest z-index and is clickable */
        .swal2-container {
            z-index: 20000 !important;
            pointer-events: auto !important;
        }

        .swal2-popup {
            z-index: 20001 !important;
            pointer-events: auto !important;
        }

        .sweet-alert-actions button {
            z-index: 20002 !important;
            pointer-events: auto !important;
            position: relative !important;
        }
    </style>

    @stack('styles')

    <style>
        :root {
            --primary: #0056b3;
            --primary-light: #4dabf7;
            --accent: #00aaff;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('{{ asset("assets/images/3.jpg") }}') no-repeat center center/cover;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(2deg, rgba(0, 91, 187, 0.8), rgba(0, 34, 102, 0.8));
            z-index: 0;
            pointer-events: none;
        }

        .main-container {
            margin-top: 100px;
            position: relative;
            z-index: 1;
            padding: 20px;
        }

        /* Modal styling - ensure proper behavior */
        .modal {
            z-index: 1055;
        }

        .modal-backdrop {
            z-index: 1050;
        }

        /* Fix modal scrolling and interaction */
        body.modal-open {
            overflow: hidden !important;
        }

        .modal-open .modal {
            overflow-x: hidden;
            overflow-y: auto;
        }

        /* Ensure modal content is clickable */
        .modal-dialog {
            pointer-events: auto;
        }

        .modal-content {
            pointer-events: auto;
        }

        /* Smooth modal animations */
        .modal.fade .modal-dialog {
            transition: transform 0.3s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    @include('components.user.navbar')

    <main class="main-container">
        @if(session('success'))
            <div class="container">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="container">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Global Notification Service -->

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Medicine Reminder System JS -->
    @vite('resources/js/medicine-reminders.js')

    <script>
        // Ensure SweetAlert2 is loaded before initializing reminder system
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                console.log('SweetAlert2 loaded successfully');
            } else {
                console.error('SweetAlert2 not loaded');
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
