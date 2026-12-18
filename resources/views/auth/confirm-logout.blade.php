<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>로그아웃 확인</title>
    <style>
        body { font-family: sans-serif; margin: 12vh auto; max-width: 26rem; padding: 1rem; color: #182237 }
        button { background: #164dc2; color: white; padding: .8rem 2rem; border: none; border-radius: .4rem; font-size: 1rem; cursor: pointer }
        a { margin-left: 1rem; color: inherit }
    </style>
</head>
<body>
    <h1>로그아웃 확인</h1>
    <p>로그인 정보가 변경되었습니다. 현재 계정에서 로그아웃하시겠습니까?</p>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit">로그아웃</button>
        <a href="{{ url('/') }}">취소</a>
    </form>
</body>
</html>
