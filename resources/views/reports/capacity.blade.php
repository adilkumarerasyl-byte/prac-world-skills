@extends('layouts.app')

@section('content')
    <div class="border-bottom mb-3 pt-3 pb-2">
        <h1 class="h2">{{ $event->name }}</h1>
        <span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>
    </div>

    <div class="mb-3 pt-3 pb-2">
        <h2 class="h4">Room Capacity</h2>
    </div>

    <canvas id="capacityChart" height="120"></canvas>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('capacityChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($labels),
            datasets: [
                {
                    label: 'Attendees',
                    data: @json($attendees),
                    backgroundColor: @json($colors),
                },
                {
                    label: 'Capacity',
                    data: @json($capacities),
                    backgroundColor: 'rgba(134, 184, 240, 0.85)',
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                x: {
                    title: { display: true, text: 'Sessions' }
                },
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Capacity' }
                }
            }
        }
    });
</script>
@endpush
