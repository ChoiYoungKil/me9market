@if($orderInquiries->isNotEmpty())
<section class="shop-section box" style="overflow-wrap:anywhere">
    <h2 class="ttl01">이 주문의 문의와 답변</h2>
    @foreach($orderInquiries as $inquiry)
        <details style="padding:16px 0;border-bottom:1px solid #ddd" @if($loop->first) open @endif>
            <summary style="cursor:pointer">{{ $inquiry->subject }} · {{ $inquiry->admin_reply ? '답변 등록' : '답변 대기' }}</summary>
            <div style="margin:12px 0">@include('partials.member-inquiry-body')</div>
            @if($inquiry->admin_reply)
                <blockquote style="padding:16px;background:#f4f7fa;white-space:pre-line"><strong>답변 · {{ $inquiry->replied_at?->format('Y.m.d H:i') }}</strong><br>{{ $inquiry->admin_reply }}</blockquote>
            @endif
        </details>
    @endforeach
</section>
@endif
