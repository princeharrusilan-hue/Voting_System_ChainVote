import './bootstrap';

// Self-hosted fonts (DESIGN.md: Inter + JetBrains Mono). No external CDN,
// so the system works on an offline campus network during the election.
import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import '@fontsource/jetbrains-mono/500.css';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import chatWidget from './chat-widget';
import { watchReceipt } from './receipt-status';
import receiptProof from './receipt-proof';
import voterBallot from './voter-ballot';
import { setupStaffActions } from './staff-actions';
import { observeLiveResults } from './live-results';

Alpine.plugin(focus);
Alpine.data('profileRows', (initial) => ({
    next: initial.length,
    rows: initial.map((row, key) => ({ ...row, key })),
    add() { this.rows.push({ key: this.next++, title: '', description: '', organization: '', year: '' }); },
}));
Alpine.data('chatWidget', chatWidget);
Alpine.data('voterBallot', voterBallot);
Alpine.data('receiptProof', receiptProof);

/**
 * Copy text to the clipboard and show "Copied" for a moment.
 * Usage: x-data="copyable('...')" @click="copy()"
 */
Alpine.data('copyable', (text) => ({
    copied: false,
    copyFailed: false,
    async copy() {
        this.copyFailed = false;
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const area = Object.assign(document.createElement('textarea'), { value: text });
            const previousFocus = document.activeElement;
            Object.assign(area.style, { position: 'fixed', top: '0', left: '-9999px' });
            document.body.appendChild(area);
            area.focus({ preventScroll: true });
            area.select();
            try {
                this.copyFailed = !document.execCommand('copy');
            } catch {
                this.copyFailed = true;
            } finally {
                area.remove();
                previousFocus?.focus({ preventScroll: true });
            }
        }
        this.copied = !this.copyFailed;
        setTimeout(() => (this.copied = false), 1600);
    },
}));

// Calculate time remaining from the server's clock so phone clock settings
// do not change the advertised election window.
Alpine.data('countdown', (target, serverTime) => ({
    days: '00', hours: '00', minutes: '00', seconds: '00',
    init() {
        const deadline = performance.now() + (target - serverTime);
        const pad = (value) => String(value).padStart(2, '0');
        const update = () => {
            const seconds = Math.ceil((deadline - performance.now()) / 1000);
            if (seconds <= 0) {
                clearInterval(this.timer);
                window.location.reload();
                return;
            }
            this.days = pad(Math.floor(seconds / 86400));
            this.hours = pad(Math.floor(seconds / 3600) % 24);
            this.minutes = pad(Math.floor(seconds / 60) % 60);
            this.seconds = pad(seconds % 60);
        };
        this.timer = setInterval(update, 1000);
        update();
    },
    destroy() {
        clearInterval(this.timer);
    },
}));

/**
 * Download the displayed document locally, including on XAMPP without an internet connection.
 */
window.downloadText = (filename, text) => {
    const url = URL.createObjectURL(new Blob([text], { type: 'text/plain;charset=utf-8' }));
    const link = Object.assign(document.createElement('a'), { href: url, download: filename });
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
};

setupStaffActions();

window.Alpine = Alpine;
Alpine.start();

// Each homepage tile enters once. All content is visible without the observer.
const tiles = document.querySelectorAll('[data-reveal-tiles] > *');
if (tiles.length && 'IntersectionObserver' in window && matchMedia('(prefers-reduced-motion: no-preference)').matches) {
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('tile-entered');
                observer.unobserve(entry.target);
            }
        }
    });
    tiles.forEach(tile => observer.observe(tile));
}

document.addEventListener('DOMContentLoaded', observeLiveResults);
document.addEventListener('DOMContentLoaded', watchReceipt);
