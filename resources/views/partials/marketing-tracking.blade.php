@php($metaPixelId = config('marketing.meta_pixel_id'))
<style>
#mf-consent{position:fixed;left:18px;right:18px;bottom:18px;z-index:10000;max-width:760px;margin:auto;background:#102a2e;color:#fff;border-radius:14px;padding:16px 18px;box-shadow:0 12px 40px rgba(0,0,0,.28);display:none}
#mf-consent button{border:0;border-radius:8px;padding:8px 14px;margin-left:8px;font-weight:600}
#mf-consent .mf-accept{background:#34d399;color:#062d25}.mf-reject{background:#e5e7eb;color:#1f2937}
</style>
<div id="mf-consent" role="dialog" aria-label="Analytics choices">
    <div class="d-md-flex align-items-center justify-content-between">
        <div class="mb-2 mb-md-0 pr-md-3"><strong>Help us improve your experience</strong><br><small>We use optional Meta analytics to measure campaigns and show relevant follow-up ads. Essential first-party visit attribution remains in our store analytics.</small></div>
        <div class="text-nowrap"><button class="mf-reject" type="button">Reject</button><button class="mf-accept" type="button">Accept</button></div>
    </div>
</div>
<script>
(function () {
    const pixelId = @json($metaPixelId);
    const consentKey = 'mf_marketing_consent';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
    const banner = document.getElementById('mf-consent');
    let metaLoaded = false;

    function eventId() {
        return self.crypto?.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
            const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16);
        });
    }

    function loadMeta() {
        if (!pixelId || metaLoaded) return;
        metaLoaded = true;
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};
        if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', pixelId);
        fbq('track', 'PageView');
    }

    window.mfTrack = function (name, data = {}) {
        const id = eventId();
        fetch(@json(route('marketing.event')), {
            method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            credentials:'same-origin', body:JSON.stringify({event_name:name,event_id:id,value:data.value,currency:data.currency,properties:data.properties || {}})
        }).catch(() => {});
        if (localStorage.getItem(consentKey) === 'accepted' && pixelId) {
            loadMeta();
            fbq('track', name, Object.assign({}, data.properties || {}, {value:data.value,currency:data.currency}), {eventID:id});
        }
    };

    async function choose(status) {
        localStorage.setItem(consentKey, status);
        banner.style.display = 'none';
        if (status === 'accepted') loadMeta();
        fetch(@json(route('marketing.consent')), {
            method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            credentials:'same-origin', body:JSON.stringify({status})
        }).catch(() => {});
    }

    banner.querySelector('.mf-accept').addEventListener('click', () => choose('accepted'));
    banner.querySelector('.mf-reject').addEventListener('click', () => choose('rejected'));
    const choice = localStorage.getItem(consentKey);
    if (!choice) banner.style.display = 'block';
    if (choice === 'accepted') loadMeta();

    const path = location.pathname;
    if (/^\/products\/.+/.test(path) || /^\/mind-audio\/.+/.test(path)) {
        mfTrack('ViewContent', {properties:{content_name:document.title,content_type:'product'}});
    }
    if (/checkout|payment/i.test(path)) mfTrack('InitiateCheckout');
    document.addEventListener('submit', function (e) {
        const action = (e.target.action || '').toLowerCase();
        if (action.includes('/cart')) mfTrack('AddToCart');
    }, true);
})();
</script>
