import { Controller } from '@hotwired/stimulus'

const DISCRETE_INPUT_TYPES = ['checkbox', 'radio'];

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = {
        urlQueryParameters: Object,
    }

    connect() {
        this.#appendUrlQueryParameters();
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
