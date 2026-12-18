@extends('admin.layout.layout')


@section('content')
    <div class="main-panel">
        <div class="content-wrapper">
            <div class="row">
                <div class="col-md-12 grid-margin">
                    <div class="row">
                        <div class="col-12 col-xl-8 mb-4 mb-xl-0">
                            <h3 class="font-weight-bold">관리자 설정</h3>
                        </div>

                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 grid-margin stretch-card">
                    <div class="card">
                        <div class="card-body">


                            {{-- 현재 비밀번호가 틀리거나 새 비밀번호와 비밀번호 확인이 일치하지 않는 경우 Bootstrap 오류 코드: --}}
                            {{-- 세션에 항목이 존재하는지 확인(has() 메서드 사용):
                            https://laravel.com/docs/9.x/session#determining-if-an-item-exists-in-the-session --}}
                            @if (Session::has('error_message')) <!-- AdminController.php, updateAdminPassword() 메서드 확인 -->
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <strong>오류</strong> {{ Session::get('error_message') }}
                                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                            @endif



                            {{-- 유효성 검사 오류 표시:
                            https://laravel.com/docs/9.x/validation#quick-displaying-the-validation-errors 및
                            https://laravel.com/docs/9.x/blade#validation-errors --}}
                            {{-- 세션에 항목이 존재하는지 확인(has() 메서드 사용):
                            https://laravel.com/docs/9.x/session#determining-if-an-item-exists-in-the-session --}}
                            {{-- 관리자 비밀번호 업데이트 성공 시 Bootstrap 성공 메시지: --}}
                            @if (Session::has('success_message')) <!-- AdminController.php, updateAdminPassword() 메서드 확인 -->
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <strong>완료</strong> {{ Session::get('success_message') }}
                                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                            @endif



                            <h4 class="card-title">관리자 비밀번호 변경</h4>
                            <p>영문 대문자와 소문자, 숫자를 포함해 12자 이상 입력해 주세요.</p>
                            @foreach ($errors->all() as $error)
                                <p role="alert">{{ $error }}</p>
                            @endforeach



                            <form class="forms-sample" action="{{ url('admin/update-admin-password') }}" method="post">
                                @csrf


                                <div class="form-group">
                                    <label>관리자 이메일</label>
                                    <input class="form-control" value="{{ $adminDetails['email'] }}" readonly>
                                    <!-- AdminController.php의 updateAdminPassword() 메서드 확인 -->
                                </div>
                                <div class="form-group">
                                    <label>관리자 구분</label>
                                    <input class="form-control" value="{{ __('roles.'.$adminDetails['type']) }}" readonly>
                                </div>
                                <div class="form-group">
                                    <label for="current_password">현재 비밀번호</label>
                                    <input type="password" class="form-control" id="current_password"
                                        placeholder="현재 비밀번호를 입력해 주세요" name="current_password" required>
                                    <span id="check_password"></span>
                                    <!-- admin/js/custom.js의 AJAX 호출에서 비밀번호가 올바른지 여부를 표시하는 데 사용됩니다. -->
                                </div>
                                <div class="form-group">
                                    <label for="new_password">새 비밀번호</label>
                                    <input type="password" class="form-control" id="new_password"
                                        placeholder="새 비밀번호를 입력해 주세요" name="new_password" required>
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password">새 비밀번호 확인</label>
                                    <input type="password" class="form-control" id="confirm_password"
                                        placeholder="새 비밀번호 확인" name="confirm_password" required>
                                </div>
                                <button type="submit" class="btn btn-primary mr-2">저장</button>
                                <button type="reset" class="btn btn-light">초기화</button>
                            </form>



                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- content-wrapper ends -->
        @include('admin.layout.footer')
        <!-- partial -->
    </div>
@endsection