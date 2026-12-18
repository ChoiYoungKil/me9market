@push('styles')
<style>
#channel-delete {position:fixed;inset:0;margin:auto;width:min(410px,92vw);box-sizing:border-box;padding:28px;border:0;border-radius:20px;background:white;color:#172b43;box-shadow:0 18px 60px #09214238;word-break:keep-all;text-align:left}
#channel-delete::backdrop {background:rgba(17,32,52,.55)}
#channel-delete strong {display:block;font-size:20px;line-height:1.45;margin:12px 0 8px;overflow-wrap:anywhere}
#channel-delete p {font-size:15px;line-height:1.65;color:#475970}
#channel-delete small {display:inline-block;background:#fff0df;color:#984600;border-radius:8px;padding:6px 10px;font-weight:700;font-size:13px}
#channel-delete footer {display:flex;gap:10px;margin-top:24px;justify-content:flex-end}
#channel-delete footer > :not([hidden]) {display:inline-flex;align-items:center;justify-content:center;font:inherit;font-size:15px;font-weight:600;border-radius:10px;padding:0 16px;height:44px;cursor:pointer;background:#edf2f7;color:#22364a;border:0}
#channel-delete footer a:not([hidden]) {background:#175ec4;color:white}
#channel-delete footer button[data-submit]:not([hidden]) {background:#bc3030;color:white}
#channel-delete [hidden] {display:none!important}
</style>
@endpush
<dialog id="channel-delete" aria-labelledby="deletion-title" aria-describedby="deletion-detail">
    <small>채널 삭제</small>
    <strong id="deletion-title"></strong>
    <p id="deletion-detail"></p>
    <footer>
        <button type="button" autofocus>닫기</button>
        <a href="{{ route('channel.order.list') }}" hidden>주문 확인</a>
        <button type="button" data-submit hidden>채널 삭제</button>
    </footer>
</dialog>
@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('channel-delete');
    const submit = dialog.querySelector('[data-submit]');
    let pending;
    function show(title, detail, form = null, orders = false) {
        pending = form;
        dialog.querySelector('strong').textContent = title;
        dialog.querySelector('p').textContent = detail;
        submit.hidden = !form;
        dialog.querySelector('a').hidden = !orders;
        dialog.showModal();
    }
    function blocked(message) {
        const closure = message.includes('운영');
        show(message, closure ? '모든 Shop 채널을 중지한 후 정보관리에서 운영중지를 신청해 주세요.' : '주문 처리가 모두 끝난 뒤 다시 삭제해 주세요.', null, true);
        const link = dialog.querySelector('a');
        link.href = closure ? @json(route('channel.info.management')) : @json(route('channel.order.list'));
        link.textContent = closure ? '정보관리' : '주문 확인';
    }
    dialog.querySelector('button').onclick = () => dialog.close();
    dialog.onclose = () => { pending = null; };
    submit.onclick = () => {
        if (!pending) return;
        submit.disabled = true;
        pending.submit();
    };
    document.querySelectorAll('form[data-check-deletion]').forEach(form => {
        const button = form.querySelector('button');
        button.disabled = false;
        form.onsubmit = async event => {
            event.preventDefault();
            button.disabled = true;
            try {
                const response = await fetch(form.dataset.checkDeletion, {headers: {Accept: 'application/json'}, cache: 'no-store'});
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (result.message) return blocked(result.message);
                if (result.message !== null) throw new Error();
                show('‘' + form.dataset.channelName + '’ 채널을 삭제할까요?', '삭제하면 판매가 중단됩니다. 기존 주문과 정산 내역은 보존됩니다.', form);
            } catch {
                show('채널 상태를 확인하지 못했습니다.', '페이지를 새로고침한 뒤 다시 시도해 주세요.');
            } finally {
                button.disabled = false;
            }
        };
    });
    @if(session('deletion_blocked'))
        blocked(@json(session('deletion_blocked')));
    @endif
})();
</script>
@endpush
