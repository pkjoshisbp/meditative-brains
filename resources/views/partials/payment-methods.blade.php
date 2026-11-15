{{-- Payment trust strip: centered, colored logos, selected currency market. --}}
<div class="mf-payment-methods" aria-label="Accepted payment methods">
    @if(session('user_currency') === 'INR')
        <img src="{{ asset('images/payment-logos/upi.svg') }}" alt="UPI" class="mf-pay-logo" loading="lazy">
        <img src="{{ asset('images/payment-logos/google-pay.svg') }}" alt="Google Pay" class="mf-pay-logo mf-pay-wide" loading="lazy">
        <span class="mf-pay-with-name"><img src="{{ asset('images/payment-logos/phonepe.svg') }}" alt="" class="mf-pay-icon" loading="lazy">PhonePe</span>
        <img src="{{ asset('images/payment-logos/visa.svg') }}" alt="Visa" class="mf-pay-logo" loading="lazy">
        <img src="{{ asset('images/payment-logos/mastercard.svg') }}" alt="Mastercard" class="mf-pay-logo" loading="lazy">
        <span class="mf-rupay-label" aria-label="RuPay">RuPay</span>
    @else
        <img src="{{ asset('images/payment-logos/paypal.svg') }}" alt="PayPal" class="mf-pay-logo" loading="lazy">
    @endif
</div>
<style>
.mf-payment-methods{display:flex!important;align-items:center;justify-content:center;flex-wrap:wrap;column-gap:19px;row-gap:12px;width:100%;margin:10px auto 15px}
.mf-payment-methods .mf-pay-logo{height:27px;width:auto;max-width:95px;object-fit:contain;display:block}
.mf-payment-methods .mf-pay-wide{height:26px}
.mf-payment-methods .mf-pay-with-name{display:inline-flex;align-items:center;gap:4px;color:#5f259f;font-size:15px;font-weight:750}
.mf-payment-methods .mf-pay-icon{width:26px;height:26px}
.mf-payment-methods .mf-rupay-label{font-size:20px;font-weight:850;font-style:italic;letter-spacing:-.8px;color:#24447a}
@media(max-width:575px){.mf-payment-methods{column-gap:13px;row-gap:12px}.mf-payment-methods .mf-pay-logo{height:23px}.mf-payment-methods .mf-pay-with-name{font-size:13px}.mf-payment-methods .mf-pay-icon{width:23px;height:23px}}
</style>
