@extends('layouts.app')

@section('content')
<x-legal.page-header title="Reports" subtitle="Operational snapshot for firm leadership" />

<div class="reports-kpi-grid mb-4">
    <x-legal.kpi label="Leads today" :value="$stats['leads']" />
    <x-legal.kpi label="Calls today" :value="$stats['calls']" />
    <x-legal.kpi label="Appointments today" :value="$stats['appointments']" />
    <x-legal.kpi label="Conversions today" :value="$stats['conversions']" />
</div>

<x-legal.card>
    <div class="legal-empty">
        <h3>Insights workspace</h3>
        <p class="mb-0">Detailed attribution and trend reports will expand here. Today’s operational KPIs are available above.</p>
    </div>
</x-legal.card>
@endsection
