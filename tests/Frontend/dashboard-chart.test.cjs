const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');

test('매출 차트가 준비된 다음에만 화면 크기 변경에 맞춰 다시 그린다', () => {
    const view = fs.readFileSync(path.join(__dirname, '../../resources/views/admin/dashboard.blade.php'), 'utf8');
    const source = view.split('<script>').pop().split('</script>')[0]
        .replace('@json($charts)', '[{labels:["상품"],values:[100]}]')
        .replace('@json($adminChartPalettes)', '[["#123456"]]');
    let ready, resize, draws = 0;
    const google = {
        charts: { load() {}, setOnLoadCallback(fn) { ready = fn; } },
        visualization: { arrayToDataTable: data => data }
    };
    const document = {
        addEventListener(name, fn) { if (name === 'DOMContentLoaded') fn(); },
        getElementById() { return {}; }
    };
    const window = { google, addEventListener(name, fn) { if (name === 'resize') resize = fn; } };
    vm.runInNewContext(source, { document, window, google, clearTimeout() {}, setTimeout(fn) { fn(); } });
    resize?.();
    assert.equal(draws, 0);
    google.visualization.PieChart = class { draw() { draws++; } };
    ready();
    assert.equal(draws, 1);
    resize();
    assert.equal(draws, 2);
});
