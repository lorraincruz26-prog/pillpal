@extends('layouts.admin.app')

@section('title', 'Medicines Reports')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">
<style>
.card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
    margin-top: 20px;
}
.card h3 {
    font-weight: bold;
    color: #010203ff;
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
.dt-buttons .btn {
    background: #0056b3 !important;
    color: #fff !important;
    border-radius: 8px;
    margin-right: 5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: nowrap;
}
.dt-buttons .btn i {
    margin-right: 5px;
}
.dt-buttons .btn:hover {
    background: #003d80 !important;
}

/* Responsive table scroll */
.table-responsive {
    overflow-x: auto;
}
.table th, .table td {
    white-space: nowrap;
    min-width: 120px;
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
/* Adjust table font on small screens */
@media (max-width: 768px) {
    .table th, .table td {
        font-size: 0.85rem;
        padding: 6px 8px;
    }
    .navbar-brand {
        font-size:1rem;
    }
    .navbar-nav .nav-link {
        font-size:0.9rem;
        margin-left:5px;
    }
}
</style>
@endpush

@section('content')
<div class="container">
    <div class="card">
        <h3><i class="fa-solid fa-chart-line me-2"></i> Medicines Reports</h3>
        <p class="mb-4">Comprehensive reports of all medicines and their intake tracking across the system.</p>

        <div class="table-responsive mt-3">
            <table id="reportTable" class="table table-bordered table-striped align-middle text-center">
                <thead>
                    <tr>
                        <th><i class="fas fa-user"></i> Full Name</th>
                        <th><i class="fas fa-pills"></i> Medicine</th>
                        <th><i class="fas fa-tablets"></i> Dosage</th>
                        <th><i class="fas fa-clock"></i> Frequency</th>
                        <th><i class="fas fa-hourglass-start"></i> Time of Intake</th>
                        <th><i class="fas fa-calendar-alt"></i> Start Date</th>
                        <th><i class="fas fa-calendar-check"></i> End Date</th>
                        <th><i class="fas fa-sticky-note"></i> Notes</th>
                        <th><i class="fas fa-bell"></i> Reminder Type</th>
                        <th><i class="fas fa-tags"></i> Category</th>
                        <th><i class="fas fa-clock"></i> Intake Time</th>
                        <th><i class="fas fa-check-circle"></i> Status</th>
                    </tr>
                </thead>
                <tbody id="reportsTableBody">
                    @forelse ($reports as $report)
                        @php
                            $hasTimes = $report->medicineTimes && $report->medicineTimes->count() > 0;
                            $userName = $report->user ? $report->user->name : 'N/A';
                            $medicineName = $report->medicineList ? $report->medicineList->name : 'N/A';
                            $categoryName = $report->medicineList && $report->medicineList->category ? $report->medicineList->category->category_name : 'N/A';
                            $reminderType = $report->reminderType ? $report->reminderType->type_name : 'N/A';
                        @endphp

                        @if($hasTimes)
                            @foreach($report->medicineTimes as $time)
                                @php
                                    $intakeTime = $time && $time->intake_time ? \Carbon\Carbon::parse($time->intake_time)->format('H:i') : 'N/A';
                                    $statusBadge = match($time ? $time->status : null) {
                                        'Taken' => '<span class="badge bg-success"><i class="fa-solid fa-check"></i> Taken</span>',
                                        'Missed' => '<span class="badge bg-danger"><i class="fa-solid fa-xmark"></i> Missed</span>',
                                        default => '<span class="badge bg-secondary"><i class="fa-solid fa-hourglass-half"></i> Pending</span>'
                                    };
                                @endphp
                                <tr data-medicine-id="{{ $report->id }}" data-time-id="{{ $time->id }}">
                                    <td>{{ $userName }}</td>
                                    <td>{{ $medicineName }}</td>
                                    <td>{{ $report->dosage ?? 'N/A' }}</td>
                                    <td>{{ $report->frequency ?? 'N/A' }}</td>
                                    <td>{{ $report->time_of_intake ? \Carbon\Carbon::parse($report->time_of_intake)->format('H:i') : 'N/A' }}</td>
                                    <td>{{ $report->start_date ? $report->start_date->format('M d, Y') : 'N/A' }}</td>
                                    <td>{{ $report->end_date ? $report->end_date->format('M d, Y') : '-' }}</td>
                                    <td>{{ $report->notes ?? '-' }}</td>
                                    <td>{{ $reminderType }}</td>
                                    <td>{{ $categoryName }}</td>
                                    <td>{{ $intakeTime }}</td>
                                    <td>{!! $statusBadge !!}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr data-medicine-id="{{ $report->id }}">
                                <td>{{ $userName }}</td>
                                <td>{{ $medicineName }}</td>
                                <td>{{ $report->dosage ?? 'N/A' }}</td>
                                <td>{{ $report->frequency ?? 'N/A' }}</td>
                                <td>{{ $report->time_of_intake ? \Carbon\Carbon::parse($report->time_of_intake)->format('H:i') : 'N/A' }}</td>
                                <td>{{ $report->start_date ? $report->start_date->format('M d, Y') : 'N/A' }}</td>
                                <td>{{ $report->end_date ? $report->end_date->format('M d, Y') : '-' }}</td>
                                <td>{{ $report->notes ?? '-' }}</td>
                                <td>{{ $reminderType }}</td>
                                <td>{{ $categoryName }}</td>
                                <td>-</td>
                                <td><span class="badge bg-warning text-dark"><i class="fa-solid fa-clock"></i> Scheduled</span></td>
                            </tr>
                        @endif
                    @empty
                        <tr class="no-data-row">
                            <td colspan="12" class="text-center">No medicine reports found in the system.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reports->count() > 0)
            <div class="mt-3">
                <small class="text-muted">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    Showing comprehensive reports for {{ $reports->count() }} medicine{{ $reports->count() > 1 ? 's' : '' }} from {{ $reports->pluck('user.name')->unique()->count() }} user{{ $reports->pluck('user.name')->unique()->count() > 1 ? 's' : '' }}
                </small>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script>
$(document).ready(function() {
    // Wait for all content to be loaded
    setTimeout(function() {
        initializeDataTable();
    }, 100);
});

function initializeDataTable() {
    try {
        // Check if table exists and has rows
        const $table = $('#reportTable');
        const $tbody = $('#reportsTableBody');

        if ($table.length === 0) {
            console.error('Report table not found');
            return;
        }

        if ($tbody.find('tr').length === 0) {
            console.log('No data rows found, skipping DataTable initialization');
            return;
        }

        // Check for no-data row
        if ($tbody.find('.no-data-row').length > 0) {
            console.log('Only no-data row found, skipping DataTable initialization');
            return;
        }

        console.log('Initializing DataTable with', $tbody.find('tr').length, 'rows');

        $table.DataTable({
            dom: 'Bfrtip',
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fa-solid fa-file-excel me-2"></i> Export to Excel',
                    className: 'btn btn-success',
                    title: 'Medicines_Report',
                    filename: 'Medicines_Report_' + new Date().toISOString().slice(0,10),
                    exportOptions: { columns: ':visible' }
                }
            ],
            pageLength: 10,
            responsive: true,
            order: [[0, 'asc'], [1, 'asc']], // Sort by user name, then medicine name
            columnDefs: [
                { orderable: false, targets: [7, 11] } // Make Notes and Status columns non-sortable
            ],
            initComplete: function() {
                console.log('✅ DataTable initialized successfully');
            },
            drawCallback: function() {
                // Ensure badges are properly displayed after draw
                $('.badge').css('display', 'inline-flex');
            },
            language: {
                emptyTable: "No medicine reports found in the system."
            }
        });

    } catch (error) {
        console.error('❌ DataTables initialization error:', error);
        // Fallback: hide DataTables features and show basic table
        $('#reportTable').removeClass('dataTable');
        $('.dt-buttons').hide();
        console.log('⚠️ DataTables disabled, showing basic table');
    }
}
</script>
@endpush
