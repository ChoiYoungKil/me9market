@extends('layouts.channel')

@section('page_type', 'sub')
@push('styles')<link rel="stylesheet" href="{{ asset('channel_assets/css/shop-configuration.css') }}?v={{ filemtime(public_path('channel_assets/css/shop-configuration.css')) }}">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset('channel_assets/css/catalog-settings.css') }}?v={{ filemtime(public_path('channel_assets/css/catalog-settings.css')) }}">@endpush
@php
    $dep1_id = "01";
@endphp

@section('content')
    @include('channel.sub01.delete_dialog')
    <div id="contents" class="channel-shop-list-page">
        <div class="row">
            <div class="box box1">
                <div class="page_info">
                    <div class="ttl">Shop채널목록</div>
                    <ul class="dep">
                        <li>HOME</li>
                        <li>Shop채널관리</li>
                        <li>Shop채널목록</li>
                    </ul>
                </div>
                <div class="conbx">
                    <form action="{{ route('channel.shop_list') }}" method="GET">
                        <div class="con_w">
                            <div class="tb01">
                                <table>
                                    <colgroup>
                                        <col width="175px">
                                        <col width="">
                                    </colgroup>
                                    <tbody class="textL">
                                        <tr>
                                            <th class="w160"><span>Shop 채널명</span></th>
                                            <td>
                                                <div class="r_btn_w" style="display: flex; align-items: center; gap: 5px;">
                                                    <input type="text" name="search_name"
                                                        value="{{ $params['search_name'] ?? '' }}"
                                                        placeholder="채널명을 입력해 주세요." style="flex: 1;">
                                                    <button type="button" id="arrow1" class="btn01 arrow"
                                                        aria-controls="shop-search-details" aria-expanded="{{ (isset($params['search_keyword']) || isset($params['status']) || isset($params['is_public']) || isset($params['is_member_only'])) ? 'true' : 'false' }}"
                                                        style="width: 100px;"><span>상세검색</span></button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="tb01 bN arrowbx" id="shop-search-details" data-arrowbx="arrow1"
                                style="display: {{ (isset($params['search_keyword']) || isset($params['status']) || isset($params['is_public']) || isset($params['is_member_only'])) ? 'block' : 'none' }};">
                                <table>
                                    <colgroup>
                                        <col width="175px">
                                        <col width="">
                                    </colgroup>
                                    <tbody class="textL">
                                        <tr>
                                            <th class="w160"><span>채널키워드</span></th>
                                            <td>
                                                <input type="text" name="search_keyword"
                                                    value="{{ $params['search_keyword'] ?? '' }}"
                                                    placeholder="키워드를 입력해 주세요.">
                                            </td>
                                        </tr>
                                        <tr>
                                            <th class="w160"><span>채널상태</span></th>
                                            <td>
                                                <ul class="chk01">
                                                    <li>
                                                        <input type="radio" name="status" id="radio1_1" value="all" {{ ($params['status'] ?? 'all') == 'all' ? 'checked' : '' }}>
                                                        <label for="radio1_1">전체</label>
                                                    </li>
                                                    <li>
                                                        <input type="radio" name="status" id="radio1_2" value="1" {{ ($params['status'] ?? '') == '1' ? 'checked' : '' }}>
                                                        <label for="radio1_2">운영</label>
                                                    </li>
                                                    <li>
                                                        <input type="radio" name="status" id="radio1_3" value="0" {{ ($params['status'] ?? '') == '0' ? 'checked' : '' }}>
                                                        <label for="radio1_3">중지</label>
                                                    </li>
                                                </ul>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th class="w160"><span>채널범위</span></th>
                                            <td>
                                                <ul class="chk02">
                                                    <li>
                                                        <input type="checkbox" name="is_public[]" id="chk1_1" value="1" {{ in_array('1', $params['is_public'] ?? []) ? 'checked' : '' }}>
                                                        <label for="chk1_1">공개</label>
                                                    </li>
                                                    <li>
                                                        <input type="checkbox" name="is_public[]" id="chk1_2" value="0" {{ in_array('0', $params['is_public'] ?? []) ? 'checked' : '' }}>
                                                        <label for="chk1_2">비공개</label>
                                                    </li>
                                                    <li>
                                                        <input type="checkbox" name="is_member_only[]" id="chk1_3" value="0"
                                                            {{ in_array('0', $params['is_member_only'] ?? []) ? 'checked' : '' }}>
                                                        <label for="chk1_3">일반용</label>
                                                    </li>
                                                    <li>
                                                        <input type="checkbox" name="is_member_only[]" id="chk1_4" value="1"
                                                            {{ in_array('1', $params['is_member_only'] ?? []) ? 'checked' : '' }}>
                                                        <label for="chk1_4">회원용</label>
                                                    </li>
                                                </ul>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="btm_btn right mt10 search-actions">
                                <button type="submit" class="type2">검색</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="box box2">
                <div class="conbx">
                    <div class="con_w">
                        <div class="list_top1"
                            style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 10px;">
                            <div class="count">총 <strong>{{ $shops->total() }}</strong> 건</div>
                            <a href="{{ route('channel.shop_register') }}" class="btn02">Shop 채널등록</a>
                        </div>

                        <div class="tb01 ovS">
                            <table>
                                <colgroup>
                                    <col width="150px">
                                    <col width="80px">
                                    <col width="">
                                    <col width="120px">
                                    <col width="80px">
                                    <col width="10%">
                                    <col width="10%">
                                    <col width="220px">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>채널코드</th>
                                        <th>채널상태</th>
                                        <th>채널명</th>
                                        <th>채널범위</th>
                                        <th>상품수</th>
                                        <th>QR 코드</th>
                                        <th>단축주소</th>
                                        <th>관리</th>
                                    </tr>
                                </thead>
                                <tbody class="textL">
                                    @forelse($shops as $shop)
                                        <tr>
                                            <td class="t_c">{{ $shop->channel_code }}</td>
                                            <td class="t_c">{{ $shop->status == 1 ? '운영' : (['requested' => '승인 대기', 'approved' => '중지 승인', 'rejected' => '중지 반려'][$shop->closure_status] ?? '중지') }}</td>
                                            <td>
                                                <div style="font-weight: bold; margin-bottom: 5px;">{{ $shop->channel_name }}
                                                </div>
                                                <ul class="tag_list"
                                                    style="display: flex; gap: 5px; list-style: none; padding: 0; flex-wrap: wrap;">
                                                    @php
                                                        $keywords = is_array($shop->keywords)
                                                            ? $shop->keywords
                                                            : (json_decode($shop->keywords ?? '[]', true) ?: []);
                                                    @endphp
                                                    @foreach($keywords as $keyword)
                                                        <li
                                                            style="background-color: #eeeeee; color: #666; padding: 2px 10px; border-radius: 10px; font-size: 11px;">
                                                            #{{ $keyword }}</li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td class="t_c">
                                                {{ $shop->is_public == 1 ? '공개' : '비공개' }},
                                                {{ $shop->is_member_only == 1 ? '회원용' : '일반용' }}
                                            </td>
                                            <td class="t_c">{{ number_format($shop->shop_channel_products_count) }}</td>
                                            <td class="t_c">
                                                <div class="pop_btn" data-pop="pop1">
                                                    <img src="data:image/png;base64,{{ DNS2D::getBarcodePNG(route('shop.enter', $shop->channel_code), 'QRCODE', 6, 6) }}"
                                                        alt="{{ $shop->channel_name }} 입장 QR 코드"
                                                        style="max-width: 60px; width:100%;">
                                                </div>
                                            </td>
                                            <td class="t_c"><a href="{{ route('shop.enter', $shop->channel_code) }}" target="_blank" rel="noopener">{{ $shop->channel_code }}</a></td>
                                            <td class="t_c">
                                                <div class="shop-list-row-actions">
                                                <form action="{{ route('channel.shop.copy', $shop->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn02 col2" onclick="return confirm('Shop 채널 정보를 복사하시겠습니까? 판매상품과 접속자 명단은 복사되지 않습니다.')">복사</button>
                                                </form>
                                                <button type="button" class="btn02 col6 copy-channel-url" data-copy-url="{{ route('shop.enter', $shop->channel_code) }}" style="cursor: pointer; padding: 0 10px;">주소복사</button>
                                                <a href="{{ route('channel.shop_info', ['id' => $shop->id]) }}"
                                                    class="btn02 col7">관리</a>
                                                @if(app(\App\Services\ShopChannelRuntime::class)->isChannelAvailable($shop)) <a href="{{ route('channel.shop.open', $shop->id) }}" target="_blank" rel="noopener"
                                                    class="btn02 col5">보기</a> @else <span>운영 중지</span> @endif
                                                <form action="{{ route('channel.shop.delete', $shop->id) }}" method="POST"
                                                    data-check-deletion="{{ route('channel.shop.delete.check', $shop->id) }}"
                                                    data-channel-name="{{ $shop->channel_name }}">
                                                    @csrf
                                                    <button type="submit" class="btn02" disabled
                                                        style="border: none; cursor: pointer; padding: 0 10px;">삭제</button>
                                                </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        @include('components.table-empty-row', ['columns' => 8])
                                    @endforelse
                                </tbody>
                            </table>

                            <!-- 팝업 -->
                            <div class="popup_bx" data-id="pop1">
                                <div class="pop_w">
                                    <div class="pop_inner">
                                        <div class="pop_con w457">
                                            <div class="close_btn close1">닫기</div>
                                            <div class="conbx">
                                                <div class="con_w">
                                                    <div class="ttl01">QR 코드</div>
                                                    <div class="img_bx"></div>
                                                </div>
                                            </div>

                                            <!-- 하단버튼 -->
                                            <div class="btm_btn mt20">
                                                <a href="{{ url()->current() }}" class="col5 close_btn">닫기</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="btm_btn mt10" style="display: flex; justify-content: center;">
                            {{ $shops->appends($params)->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="text/javascript">
        $(".btn01.arrow").click(function () {
            var thisId = $(this).attr("id");
            var expanded = $(this).attr("aria-expanded") !== "true";
            $(this).toggleClass("on", expanded).attr("aria-expanded", String(expanded));
            $(".arrowbx[data-arrowbx='" + thisId + "']").stop().slideToggle(300);
        });

        /* 팝업 */
        $(".pop_btn").click(function () {
            var popId = $(this).attr("data-pop");
            if (popId == "pop1") {
                var thisImg = $(this).children("img").clone();
                $(".popup_bx[data-id='" + popId + "']").find(".img_bx").html(thisImg);
                $(".popup_bx[data-id='" + popId + "']").find(".img_bx").children("img").css({ "max-width": "100%", "width": "auto", "margin": "0 auto", "display": "block" });
            }
            $(".popup_bx[data-id='" + popId + "']").stop().fadeIn(300);
            $(".popup_bx[data-id='" + popId + "']").scrollTop(0);

            return false;
        });
        $(".popup_bx .close_btn").click(function () {
            $(this).parents(".popup_bx").stop().fadeOut(300);

            return false;
        });

        $(".copy-channel-url").click(function () {
            var url = $(this).data("copy-url");
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(function () {
                    alert("Shop 채널 주소가 복사되었습니다.");
                });
                return;
            }

            var tempInput = $("<input>");
            $("body").append(tempInput);
            tempInput.val(url).select();
            document.execCommand("copy");
            tempInput.remove();
            alert("Shop 채널 주소가 복사되었습니다.");
        });
    </script>
@endpush
