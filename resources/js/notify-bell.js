/**
 * Sidebar bell: polls the unread count and pops up the newest notification
 * when one arrives (e.g. "Serial 5 is ready to see you" for the doctor).
 */
export default function notifyBell(initial, url) {
    return {
        count: initial,
        toast: null,
        timer: null,

        init() {
            this.timer = setInterval(() => this.poll(), 20000);
            document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && this.poll());
        },

        async poll() {
            if (document.visibilityState !== 'visible') return;
            try {
                const { data } = await window.axios.get(url);
                if (data.unread > this.count && data.latest) {
                    this.toast = data.latest;
                    setTimeout(() => (this.toast = null), 10000);
                }
                this.count = data.unread;
            } catch (e) {
                /* signed out or offline: try again later */
            }
        },
    };
}
