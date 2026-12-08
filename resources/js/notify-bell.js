/**
 * Notification bell: keeps the unread count up to date and makes new
 * notifications hard to miss (e.g. "Serial 5 is ready to see you" for the doctor).
 *
 * - The count comes from GET /notifications/count, asked every 20 seconds and
 *   again when the tab comes back into view. It is asked in background tabs too,
 *   so the tab title can show "(2) …" while you work elsewhere.
 * - A notification newer than the last one seen pops up at the top of the
 *   screen with a short chime, and stays until it is opened or closed.
 */
let audio = null; // one AudioContext per page, kept outside Alpine's reactive data

export default function notifyBell(initial, url, seenAt = 0) {
    return {
        count: initial,
        toast: null,
        seenAt,            // created time (ms) of the newest notification already shown
        baseTitle: document.title,

        init() {
            setInterval(() => this.poll(), 20000);
            document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && this.poll());
            this.$watch('count', () => this.setTitle());
            this.setTitle();
        },

        async poll() {
            try {
                const { data } = await window.axios.get(url);
                this.count = data.unread;
                if (data.latest && data.latest.at > this.seenAt) {
                    this.seenAt = data.latest.at;
                    this.toast = data.latest;
                    this.chime();
                }
                if (this.toast && data.unread === 0) this.toast = null; // read in another tab
            } catch (e) {
                /* signed out or offline: try again later */
            }
        },

        dismiss() {
            this.toast = null;
        },

        setTitle() {
            document.title = this.count > 0 ? `(${this.count}) ${this.baseTitle}` : this.baseTitle;
        },

        /** Two soft tones. Browsers may block sound until the page is clicked once; then it stays silent. */
        chime() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                const ctx = (audio ??= new Ctx());
                ctx.resume?.();
                [[880, 0], [1320, 0.18]].forEach(([freq, at]) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.0001, ctx.currentTime + at);
                    gain.gain.exponentialRampToValueAtTime(0.25, ctx.currentTime + at + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + at + 0.35);
                    osc.connect(gain).connect(ctx.destination);
                    osc.start(ctx.currentTime + at);
                    osc.stop(ctx.currentTime + at + 0.4);
                });
            } catch (e) {
                /* no sound available */
            }
        },
    };
}
