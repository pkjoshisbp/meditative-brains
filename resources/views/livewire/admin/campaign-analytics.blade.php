<div >
    @if($period === 'custom')
        <div class="row mb-3">
            <div class="col-md-3"><label>From</label><input type="date" wire:model.live="fromDate" class="form-control"></div>
            <div class="col-md-3"><label>To</label><input type="date" wire:model.live="toDate" class="form-control"></div>
            @if($fromDate && $toDate && $fromDate > $toDate)
                <div class="col-12 text-danger mt-2">From date must not be later than To date.</div>
            @endif
        </div>
    @endif
    <div class="row mb-3">
        <div class="col-md-2">
            <label class="small text-muted">Period</label>
            <select wire:model.live="period" class="form-control">
                <option value="today">Today</option>
                <option value="24">Last 24 hours</option>
                <option value="yesterday">Yesterday</option>
                <option value="7">Last 7 days</option>
                <option value="30">Last 30 days</option>
                <option value="90">Last 90 days</option>
                <option value="custom">Custom range</option>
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

    <style>
        .mf-kpi-section { margin-bottom: 1.2rem; }
        .mf-kpi-heading { font-size: .85rem; letter-spacing: .035em; font-weight: 700; color: #637282; margin: 0 0 .65rem; }
        .mf-kpi-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 12px; }
        .mf-kpi-grid--secondary { grid-template-columns: repeat(6, minmax(0, 1fr)); }
        .mf-kpi-card { --kpi-accent:#2563eb; --kpi-tint:#eff6ff; position: relative; display: flex; min-width: 0; min-height: 122px; align-items: flex-start; justify-content: space-between; padding: 17px 15px; background: #fff; border: 1px solid #e3eaf1; border-top: 3px solid var(--kpi-accent); border-radius: 12px; box-shadow: 0 3px 11px rgba(23,42,70,.055); overflow: hidden; }
        .mf-kpi-card--visits { --kpi-accent:#0891b2; --kpi-tint:#ecfeff; }
        .mf-kpi-card--product { --kpi-accent:#4f46e5; --kpi-tint:#eef2ff; }
        .mf-kpi-card--preview { --kpi-accent:#7c3aed; --kpi-tint:#f5f3ff; }
        .mf-kpi-card--checkout { --kpi-accent:#d97706; --kpi-tint:#fffbeb; }
        .mf-kpi-card--purchase { --kpi-accent:#059669; --kpi-tint:#ecfdf5; }
        .mf-kpi-card--revenue { --kpi-accent:#0d9488; --kpi-tint:#f0fdfa; }
        .mf-kpi-card--conversion { --kpi-accent:#334155; --kpi-tint:#f1f5f9; }
        .mf-kpi-card--secondary { --kpi-accent:#64748b; --kpi-tint:#f8fafc; }
        .mf-kpi-copy { min-width:0; position:relative; z-index:1; }
        .mf-kpi-value { display:block; font-size: clamp(1.4rem, 1.7vw, 1.9rem); line-height:1.22; font-weight:750; letter-spacing:-.035em; color:#1e293b; overflow-wrap:anywhere; font-variant-numeric:tabular-nums; }
        .mf-kpi-label { display:block; font-size:.83rem; line-height:1.35; font-weight:600; margin-top:9px; color:#536475; }
        .mf-kpi-icon { flex: 0 0 35px; width: 35px; height: 35px; border-radius: 10px; background:var(--kpi-tint); color:var(--kpi-accent); display:grid; place-items:center; font-size: 1rem; margin-left:6px; }
        @media(max-width:1400px) { .mf-kpi-grid,.mf-kpi-grid--secondary {grid-template-columns:repeat(4,minmax(0,1fr));} }
        @media(max-width:767px) { .mf-kpi-grid,.mf-kpi-grid--secondary {grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;} .mf-kpi-card {min-height:106px;padding:13px 11px;} .mf-kpi-icon {width:30px;height:30px;flex-basis:30px;} }
    </style>
    @php
        $primaryKpis = [
            ['Visits (unverified)', $stats['visits'], 'visits', 'fa-eye'],
            ['Verified Engaged Visits', $stats['verified_visits'], 'visits', 'fa-user-check'],
            ['Product Views', $stats['product_views'], 'product', 'fa-book'],
            ['Preview Plays', $stats['previews'], 'preview', 'fa-headphones'],
            ['Checkout', $stats['checkout_starts'], 'checkout', 'fa-credit-card'],
            ['Purchases', $stats['purchases'], 'purchase', 'fa-shopping-bag'],
            ['Revenue', '₹'.number_format($stats['revenue'], 2), 'revenue', 'fa-rupee-sign'],
            ['Conversion', $stats['conversion'].'%', 'conversion', 'fa-percentage'],
        ];
        $secondaryKpis = [
            ['Engaged Visits', $stats['engaged'], 'secondary', 'fa-hand-pointer'],
            ['Visits Scrolled 50%+', $stats['scrolls'], 'secondary', 'fa-arrows-alt-v'],
            ['Sample Reads', $stats['sample_reads'], 'secondary', 'fa-book-reader'],
            ['Preview Attempts', $stats['preview_attempts'], 'secondary', 'fa-play-circle'],
            
            ['Audiobook Video Plays', $stats['audiobook_video_plays'], 'secondary', 'fa-video'],
            ['Audiobook Watched 25%', $stats['audiobook_video_25'], 'secondary', 'fa-play-circle'],
            ['Audiobook Watched 50%', $stats['audiobook_video_50'], 'secondary', 'fa-play-circle'],
            ['Audiobook Watched 75%', $stats['audiobook_video_75'], 'secondary', 'fa-play-circle'],
            
            ['Audiobook Near-completions', $stats['audiobook_video_complete'], 'secondary', 'fa-check-circle'],
            ['Audiobook Pauses', $stats['audiobook_video_pauses'], 'secondary', 'fa-pause-circle'],
            ['Practice Choices', $stats['practice_selections'], 'secondary', 'fa-seedling'],
            ['Exits', $stats['exits'], 'secondary', 'fa-sign-out-alt'],
            ['Add to Cart', $stats['add_to_cart'], 'secondary', 'fa-cart-plus'],
            ['Offer Explorations', $stats['offer_explores'], 'secondary', 'fa-arrow-down'],
            ['Buy Clicks', $stats['buy_intents'], 'secondary', 'fa-mouse-pointer'],
            ['Registrations', $stats['registrations'], 'secondary', 'fa-user-plus'],
        ];
    @endphp
    <p class="small text-muted mb-2">Visitor metrics count distinct visits first recorded in the selected period. An individual can interact with multiple pages, but is counted once as an engaged visit. Video opens and plays are actions and may occur multiple times per visit.</p>
    <div class="card mb-3" id="browser-load-diagnostics">
        <div class="card-header"><h3 class="card-title">Landing-page delivery diagnostics</h3></div>
        <div class="card-body">
            <p class="small text-muted mb-3">Distinct visits first recorded in the selected period. The signals below are collected by our own website, independent of Meta Pixel consent. Browser-start/load diagnostics began November 15, 2026; DOM-ready and delayed-load diagnostics were added later that day. Older visits can have no browser signals.</p>
            <div class="row">
                @foreach([
                    ['Server arrivals', $stats['visits'], 'fa-server'],
                    ['Browser confirmed (new visits)', $browserQuality['confirmed'], 'fa-code'],
                    ['No JS confirmation', $browserQuality['unverified'], 'fa-question-circle'],
                    ['Page DOM ready', $stats['page_dom_ready'], 'fa-file-code'],
                    ['Load delayed 8s+', $stats['page_load_delayed_8s'], 'fa-hourglass-half'],
                    ['Page load completed', $stats['page_load_complete'], 'fa-check-circle'],
                    ['Page visible 5+ sec', $stats['page_visible_5s'], 'fa-clock'],
                    ['Engaged visits', $stats['verified_visits'], 'fa-user-check'],
                ] as [$name, $count, $icon])
                    <div class="col-6 col-md mb-2">
                        <div class="border rounded p-3 h-100">
                            <div class="h4 mb-1">{{ number_format($count) }}</div>
                            <div class="small"><i class="fas {{ $icon }} mr-1" aria-hidden="true"></i>{{ $name }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="small text-muted mt-2 mb-1">In-app browsers among recorded arrivals: Instagram {{ number_format($browserQuality['instagram_browser']) }} · Facebook {{ number_format($browserQuality['facebook_browser']) }}. Additional visit records sharing a Facebook click ID: {{ number_format($browserQuality['repeated_fbclid_extra']) }} (potential duplicate requests, not automatically excluded).</p>
            <small class="text-muted">Browser confirmed indicates our first-party JavaScript request was received. No JS confirmation means unverified, not necessarily a bot. Earlier diagnostics counted returning sessions as well. Browser JS started confirms our analytics script ran. Page DOM ready confirms the HTML was parsed (not necessarily visually rendered). Load delayed 8s+ means full window load had not finished after eight visible seconds; it does not alone prove the page was unusable. Page load completed uses the browser's window load event. Page visible 5+ sec measures visible foreground time, not human attention. Missing signals may indicate an early exit, blocked JavaScript or a lost request; they are not definitive evidence of bots.</small>
        </div>
    </div>
    <section class="mf-kpi-section" aria-label="Primary campaign metrics">
        <h2 class="mf-kpi-heading">CAMPAIGN PERFORMANCE</h2>
        <div class="mf-kpi-grid">
            @foreach($primaryKpis as [$label, $value, $tone, $icon])
                <div class="mf-kpi-card mf-kpi-card--{{ $tone }}">
                    <div class="mf-kpi-copy"><span class="mf-kpi-value">{{ $value }}</span><span class="mf-kpi-label">{{ $label }}</span></div>
                    <span class="mf-kpi-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                </div>
            @endforeach
        </div>
    </section>
    <section class="mf-kpi-section" aria-label="Secondary engagement metrics">
        <h2 class="mf-kpi-heading">VISITOR ENGAGEMENT</h2>
        <div class="mf-kpi-grid mf-kpi-grid--secondary">
            @foreach($secondaryKpis as [$label, $value, $tone, $icon])
                <div class="mf-kpi-card mf-kpi-card--{{ $tone }}">
                    <div class="mf-kpi-copy"><span class="mf-kpi-value">{{ $value }}</span><span class="mf-kpi-label">{{ $label }}</span></div>
                    <span class="mf-kpi-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                </div>
            @endforeach
        </div>
    </section>

    <div class="card mb-3" id="preview-diagnostics-report">
        <div class="card-header"><h3 class="card-title">Preview troubleshooting — visitor funnel</h3></div>
        <div class="card-body">
            <p class="small text-muted">Distinct visits recorded at each stage. New diagnostics start from their deployment date; older visits cannot be reconstructed. Video and audio play events may belong to the same visitor. Uses the selected period, campaign and source.</p>
            <div class="row">
                @foreach($previewDiagnostics as $diagnostic)
                    <div class="col-sm-6 col-lg-3 mb-2">
                        <div class="border rounded p-2 h-100">
                            <div class="small text-muted">{{ $diagnostic['label'] }}</div>
                            <div class="h4 mb-0">{{ number_format($diagnostic['visits']) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if($previewErrorDetails->isNotEmpty())
                <div class="small font-weight-bold mt-2">Playback errors (counts by reason)</div>
                <div class="d-flex flex-wrap" style="gap:8px">
                    @foreach($previewErrorDetails as $detail)
                        <span class="badge badge-warning">{{ $detail->reason }}: {{ $detail->total }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    <div class="card mb-3" id="audiobook-video-report">
        <div class="card-header"><h3 class="card-title">Current campaign — audiobook video previews</h3></div>
        <div class="card-body">
            <p class="small text-muted">These are genuine audiobook previews on our landing pages, not Facebook's in-ad video views or the retired free-trial introduction. Playback events are recorded after audio actually starts. Progress is measured against the 2½-minute excerpt. Results follow the selected date, source and campaign filters; each milestone is recorded once per listening session.</p>
            <div class="table-responsive">
                <table class="table table-sm table-striped">
                    <thead><tr><th>Audiobook</th><th>Edition</th><th class="text-right">Plays</th><th class="text-right">Pauses</th>
                        <th class="text-right">25%</th><th class="text-right">50%</th><th class="text-right">75%</th><th class="text-right">98%+</th></tr></thead>
                    <tbody>
                        @forelse($audiobookVideoStats as $entry)
                        <tr><th scope="row">{{ $entry['name'] }}</th><td>{{ $entry['edition'] }}</td>
                            <td class="text-right">{{ number_format($entry['plays']) }}</td>
                            <td class="text-right">{{ number_format($entry['pauses']) }}</td>
                            <td class="text-right">{{ number_format($entry['watched_25']) }}</td>
                            <td class="text-right">{{ number_format($entry['watched_50']) }}</td>
                            <td class="text-right">{{ number_format($entry['watched_75']) }}</td>
                            <td class="text-right">{{ number_format($entry['near_complete']) }}</td></tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">No audiobook video playback events recorded for this filter yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="card mb-3" id="video-language-report">
        <div class="card-header"><h3 class="card-title">Legacy free-trial / introduction video — historical tracking</h3></div>
        <div class="card-body">
            <p class="small text-muted">Historical video-introduction events are shown separately. These figures exclude the new audiobook-preview video player and follow the selected date, traffic source and campaign. Earlier events without language details appear under Unknown.</p>
            <div class="table-responsive">
                <table class="table table-sm table-striped">
                    <thead><tr>
                        <th>Language</th><th class="text-right">Switch clicks</th>
                        <th class="text-right">Video opens</th><th class="text-right">Video plays</th>
                        <th class="text-right">25%</th><th class="text-right">50%</th>
                        <th class="text-right">75%</th><th class="text-right">95%+</th>
                    </tr></thead>
                    <tbody>
                        @foreach($videoLanguageStats as $language)
                            <tr><th scope="row">{{ $language['label'] }}</th>
                                <td class="text-right">{{ number_format($language['switches']) }}</td>
                                <td class="text-right">{{ number_format($language['opens']) }}</td>
                                <td class="text-right">{{ number_format($language['plays']) }}</td>
                                <td class="text-right">{{ number_format($language['watched_25']) }}</td>
                                <td class="text-right">{{ number_format($language['watched_50']) }}</td>
                                <td class="text-right">{{ number_format($language['watched_75']) }}</td>
                                <td class="text-right">{{ number_format($language['near_complete']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="card mb-3" id="visitor-location-report">
        <div class="card-header"><h3 class="card-title">Visitor locations — approximate city and state</h3></div>
        <div class="card-body">
            <p class="small text-muted">Estimated using the visitor's network IP. Mobile providers, VPNs and proxies may show a nearby or incorrect city. No GPS or exact address is collected. Counts follow your filters above; earlier visits may have Unknown locations.</p>
            <div class="table-responsive" style="max-height:400px;overflow-y:auto">
                <table class="table table-sm table-striped">
                    <thead><tr><th>Country</th><th>State / region</th><th>City</th><th class="text-right">Visits</th></tr></thead>
                    <tbody>
                        @forelse($locationBreakdown as $loc)
                            <tr><td>{{ $loc->country_name }}</td><td>{{ $loc->region_name }}</td><td>{{ $loc->city_name }}</td><td class="text-right">{{ number_format($loc->visits) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">No locations recorded for these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="card mb-3" id="visitor-time-report">
        <div class="card-header"><h3 class="card-title">Visitor engagement time — new tracking</h3></div>
        <div class="card-body">
            <p class="small text-muted mb-3">First-party measurement of time on a visible, recently active page. Paused while hidden or idle; not equivalent to total tab-open time. Started 11 November 2026; earlier time cannot be reconstructed. Anonymous visit IDs are not personal identities. Approximate country, state and city are reported when available; no GPS or precise address.</p>
            <div class="row mb-3">
                <div class="col-md-3 col-6 mb-2"><strong>{{ number_format($activeSummary['measured_sessions']) }}</strong><br><small class="text-muted">Sessions with time measured</small></div>
                <div class="col-md-3 col-6 mb-2"><strong>{{ gmdate('i:s', $activeSummary['median_seconds']) }}</strong><br><small class="text-muted">Median active time</small></div>
                <div class="col-md-3 col-6 mb-2"><strong>{{ gmdate('i:s', $activeSummary['average_seconds']) }}</strong><br><small class="text-muted">Average active time</small></div>
                <div class="col-md-3 col-6 mb-2"><strong>{{ number_format($activeSummary['total_seconds']/60, 1) }} min</strong><br><small class="text-muted">Total measured time</small></div>
            </div>
            <h4 class="h6">Active-time distribution</h4>
            @foreach($durationBuckets as $label => $count)
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span style="width:115px;flex:none;font-size:.82rem">{{ $label }}</span>
                    <div class="progress flex-grow-1" style="height:10px;background:#eaf1ed">
                        <div class="progress-bar" style="width:{{ $activeSummary['measured_sessions'] ? round($count*100/$activeSummary['measured_sessions'],1) : 0 }}%;background:#26816f"></div>
                    </div>
                    <span class="small" style="min-width:65px;text-align:right">{{ number_format($count) }} ({{ $activeSummary['measured_sessions'] ? round($count*100/$activeSummary['measured_sessions']) : 0 }}%)</span>
                </div>
            @endforeach
            <h4 class="h6 mt-4">Engagement by ad creative</h4>
            <div class="table-responsive">
                <table class="table table-sm table-striped">
                    <thead><tr><th>UTM content</th><th>Measured sessions</th><th>Average active time</th></tr></thead>
                    <tbody>
                    @forelse($creativeDurations as $creative)
                        <tr><td>{{ $creative['content'] }}</td><td>{{ $creative['sessions'] }}</td><td>{{ gmdate('i:s', $creative['avg_seconds']) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Waiting for future visits to record active time.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <h4 class="h6 mt-4">Recent anonymous visits (latest 100)</h4>
            <div class="table-responsive" style="max-height:460px;overflow-y:auto">
                <table class="table table-sm table-striped">
                    <thead><tr><th>Visit</th><th>Arrived (server time)</th><th>Creative</th><th>Country</th><th>State</th><th>City</th><th>Device</th><th>JS started</th><th>Loaded</th><th>Visible 5s</th><th>Active time</th><th>Sample</th><th>Preview</th><th>Buy clicks</th><th>Scroll 50%+</th></tr></thead>
                    <tbody>
                    @forelse($recentEngagement as $visit)
                        <tr>
                            <td>#{{ $visit->id }}</td>
                            <td class="text-nowrap">{{ $visit->first_seen_at }}</td>
                            <td><small>{{ $visit->utm_content ?: '—' }}</small></td>
                            <td>{{ $visit->country ?: 'Unknown' }}</td>
                            <td>{{ $visit->region ?: 'Unknown' }}</td>
                            <td>{{ $visit->city ?: 'Unknown' }}</td>
                            <td>{{ $visit->device_type ?: 'Unknown' }}</td>
                            <td>{{ $visit->browser_ready ? 'Yes' : '—' }}</td>
                            <td>{{ $visit->page_load_complete ? 'Yes' : '—' }}</td>
                            <td>{{ $visit->page_visible_5s ? 'Yes' : '—' }}</td>
                            <td class="text-nowrap">{{ $visit->active_seconds > 0 ? gmdate('i:s', (int) round($visit->active_seconds)) : 'Not measured' }}</td>
                            <td>{{ $visit->sample_reads }}</td>
                            <td>{{ $visit->preview_plays }}</td>
                            <td>{{ $visit->buy_clicks }}</td>
                            <td>{{ $visit->deep_scrolls }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="15" class="text-muted">No visitor sessions for the current filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <small class="text-muted">Time is approximate, limited to browser activity the site can observe. A visit marked “Not measured” may have loaded before instrumentation or left before the first timing report. Changing the source, campaign or date at the top filters this report too.</small>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Analytics consent status</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-2"><strong>{{ number_format($consentBreakdown['accepted'] ?? 0) }}</strong><br><span class="text-muted">Accepted GA4 / Meta analytics</span></div>
                <div class="col-md-4 mb-2"><strong>{{ number_format($consentBreakdown['rejected'] ?? 0) }}</strong><br><span class="text-muted">Rejected analytics</span></div>
                <div class="col-md-4 mb-2"><strong>{{ number_format($consentBreakdown['pending'] ?? 0) }}</strong><br><span class="text-muted">No recorded decision</span></div>
            </div>
            <small class="text-muted">First-party visit counts for the selected period and filters. Consent is recorded per visit; it is not a count of GA4 users. GA4 can be blocked by browsers even after acceptance.</small>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3 class="card-title">Welcome audio listening by message</h3></div>
        <div class="card-body table-responsive">
            <table class="table table-striped table-sm">
                <thead><tr><th>Welcome message</th><th>Plays</th><th>Unique listeners</th><th>25%</th><th>50%</th><th>75%</th><th>Completed</th></tr></thead>
                <tbody>
                @forelse($welcomeAudio as $variant => $rows)
                    @php
                        $play = $rows->firstWhere('event_name','WelcomeAudioPlay');
                        $quarter = $rows->firstWhere('event_name','WelcomeAudioQuarter');
                        $half = $rows->firstWhere('event_name','WelcomeAudioHalf');
                        $threeQuarter = $rows->firstWhere('event_name','WelcomeAudioThreeQuarter');
                        $complete = $rows->firstWhere('event_name','WelcomeAudioComplete');
                    @endphp
                    <tr><td>{{ ucfirst($variant ?: 'General') }}</td><td>{{ number_format($play?->total ?? 0) }}</td><td>{{ number_format($play?->listeners ?? 0) }}</td><td>{{ number_format($quarter?->listeners ?? 0) }}</td><td>{{ number_format($half?->listeners ?? 0) }}</td><td>{{ number_format($threeQuarter?->listeners ?? 0) }}</td><td>{{ number_format($complete?->listeners ?? 0) }}</td></tr>
                @empty
                    <tr><td colspan="7" class="text-muted">No welcome audio listening events recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
            <small class="text-muted">Non-bot visits within selected filters. Halfway listening is approximate for browser-generated speech.</small>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3 class="card-title">Welcome popup funnel</h3></div>
        <div class="card-body">
            <p class="small text-muted mb-2">Distinct recorded visits for the selected period, source and campaign. Instrumentation starts from this update; historical popup actions cannot be reconstructed. Paid ad arrivals now skip the automatic popup, while the inline welcome audio remains available.</p>
            <div class="table-responsive"><table class="table table-sm table-striped mb-0">
                <thead><tr><th>Popup shown</th><th>Closed</th><th>Listen clicked</th><th>Explore clicked</th><th>Left with popup open</th></tr></thead>
                <tbody><tr>
                    <td>{{ number_format($welcomePopup['WelcomePopupShown'] ?? 0) }}</td>
                    <td>{{ number_format($welcomePopup['WelcomePopupClosed'] ?? 0) }}</td>
                    <td>{{ number_format($welcomePopup['WelcomePopupPlayClick'] ?? 0) }}</td>
                    <td>{{ number_format($welcomePopup['WelcomePopupCTA'] ?? 0) }}</td>
                    <td>{{ number_format($welcomePopup['WelcomePopupExitOpen'] ?? 0) }}</td>
                </tr></tbody>
            </table></div>
            <small class="text-muted">Abrupt browser termination may prevent the exit event. Popup playback success is tracked separately under welcome audio; audiobook samples use Preview Plays.</small>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3 class="card-title">Traffic quality — identified bots</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-2"><strong>{{ number_format($stats['visits']) }}</strong><br><span class="text-muted">Non-bot visits (campaign statistics)</span></div>
                <div class="col-md-4 mb-2"><strong>{{ number_format($botCount) }}</strong><br><span class="text-muted">Identified bot visits excluded</span></div>
                <div class="col-md-4 mb-2"><strong>{{ number_format($stats['visits'] + $botCount) }}</strong><br><span class="text-muted">Total recorded visits</span></div>
            </div>
            <p class="small text-muted mb-2">Main statistics exclude identified crawlers. Browser-like automated visits may remain unclassified; therefore “non-bot” does not guarantee a human visit. Paths below are the first recorded page of each visit, not necessarily every page viewed.</p>
            <h4 class="h6 mt-3">Pages viewed during visits</h4>
            <p class="small text-muted">Includes the first landing page and subsequent full page navigations from the time this tracking was enabled. Livewire component-only updates do not count as page navigations.</p>
            <div class="table-responsive" style="max-height:360px;overflow-y:auto">
                <table class="table table-sm table-striped">
                    <thead><tr><th>Visited URL path</th><th>Page views</th><th>Visits viewing page</th></tr></thead>
                    <tbody>
                    @forelse($pageJourneys as $page)
                        <tr><td style="overflow-wrap:anywhere"><code>{{ $page->page_path }}</code></td><td>{{ $page->views }}</td><td>{{ $page->sessions }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">No page navigation events yet. Historical page views were not individually recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <h4 class="h6 mt-3">Exact landing URLs (latest 150 visits)</h4>
            <p class="small text-muted mb-2">Full recorded URL, including UTM parameters and Facebook click ID where present. Each row is a separate recorded visit; click the URL to expand and use Copy to inspect the complete address. This is the arrival URL, not every page subsequently opened.</p>
            <div class="table-responsive" style="max-height:480px;overflow-y:auto">
                <table class="table table-sm table-striped">
                    <thead><tr><th>Exact landing URL</th><th>Source</th><th>UTM campaign / content</th><th>Arrived (server time)</th></tr></thead>
                    <tbody>
                    @forelse($landingVisitDetails as $visit)
                        <tr>
                            <td style="min-width:320px;max-width:630px">
                                <details>
                                    <summary style="cursor:pointer;overflow-wrap:anywhere">
                                        <code>{{ \Illuminate\Support\Str::limit($visit->landing_url ?: $visit->landing_path ?: '/', 120) }}</code>
                                    </summary>
                                    <div class="mt-2" style="overflow-wrap:anywhere">
                                        <code>{{ $visit->landing_url ?: $visit->landing_path ?: '/' }}</code>
                                        <div class="mt-1"><button type="button" class="btn btn-xs btn-outline-secondary" onclick="navigator.clipboard.writeText(this.closest('details').querySelector('[data-full-url]').textContent)" >Copy full URL</button></div>
                                        <span data-full-url class="d-none">{{ $visit->landing_url ?: $visit->landing_path ?: '/' }}</span>
                                    </div>
                                </details>
                            </td>
                            <td>{{ $visit->source ?: 'unattributed' }}</td>
                            <td><small>{{ $visit->utm_campaign ?: '—' }}<br>{{ $visit->utm_content ?: '—' }}</small></td>
                            <td style="white-space:nowrap">{{ $visit->first_seen_at }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">No recorded landing URLs for this filter.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <h4 class="h6 mt-3">Non-bot landing URLs</h4>
            <div class="table-responsive" style="max-height:440px;overflow-y:auto">
                <table class="table table-sm table-striped">
                    <thead><tr><th>Landing URL</th><th>Source</th><th>Visits</th><th>Unique visitors</th><th>Latest (server time)</th></tr></thead>
                    <tbody>
                    @forelse($humanPages as $page)
                        <tr><td style="overflow-wrap:anywhere"><code>{{ $page->landing_path ?: '/' }}</code></td><td>{{ $page->source ?: 'unattributed' }}</td><td>{{ $page->visits }}</td><td>{{ $page->unique_visitors }}</td><td>{{ $page->last_visit }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No non-bot landing pages in the selected period.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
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
