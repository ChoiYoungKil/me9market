@extends('layouts.admin')
@section('content')
@php($actor = Auth::guard('admin')->user())
<div id="contents" class="admin-workspace admin-settings">
    <h1>환경설정</h1>
    @include('admin.shared.messages')
    <section class="admin-panel">
        <nav aria-label="관리자 환경설정">
            <a href="{{ url('admin/update-admin-details') }}" @if(!$passwordMode) aria-current="page" @endif>관리자 정보</a>
            <a href="{{ url('admin/update-admin-password') }}" @if($passwordMode) aria-current="page" @endif>비밀번호 변경</a>
        </nav>
        <form method="post" action="{{ url($passwordMode ? 'admin/update-admin-password' : 'admin/update-admin-details') }}" enctype="multipart/form-data">
            @csrf
            <div><span>관리자 이메일</span><strong>{{ $actor->email }}</strong></div>
            <div><span>권한</span><strong>{{ __('roles.'.$actor->type) }}</strong></div>
            @if($passwordMode)
                <div><label for="current_password">현재 비밀번호</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" required></div>
                <div><label for="new_password">새 비밀번호</label><div>
                    <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="12" required aria-describedby="password-guide">
                    <p id="password-guide">영문 대문자, 소문자, 숫자를 포함해 12자 이상 입력해 주세요.</p>
                </div></div>
                <div><label for="confirm_password">새 비밀번호 확인</label><input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" required></div>
            @else
                <div><label for="admin_name">이름</label><input id="admin_name" name="admin_name" value="{{ old('admin_name', $actor->name) }}" required></div>
                <div><label for="admin_mobile">휴대전화 번호</label><input id="admin_mobile" name="admin_mobile" type="tel" maxlength="13" value="{{ old('admin_mobile', $actor->mobile) }}" required></div>
                <div><label for="admin_image">관리자 사진</label><div>
                    @if($actor->image)<a href="{{ asset('admin/images/photos/'.basename($actor->image)) }}" target="_blank" rel="noopener">현재 사진 보기</a>@endif
                    <input id="admin_image" type="file" name="admin_image" accept="image/jpeg,image/png,image/webp">
                    <p>JPG, PNG, WebP 파일을 5MB까지 등록할 수 있습니다.</p>
                </div></div>
            @endif
            <footer>
                <button class="admin-btn" type="reset">초기화</button>
                <button class="admin-btn primary" type="submit">{{ $passwordMode ? '비밀번호 변경' : '변경사항 저장' }}</button>
            </footer>
        </form>
    </section>
</div>
@endsection
