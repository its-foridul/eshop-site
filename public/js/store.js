/*
 * Small helpers for the shop pages (loaded before Alpine starts).
 *  - countdown(endIso): "2:15:09" ticking down to a flash sale end; hides itself at zero.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('countdown', (endIso) => ({
        end: Date.parse(endIso),
        left: '',
        days: 0,
        over: false,
        timer: null,

        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        },

        destroy() {
            clearInterval(this.timer);
        },

        tick() {
            const ms = Math.max(0, this.end - Date.now());
            this.over = ms === 0;

            if (this.over) {
                clearInterval(this.timer);
            }

            const total = Math.floor(ms / 1000);
            const pad = (n) => String(n).padStart(2, '0');
            this.days = Math.floor(total / 86400);
            const h = Math.floor((total % 86400) / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;
            this.left = this.bangla(`${pad(h)}:${pad(m)}:${pad(s)}`);
        },

        /** Bangla digits when the page is in Bangla. */
        bangla(text) {
            if (document.documentElement.lang !== 'bn') {
                return text;
            }

            return text.replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
        },
    }));
});
