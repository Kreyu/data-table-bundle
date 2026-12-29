import { Controller } from '@hotwired/stimulus'

const DISCRETE_INPUT_TYPES = ['checkbox', 'radio'];

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = {
        urlQueryParameters: Object,
    }

    #openBootstrapModal = null;

    #noCacheMeta = Object.assign(document.createElement('meta'), {
        name: 'turbo-cache-control',
        content: 'no-cache',
    });

    // Only Bootstrap sends these events. Going back must not show a snapshot with the modal open.
    #rememberBootstrapModal = event => {
        this.#openBootstrapModal = event.target;

        document.head.append(this.#noCacheMeta);
        document.addEventListener('turbo:before-frame-render', this.#dismissBootstrapModal);
    };

    #forgetBootstrapModal = () => {
        this.#openBootstrapModal = null;

        this.#noCacheMeta.remove();
        document.removeEventListener('turbo:before-frame-render', this.#dismissBootstrapModal);
    };

    // The backdrop is outside the frame, so it would stay after Turbo replaces the table with its modal.
    #dismissBootstrapModal = event => {
        const isTableReplaced = event.target.contains(this.element);

        if (!isTableReplaced) {
            return;
        }

        const dismissButton = document.createElement('button');

        dismissButton.type = 'button';
        dismissButton.dataset.bsDismiss = 'modal';

        this.#openBootstrapModal.append(dismissButton);
        dismissButton.click();
        dismissButton.remove();
    };

    connect() {
        this.element.addEventListener('show.bs.modal', this.#rememberBootstrapModal);
        this.element.addEventListener('hidden.bs.modal', this.#forgetBootstrapModal);

        this.#appendUrlQueryParameters();
    }

    disconnect() {
        this.element.removeEventListener('show.bs.modal', this.#rememberBootstrapModal);
        this.element.removeEventListener('hidden.bs.modal', this.#forgetBootstrapModal);

        this.#forgetBootstrapModal();
    }

    submit(event) {
        event.target.form.requestSubmit();
    }

    submitOnChange(event) {
        const field = event.target;
        const isSelect = field instanceof HTMLSelectElement;
        const isToggle = field instanceof HTMLInputElement && DISCRETE_INPUT_TYPES.includes(field.type);

        if (!isSelect && !isToggle) {
            return;
        }

        field.form?.requestSubmit();
    }

    #appendUrlQueryParameters() {
        const url = new URL(window.location.href);

        const parameters = this.#flattenParameters(this.urlQueryParametersValue);

        for (const [key, value] of Object.entries(parameters)) {
            if (!url.searchParams.has(key)) {
                url.searchParams.set(key, String(value));
            }
        }

        if (url.toString() !== window.location.href) {
            window.history.replaceState(null, null, url);

            if (typeof Turbo !== 'undefined' && null !== Turbo) {
                Turbo.navigator.history.replace(url);
            }
        }
    }

    #flattenParameters(input, keyName) {
        let result = {};

        for (const key in input) {
            const newKey =  keyName ? `${keyName}[${key}]` : key;

            if (typeof input[key] === "object" && !Array.isArray(input[key])) {
                result = { ...result, ...this.#flattenParameters(input[key], newKey) }
            } else {
                result[newKey] = input[key];
            }
        }

        return result;
    }
}
