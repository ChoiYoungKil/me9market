@if($inquiry->type === 'partnership')
    <p style="white-space:pre-line">{{ $inquiry->message }}</p>
@else
    {!! app(\App\Services\RefundPolicyContent::class)->render($inquiry->message) !!}
@endif
