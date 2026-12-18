{{-- The three separate facts about a request, never merged:
     reported by the owner (a claim) → verified by the Super Admin → enabled (only by approving). --}}
@props(['req'])
@if ($req->status === 'approved')
    <span class="status status-on">{{ __('admin.pay.enabled') }}</span>
@elseif ($req->paymentVerified())
    <span class="status status-on">{{ __('admin.pay.verified') }}</span>
@elseif ($req->paymentReported())
    <span class="status status-alert">{{ __('admin.pay.reported', ['amount' => $req->payment_amount !== null ? fmt_money($req->payment_amount, $req->payment_currency) : '—']) }}</span>
@else
    <span class="status status-off">{{ __('admin.pay.none') }}</span>
@endif
