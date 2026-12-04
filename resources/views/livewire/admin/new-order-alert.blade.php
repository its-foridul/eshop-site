<div wire:poll.20s="check"
     x-data="{
        sound: (() => { try { return localStorage.getItem('order-sound') === 'on' } catch (e) { return false } })(),
        toast: null,
        enable() {
            this.sound = true;
            try { localStorage.setItem('order-sound', 'on') } catch (e) {}
            this.beep();
            if ('Notification' in window && Notification.permission === 'default') { Notification.requestPermission() }
        },
        beep() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                [0, 0.25].forEach((at, i) => {
                    const osc = ctx.createOscillator(); const gain = ctx.createGain();
                    osc.frequency.value = i ? 1046 : 784; osc.type = 'sine';
                    gain.gain.setValueAtTime(0.0001, ctx.currentTime + at);
                    gain.gain.exponentialRampToValueAtTime(0.4, ctx.currentTime + at + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + at + 0.22);
                    osc.connect(gain).connect(ctx.destination); osc.start(ctx.currentTime + at); osc.stop(ctx.currentTime + at + 0.25);
                });
            } catch (e) {}
        },
        show(e) {
            this.toast = e.detail;
            if (this.sound) { this.beep() }
            if ('Notification' in window && Notification.permission === 'granted') {
                const n = new Notification(e.detail.title, { body: e.detail.body });
                n.onclick = () => { window.focus(); window.location = e.detail.url };
            }
            document.title = '🔔 ' + document.title.replace(/^🔔 /, '');
        },
     }"
     x-on:new-order.window="show($event)">
    <button type="button" class="sound-toggle" x-show="! sound" x-cloak x-on:click="enable()" title="{{ __('Play a sound when a new order comes') }}">🔔 {{ __('Turn on order sound') }}</button>

    <div class="order-toast" x-show="toast" x-cloak x-transition>
        <span style="font-size:22px">🛒</span>
        <a :href="toast?.url" class="grow">
            <b x-text="toast?.title"></b>
            <span class="small" style="display:block; opacity:.85" x-text="toast?.body"></span>
        </a>
        <button type="button" class="icon-btn" style="width:30px;height:30px;background:transparent;border-color:rgba(255,255,255,.3);color:#fff" x-on:click="toast = null" aria-label="{{ __('Close') }}"><x-icon name="x" class="icon-sm" /></button>
    </div>
</div>
