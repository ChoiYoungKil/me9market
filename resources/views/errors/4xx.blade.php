@php
    $status = $exception->getStatusCode();
    $message = match ($status) {
        401 => '로그인이 필요합니다.',
        403 => '이 화면에 접근할 권한이 없습니다.',
        404 => '요청하신 페이지를 찾을 수 없습니다.',
        405 => '지원하지 않는 요청입니다.',
        419 => '화면의 유효시간이 지났습니다. 이전 화면을 새로 열고 다시 시도해 주세요.',
        422 => '입력 내용을 확인해 주세요.',
        429 => '요청이 많습니다. 잠시 후 다시 시도해 주세요.',
        default => '요청을 처리할 수 없습니다.',
    };
@endphp
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $message }}</title>
</head>
<body style="font-family:sans-serif;max-width:36rem;margin:15vh auto;padding:1rem;color:#192847">
    <main>
        <p>미구마켓 · {{ $status }}</p>
        <h1 style="font-size:1.4rem;line-height:1.6">{{ $message }}</h1>
        <a href="{{ url(request()->is('admin/*') ? '/admin/dashboard' : (request()->is('channel/*') ? '/channel' : '/')) }}">첫 화면으로 이동</a>
    </main>
</body>
</html>
