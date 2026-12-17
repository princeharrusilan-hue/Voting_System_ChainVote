/**
 * Floating election help chat (Alpine component).
 * Talks only to POST /chat on our own server; the API key never reaches the browser.
 */
export default (config = {}) => ({
    open: false,
    input: '',
    narrow: window.matchMedia('(max-width: 767px)').matches,
    opener: null,
    loading: false,
    messages: [],
    quick: config.quick || [],
    endpoint: config.endpoint || '/chat',
    maxLength: config.maxLength || 500,

    init() {
        this.media = window.matchMedia('(max-width: 767px)');
        this.resize = (event) => { this.narrow = event.matches; };
        this.media.addEventListener('change', this.resize);
        try {
            const saved = sessionStorage.getItem('cv-chat');
            if (saved) this.messages = JSON.parse(saved).slice(-20);
        } catch {
            /* storage unavailable: start empty */
        }

    },

    destroy() {
        this.media.removeEventListener('change', this.resize);
    },

    toggle(trigger = null) {
        this.open = !this.open;
        if (this.open) {
            this.opener = trigger;
            this.$nextTick(() => this.$refs.field?.focus({ preventScroll: true }));
            if (this.messages.length) this.scrollDown();
        } else {
            this.$nextTick(() => {
                const target = this.opener?.getClientRects().length ? this.opener : document.querySelector('.menu-toggle');
                target?.focus({ preventScroll: true });
            });
        }
    },

    persist() {
        try {
            sessionStorage.setItem('cv-chat', JSON.stringify(this.messages.slice(-20)));
        } catch {
            /* ignore */
        }
    },

    scrollDown() {
        this.$nextTick(() => {
            const log = this.$refs.log;
            if (log) log.scrollTop = log.scrollHeight;
        });
    },

    async send(text = null) {
        const message = (text ?? this.input).trim().slice(0, this.maxLength);
        if (!message || this.loading) return;

        this.messages.push({ from: 'user', text: message });
        this.input = '';
        this.loading = true;
        this.scrollDown();

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message }),
            });

            const data = await response.json().catch(() => ({}));

            if (response.ok || response.status === 429) {
                this.messages.push({ from: 'bot', text: data.reply || 'Please rephrase your question or contact COMELEC.' });
            } else if (response.status === 422) {
                this.messages.push({ from: 'bot', text: `Please keep questions under ${this.maxLength} characters.`, error: true });
            } else if (response.status === 419) {
                this.messages.push({ from: 'bot', text: 'Your session expired. Please refresh the page and try again.', error: true });
            } else {
                throw new Error(`HTTP ${response.status}`);
            }
        } catch {
            this.messages.push({
                from: 'bot',
                text: 'I could not reach the help service just now. Please try again, or visit the COMELEC office.',
                error: true,
                retry: message,
            });
        } finally {
            this.loading = false;
            this.persist();
            this.scrollDown();
        }
    },

    retry(message) {
        this.messages = this.messages.filter((m) => m.retry !== message);
        this.messages.pop(); // remove the failed user bubble
        this.send(message);
    },
});
