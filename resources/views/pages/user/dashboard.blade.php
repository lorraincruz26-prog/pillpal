@extends('layouts.user.app')

@section('title', 'Patient Dashboard')

@push('styles')
<style>
    .welcome-box {
      background: rgba(255,255,255,0.9);
      border-radius: 15px;
      padding: 20px 30px;
      margin-bottom: 30px;
      text-align: center;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }
    .welcome-box h3 { font-weight: bold; color: #0056b3; }

    .stat-card {
      background: rgba(255,255,255,0.95);
      border-radius: 15px;
      padding: 25px;
      text-align: center;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
      transition: 0.3s;
      height: 100%;
      min-height: 200px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    .stat-card:hover { transform: translateY(-8px); cursor: pointer; }
    .stat-card i { font-size: 40px; margin-bottom: 10px; color: #0056b3; }
    .stat-value { font-size: 2rem; font-weight: bold; }

    .chart-card {
      background: rgba(255,255,255,0.95);
      border-radius: 15px;
      padding: 20px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
      height: 400px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    /* Modal specific styling */
    .modal-header {
      border-bottom: none;
      padding: 20px 30px;
    }

    .modal-body {
      padding: 20px 30px;
      max-height: 70vh;
      overflow-y: auto;
    }

    .modal-content {
      border-radius: 15px;
      border: none;
      box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    }

    /* Table styling in modals */
    .modal .table {
      margin-bottom: 0;
      background: white;
    }

    .modal .table th {
      font-weight: 600;
      font-size: 0.9rem;
      white-space: nowrap;
    }

    .modal .table td {
      font-size: 0.85rem;
      vertical-align: middle;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
      .modal-body {
        padding: 15px;
        max-height: 60vh;
      }

      .modal .table {
        font-size: 0.75rem;
      }

      .modal .table th,
      .modal .table td {
        padding: 8px 4px;
        font-size: 0.7rem;
      }
    }
</style>
@endpush

@section('content')
@php
  $userId = auth()->id();
  $totalMedicines = auth()->user()->medicines()->count();
  $totalReminders = \App\Models\MedicineTime::whereHas('medicine', function($q) use ($userId) {
      $q->where('user_id', $userId);
  })->count();
  $totalTaken = \App\Models\MedicineTime::whereHas('medicine', function($q) use ($userId) {
      $q->where('user_id', $userId);
  })->where('status', 'Taken')->count();
  $totalMissed = \App\Models\MedicineTime::whereHas('medicine', function($q) use ($userId) {
      $q->where('user_id', $userId);
  })->where('status', 'Missed')->count();
@endphp

<div class="container">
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

  <div class="welcome-box">
    <h3>👋 Welcome back, {{ auth()->user()->name }}!</h3>
    <p>Here's an overview of today's activity.</p>
  </div>

  <div class="row g-4">
    <div class="col-md-4 col-sm-6">
      <a href="{{ route('medicines.index') }}" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-capsules"></i>
          <h6>My Medicines</h6>
          <p class="stat-value">{{ $totalMedicines }}</p>
        </div>
      </a>
    </div>

    <div class="col-md-4 col-sm-6">
      <a href="{{ route('doses.taken') }}" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-check-circle text-success"></i>
          <h6>Taken Doses</h6>
          <p class="stat-value">{{ $totalTaken }}</p>
        </div>
      </a>
    </div>

    <div class="col-md-4 col-sm-6">
      <a href="{{ route('doses.missed') }}" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-times-circle text-danger"></i>
          <h6>Missed Doses</h6>
          <p class="stat-value">{{ $totalMissed }}</p>
        </div>
      </a>
    </div>
  </div>

</div>
@endsection

