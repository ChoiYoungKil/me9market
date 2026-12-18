<dialog id="postcode-dialog" aria-labelledby="postcode-title">
    <div class="postcode-bar">
        <strong id="postcode-title">주소 검색</strong>
        <button type="button" id="postcode-manual">직접 입력</button>
        <button type="button" id="postcode-close">닫기</button>
    </div>
    <div id="postcode-widget"></div>
</dialog>
<style>
    #postcode-dialog { position:fixed; inset:0; margin:auto; padding:0; border:0; border-radius:12px; width:min(520px,96vw); max-width:96vw; background:white; color:#1c2b45; }
    #postcode-dialog::backdrop { background:rgba(15,25,45,.45) }
    #postcode-dialog .postcode-bar { display:flex; align-items:center; gap:8px; padding:12px; font-size:16px; }
    #postcode-dialog strong { margin-right:auto }
    #postcode-dialog button { padding:8px 12px; color:#2648b8; background:#edf2ff; border-radius:6px; font-size:14px; cursor:pointer }
    #postcode-widget { width:100%; height:min(540px,72vh); height:min(540px,72dvh); }
</style>
<script src="https://t1.kakaocdn.net/mapjsapi/bundle/postcode/prod/postcode.v2.js"></script>
<script>
    function execDaumPostcode(zipId = 'zipcode', addressId = 'address1', detailId = 'address2') {
        const zip = document.getElementById(zipId);
        const address = document.getElementById(addressId);
        const detail = document.getElementById(detailId);
        const dialog = document.getElementById('postcode-dialog');
        const widget = document.getElementById('postcode-widget');
        widget.replaceChildren();
        dialog.showModal();
        dialog.onclose = () => widget.replaceChildren();
        document.getElementById('postcode-close').onclick = () => dialog.close();
        document.getElementById('postcode-manual').onclick = () => {
            dialog.close();
            [zip,address].forEach(field => {
                field.readOnly = false;
                field.classList.remove('off');
                field.required = true;
            });
            zip.pattern = '[0-9]{5}';
            zip.maxLength = 5;
            zip.focus();
        };
        try {
            new kakao.Postcode({
                width:'100%', height:'100%',
                oncomplete(data) {
                    zip.value = data.zonecode;
                    address.value = (data.userSelectedType === 'R' ? data.roadAddress : data.jibunAddress) || data.address;
                    [zip,address].forEach(field => field.dispatchEvent(new Event('input',{bubbles:true})));
                    dialog.close();
                    detail.focus();
                }
            }).embed(widget);
        } catch {
            widget.textContent = '주소 검색을 불러오지 못했습니다. 직접 입력을 선택해 주세요.';
        }
    }
    function execDaumPostcodeShop() {
        execDaumPostcode('shop_zipcode','shop_address1','shop_address2');
    }
</script>
