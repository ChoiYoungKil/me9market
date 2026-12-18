@foreach($updates as $entry)
    <article>
        <h3>{{ $entry['title'] }}</h3>
        <p class="update-time">{{ $entry['time'] }} · 한국 시간</p>
        <p>{{ $entry['summary'] }}</p>
        <dl>
            @foreach($entry['checks'] as [$area,$result,$revision])
                <div><dt>{{ $area }}</dt><dd>{{ $result }}</dd><dd><code>{{ $revision }}</code></dd></div>
            @endforeach
        </dl>
        @if($entry['pending'])<p class="pending"><strong>추가 확인 필요</strong>　{{ $entry['pending'] }}</p>@endif
    </article>
@endforeach
