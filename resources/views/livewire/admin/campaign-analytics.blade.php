<div>
    <div class="row mb-3">
        <div class="col-md-2">
            <label class="small text-muted">Period</label>
            <select wire:model.live="days" class="form-control">
                <option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="small text-muted">Source</label>
            <select wire:model.live="source" class="form-control">
                <option value="">All sources</option>
                @foreach($sources as $item)<option value="{{ $item }}">{{ $item }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="small text-muted">Campaign</label>
            <select wire:model.live="campaign" class="form-control">
                <option value="">All campaigns</option>
                @foreach($campaigns as $item)<option value="{{ $item }}">{{ $item }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="row">
        @foreach([
            ['Visits', $stats['visits'], 'info', 'fa-eye'],
            ['Registrations', $stats['registrations'], 'primary', 'fa-user-plus'],
            ['Purchases', $stats['purchases'], 'success', 'fa-shopping-bag'],
            ['Revenue', '₹'.number_format($stats['revenue'], 2), 'warning', 'fa-rupee-sign'],
            ['Visit → purchase', $stats['conversion'].'%', 'secondary', 'fa-percentage'],
        ] as [$label, $value, $color, $icon])
            <div class="col-lg col-md-4 col-6">
                <div class="small-box bg-{{ $color }}">
                    <div class="inner"><h3>{{ $value }}</h3><p>{{ $label }}</p></div>
                    <div class="icon"><i class="fas {{ $icon }}"></i></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Campaign performance</h3></div>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Source</th><th>Medium</th><th>Campaign</th><th>Visits</th><th>Registrations</th><th>Purchases</th><th>Conversion</th><th>Revenue</th></tr></thead>
                <tbody>
                    @forelse($breakdown as $row)
                        <tr>
                            <td>{{ $row->source }}</td><td>{{ $row->medium }}</td><td>{{ $row->campaign }}</td>
                            <td>{{ $row->visits }}</td><td>{{ $row->registrations }}</td><td>{{ $row->purchases }}</td>
                            <td>{{ $row->visits ? number_format($row->purchases * 100 / $row->visits, 2) : 0 }}%</td>
                            <td>₹{{ number_format($row->revenue, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No campaign visits in this period yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Campaign link builder</h3></div>
                <div class="card-body">
                    <div class="form-group"><label>Landing page</label><input wire:model.live.debounce.400ms="landingUrl" class="form-control"></div>
                    <div class="row">
                        <div class="col-md-4 form-group"><label>Source</label><input wire:model.live.debounce.400ms="linkSource" class="form-control" placeholder="facebook"></div>
                        <div class="col-md-4 form-group"><label>Medium</label><input wire:model.live.debounce.400ms="medium" class="form-control" placeholder="paid_social"></div>
                        <div class="col-md-4 form-group"><label>Campaign</label><input wire:model.live.debounce.400ms="linkCampaign" class="form-control" placeholder="practicing_happiness_launch"></div>
                    </div>
                    <div class="form-group"><label>Ad/content name</label><input wire:model.live.debounce.400ms="content" class="form-control" placeholder="video_01"></div>
                    <label>Use this exact URL in the ad</label>
                    <div class="input-group">
                        <input id="generated-campaign-link" readonly class="form-control" value="{{ $this->generatedLink }}">
                        <div class="input-group-append"><button type="button" class="btn btn-outline-primary" onclick="navigator.clipboard.writeText(document.getElementById('generated-campaign-link').value)">Copy</button></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card {{ $metaReady ? 'card-success' : 'card-warning' }}">
                <div class="card-header"><h3 class="card-title">Meta retargeting</h3></div>
                <div class="card-body">
                    @if($metaReady)
                        <p class="mb-2"><strong>Connected.</strong> Consented PageView and conversion events are available to Meta.</p>
                    @else
                        <p class="mb-2"><strong>Ready to connect.</strong> Add <code>META_PIXEL_ID</code> and <code>META_CAPI_ACCESS_TOKEN</code> to enable Meta delivery.</p>
                    @endif
                    <p class="mb-0 small text-muted">The tracker covers visitors from Facebook, Instagram, Google, direct links and other referring sites. In Meta Ads Manager create audiences for all visitors, product viewers, checkout without purchase, and purchasers to exclude.</p>
                </div>
            </div>
        </div>
    </div>
</div>
