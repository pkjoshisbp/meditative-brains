@extends('adminlte::page')

@section('title', 'Admin Dashboard')

@section('content_header')
    <h1>Admin Dashboard</h1>
@stop

@section('content')
    <div class="card card-outline card-primary azure-usage-card">
        <div class="card-header border-0 pb-0">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title mb-2">
                    <i class="fab fa-microsoft mr-2 text-primary"></i>Azure Speech usage
                </h3>
                <span class="text-muted small mb-2">{{ $azureUsage['month'] }}</span>
            </div>
        </div>
        <div class="card-body pt-2">
            @if ($azureUsage['tracking_ready'])
                <div class="row">
                    <div class="col-md-4 azure-usage-stat">
                        <span class="text-muted small text-uppercase">Used this month</span>
                        <strong>{{ number_format($azureUsage['tracked_characters']) }}</strong>
                        <small>characters</small>
                    </div>
                    <div class="col-md-4 azure-usage-stat">
                        <span class="text-muted small text-uppercase">Free tier remaining</span>
                        <strong>{{ number_format($azureUsage['free_remaining']) }}</strong>
                        <small>of {{ number_format($azureUsage['free_characters']) }} characters</small>
                    </div>
                    <div class="col-md-4 azure-usage-stat">
                        <span class="text-muted small text-uppercase">Estimated overage</span>
                        <strong>{{ $azureUsage['currency'] }} {{ number_format($azureUsage['estimated_charge'], 2) }}</strong>
                        <small>{{ number_format($azureUsage['overage_characters']) }} chargeable characters</small>
                    </div>
                </div>
                <div class="progress mt-3" style="height: 8px;">
                    <div class="progress-bar {{ $azureUsage['overage_characters'] > 0 ? 'bg-danger' : 'bg-primary' }}"
                         role="progressbar"
                         style="width: {{ $azureUsage['percent_used'] }}%"
                         aria-valuenow="{{ $azureUsage['percent_used'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <p class="text-muted small mb-0 mt-2">
                    Locally tracked successful requests. Estimate uses {{ $azureUsage['currency'] }}
                    {{ number_format($azureUsage['price_per_million'], 2) }} per million characters;
                    Azure Portal billing remains the final amount.
                </p>
                @if ($azureUsage['baseline_characters'] > 0)
                    <p class="text-muted small mb-0 mt-1">
                        Includes an Azure Portal month-to-date baseline of
                        {{ number_format($azureUsage['baseline_characters']) }} characters.
                    </p>
                @endif
                @if ($azureUsage['partial_month'])
                    <p class="text-warning small mb-0 mt-1">
                        <i class="fas fa-info-circle mr-1"></i>
                        Tracking began {{ $azureUsage['tracking_since'] }}; earlier requests this month are not included.
                    </p>
                @endif
            @else
                <div class="alert alert-warning mb-0">
                    Run the database migrations to begin tracking Azure TTS usage.
                </div>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ \App\Models\Product::count() }}</h3>
                    <p>Products</p>
                </div>
                <div class="icon">
                    <i class="fas fa-music"></i>
                </div>
                <a href="{{ route('admin.products') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ \App\Models\ProductCategory::count() }}</h3>
                    <p>Categories</p>
                </div>
                <div class="icon">
                    <i class="fas fa-folder"></i>
                </div>
                <a href="{{ route('admin.categories') }}" class="small-box-footer">
                    More info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ \App\Models\Product::where('is_active', true)->count() }}</h3>
                    <p>Active Products</p>
                </div>
                <div class="icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ \App\Models\Product::where('is_featured', true)->count() }}</h3>
                    <p>Featured Products</p>
                </div>
                <div class="icon">
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Quick Actions</h3>
                </div>
                <div class="card-body">
                    <a href="{{ route('admin.products') }}" class="btn btn-primary me-2 mb-2">
                        <i class="fas fa-plus"></i> Add New Product
                    </a>
                    <a href="{{ route('admin.categories') }}" class="btn btn-secondary me-2 mb-2">
                        <i class="fas fa-folder-plus"></i> Manage Categories
                    </a>
                    <a href="{{ route('admin.bg-music') }}" class="btn btn-success me-2 mb-2">
                        <i class="fas fa-music"></i> BG Music Manager
                    </a>
                    <a href="{{ route('products') }}" class="btn btn-info me-2 mb-2" target="_blank">
                        <i class="fas fa-external-link-alt"></i> View Frontend
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Products</h3>
                </div>
                <div class="card-body">
                    @php
                        $recentProducts = \App\Models\Product::with('category')
                            ->orderBy('created_at', 'desc')
                            ->limit(5)
                            ->get();
                    @endphp

                    @if($recentProducts->count() > 0)
                        <div class="list-group">
                            @foreach($recentProducts as $product)
                                <div class="list-group-item">
                                    <strong>{{ $product->name }}</strong>
                                    <span class="badge bg-secondary ms-2">{{ $product->category->name }}</span>
                                    @if($product->audio_path)
                                        <span class="badge bg-success ms-1">
                                            <i class="fas fa-lock"></i> Encrypted
                                        </span>
                                    @endif
                                    <br>
                                    <small class="text-muted">
                                        Created {{ $product->created_at->diffForHumans() }}
                                    </small>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted">No products created yet.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .small-box {
            border-radius: 10px;
        }

        .azure-usage-card {
            border-radius: 10px;
        }

        .azure-usage-stat {
            display: flex;
            flex-direction: column;
            padding-top: .35rem;
            padding-bottom: .35rem;
        }

        .azure-usage-stat + .azure-usage-stat {
            border-left: 1px solid #e9ecef;
        }

        .azure-usage-stat strong {
            color: #343a40;
            font-size: 1.65rem;
            line-height: 1.25;
        }

        @media (max-width: 767.98px) {
            .azure-usage-stat + .azure-usage-stat {
                border-top: 1px solid #e9ecef;
                border-left: 0;
                margin-top: .5rem;
                padding-top: .85rem;
            }
        }
    </style>
@stop
