@extends('layouts.mypage')
@section('page_type', 'main')
@section('content')
<div id="contents" data-member-id="{{ $user->id }}">
<header class="mypage-heading"><p class="eyebrow">MY ME9 MARKET</p><h1>{{ $user->name }}님의 마이페이지</h1><p>주문과 문의, 나의 채널을 한곳에서 확인하세요.</p></header>
<nav class="member-dashboard-stats" aria-label="주문 단계">
@foreach([['결제완료',\App\Support\OrderItemStatus::PAID,'payment_completed'],['배송대기',\App\Support\OrderItemStatus::READY_TO_SHIP,'preparing_shipment'],['배송중',\App\Support\OrderItemStatus::SHIPPING,'shipping'],['구매확정',\App\Support\OrderItemStatus::CONFIRMED,'purchase_confirmed'],['취소요청',\App\Support\OrderItemStatus::CANCEL_REQUESTED,'cancel_request'],['반품신청',\App\Support\OrderItemStatus::RETURN_REQUESTED,'return_request']] as [$label,$status,$filter])
<a href="{{ route('mypage.order.list', ['status'=>$filter,'tab'=>str_starts_with($filter,'cancel')?'cancel':(str_starts_with($filter,'return')?'return':'order')]) }}"><span>{{ $label }}</span><strong>{{ collect($status === \App\Support\OrderItemStatus::RETURN_REQUESTED ? \App\Support\OrderItemStatus::pendingReturnStatuses() : [$status])->sum(fn($key) => $statusCounts[$key] ?? 0) }}</strong></a>
@endforeach
</nav>
<div class="member-dashboard-grid">
<section class="member-panel"><header><h2>나의 회원정보</h2><a href="{{ route('mypage.profile') }}">정보 수정 ↗</a></header>
<dl><div><dt>회원번호</dt><dd>{{ $user->member_number }}</dd></div><div><dt>이름 / 성별</dt><dd>{{ $user->name }} / {{ $user->gender==='Male'?'남성':($user->gender==='Female'?'여성':'미입력') }}</dd></div><div><dt>연락처</dt><dd>{{ $user->mobile }}</dd></div><div><dt>이메일</dt><dd>{{ $user->email }}</dd></div><div><dt>채널관리자</dt><dd>@if($user->vendor_id && $canManageChannel)<form action="{{ route('mypage.channel_admin') }}" method="post">@csrf<button type="submit">채널관리자로 이동 ↗</button></form>@else회원사 등록 또는 배정된 관리권한이 필요합니다.@endif</dd></div></dl></section>
<section class="member-panel"><header><h2>나의 바로가기</h2></header><nav class="member-quicklinks" aria-label="나의 바로가기">@forelse($selectedShortcuts as $key)@if(isset($shortcuts[$key]))<a href="{{ route($shortcuts[$key][1]) }}">{{ $shortcuts[$key][0] }}</a>@endif @empty<p class="member-empty">등록한 바로가기가 없습니다.</p>@endforelse</nav><button type="button" aria-expanded="false" aria-controls="shortcut-settings" onclick="const panel=document.getElementById('shortcut-settings');panel.hidden=!panel.hidden;this.setAttribute('aria-expanded',String(!panel.hidden));">바로가기 관리</button><div id="shortcut-settings" hidden><form class="member-shortcut-form" method="post" action="{{ route('mypage.shortcuts') }}">@csrf @foreach($shortcuts as $key=>[$label,$route])<label><input type="checkbox" name="shortcuts[]" value="{{ $key }}" @checked(in_array($key,$selectedShortcuts,true))>{{ $label }}</label>@endforeach<button type="submit">바로가기 저장</button></form></div></section>
<section class="member-panel member-panel-wide"><header><h2>최근 주문</h2><a href="{{ route('mypage.order.list') }}">전체 주문 ↗</a></header><div class="portal-table-scroll"><table><thead><tr><th>주문일</th><th>주문번호</th><th>상품</th><th>결제금액</th></tr></thead><tbody>@forelse($recentOrders as $order)<tr><td>{{ $order->created_at->format('Y-m-d') }}</td><td><a href="{{ route('mypage.order.view',['id'=>$order->id]) }}">{{ 'Me9-'.str_pad($order->id,8,'0',STR_PAD_LEFT) }}</a></td><td>{{ $order->orders_products->first()?->product_name ?? '-' }}</td><td>{{ number_format($order->grand_total) }}원</td></tr>@empty
@include('components.table-empty-row', ['columns' => 4])@endforelse</tbody></table></div></section>
<section id="my-inquiries" class="member-panel"><header><h2>나의 문의</h2><a href="{{ route('cs.contact') }}">제휴·문의 작성 ↗</a></header>@forelse($inquiries as $inquiry)<article class="member-inquiry"><time>{{ $inquiry->created_at->format('Y-m-d') }}</time><p>{{ $inquiry->subject }} · {{ $inquiry->status==='completed'?'처리 완료':($inquiry->status==='processing'?'처리중':'답변 대기') }}</p><details><summary>내용 보기</summary><div style="overflow-wrap:anywhere">@include('partials.member-inquiry-body')</div>@if($inquiry->admin_reply)<blockquote>{{ $inquiry->admin_reply }}</blockquote>@endif</details></article>@empty<p class="member-empty list-empty-state">등록된 자료가 없습니다.</p>@endforelse
@if($inquiries->hasPages())
<nav aria-label="나의 문의 목록">
@if($inquiries->previousPageUrl())<a href="{{ $inquiries->previousPageUrl() }}">이전</a>@endif
{{ $inquiries->currentPage() }} / {{ $inquiries->lastPage() }}
@if($inquiries->nextPageUrl())<a href="{{ $inquiries->nextPageUrl() }}">다음</a>@endif
</nav>
@endif
</section>
<section class="member-panel"><header><h2>방문한 채널</h2><a href="{{ route('mypage.visited_channels') }}">전체 보기 ↗</a></header><ul class="member-channel-list">@forelse($visited as $visit)<li><div>{{ $visit->shopChannel?->channel_name ?? '이전 방문 채널' }}<small>{{ $visit->updated_at->format('Y-m-d') }}</small></div><a href="{{ route('mypage.visited_channels') }}">보기 ↗</a></li>@empty<li class="member-empty list-empty-state">등록된 자료가 없습니다.</li>@endforelse</ul></section>
<section class="member-panel member-panel-wide"><header><h2>서브관리 채널목록</h2></header><ul class="member-channel-list">@forelse($subAccounts as $account)<li><span>{{ $account->vendor?->vendorbusinessdetails?->shop_name ?? '배정된 회원사' }}</span><form action="{{ route('mypage.channel_admin') }}" method="post">@csrf<input type="hidden" name="sub_account_id" value="{{ $account->id }}"><button type="submit">관리자로 이동</button></form></li>@empty<li class="member-empty list-empty-state">등록된 자료가 없습니다.</li>@endforelse</ul></section>
</div></div>
@endsection
