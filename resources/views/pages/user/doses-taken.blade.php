@extends('layouts.user.app')

@section('title', 'Doses Taken')

@push('styles')
<style>
    .page-header {
        background: rgba(255,255,255,0.95);
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }

    .page-header h2 {
        color: #0056b3;
        margin: 0;
        font-weight: bold;
    }

    .page-header p {
        color: #666;
        margin: 10px 0 0 0;
    }

    .content-card {
        background: rgba(255,255,255,0.95);
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }

    .badge-success-custom {
        background: linear-gradient(135deg, #28a745, #22c55e);
        color: white;
        padding: 6px 12px;
        border-radius: 6px;
        font-weight: 600;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .btn-back {
        background: linear-gradient(135deg, #6c757d, #5a6268);
        border: none;
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .btn-back:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        color: white;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #6c757d;
    }

    .empty-state i {
        font-size: 5rem;
        margin-bottom: 20px;
        opacity: 0.3;
        color: #28a745;
    }

    @media (max-width: 768px) {
        .page-header {
            padding: 15px;
        }

        .content-card {
            padding: 15px;
        }

        .table {
            font-size: 0.85rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container">
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2><i class="fa-solid fa-check-circle text-success me-2"></i>Doses Taken</h2>
                <p>View all your completed medication doses</p>
            </div>
            <a href="{{ route('dashboard') }}" class="btn btn-back mt-2 mt-md-0">
                <i class="fa-solid fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>
    </div>

    <div class="content-card">
        @php
            $userId = auth()->id();
            $takenList = \App\Models\MedicineTime::with('medicine.medicineList.category')
                ->whereHas('medicine', function($q) use ($userId) {
                    $q->where('user_id', $userId);
                })
                ->where('status', 'Taken')
                ->orderBy('updated_at', 'desc')
                ->get();
        @endphp

        @if($takenList->count() > 0)
            <div class="alert alert-success mb-4">
                <i class="fa-solid fa-check-circle me-2"></i>
                <strong>Great job!</strong> You have completed {{ $takenList->count() }} dose{{ $takenList->count() > 1 ? 's' : '' }}.
            </div>

            <div class="table-wrapper">
                <table class="table table-hover table-striped align-middle">
                    <thead class="table-success">
                        <tr>
                            <th>#</th>
                            <th>Medicine Name</th>
                            <th>Dosage</th>
                            <th>Category</th>
                            <th>Scheduled Time</th>
                            <th>Taken At</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($takenList as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><strong>{{ $row->medicine->medicineList->name }}</strong></td>
                            <td>{{ $row->medicine->dosage }}</td>
                            <td>
                                <span class="badge bg-info">{{ $row->medicine->medicineList->category->category_name }}</span>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($row->intake_time)->format('M d, Y - h:i A') }}</td>
                            <td>{{ $row->updated_at->format('M d, Y - h:i A') }}</td>
                            <td>
                                <span class="badge-success-custom">
                                    <i class="fa-solid fa-check me-1"></i>{{ $row->status }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <i class="fa-solid fa-check-circle"></i>
                <h4>No Doses Taken Yet</h4>
                <p class="text-muted">You haven't marked any doses as taken yet.<br>
                Start tracking your medication intake from the medicines page.</p>
                <a href="{{ route('medicines.index') }}" class="btn btn-primary mt-3">
                    <i class="fa-solid fa-capsules me-2"></i>View My Medicines
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

