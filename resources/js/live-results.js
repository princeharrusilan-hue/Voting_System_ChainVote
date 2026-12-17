export function observeLiveResults() {
    const board = document.querySelector('[data-results-board]');
    if (!board) return;

    const filter = document.querySelector('[data-office-filter]');
    function filterOffices() {
        if (!filter) return;
        const offices = board.querySelectorAll('[data-office-id]');
        const selected = filter.querySelector('select').value;
        filter.hidden = offices.length < 2;
        for (const office of offices) {
            office.hidden = Boolean(selected && office.dataset.officeId !== selected);
        }
    }
    filter?.addEventListener('change', filterOffices);
    filterOffices();
    if (!board.dataset.refreshUrl) return;

    const status = document.querySelector('[data-refresh-status]');
    let pending = false;
    let active = true;
    let previous = null;
    const timer = setInterval(refresh, 15000);
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('pageshow', onPageShow);

    function onPageShow(event) {
        if (event.persisted) refresh();
    }

    function stop() {
        active = false;
        clearInterval(timer);
        document.removeEventListener('visibilitychange', refresh);
        window.removeEventListener('pageshow', onPageShow);
    }

    async function refresh() {
        if (!active || pending || document.hidden) return;
        pending = true;
        try {
            const response = await fetch(board.dataset.refreshUrl, { cache: 'no-store' });
            if (response.status === 403 || response.status === 404 || response.redirected) {
                board.replaceChildren();
                filterOffices();
                status.textContent = 'Live results are no longer available. Check All results for published elections.';
                stop();
                return;
            }
            const state = response.headers.get('X-Results-State');
            if (!response.ok || !state) throw new Error('Results unavailable');
            const markup = await response.text();
            if (markup !== previous) {
                board.innerHTML = markup;
                filterOffices();
                previous = markup;
            }
            status.textContent = '';
            if (state === 'final') stop();
        } catch {
            status.textContent = 'Showing the last count received. Reconnecting…';
        } finally {
            pending = false;
        }
    }
}
