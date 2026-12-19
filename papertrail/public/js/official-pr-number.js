(() => {
    const number = document.querySelector('[data-official-pr-number], [data-official-number]');
    const date = document.querySelector('[data-official-pr-date], [data-official-date]');
    const fund = document.querySelector('[data-official-fund]');
    const help = document.querySelector('[data-official-pr-help], [data-official-number-help]');
    if (!number || !date || !help) return;
    const isPr = number.hasAttribute('data-official-pr-number');
    if (isPr && !number.dataset.fundCode) return;

    let pending;
    const updatePreview = async () => {
        pending?.abort();
        number.value = '';
        if (!date.value || !date.validity.valid) {
            number.placeholder = 'Choose a valid date';
            help.textContent = 'Choose the official date to see the next number.';
            return;
        }

        const request = new AbortController();
        pending = request;
        const url = new URL(number.dataset.previewUrl, window.location.href);
        url.searchParams.set(date.name, date.value);
        if (fund?.value) url.searchParams.set('official_fund_code', fund.value);
        number.placeholder = 'Loading next number…';
        help.textContent = 'Checking the next available number…';

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Preview unavailable');
            const result = await response.json();
            if (request.signal.aborted) return;
            number.value = result.number ?? '';
            number.placeholder = 'Fund source required';
            help.textContent = result.number
                ? 'The system assigns the next available number when you save. No typing needed.'
                : (isPr ? 'Return this PR for correction of its fund source.' : 'Choose a fund for this PO or check the fund on the linked PR.');
        } catch (error) {
            if (request.signal.aborted) return;
            number.placeholder = 'Assigned automatically when saved';
            help.textContent = 'The preview could not load. The system will generate the number when you save.';
        }
    };
    fund?.addEventListener('change', updatePreview);
    date.addEventListener('input', updatePreview);
    date.addEventListener('change', updatePreview);
})();
