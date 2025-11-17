@extends('layouts.admin.app')

@section('title', 'Admin Dashboard')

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
</style>
@endpush

@section('content')
@php
  $totalUsers = \App\Models\User::count();
  $totalMedicines = \App\Models\MedicineList::count();
  $totalReminders = \App\Models\MedicineTime::count();
  $totalTaken = \App\Models\MedicineTime::where('status', 'Taken')->count();
  $totalMissed = \App\Models\MedicineTime::where('status', 'Missed')->count();
  
  $userRoles = \App\Models\User::select('role', \DB::raw('count(*) as total'))
    ->groupBy('role')
    ->get();
  $roleLabels = $userRoles->pluck('role')->toArray();
  $roleCounts = $userRoles->pluck('total')->toArray();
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
    <div class="col-md-2 col-sm-6">
      <a href="{{ route('admin.users.index') }}" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-users"></i>
          <h6>Total Users</h6>
          <p class="stat-value">{{ $totalUsers }}</p>
        </div>
      </a>
    </div>

    <div class="col-md-2 col-sm-6">
      <a href="{{ route('admin.medicine-list.index') }}" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-capsules"></i>
          <h6>Total Medicines</h6>
          <p class="stat-value">{{ $totalMedicines }}</p>
        </div>
      </a>
    </div>

    <div class="col-md-2 col-sm-6">
      <a href="{{ route('admin.logs.index') }}" class="text-decoration-none text-dark">
        <div class="stat-card">
          <i class="fa-solid fa-bell"></i>
          <h6>Reminders</h6>
          <p class="stat-value">{{ $totalReminders }}</p>
        </div>
      </a>
    </div>

    <div class="col-md-3 col-sm-6">
      <div class="stat-card" data-bs-toggle="modal" data-bs-target="#takenModal">
        <i class="fa-solid fa-check-circle text-success"></i>
        <h6>Taken Doses</h6>
        <p class="stat-value">{{ $totalTaken }}</p>
      </div>
    </div>

    <div class="col-md-3 col-sm-6">
      <div class="stat-card" data-bs-toggle="modal" data-bs-target="#missedModal">
        <i class="fa-solid fa-times-circle text-danger"></i>
        <h6>Missed Doses</h6>
        <p class="stat-value">{{ $totalMissed }}</p>
      </div>
    </div>
  </div>

  <!-- ✅ Charts -->
  <div class="row g-4 mt-4">
    <div class="col-md-6">
      <div class="chart-card">
        <h5><i class="fa-solid fa-chart-pie me-2"></i> Taken vs Missed</h5>
        <canvas id="takenMissedChart"></canvas>
      </div>
    </div>

    <div class="col-md-6">
      <div class="chart-card">
        <h5><i class="fa-solid fa-chart-column me-2"></i> Users by Role</h5>
        <canvas id="usersChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- ✅ Taken Modal -->
<div class="modal fade" id="takenModal" tabindex="-1" aria-labelledby="takenModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="takenModalLabel"><i class="fa-solid fa-check-circle me-2"></i>Taken Doses</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-striped text-center align-middle">
          <thead class="table-success">
            <tr>
              <th>ID</th>
              <th>Medicine ID</th>
              <th>Medicine Name</th>
              <th>Dosage</th>
              <th>Frequency</th>
              <th>Category</th>
              <th>Intake Time</th>
              <th>Created At</th>
              <th>Updated At</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @php
              $takenList = \App\Models\MedicineTime::with('medicine.medicineList.category')
                ->where('status', 'Taken')->get();
            @endphp
            @foreach($takenList as $row)
            <tr>
              <td>{{ $row->id }}</td>
              <td>{{ $row->medicine_id }}</td>
              <td>{{ $row->medicine->medicineList->name }}</td>
              <td>{{ $row->medicine->dosage }}</td>
              <td>{{ $row->medicine->frequency }}</td>
              <td>{{ $row->medicine->medicineList->category->category_name }}</td>
              <td>{{ \Carbon\Carbon::parse($row->intake_time)->format('H:i') }}</td>
              <td>{{ $row->created_at->format('M d, Y H:i') }}</td>
              <td>{{ $row->updated_at->format('M d, Y H:i') }}</td>
              <td><span class="badge bg-success">{{ $row->status }}</span></td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ✅ Missed Modal -->
<div class="modal fade" id="missedModal" tabindex="-1" aria-labelledby="missedModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="missedModalLabel"><i class="fa-solid fa-times-circle me-2"></i>Missed Doses</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-striped text-center align-middle">
          <thead class="table-danger">
            <tr>
              <th>ID</th>
              <th>Medicine ID</th>
              <th>Medicine Name</th>
              <th>Dosage</th>
              <th>Frequency</th>
              <th>Category</th>
              <th>Intake Time</th>
              <th>Created At</th>
              <th>Updated At</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @php
              $missedList = \App\Models\MedicineTime::with('medicine.medicineList.category')
                ->where('status', 'Missed')->get();
            @endphp
            @foreach($missedList as $row)
            <tr>
              <td>{{ $row->id }}</td>
              <td>{{ $row->medicine_id }}</td>
              <td>{{ $row->medicine->medicineList->name }}</td>
              <td>{{ $row->medicine->dosage }}</td>
              <td>{{ $row->medicine->frequency }}</td>
              <td>{{ $row->medicine->medicineList->category->category_name }}</td>
              <td>{{ \Carbon\Carbon::parse($row->intake_time)->format('H:i') }}</td>
              <td>{{ $row->created_at->format('M d, Y H:i') }}</td>
              <td>{{ $row->updated_at->format('M d, Y H:i') }}</td>
              <td><span class="badge bg-danger">{{ $row->status }}</span></td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
const takenMissedCtx = document.getElementById('takenMissedChart').getContext('2d');
new Chart(takenMissedCtx, {
    type: 'doughnut',
    data: {
        labels: ['Taken', 'Missed'],
        datasets: [{
            data: [{{ $totalTaken }}, {{ $totalMissed }}],
            backgroundColor: ['#28a745', '#dc3545'],
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

const usersCtx = document.getElementById('usersChart').getContext('2d');
new Chart(usersCtx, {
    type: 'bar',
    data: {
        labels: {!! json_encode($roleLabels) !!},
        datasets: [{
            label: 'Users',
            data: {!! json_encode($roleCounts) !!},
            backgroundColor: '#007bff'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>
@endpush
