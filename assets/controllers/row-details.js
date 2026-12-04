import { Controller } from '@hotwired/stimulus'

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    toggle() {
        const details = document.getElementById(this.element.getAttribute('aria-controls'));
        const expanded = this.element.getAttribute('aria-expanded') !== 'true';

        details.hidden = !expanded;
        this.element.setAttribute('aria-expanded', String(expanded));
    }
}
