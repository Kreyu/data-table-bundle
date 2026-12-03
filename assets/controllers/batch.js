import {Controller} from '@hotwired/stimulus'

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = [
        'selectAllCheckbox',
        'selectRowCheckbox',
        'selectedCounter',
        'batchActionBar',
        'identifierHolder',
    ];

    static values = {
        identifierHolderAttribute: {
            type: String,
            default: 'href',
        }
    }

    #previousIdentifierMap = null;

    connect() {
        // The timeout is required so Stimulus can catch initial input values.
        // https://github.com/hotwired/stimulus/issues/328
        setTimeout(() => this.#update(), 1);
    }

    selectAll(event) {
        const selectAllCheckbox = event.target;
        const identifierName = selectAllCheckbox.dataset.identifierName;

        this.#getSelectRowCheckboxes(identifierName).forEach(checkbox => {
            checkbox.checked = selectAllCheckbox.checked;
        });

        this.#update();
    }

    selectRow() {
        this.#update();
    }

    #update() {
        this.#updateBatchActionBar();
        this.#updateIndeterminateStates();
        this.#updateIdentifierHolder();
    }

    #updateBatchActionBar() {
        const uniqueSelectedCount = this.#getUniqueSelectedCount();

        if (this.hasSelectedCounterTarget) {
            this.selectedCounterTarget.innerHTML = uniqueSelectedCount;
        }
        if (this.hasBatchActionBarTarget) {
            this.batchActionBarTarget.hidden = uniqueSelectedCount === 0;
        }
    }

    #updateIndeterminateStates() {
        for (const selectAllCheckbox of this.selectAllCheckboxTargets) {
            const identifierName = selectAllCheckbox.dataset.identifierName;

            const selectRowCheckboxes = this.#getSelectRowCheckboxes(identifierName);
            const selectedRowCheckboxes = selectRowCheckboxes.filter(checkbox => checkbox.checked);

            selectAllCheckbox.indeterminate = selectedRowCheckboxes.length > 0
                && selectRowCheckboxes.length !== selectedRowCheckboxes.length;
        }
    }

    #updateIdentifierHolder() {
        const identifierMap = new Map();
        const checkboxes = this.selectRowCheckboxTargets.filter(checkbox => checkbox.checked);

        for (const checkbox of checkboxes) {
            const identifier = checkbox.value;
            const identifierName = checkbox.dataset.identifierName || 'id';
            const identifiers = identifierMap.get(identifierName) || [];

            identifiers.push(identifier);

            identifierMap.set(identifierName, identifiers);
        }

        for (const identifierHolder of this.identifierHolderTargets) {
            this.#updateIdentifierHolderAttribute(identifierHolder, identifierMap);
            this.#updateIdentifierHolderDataParam(identifierHolder, identifierMap);

            if (identifierHolder.tagName === 'FORM') {
                this.#updateIdentifierHolderInputs(identifierHolder, identifierMap);
            }
        }

        this.#previousIdentifierMap = identifierMap;
    }

    #updateIdentifierHolderAttribute(identifierHolder, identifierMap) {
        const attributeValue = identifierHolder.getAttribute(this.identifierHolderAttributeValue);

        if (attributeValue === null) {
            return;
        }

        let url;

        try {
            url = new URL(attributeValue, window.location.origin);
        } catch (exception) {
            return;
        }

        for (const identifierName of this.#getDroppedIdentifierNames(identifierMap)) {
            url.searchParams.delete(identifierName + '[]');
        }

        for (const [identifierName, identifiers] of identifierMap) {
            url.searchParams.delete(identifierName + '[]');

            for (const identifier of identifiers) {
                url.searchParams.append(identifierName + '[]', identifier);
            }
        }

        identifierHolder.setAttribute(this.identifierHolderAttributeValue, url.toString());
    }

    #updateIdentifierHolderDataParam(identifierHolder, identifierMap) {
        for (const identifierName of this.#getDroppedIdentifierNames(identifierMap)) {
            identifierHolder.removeAttribute(this.#getDataAttributeName(identifierName));
        }

        for (const [identifierName, identifiers] of identifierMap) {
            identifierHolder.setAttribute(this.#getDataAttributeName(identifierName), JSON.stringify(identifiers));
        }
    }

    #getDataAttributeName(identifierName) {
        return 'data-' + identifierName.replaceAll('_', '-');
    }

    #getDroppedIdentifierNames(identifierMap) {
        const previousIdentifierNames = [...(this.#previousIdentifierMap?.keys() ?? [])];

        return previousIdentifierNames.filter(identifierName => !identifierMap.has(identifierName));
    }

    #updateIdentifierHolderInputs(identifierHolder, identifierMap) {
        for (const identifierName of this.#getDroppedIdentifierNames(identifierMap)) {
            const inputs = identifierHolder.querySelectorAll(`input[name="${identifierName}[]"]`);

            for (const input of inputs) {
                input.remove();
            }
        }

        for (const [identifierName, identifiers] of identifierMap) {
            const inputs = identifierHolder.querySelectorAll(`input[name="${identifierName}[]"]`);

            for (const input of inputs) {
                input.remove();
            }

            for (const identifier of identifiers) {
                const input = identifierHolder.querySelector(`input[name="${identifierName}[]"][value="${identifier}"]`);

                if (!input) {
                    const input = document.createElement('input');

                    input.type = 'hidden';
                    input.name = identifierName + '[]';
                    input.value = identifier;

                    identifierHolder.appendChild(input);
                }
            }
        }
    }

    #getUniqueSelectedCount() {
        const selectedIndexes = this.selectRowCheckboxTargets
            .filter(checkbox => checkbox.checked)
            .map(checkbox => checkbox.dataset.index);

        return new Set(selectedIndexes).size;
    }

    #getSelectAllCheckboxes(identifierName) {
        return this.selectAllCheckboxTargets
            .filter(checkbox => checkbox.dataset.identifierName === identifierName);
    }

    #getSelectRowCheckboxes(identifierName) {
        return this.selectRowCheckboxTargets
            .filter(checkbox => checkbox.dataset.identifierName === identifierName);
    }
}
