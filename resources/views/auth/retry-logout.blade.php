<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <title>로그아웃 처리 중</title>
</head>
<body>
    <form method="post" action="{{ $adminLogout ? url('admin/logout') : route('logout') }}">
        @csrf
        <input type="hidden" name="retry" value="1">
        <noscript><button type="submit">로그아웃</button></noscript>
    </form>
    <script>document.forms[0].submit()</script>
</body>
</html>
