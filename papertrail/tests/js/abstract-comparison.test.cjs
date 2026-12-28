const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('Abstract price preview handles quantity, discounts, ties and BAC review', () => {
    const source = fs.readFileSync(path.join(__dirname, '../../resources/views/abstracts/partials/comparison-script.blade.php'), 'utf8');
    // Minimal editor fixture. Exercise the same code included by both Blade forms.
    function node() {
        return {
            dataset: {}, fields: {},
            querySelector(key) { return this.fields[key] ??= { innerText: '' }; },
        };
    }
    const rows = Array.from({length: 5}, node);
    const panel = node(), editor = node(), line = node();
    panel.querySelectorAll = () => rows;
    panel.addEventListener = () => {};
    const form = { querySelector: () => panel };
    const fieldValue = key => ['Alpha', 'Beta', 'Gamma'][Number(key[9]) - 1] || '';
    editor.querySelectorAll = () => [line];
    const supplierColumns = rows.map((_, i) => 'supplier_' + (i+1) + '_amount');
    const columns = ['quantity', 'name_of_goods_services', ...supplierColumns, 'total_lowest_price'];
    const set = (key, value) => line.querySelector('[data-column="' + key + '"]').innerText = value;
    set('quantity', '10');
    set('name_of_goods_services', 'Paper');
    rows.forEach((row, i) => {
        set(supplierColumns[i], ['5000', '4800', '4900'][i] || '');
        Object.assign(row.querySelector('input[type=number]'), {value: i ? '0' : '5', validity: {valid: true}});
        row.querySelector('input:not([type])').value = 'Ref';
        row.querySelector('select').value = 'responsive';
    });
    const recalculate = vm.runInNewContext(source + '\nrecalcAll', { form, editor, fieldValue, columns, supplierColumns });
    const result = () => editor.querySelector('[data-field="lowest_total_amount"]').innerText;
    recalculate();
    assert.equal(result(), '47,500.00');
    assert.equal(rows[0].dataset.best, 'true');
    set('quantity', '2');
    recalculate();
    assert.equal(result(), '9,500.00');
    set(supplierColumns[1], '4750');
    recalculate();
    assert.equal(result(), '');
    assert.equal(rows[1].querySelector('[data-rank]').textContent, '1 · Tie');
    set(supplierColumns[1], '');
    recalculate();
    assert.equal(rows[1].querySelector('[data-rank]').textContent, 'Incomplete');
    rows[0].querySelector('select').value = 'non-responsive';
    recalculate();
    assert.equal(result(), '9,800.00');
    rows[0].querySelector('select').value = 'pending';
    recalculate();
    assert.equal(result(), '');
});
