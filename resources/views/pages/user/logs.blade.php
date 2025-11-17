@extends('layouts.user.app')

@section('title', 'Medicine Logs')

@push('styles')
<style>
.card-glass {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(15px);
    border-radius:15px;
    padding:25px;
    border:none;
    box-shadow:0 10px 25px rgba(0,0,0,0.4);
}
.table th, .table td {
    color:black;
    vertical-align: middle;
}
.table-hover tbody tr:hover {
    background-color: rgba(0,123,255,0.1);
    transition: 0.3s;
}
.action-buttons .btn {
    padding: 4px 10px;
    font-size: 0.85rem;
}
@media (max-width: 768px) {
    .action-buttons {
        flex-direction: column;
    }
    .action-buttons .btn {
        width: 100%;
    }
}
</style>
@endpush

@section('content')
<div class="container my-5 pt-5">
    <div class="card-glass">
        <h3 style="color: white;"><i class="fa-solid fa-check-circle"></i> Medicine Logs</h3>
        <p class="mb-4" style="color: white;">All records of your medicine reminders with their status.</p>

        <div class="table-responsive">
        <table class="table table-hover align-middle table-bordered">
                <thead class="table-light">
                    <tr>
                        <th><i class="fa-solid fa-pills"></i> Medicine</th>
                        <th><i class="fa-solid fa-clock"></i> Time</th>
                        <th><i class="fa-solid fa-calendar-days"></i> Date</th>
                        <th><i class="fa-solid fa-clipboard-check"></i> Status</th>
                        <th><i class="fa-solid fa-gear"></i> Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->medicine->medicineList->name }}</td>
                        <td>{{ \Carbon\Carbon::parse($log->intake_time)->format('h:i A') }}</td>
                        <td>
                            @if (!empty($log->updated_at))
                                {{ $log->updated_at->format('F d, Y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if ($log->status === "Taken")
                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Taken</span>
                            @elseif ($log->status === "Missed")
                                <span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i> Missed</span>
                            @else
                                <span class="badge bg-warning text-dark"><i class="fa-solid fa-hourglass-half me-1"></i> Pending</span>
                            @endif
                        </td>
                        <td>
                            <div class="action-buttons d-flex gap-2">
                                <form method="POST" action="{{ route('logs.updateStatus') }}" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="medicine_id" value="{{ $log->medicine_id }}">
                                    <input type="hidden" name="intake_time" value="{{ $log->intake_time }}">
                                    <input type="hidden" name="status" value="Taken">
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fa-solid fa-check"></i> Taken
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('logs.updateStatus') }}" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="medicine_id" value="{{ $log->medicine_id }}">
                                    <input type="hidden" name="intake_time" value="{{ $log->intake_time }}">
                                    <input type="hidden" name="status" value="Missed">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fa-solid fa-xmark"></i> Missed
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center">No medicine logs found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Alarm sound -->
<audio id="alarmSound" src="{{ asset('img/alarm.mp3') }}" loop preload="auto"></audio>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add some interactive animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Animate stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = `all 0.6s ease ${index * 0.1}s`;
        observer.observe(card);
    });

    // Animate quick actions
    const quickActions = document.querySelector('.quick-actions');
    if (quickActions) {
        quickActions.style.opacity = '0';
        quickActions.style.transform = 'translateY(30px)';
        quickActions.style.transition = 'all 0.6s ease 0.4s';

        setTimeout(() => {
            quickActions.style.opacity = '1';
            quickActions.style.transform = 'translateY(0)';
        }, 400);
    }
});
</script>
@endpush
