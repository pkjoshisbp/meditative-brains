@extends('account.layout')
@section('title', 'Manage Devices')

@section('account-content')
<div>
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h2 class="fw-bold mb-1">Manage Devices</h2>
            <p class="text-muted mb-0">Devices currently using your account.</p>
        </div>
        <span class="badge bg-light text-dark border">{{ $deviceCount }} of {{ $deviceLimit }} device slots used</span>
    </div>

    @if(session('success'))
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif

    @if($devices->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="fas fa-laptop fa-3x mb-3"></i>
                <h5>No registered devices found.</h5>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach($devices as $device)
                <div class="col-xl-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between gap-3 align-items-start">
                            <div>
                                <div class="fw-semibold">{{ $device->model ?: ucfirst($device->platform ?: 'Device') }}</div>
                                <div class="small text-muted mt-1">
                                    @if($device->platform)<span class="me-2">{{ ucfirst($device->platform) }}</span>@endif
                                    @if($device->app_version)<span>App {{ $device->app_version }}</span>@endif
                                </div>
                                <div class="small text-muted mt-2">
                                    <i class="fas fa-clock me-1"></i>
                                    {{ $device->last_seen_at ? 'Last active '.$device->last_seen_at->diffForHumans() : 'Last activity unavailable' }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('account.devices.revoke', $device->device_uuid) }}"
                                  onsubmit="return confirm('Log out this device? It will need to sign in again.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-sign-out-alt me-1"></i>Log out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
