@php
    $reflection = config('reflective_copy.'.$reflectionKey);
    $reflectionCompact = $reflectionCompact ?? false;
@endphp
@if($reflection)
<section class="mf-reflection-section {{ $reflectionCompact ? 'mf-reflection-compact' : '' }}" aria-label="Questions and practical reflections">
    <style>
        .mf-reflection-section{padding:36px 0;color:#203b35}
        .mf-reflection-section .mf-reflection-inner{max-width:1120px;margin:0 auto}
        .mf-reflection-section .mf-reflection-kicker{font-size:.78rem;letter-spacing:.12em;text-transform:uppercase;color:#38765d;font-weight:700;margin-bottom:10px}
        .mf-reflection-section h2{font-size:clamp(1.55rem,2.8vw,2.25rem);line-height:1.25;font-weight:750;color:#173d33;margin-bottom:12px}
        .mf-reflection-section .mf-reflection-intro{max-width:780px;color:#52685e;line-height:1.7;margin-bottom:22px}
        .mf-reflection-section .mf-reflection-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
        .mf-reflection-section .mf-reflection-item{padding:21px 22px;background:#f4f9f5;border:1px solid #d8e8de;border-radius:12px}
        .mf-reflection-section .mf-reflection-item h3{font-size:1.1rem;font-weight:750;color:#173d33;line-height:1.4;margin:0 0 9px}
        .mf-reflection-section .mf-reflection-item p{font-size:.96rem;line-height:1.65;color:#4a6258;margin-bottom:10px}
        .mf-reflection-section .mf-reflection-practice{border-left:3px solid #26805d;padding-left:12px;color:#234f3e;font-size:.95rem;line-height:1.6}
        .mf-reflection-section .mf-reflection-close{font-weight:650;margin:22px 0 0;color:#245b46}
        .mf-reflection-section.mf-reflection-compact .mf-reflection-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        @media(max-width:767px){.mf-reflection-section{padding:25px 0}.mf-reflection-section .mf-reflection-grid{grid-template-columns:1fr!important;gap:12px}.mf-reflection-section .mf-reflection-item{padding:16px}.mf-reflection-section .mf-reflection-intro{margin-bottom:15px}}
    </style>
    <div class="mf-reflection-inner">
        <div class="mf-reflection-kicker">A moment to reflect · Mental Fitness Lab</div>
        <h2>{{ $reflection['heading'] }}</h2>
        <p class="mf-reflection-intro">{{ $reflection['intro'] }}</p>
        <div class="mf-reflection-grid">
            @foreach(($reflectionCompact ? array_slice($reflection['items'],0,2) : $reflection['items']) as $item)
                <div class="mf-reflection-item">
                    <h3>{{ $item['question'] }}</h3>
                    <p>{{ $item['insight'] }}</p>
                    <div class="mf-reflection-practice">{{ $item['practice'] }}</div>
                </div>
            @endforeach
        </div>
        <p class="mf-reflection-close">{{ $reflection['closing'] }}</p>
    </div>
</section>
@endif
