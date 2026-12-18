@extends('layouts.admin')

@section('content')
    <div id="contents" class="admin-workspace admin-legacy admin-account-editor">
        <div class="row">
            <div class="box box1">
                <div class="page_info">
                    <h1 class="ttl">{{ $title }}</h1>
                    <ul class="dep">
                        <li>홈</li>
                        <li>회원 관리</li>
                        <li>{{ $title }}</li>
                    </ul>
                </div>

                @if(Session::has('error_message'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert" style="margin: 20px;">
                        <strong>오류: </strong> {{ Session::get('error_message') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert" style="margin: 20px;">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                @if(Session::has('success_message'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert" style="margin: 20px;">
                        <strong>성공: </strong> {{ Session::get('success_message') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <div class="conbx">
                    <div class="con_w">
                        <form @if(empty($user['id'])) action="{{ url('admin/add-edit-user') }}" @else
                        action="{{ url('admin/add-edit-user/' . $user['id']) }}" @endif method="post"
                            enctype="multipart/form-data">
                            @csrf
                            <div id="board">
                                <div class="write02">
                                    <div class="f_bx">
                                        <!-- 회원가입/기본 정보 -->
                                        <div class="f_w">
                                            <div class="f_ttl">회원 가입 정보</div>
                                            <div class="tb01">
                                                <table class="two">
                                                    <tbody class="textL">
                                                        <tr>
                                                            <th class="w160"><span>아이디</span></th>
                                                            <td>
                                                                <input type="text" name="username" class="w300" required
                                                                    value="{{ !empty($user['username']) ? $user['username'] : old('username') }}">
                                                            </td>
                                                            <th class="w160"><span>이메일</span></th>
                                                            <td>
                                                                <input type="email" name="email" class="w300" required
                                                                    value="{{ !empty($user['email']) ? $user['email'] : old('email') }}">
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th class="w160"><span>비밀번호</span></th>
                                                            <td>
                                                                <input type="password" name="password" class="w300"
                                                                    @if(empty($user['id'])) required @endif
                                                                    placeholder="{{ !empty($user['id']) ? '변경 시에만 입력' : '비밀번호 입력' }}">
                                                            </td>
                                                            <th class="w160"><span>비밀번호 확인</span></th>
                                                            <td>
                                                                <input type="password" name="password_confirmation"
                                                                    class="w300" @if(empty($user['id'])) required @endif
                                                                    placeholder="비밀번호 재입력">
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- 상세 정보 (Step 1) -->
                                        <div class="f_w mt40">
                                            <div class="f_ttl">회원 기본 정보</div>
                                            <div class="tb01 type2">
                                                <table class="two">
                                                    <colgroup>
                                                        <col width="180px">
                                                        <col width="">
                                                        <col width="180px">
                                                        <col width="">
                                                    </colgroup>
                                                    <tbody class="textL">
                                                        <tr>
                                                            <th class="w160"><span>이름</span></th>
                                                            <td>
                                                                <input type="text" name="name" class="w300" required
                                                                    value="{{ !empty($user['name']) ? $user['name'] : old('name') }}">
                                                            </td>
                                                            <th class="w160"><span>성별</span></th>
                                                            <td>
                                                                <ul class="chk01">
                                                                    <li>
                                                                        <input type="radio" name="gender" id="gender_m"
                                                                            value="Male" @if((!empty($user['gender']) && $user['gender'] == 'Male') || old('gender') == 'Male') checked @endif>
                                                                        <label for="gender_m">남성</label>
                                                                    </li>
                                                                    <li>
                                                                        <input type="radio" name="gender" id="gender_w"
                                                                            value="Female" @if((!empty($user['gender']) && $user['gender'] == 'Female') || old('gender') == 'Female') checked @endif>
                                                                        <label for="gender_w">여성</label>
                                                                    </li>
                                                                </ul>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th class="w160"><span>연락처</span></th>
                                                            <td colspan="3">
                                                                <div class="r_btn_w w457">
                                                                    <div class="tel_bx">
                                                                        @php
                                                                            $mobileDigits = preg_replace('/\D/', '', (string) old('mobile', $user['mobile'] ?? ''));
                                                                            $mobileParts = strlen($mobileDigits) >= 10 ? [substr($mobileDigits,0,3),substr($mobileDigits,3,-4),substr($mobileDigits,-4)] : ['', '', ''];
                                                                            $m1 = $mobileParts[0] ?? '010';
                                                                            $m2 = $mobileParts[1] ?? '';
                                                                            $m3 = $mobileParts[2] ?? '';
                                                                        @endphp
                                                                        <select name="mobile_1" required="required">
                                                                            <option value="010" {{ $m1 == '010' ? 'selected' : '' }}>010</option>
                                                                            <option value="011" {{ $m1 == '011' ? 'selected' : '' }}>011</option>
                                                                            <option value="016" {{ $m1 == '016' ? 'selected' : '' }}>016</option>
                                                                            <option value="017" {{ $m1 == '017' ? 'selected' : '' }}>017</option>
                                                                            <option value="018" {{ $m1 == '018' ? 'selected' : '' }}>018</option>
                                                                            <option value="019" {{ $m1 == '019' ? 'selected' : '' }}>019</option>
                                                                        </select>
                                                                        <span>-</span>
                                                                        <input type="text" class="tel1" name="mobile_2"
                                                                            required="required" value="{{ old('mobile_2',$m2) }}">
                                                                        <span>-</span>
                                                                        <input type="text" class="tel2" name="mobile_3"
                                                                            required="required" value="{{ old('mobile_3',$m3) }}">
                                                                    </div>
                                                                    <a href="javascript:alert('본인인증 서비스는 준비중입니다.');"
                                                                        class="btn01 col2">본인인증</a>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th class="w160"><span>주소</span></th>
                                                            <td colspan="3">
                                                                <div class="addr_bx">
                                                                    <input type="text" name="zipcode" id="zipcode"
                                                                        class="addr1 off" placeholder="우편번호"
                                                                        value="{{ $user['pincode'] }}" required="required"
                                                                        readonly>
                                                                    <a href="javascript:;" onclick="execDaumPostcode()"
                                                                        class="btn01">우편번호찾기</a>
                                                                    <input type="text" name="address1" id="address1"
                                                                        class="addr2 off" placeholder="주소"
                                                                        value="{{ $user['address'] }}" required="required"
                                                                        readonly>
                                                                    <input type="text" name="address2" id="address2"
                                                                        class="addr3 off" placeholder="상세주소"
                                                                        value="{{ $user['city'] }}" required="required">
                                                                </div>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th class="w160"><span>회원 구분</span></th>
                                                            <td>
                                                                <ul class="chk01">
                                                                    @php $uType = $user['type'] ?: 'general'; @endphp
                                                                    <li>
                                                                        <input type="radio" name="type" id="type_general"
                                                                            value="general" @if($uType == 'general') checked
                                                                            @endif>
                                                                        <label for="type_general">일반회원</label>
                                                                    </li>
                                                                    <li>
                                                                        <input type="radio" name="type" id="type_company"
                                                                            value="company" @if($uType == 'company') checked
                                                                            @endif>
                                                                        <label for="type_company">회원사 회원</label>
                                                                    </li>
                                                                    <li>
                                                                        <input type="radio" name="type" id="type_vendor"
                                                                            value="vendor" @if($uType == 'vendor') checked
                                                                            @endif>
                                                                        <label for="type_vendor">판매자</label>
                                                                    </li>
                                                                </ul>
                                                            </td>
                                                            <th class="w160"><span>상태</span></th>
                                                            <td>
                                                                <ul class="chk01">
                                                                    <li>
                                                                        <input type="radio" name="status" id="status_active"
                                                                            value="1" @if(!isset($user['status']) || $user['status'] == 1) checked @endif>
                                                                        <label for="status_active">활성</label>
                                                                    </li>
                                                                    <li>
                                                                        <input type="radio" name="status"
                                                                            id="status_inactive" value="0"
                                                                            @if(isset($user['status']) && $user['status'] == 0) checked @endif>
                                                                        <label for="status_inactive">비활성</label>
                                                                    </li>
                                                                </ul>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- 회원사/판매자 정보 (Step 2 & 3) -->
                                        <div id="company_info_section" style="{{ ($uType == 'company' || $uType == 'vendor') ? '' : 'display:none;' }}">

                                            <!-- 회원사 정보 (Step 2) -->
                                            <div class="f_w mt40">
                                                <div class="f_ttl">회원사 정보</div>
                                                @unless($vendorDetails?->company_terms_accepted_at)
                                                    <p>채널관리자 이용을 위해 회원 본인이 로그인 후 회원사 가입 2단계에서 약관에 동의하고 정보를 저장해야 합니다.</p>
                                                @endunless
                                                <div class="tb01 type2">
                                                    <table class="two">
                                                        <tbody class="textL">
                                                            <tr>
                                                                <th class="w160"><span>상호명</span></th>
                                                                <td>
                                                                    <input type="text" name="shop_name" class="w300"
                                                                        value="{{ $businessDetails->shop_name ?? old('shop_name') }}">
                                                                </td>
                                                                <th class="w160"><span>사업자 구분</span></th>
                                                                <td>
                                                                    @php $btype = $businessDetails->shop_business_type ?? old('shop_business_type'); @endphp
                                                                    <ul class="chk01">
                                                                        <li>
                                                                            <input type="radio" name="shop_business_type" id="btype_personal" value="개인판매" {{ $btype == '개인판매' ? 'checked' : '' }}>
                                                                            <label for="btype_personal">개인판매</label>
                                                                        </li>
                                                                        <li>
                                                                            <input type="radio" name="shop_business_type" id="btype_1" value="개인사업자" {{ $btype == '개인사업자' ? 'checked' : '' }}>
                                                                            <label for="btype_1">개인사업자</label>
                                                                        </li>
                                                                        <li>
                                                                            <input type="radio" name="shop_business_type" id="btype_2" value="법인사업자" {{ $btype == '법인사업자' ? 'checked' : '' }}>
                                                                            <label for="btype_2">법인사업자</label>
                                                                        </li>
                                                                    </ul>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <th class="w160"><span>사업자등록번호</span></th>
                                                                <td>
                                                                    @php
                                                                        $bln = !empty($businessDetails->business_license_number) ? explode('-', $businessDetails->business_license_number) : ['', '', ''];
                                                                    @endphp
                                                                    <div class="tel_bx2">
                                                                        <input type="text" name="business_license_1" class="tel1" value="{{ $bln[0] ?? '' }}">
                                                                        <span>-</span>
                                                                        <input type="text" name="business_license_2" class="tel2" value="{{ $bln[1] ?? '' }}">
                                                                        <span>-</span>
                                                                        <input type="text" name="business_license_3" class="tel3" value="{{ $bln[2] ?? '' }}">
                                                                    </div>
                                                                </td>
                                                                <th class="w160"><span>회원사 연락처</span></th>
                                                                <td>
                                                                    <input type="text" name="shop_mobile" class="w300"
                                                                        value="{{ $businessDetails->shop_mobile ?? old('shop_mobile') }}">
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <th class="w160"><span>회원사 주소지</span></th>
                                                                <td colspan="3">
                                                                    <div class="addr_bx">
                                                                        <input type="text" name="shop_zipcode" id="shop_zipcode" class="addr1 off" placeholder="우편번호"
                                                                            value="{{ $businessDetails->shop_pincode ?? '' }}" readonly>
                                                                        <a href="javascript:;" onclick="execDaumPostcodeShop()" class="btn01">우편번호찾기</a>
                                                                        <input type="text" name="shop_address1" id="shop_address1" class="addr2 off" placeholder="주소"
                                                                            value="{{ $businessDetails->shop_address ?? '' }}" readonly>
                                                                        <input type="text" name="shop_address2" id="shop_address2" class="addr3 off" placeholder="상세주소"
                                                                            value="{{ $businessDetails->shop_address_detail ?? '' }}">
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>

                                            <!-- 회원사 판매권한 정보 (Step 3) -->
                                            <div class="f_w mt40">
                                                <div class="f_ttl">판매자 인증·정산 정보</div>
                                                <div class="tb01 type2">
                                                    <table class="two">
                                                        <tbody class="textL">
                                                            <tr>
                                                                <th class="w160"><span>판매인증</span></th>
                                                                <td colspan="3">
                                                                    @if($vendorDetails?->seller_requested_at)
                                                                        <p>{{ $vendorDetails->status == 1 ? '인증완료' : '인증 요청 접수 · 심사 대기' }}</p>
                                                                        <a href="{{ route('admin.users.seller_review', $user->id) }}" class="btn01">판매자 승인 검토</a>
                                                                    @else
                                                                    <ul class="chk01">
                                                                        @php $sellerStatus = $vendorDetails->status ?? 0; @endphp
                                                                        <li>
                                                                            <input type="radio" name="seller_status" id="seller_status_1" value="1" {{ $sellerStatus == 1 ? 'checked' : '' }}>
                                                                            <label for="seller_status_1">인증</label>
                                                                        </li>
                                                                        <li>
                                                                            <input type="radio" name="seller_status" id="seller_status_0" value="0" {{ $sellerStatus == 0 ? 'checked' : '' }}>
                                                                            <label for="seller_status_0">미인증</label>
                                                                        </li>
                                                                    </ul>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <th class="w160"><span>사업자등록증</span></th>
                                                                <td colspan="3">
                                                                    <div class="fileBox">
                                                                        <input type="text" class="fileName" readonly="readonly" placeholder="사업자등록증 이미지">
                                                                        <label for="uploadLicense" class="btn_file admin-btn">찾아보기</label>
                                                                        <input type="file" id="uploadLicense" class="uploadBtn" name="address_proof_image">
                                                                    </div>
                                                                    @if(!empty($businessDetails->address_proof_image))
                                                                        <div style="margin-top: 10px;">
                                                                            <a target="_blank" href="{{ route('admin.member.document', ['vendor'=>$businessDetails->vendor_id, 'kind'=>'license']) }}" class="admin-btn">사업자등록증 다운로드</a>
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <th class="w160"><span>정산 계좌번호</span></th>
                                                                <td colspan="3">
                                                                    <div class="bank_bx" style="display: flex; gap: 10px;">
                                                                        <select name="bank_name" class="w150">
                                                                            <option value="">은행선택</option>
                                                                            @php
                                                                                $banks = ['국민은행', '신한은행', '우리은행', '하나은행', '농협은행', 'IBK기업은행', '수협은행', 'SC제일은행', '씨티은행', '대구은행', '부산은행', '광주은행', '제주은행', '전북은행', '경남은행', '새마을금고', '신협', '우체국', '케이뱅크', '카카오뱅크', '토스뱅크'];
                                                                                $currentBank = $businessDetails->bank_name ?? ($bankDetails->bank_name ?? ''); // Handle both naming conventions
                                                                            @endphp
                                                                            @php($currentBank = old('bank_name', $bankDetails->bank_name ?? $currentBank))
                                                                            @if($currentBank && !in_array($currentBank,$banks,true))<option value="{{ $currentBank }}" selected>{{ $currentBank }}</option>
                                                                            @endif
                                                                            @foreach($banks as $bank)
                                                                                <option value="{{ $bank }}" {{ $currentBank == $bank ? 'selected' : '' }}>{{ $bank }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                        <input type="text" name="account_number" class="w300" placeholder="계좌번호 (‘-’없이 숫자만 입력)"
                                                                            value="{{ $businessDetails->bank_account_number ?? ($bankDetails->account_number ?? '') }}">
                                                                        <input type="text" name="account_holder_name" class="w150" placeholder="예금주"
                                                                            value="{{ $businessDetails->bank_account_holder_name ?? ($bankDetails->account_holder_name ?? '') }}">
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <th class="w160"><span>정산용 통장사본</span></th>
                                                                <td colspan="3">
                                                                    <div class="fileBox">
                                                                        <input type="text" class="fileName" readonly="readonly" placeholder="통장사본 이미지">
                                                                        <label for="uploadBankbook" class="btn_file admin-btn">찾아보기</label>
                                                                        <input type="file" id="uploadBankbook" class="uploadBtn" name="bank_copy_image">
                                                                    </div>
                                                                    @if(!empty($businessDetails->bank_copy_image) || !empty($bankDetails->bank_copy_image))
                                                                        <div style="margin-top: 10px;">
                                                                            <a target="_blank" href="{{ route('admin.member.document', ['vendor'=>$businessDetails->vendor_id ?? $bankDetails->vendor_id, 'kind'=>'bankbook']) }}" class="admin-btn">통장사본 다운로드</a>
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                                <div class="admin-modal-footer account-editor-footer">
                                    <a href="{{ url('admin/users') }}" class="admin-btn">취소</a>
                                    <button type="submit" class="admin-btn primary">저장</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 다음 우편번호 레이어 -->
    <div id="daumPostcodeLayer" style="display:none;position:fixed;overflow:hidden;z-index:10000;-webkit-overflow-scrolling:touch; border:1px solid #333; background:#fff;">
        <img src="//t1.daumcdn.net/postcode/resource/images/close.png" id="btnCloseLayer" style="cursor:pointer;position:absolute;right:-3px;top:-3px;z-index:1" onclick="closeDaumPostcode()" alt="닫기 버튼">
    </div>

    <!-- 다음 우편번호 스크립트 -->
    <script src="//t1.daumcdn.net/mapjsapi/bundle/postcode/prod/postcode.v2.js"></script>
    <script>
        var element_layer = document.getElementById('daumPostcodeLayer');

        function closeDaumPostcode() {
            element_layer.style.display = 'none';
        }

        function execDaumPostcode() {
            new daum.Postcode({
                oncomplete: function (data) {
                    var addr = '';
                    if (data.userSelectedType === 'R') { addr = data.roadAddress; } else { addr = data.jibunAddress; }
                    document.getElementById('zipcode').value = data.zonecode;
                    document.getElementById("address1").value = addr;
                    document.getElementById("address2").focus();
                    element_layer.style.display = 'none';
                },
                width: '100%',
                height: '100%',
                maxSuggestItems: 5
            }).embed(element_layer);
            element_layer.style.display = 'block';
            initLayerPosition();
        }

        function execDaumPostcodeShop() {
            new daum.Postcode({
                oncomplete: function (data) {
                    var addr = '';
                    if (data.userSelectedType === 'R') { addr = data.roadAddress; } else { addr = data.jibunAddress; }
                    document.getElementById('shop_zipcode').value = data.zonecode;
                    document.getElementById("shop_address1").value = addr;
                    document.getElementById("shop_address2").focus();
                    element_layer.style.display = 'none';
                },
                width: '100%',
                height: '100%',
                maxSuggestItems: 5
            }).embed(element_layer);
            element_layer.style.display = 'block';
            initLayerPosition();
        }

        function initLayerPosition() {
            var width = 450;
            var height = 500;
            var borderWidth = 1;

            element_layer.style.width = width + 'px';
            element_layer.style.height = height + 'px';
            element_layer.style.border = borderWidth + 'px solid #333';
            element_layer.style.left = (((window.innerWidth || document.documentElement.clientWidth) - width) / 2) + 'px';
            element_layer.style.top = (((window.innerHeight || document.documentElement.clientHeight) - height) / 2) + 'px';
        }

        $(document).ready(function () {
            $('input[name="type"]').change(function () {
                if ($(this).val() == 'company' || $(this).val() == 'vendor') {
                    $('#company_info_section').show();
                } else {
                    $('#company_info_section').hide();
                }
            });

            // File input logic
            $('.uploadBtn').on('change', function () {
                var filename = $(this).val().split('/').pop().split('\\').pop();
                $(this).siblings('.fileName').val(filename);
            });
        });
    </script>
@endsection
