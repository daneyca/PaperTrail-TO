const comparisonPanel = form.querySelector('.quote-comparison');
const offerRows = Array.from(comparisonPanel.querySelectorAll('[data-offer]'));
comparisonPanel.addEventListener('input', recalcAll);

// Use hundredths throughout. Half-centavo ties round up per line and per discount.
function hundredths(value) {
    const text = String(value || '').trim();
    if (!/^(?:\d{1,12}|\d{1,3}(?:,\d{3}){1,3})(?:\.\d{1,2})?$/.test(text)) return 0n;
    const [whole, fraction = ''] = text.replaceAll(',', '').split('.');
    return BigInt(whole + fraction.padEnd(2, '0'));
}

function pesos(amount) {
    return amount === null ? '' : (amount / 100n).toLocaleString('en-US') + '.' + String(amount % 100n).padStart(2, '0');
}

function recalcAll() {
    const offers = offerRows.map((row, i) => {
        const name = fieldValue('supplier_' + (i+1) + '_name');
        const discount = row.querySelector('input[type=number]');
        const reference = row.querySelector('input:not([type])').value.trim();
        const assessment = row.querySelector('select').value;
        return {row, name, gross:0n, discount:hundredths(discount.value),
            assessment:reference ? assessment : 'pending', complete:!!name && discount.validity.valid};
    });
    let count = 0;
    editor.querySelectorAll('.abstract-item-row').forEach(row => {
        const read = key => row.querySelector('[data-column="' + key + '"]')?.innerText.trim() || '';
        const lowest = row.querySelector('.lowest-price-cell');
        if (!lowest) return;
        lowest.contentEditable = 'false';
        lowest.innerText = '';
        if (!columns.slice(0,-1).some(read)) return;
        count++;
        const quantity = hundredths(read('quantity'));
        let minimum = null;
        offers.forEach((offer,i) => {
            const price = hundredths(read(supplierColumns[i]));
            if (!price || !quantity || !read('name_of_goods_services')) {
                offer.complete = false;
                return;
            }
            const line = (price * quantity + 50n) / 100n;
            offer.gross += line;
            if (offer.name && (minimum === null || line < minimum)) minimum = line;
        });
        lowest.innerText = pesos(minimum);
    });
    const names = offers.map(o => o.name.toLowerCase().replace(/\s+/g,' '));
    const duplicate = names.some((n,i) => n && names.indexOf(n) !== i);
    offers.forEach(offer => {
        const net = offer.gross - (offer.gross * offer.discount + 5000n) / 10000n;
        offer.net = offer.complete && count && net > 0n && !duplicate ? net : null;
    });
    const ranked = offers.filter(o => o.net !== null);
    const eligible = ranked.filter(o => o.assessment !== 'non-responsive');
    const best = eligible.filter(o => !eligible.some(other => other.net < o.net));
    const candidate = best.length === 1 && best[0].assessment === 'responsive' ? best[0] : null;
    offers.forEach((offer,i) => {
        const {row,name,gross,net} = offer;
        row.dataset.best = String(candidate === offer);
        row.querySelector('[data-name]').textContent = name || 'Supplier ' + (i+1);
        row.querySelector('[data-gross]').textContent = gross ? pesos(gross) : '—';
        row.querySelector('[data-net]').textContent = pesos(net) || '—';
        const rank = 1 + ranked.filter(o => o.net < net).length;
        const tie = ranked.some(o => o !== offer && o.net === net);
        row.querySelector('[data-rank]').textContent = net === null
            ? (name || gross ? 'Incomplete' : '—') : rank + (tie ? ' · Tie' : '');
        const total = editor.querySelector('[data-field="supplier_' + (i+1) + '_total"]');
        if (!total) return;
        total.innerText = pesos(net);
        total.contentEditable = 'false';
    });
    const lowest = editor.querySelector('[data-field="lowest_total_amount"]');
    if (lowest) {
        lowest.innerText = candidate ? pesos(candidate.net) : '';
        lowest.contentEditable = 'false';
    }
    comparisonPanel.querySelector('[data-result]').textContent = duplicate ? 'Use a different name for each supplier.'
        : candidate ? 'Lowest responsive offer · ' + candidate.name + ' · PHP ' + pesos(candidate.net)
        : best.length > 1 ? 'Tied lowest offers. BAC review required.'
        : 'No unique lowest responsive offer. Check missing prices, assessments and BAC references.';
}
