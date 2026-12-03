/*
 * Product photo gallery with a full-screen viewer.
 *  - Click the photo: opens big.
 *  - In the viewer: click/tap a spot to zoom in there; drag (mouse or finger) to move
 *    the zoomed photo in any direction; click again without dragging to zoom out.
 *  - Mouse wheel zooms in/out. Swipe left/right (when not zoomed) or arrows change photo.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('gallery', (count) => ({
        count,
        active: 0,
        open: false,
        scale: 1,
        x: 0,
        y: 0,
        dragging: false,
        moved: false,
        start: null,
        maxScale: 4,
        zoomStep: 2.5,

        get zoomed() {
            return this.scale > 1.01;
        },

        go(k) {
            this.active = (k + this.count) % this.count;
            this.reset();
        },

        show() {
            if (this.count) {
                this.open = true;
                this.reset();
            }
        },

        close() {
            this.open = false;
            this.reset();
        },

        reset() {
            this.scale = 1;
            this.x = 0;
            this.y = 0;
            this.dragging = false;
        },

        /** Style for the photo being viewed. */
        style() {
            return `transform: translate(${this.x}px, ${this.y}px) scale(${this.scale});`
                + (this.dragging ? 'transition: none;' : '')
                + `cursor: ${this.zoomed ? (this.dragging ? 'grabbing' : 'grab') : 'zoom-in'};`;
        },

        /** Keep the zoomed photo covering the screen: no empty space at its edges. */
        clamp(img) {
            const stage = img.parentElement.getBoundingClientRect();
            const w = img.offsetWidth * this.scale;
            const h = img.offsetHeight * this.scale;
            const maxX = Math.max(0, (w - stage.width) / 2);
            const maxY = Math.max(0, (h - stage.height) / 2);
            this.x = Math.min(maxX, Math.max(-maxX, this.x));
            this.y = Math.min(maxY, Math.max(-maxY, this.y));
        },

        /** Zoom so that the point under (clientX, clientY) stays under the pointer. */
        zoomAt(img, clientX, clientY, newScale) {
            newScale = Math.min(this.maxScale, Math.max(1, newScale));

            // Scaling happens around the photo's centre, so the visible centre is the
            // un-moved centre plus the current shift (x, y).
            const rect = img.getBoundingClientRect();
            const qx = clientX - (rect.left + rect.width / 2) + this.x;
            const qy = clientY - (rect.top + rect.height / 2) + this.y;
            const ratio = newScale / this.scale;

            // New shift that keeps the same spot of the photo under the pointer.
            this.x = qx - ratio * (qx - this.x);
            this.y = qy - ratio * (qy - this.y);
            this.scale = newScale;

            if (! this.zoomed) {
                this.reset();

                return;
            }

            this.clamp(img);
        },

        toggleZoom(img) {
            if (this.zoomed) {
                this.reset();
            } else {
                const rect = img.getBoundingClientRect();
                this.zoomAt(img, rect.left + rect.width / 2, rect.top + rect.height / 2, this.zoomStep);
            }
        },

        down(event) {
            const img = event.currentTarget;
            img.setPointerCapture?.(event.pointerId);
            this.dragging = true;
            this.moved = false;
            this.start = { px: event.clientX, py: event.clientY, x: this.x, y: this.y };
        },

        move(event) {
            if (! this.dragging || ! this.start) {
                return;
            }

            const dx = event.clientX - this.start.px;
            const dy = event.clientY - this.start.py;

            if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
                this.moved = true;
            }

            if (this.zoomed) {
                this.x = this.start.x + dx;
                this.y = this.start.y + dy;
                this.clamp(event.currentTarget);
            }
        },

        up(event) {
            if (! this.dragging || ! this.start) {
                return;
            }

            const img = event.currentTarget;
            const dx = event.clientX - this.start.px;
            this.dragging = false;

            if (! this.moved) {
                // A click/tap: zoom in at that spot, or zoom out.
                this.zoomed ? this.reset() : this.zoomAt(img, event.clientX, event.clientY, this.zoomStep);
            } else if (! this.zoomed && Math.abs(dx) > 50 && this.count > 1) {
                // A swipe while not zoomed: next / previous photo.
                this.go(this.active + (dx < 0 ? 1 : -1));
            }

            this.start = null;
        },

        wheel(event) {
            const img = event.currentTarget;
            this.zoomAt(img, event.clientX, event.clientY, this.scale * (event.deltaY < 0 ? 1.25 : 0.8));
        },
    }));
});
