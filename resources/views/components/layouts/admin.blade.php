@extends('adminlte::page')

@section('title', $title ?? 'Admin Panel - Mental Fitness Store')

@section('content_header')
    <h1>{{ $header ?? 'Admin Panel' }}</h1>
@stop

@section('content')
    {{ $slot }}
@stop

{{-- Keep dropdown choices legible on phones across the admin panel. --}}
@section('css')
    @parent
    <style>
        @media (max-width: 767.98px) {
            body select,
            body select.form-control,
            body select.form-control-sm,
            body select.custom-select,
            body select.custom-select-sm,
            body select option,
            body select optgroup {
                font-size: 16px !important;
                line-height: 1.45;
            }
            body select.form-control,
            body select.form-control-sm,
            body select.custom-select,
            body select.custom-select-sm {
                min-height: 40px;
                height: auto;
                padding-top: 7px;
                padding-bottom: 7px;
            }
        }
    </style>
@stop

@section('js')
    @parent
    @if(request()->routeIs('admin.campaign-analytics'))
        {{-- Outside Livewire's DOM: status survives component re-renders. --}}
        <div id="campaign-realtime-indicator" style="position:fixed;right:18px;bottom:15px;z-index:1040;background:#fff;padding:6px 11px;border:1px solid #dbe4e9;border-radius:8px;box-shadow:0 2px 10px #0001;pointer-events:none;">
            <div style="display:flex;flex-direction:column;gap:2px;line-height:1.3">
                <span data-reverb-status class="small text-secondary" role="status">Reverb: connecting…</span>
                <span data-refresh-status class="small text-warning">Refresh: 20s fallback active</span>
            </div>
        </div>
        <span data-campaign-realtime data-app-key="{{ config('broadcasting.connections.pusher.key') }}" hidden></span>
        @vite('resources/js/campaign-analytics-realtime.js')
    @endif
@stop
