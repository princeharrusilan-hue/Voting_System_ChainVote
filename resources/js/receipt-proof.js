// Recompute the same UTF-8 SHA-256 pairs and header as the Laravel verifier.
async function digest(value) {
    const buffer = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(value));
    return Array.from(new Uint8Array(buffer), byte => byte.toString(16).padStart(2, '0')).join('');
}

export default ({ receipt, proof, header, hash }) => ({
    checking: false,
    message: '',
    async verify() {
        this.checking = true;
        try {
            if (!window.crypto?.subtle) {
                this.message = 'Open this page on localhost or HTTPS to run the browser check.';
                return;
            }
            let root = receipt;
            for (const { position, hash: sibling } of proof) {
                root = await digest(position === 'left' ? sibling + root : root + sibling);
            }
            const matches = root === header[4] && await digest(header.join('|')) === hash;
            this.message = matches
                ? 'Verified on this device. Your receipt matches the Merkle root and the block hash.'
                : 'The proof does not match this block. Contact COMELEC with your receipt.';
        } catch {
            this.message = 'The browser could not complete the check. Try again.';
        } finally {
            this.checking = false;
        }
    },
});
