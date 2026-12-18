@extends('layouts.shop')
@section('page_type', 'main')
@section('content')
<div id="contents">
    <h1 class="shop-brand">{{ $shop->channel_name }}</h1>
    @if($shop->use_banner && count($shop->banner_images ?? []))
        <section id="sec01" aria-label="{{ $shop->channel_name }} 배너">
            <div class="shop-banner-slider" data-carousel>
                @foreach($shop->banner_images as $banner)
                    <div data-slide @if(!$loop->first) hidden @endif>
                        @if($shop->banner_links[$loop->index] ?? null)<a href="{{ $shop->banner_links[$loop->index] }}">@endif
                        <img class="shop-banner" src="{{ asset($banner) }}" alt="{{ $shop->channel_name }} 배너 {{ $loop->iteration }}" @if(!$loop->first) loading="lazy" @endif>
                        @if($shop->banner_links[$loop->index] ?? null)</a>@endif
                    </div>
                @endforeach
                @if(count($shop->banner_images) > 1)
                    <button type="button" class="shop-slide-arrow prev" data-slide-prev aria-label="이전 배너" title="이전 배너"></button>
                    <button type="button" class="shop-slide-arrow next" data-slide-next aria-label="다음 배너" title="다음 배너"></button>
                    <div class="shop-slide-controls"><span data-slide-count aria-live="polite">1 / {{ count($shop->banner_images) }}</span><button type="button" data-slide-pause aria-label="자동 재생 일시정지" title="자동 재생 일시정지"></button></div>
                @endif
            </div>
        </section>
    @endif
    <section id="sec02">
        <div class="shop-inner">
            <h2 class="top_ttl">채널 상품</h2>
            <div class="hashtag_bx"><ul><li><a href="{{ route('shop.channel_main') }}#shop-featured" @if($keyword === '') aria-current="true" @endif>전체</a></li>@foreach($shop->keywords ?? [] as $tag)<li><a href="{{ route('shop.channel_main', ['keyword'=>$tag]) }}#shop-featured" @if($keyword === $tag) aria-current="true" @endif>#{{ $tag }}</a></li>@endforeach</ul></div>
            <div class="shop-featured" id="shop-featured" data-product-carousel>
            <button type="button" class="shop-btn small" data-products-prev aria-label="이전 상품">‹</button>
            <div class="shop-product-track" data-product-track tabindex="0" aria-label="키워드별 상품">
                @forelse($products as $shopProduct) @include('shop.partials.product_card') @empty<div class="shop-empty list-empty-state">{{ $keyword === '' ? '등록된 상품이 없습니다.' : '선택한 키워드에 해당하는 상품이 없습니다.' }}</div>@endforelse
            </div>
            <button type="button" class="shop-btn small" data-products-next aria-label="다음 상품">›</button>
            </div>
            <div class="btm_btn"><a class="btn01" href="{{ route('shop.products_list') }}"><span>전체 상품 보기</span></a></div>
        </div>
    </section>
    @if($jointPurchases->isNotEmpty())
        <section class="shop-inner"><h2 class="ttl01">진행중인 공동구매</h2><div class="shop-product-grid">@foreach($jointPurchases as $joint) @include('shop.partials.joint_card') @endforeach</div></section>
    @endif
</div>
@endsection
