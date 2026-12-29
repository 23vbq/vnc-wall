import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['trigger', 'menu'];
    static values = {
        offset: { type: Number, default: 6 },
        margin: { type: Number, default: 8 },
    };

    #onToggle = (event) => {
        const open = 'open' === event.newState;

        this.triggerTarget.setAttribute('aria-expanded', String(open));

        if (open) {
            this.#position();
            this.#items()[0]?.focus();
            window.addEventListener('scroll', this.#reposition, true);
            window.addEventListener('resize', this.#reposition);

            return;
        }

        window.removeEventListener('scroll', this.#reposition, true);
        window.removeEventListener('resize', this.#reposition);
    };

    #reposition = () => this.#position();

    connect() {
        this.menuTarget.addEventListener('toggle', this.#onToggle);
    }

    disconnect() {
        if (this.hasMenuTarget) {
            this.menuTarget.removeEventListener('toggle', this.#onToggle);
            this.close();
        }

        window.removeEventListener('scroll', this.#reposition, true);
        window.removeEventListener('resize', this.#reposition);
    }

    stop(event) {
        event.stopPropagation();
    }

    close() {
        if (this.menuTarget.matches(':popover-open')) {
            this.menuTarget.hidePopover();
        }
    }

    next() {
        this.#move(1);
    }

    previous() {
        this.#move(-1);
    }

    #position() {
        const anchor = this.triggerTarget.getBoundingClientRect();
        const menu = this.menuTarget.getBoundingClientRect();
        const below = anchor.bottom + this.offsetValue;
        const above = anchor.top - this.offsetValue - menu.height;
        const flip = below + menu.height > window.innerHeight && above > this.marginValue;
        const left = Math.min(anchor.right - menu.width, window.innerWidth - menu.width - this.marginValue);

        this.menuTarget.style.top = `${flip ? above : below}px`;
        this.menuTarget.style.left = `${Math.max(this.marginValue, left)}px`;
    }

    #move(step) {
        const items = this.#items();

        if (0 === items.length) {
            return;
        }

        const current = items.indexOf(document.activeElement);
        const next = -1 === current ? 0 : (current + step + items.length) % items.length;

        items[next].focus();
    }

    #items() {
        return [...this.menuTarget.querySelectorAll('button')];
    }
}
