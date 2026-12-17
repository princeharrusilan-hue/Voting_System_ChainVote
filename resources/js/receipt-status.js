export function watchReceipt() {
    const status = document.querySelector('[data-seal-watch]');
    const form = document.querySelector('[data-receipt-check]');
    if (!status || !form) return;

    let busy = false;
    const timer = setInterval(check, 20000);
    document.addEventListener('visibilitychange', check);
    async function check() {
        if (document.hidden || busy) return;
        busy = true;
        try {
            const response = await fetch(status.dataset.sealWatch, {
                method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, cache: 'no-store',
            });
            if (!response.ok) return;
            const result = await response.json();
            if (!['sealed', 'unverified'].includes(result.state)) return;
            const sealed = result.state === 'sealed';
            status.querySelector('[data-seal-label]').textContent = sealed ? 'Sealed in block #' + result.block : 'Verification needs attention';
            status.querySelector('[data-seal-description]').textContent = sealed
                ? 'Your ballot is in a blockchain block. Use your code to check it.'
                : 'Select Verify receipt for details about the chain check.';
            status.querySelector('.dot').className = 'dot ' + (sealed ? 'bg-valid-dark' : 'bg-tampered-dark');
            clearInterval(timer);
            document.removeEventListener('visibilitychange', check);
        } catch {
            // The manual verification action stays available during connection interruptions.
        } finally {
            busy = false;
        }
    }
}
