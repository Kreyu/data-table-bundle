import {Controller} from '@hotwired/stimulus'

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = [
        'selectAllCheckbox',
        'selectRowCheckbox',
        'selectedCounter',
        'hiddenCounter',
        'batchActionBar',
        'identifierHolder',
        'selectAllRows',
        'clearSelection',
        'message',
    ];

    static values = {
        identifierHolderAttribute: {
            type: String,
            default: 'href',
        },
        selectionKey: String,
        selectionLimit: {
            type: Number,
            default: Infinity,
        },
    }

    #isReady = false;

    #isUpdateRequested = false;

    #connectTimeout = null;

    // Set only while ticks are remembered across pages.
    #rememberedIdentifierName = null;

    #knownIdentifierNames = new Set();

    #submittedForms = new WeakSet();

    #selectAllRequest = null;

    #areAllRowsSelected = false;

    connect() {
        // Before every other listener: Bootstrap opens its modals from a capturing listener on the document.
        window.addEventListener('click', this.#handleClick, true);
        window.addEventListener('auxclick', this.#handleClick, true);
        window.addEventListener('submit', this.#handleSubmit, true);
        window.addEventListener('pageshow', this.#handlePageShow);
        document.addEventListener('turbo:click', this.#handleTurboClick);
        document.addEventListener('turbo:submit-end', this.#handleTurboSubmitEnd);
        this.element.addEventListener('close', this.#handleDialogClose, true);
        this.element.addEventListener('hidden.bs.modal', this.#handleDialogClose);

        // Without the timeout, Stimulus misses the inputs' initial values.
        this.#connectTimeout = setTimeout(() => {
            this.#rememberedIdentifierName = this.#findRememberedIdentifierName();
            this.#isReady = true;
            this.#update();
        }, 1);
    }

    disconnect() {
        window.removeEventListener('click', this.#handleClick, true);
        window.removeEventListener('auxclick', this.#handleClick, true);
        window.removeEventListener('submit', this.#handleSubmit, true);
        window.removeEventListener('pageshow', this.#handlePageShow);
        document.removeEventListener('turbo:click', this.#handleTurboClick);
        document.removeEventListener('turbo:submit-end', this.#handleTurboSubmitEnd);
        this.element.removeEventListener('close', this.#handleDialogClose, true);
        this.element.removeEventListener('hidden.bs.modal', this.#handleDialogClose);

        clearTimeout(this.#connectTimeout);
        this.#cancelSelectAllRequest();
        this.#isReady = false;
    }

    selectRowCheckboxTargetConnected() {
        this.#requestUpdate();
    }

    selectRowCheckboxTargetDisconnected() {
        this.#requestUpdate();
    }

    identifierHolderTargetConnected() {
        this.#requestUpdate();
    }

    selectAll(event) {
        const selectAllCheckbox = event.target;
        const identifierName = this.#getIdentifierName(selectAllCheckbox);

        const changedCheckboxes = this.#getSelectRowCheckboxes(identifierName)
            .filter(checkbox => !checkbox.disabled && checkbox.checked !== selectAllCheckbox.checked);

        this.#changeSelection(changedCheckboxes, selectAllCheckbox.checked);
    }

    selectRow(event) {
        this.#changeSelection([event.target], event.target.checked);
    }

    async selectAllRows(event) {
        const button = event.currentTarget;
        const { url, turboFrame } = event.params;

        this.#cancelSelectAllRequest();
        this.#clearMessage();

        const request = new AbortController();

        this.#selectAllRequest = request;
        button.disabled = true;

        try {
            const checkboxes = await this.#fetchSelectRowCheckboxes(url, turboFrame, request.signal);

            if (!request.signal.aborted) {
                this.#rememberFetchedRows(checkboxes);
            }
        } catch (exception) {
            if (!request.signal.aborted) {
                this.#showMessage('failureText');
            }
        } finally {
            button.disabled = false;
        }
    }

    clearSelection() {
        this.#cancelSelectAllRequest();
        this.#clearMessage();
        this.#areAllRowsSelected = false;

        for (const checkbox of this.selectRowCheckboxTargets) {
            checkbox.checked = false;
        }

        if (this.#rememberedIdentifierName !== null) {
            this.#writeRememberedIdentifiers(new Set());
        }

        this.#update();
    }

    #handleClick = event => {
        const link = event.target.closest?.('a[href]');

        if (!link || !this.identifierHolderTargets.includes(link)) {
            return;
        }

        const isRightClick = event.button === 2;

        if (isRightClick) {
            return;
        }

        this.#runAction(event, link, this.#isSentInRequestBody(event, link) ? '' : link.href);
    };

    #handleSubmit = event => {
        const form = event.target;
        const method = (event.submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toLowerCase();

        if (method === 'dialog' || !this.#isBatchForm(form)) {
            return;
        }

        this.#submittedForms.add(form);

        if (this.identifierHolderTargets.includes(form)) {
            const url = method === 'get' ? this.#getFormUrl(form, event.submitter) : '';

            this.#runAction(event, event.submitter ?? form, url);
        } else {
            this.#clearSelectionUnlessPrevented(event);
        }
    };

    #handleTurboClick = event => {
        if (this.identifierHolderTargets.includes(event.target)) {
            setTimeout(() => this.clearSelection());
        }
    };

    #handleTurboSubmitEnd = event => {
        const { success, formSubmission } = event.detail;

        if (success && this.#submittedForms.has(formSubmission.formElement)) {
            setTimeout(() => this.clearSelection());
        }
    };

    #handlePageShow = event => {
        if (event.persisted) {
            this.#requestUpdate();
        }
    };

    #handleDialogClose = () => {
        this.#requestUpdate();
    };

    #runAction(event, control, url) {
        const isSelectionEmpty = this.hasClearSelectionTarget && this.#getSelectedCount(this.#getSelection()) === 0;
        // Servers cut off request lines near 8,190 bytes, and a cut list hits the wrong rows.
        const isUrlTooLong = url.length > 8000;

        if (isSelectionEmpty || isUrlTooLong) {
            event.preventDefault();
            event.stopImmediatePropagation();

            this.#closeDialog(control);

            if (isUrlTooLong) {
                this.#showMessage('urlText');
            }

            return;
        }

        this.#clearMessage();
        setTimeout(() => this.#closeDialog(control));
        this.#clearSelectionUnlessPrevented(event);
    }

    // The request reads its ids right after the event, so they are cleared one task later.
    #clearSelectionUnlessPrevented(event) {
        setTimeout(() => {
            if (!event.defaultPrevented) {
                this.clearSelection();
            }
        });
    }

    // Turbo moves the query of a "data-turbo-method" link into form fields, but leaves clicks that open a new tab to the browser.
    #isSentInRequestBody(event, link) {
        const method = (link.dataset.turboMethod || 'get').toLowerCase();
        const isTurboEnabled = typeof Turbo !== 'undefined' && link.closest('[data-turbo]')?.dataset.turbo !== 'false';
        const opensNewTab = event.button === 1 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey;

        return method !== 'get' && isTurboEnabled && !opensNewTab;
    }

    #isBatchForm(form) {
        if (this.identifierHolderTargets.includes(form)) {
            return true;
        }

        const isInBatchActionBar = this.hasBatchActionBarTarget
            && this.batchActionBarTarget.contains(form)
            && form.closest(this.#controllerSelector) === this.element;

        return isInBatchActionBar || this.#isTurboFormOfBatchLink(form);
    }

    // Turbo sends "data-turbo-method" and "data-turbo-stream" links through a form it adds to the body.
    #isTurboFormOfBatchLink(form) {
        if (form.parentElement !== document.body) {
            return false;
        }

        const formUrl = new URL(form.getAttribute('action') || '', document.baseURI);

        return this.identifierHolderTargets
            .filter(identifierHolder => identifierHolder.matches('a[href][data-turbo-method], a[href][data-turbo-stream]'))
            .some(link => link.origin === formUrl.origin && link.pathname === formUrl.pathname);
    }

    #getFormUrl(form, submitter) {
        const url = new URL(submitter?.getAttribute('formaction') || form.getAttribute('action') || '', document.baseURI);

        url.search = new URLSearchParams(new FormData(form, submitter)).toString();

        return url.href;
    }

    #closeDialog(control) {
        const dialog = control.closest('dialog[open], .modal[aria-modal="true"]');

        if (dialog === null || !this.element.contains(dialog)) {
            return;
        }

        if (dialog instanceof HTMLDialogElement) {
            dialog.close();
        } else {
            dialog.querySelector('[data-bs-dismiss="modal"]')?.click();
        }
    }

    #changeSelection(checkboxes, isSelected) {
        this.#cancelSelectAllRequest();
        this.#clearMessage();
        this.#areAllRowsSelected = false;

        for (const checkbox of checkboxes) {
            checkbox.checked = isSelected;
        }

        const isRemembering = this.#rememberedIdentifierName !== null;
        const rememberedIdentifiers = isRemembering ? this.#readRememberedIdentifiers() : new Set();

        for (const checkbox of checkboxes) {
            if (isSelected) {
                rememberedIdentifiers.add(checkbox.value);
            } else {
                rememberedIdentifiers.delete(checkbox.value);
            }
        }

        const identifierCount = isRemembering
            ? rememberedIdentifiers.size
            : this.#countIdentifiers(this.#getCheckedIdentifiers());

        const isOverLimit = isSelected && this.hasMessageTarget && identifierCount > this.selectionLimitValue;

        if (isOverLimit) {
            for (const checkbox of checkboxes) {
                checkbox.checked = false;
            }

            this.#showMessage('limitText');
        } else if (isRemembering) {
            this.#writeRememberedIdentifiers(rememberedIdentifiers);
        }

        this.#update();
    }

    async #fetchSelectRowCheckboxes(url, turboFrame, signal) {
        const response = await fetch(url, {
            cache: 'no-store',
            headers: { Accept: 'text/html', 'Turbo-Frame': turboFrame },
            signal,
        });

        // A redirect can lose the filters, so its rows aren't the ones on this page.
        if (!response.ok || response.redirected) {
            throw new Error('Error loading rows.');
        }

        const html = await response.text();
        const page = new DOMParser().parseFromString(html, 'text/html');

        const dataTable = [...page.querySelectorAll(this.#controllerSelector)].find(element => (
            element.getAttribute(`data-${this.identifier}-selection-key-value`) === this.selectionKeyValue
        ));

        if (dataTable === undefined) {
            throw new Error('Error finding the data table.');
        }

        const checkboxes = [...dataTable.querySelectorAll(`[data-${this.identifier}-target~="selectRowCheckbox"]`)]
            .filter(checkbox => checkbox.closest(this.#controllerSelector) === dataTable)
            .filter(checkbox => this.#getIdentifierName(checkbox) === this.#rememberedIdentifierName);

        if (checkboxes.length === 0) {
            throw new Error('Error finding the rows.');
        }

        return checkboxes;
    }

    #rememberFetchedRows(checkboxes) {
        const identifiers = this.#readRememberedIdentifiers();

        for (const checkbox of checkboxes) {
            if (!checkbox.disabled) {
                identifiers.add(checkbox.value);
            }
        }

        const isOverLimit = checkboxes.length > this.selectionLimitValue || identifiers.size > this.selectionLimitValue;

        if (isOverLimit) {
            this.#showMessage('limitText');

            return;
        }

        this.#areAllRowsSelected = true;
        this.#writeRememberedIdentifiers(identifiers);
        this.#update();
    }

    #cancelSelectAllRequest() {
        this.#selectAllRequest?.abort();
        this.#selectAllRequest = null;
    }

    #requestUpdate() {
        if (!this.#isReady || this.#isUpdateRequested) {
            return;
        }

        this.#isUpdateRequested = true;

        queueMicrotask(() => {
            this.#isUpdateRequested = false;

            if (this.#isReady) {
                this.#update();
            }
        });
    }

    #update() {
        if (this.#rememberedIdentifierName !== null) {
            this.#updateSelectRowCheckboxes();
        }

        const selection = this.#getSelection();

        this.#updateSelectAllCheckboxes();
        this.#updateIdentifierHolders(selection);
        this.#updateCounters(selection);
        this.#updateSelectAllRows();
        this.#updateBatchActionBar();
    }

    #updateSelectRowCheckboxes() {
        const identifiers = this.#readRememberedIdentifiers();
        const disabledCheckboxes = this.selectRowCheckboxTargets
            .filter(checkbox => checkbox.disabled && identifiers.has(checkbox.value));

        if (disabledCheckboxes.length > 0) {
            disabledCheckboxes.forEach(checkbox => identifiers.delete(checkbox.value));

            this.#writeRememberedIdentifiers(identifiers);
        }

        for (const checkbox of this.selectRowCheckboxTargets) {
            checkbox.checked = identifiers.has(checkbox.value);
        }
    }

    #updateSelectAllCheckboxes() {
        for (const selectAllCheckbox of this.selectAllCheckboxTargets) {
            const identifierName = this.#getIdentifierName(selectAllCheckbox);

            const selectRowCheckboxes = this.#getSelectRowCheckboxes(identifierName)
                .filter(checkbox => !checkbox.disabled || checkbox.checked);
            const selectedRowCheckboxes = selectRowCheckboxes.filter(checkbox => checkbox.checked);

            const hasSelectedRow = selectedRowCheckboxes.length > 0;
            const isEveryRowSelected = selectRowCheckboxes.length === selectedRowCheckboxes.length;

            selectAllCheckbox.checked = hasSelectedRow && isEveryRowSelected;
            selectAllCheckbox.indeterminate = hasSelectedRow && !isEveryRowSelected;
        }
    }

    #updateIdentifierHolders(selection) {
        for (const identifierName of this.#getPageIdentifierNames()) {
            this.#knownIdentifierNames.add(identifierName);
        }

        for (const identifierHolder of this.identifierHolderTargets) {
            this.#updateIdentifierHolderAttribute(identifierHolder, selection);
            this.#updateIdentifierHolderDataParam(identifierHolder, selection);

            if (identifierHolder.tagName === 'FORM') {
                this.#updateIdentifierHolderInputs(identifierHolder, selection);
            }
        }
    }

    #updateIdentifierHolderAttribute(identifierHolder, selection) {
        const attributeValue = identifierHolder.getAttribute(this.identifierHolderAttributeValue);

        if (attributeValue === null) {
            return;
        }

        let url;

        try {
            url = new URL(attributeValue, document.baseURI);
        } catch (exception) {
            return;
        }

        for (const identifierName of this.#knownIdentifierNames) {
            url.searchParams.delete(identifierName + '[]');
        }

        for (const [identifierName, identifiers] of selection) {
            for (const identifier of identifiers) {
                url.searchParams.append(identifierName + '[]', identifier);
            }
        }

        identifierHolder.setAttribute(this.identifierHolderAttributeValue, url.toString());
    }

    #updateIdentifierHolderDataParam(identifierHolder, selection) {
        for (const identifierName of this.#knownIdentifierNames) {
            const attributeName = 'data-' + identifierName.replaceAll('_', '-');
            const identifiers = selection.get(identifierName);

            if (identifiers === undefined) {
                identifierHolder.removeAttribute(attributeName);
            } else {
                identifierHolder.setAttribute(attributeName, JSON.stringify([...identifiers]));
            }
        }
    }

    #updateIdentifierHolderInputs(identifierHolder, selection) {
        const inputNames = [...this.#knownIdentifierNames].map(identifierName => identifierName + '[]');

        for (const input of identifierHolder.querySelectorAll('input')) {
            if (inputNames.includes(input.name)) {
                input.remove();
            }
        }

        for (const [identifierName, identifiers] of selection) {
            for (const identifier of identifiers) {
                const input = document.createElement('input');

                input.type = 'hidden';
                input.name = identifierName + '[]';
                input.value = identifier;

                identifierHolder.appendChild(input);
            }
        }
    }

    #updateCounters(selection) {
        const selectedCount = this.#getSelectedCount(selection);
        const hiddenCount = this.#getHiddenCount(selection);

        for (const selectedCounter of this.selectedCounterTargets) {
            selectedCounter.textContent = selectedCount;
        }

        for (const hiddenCounter of this.hiddenCounterTargets) {
            hiddenCounter.textContent = hiddenCounter.dataset.text.replace('%count%', hiddenCount);
            hiddenCounter.hidden = hiddenCount === 0;
        }
    }

    #updateSelectAllRows() {
        const checkboxes = this.selectRowCheckboxTargets.filter(checkbox => !checkbox.disabled);
        const isPageSelected = checkboxes.length > 0 && checkboxes.every(checkbox => checkbox.checked);
        const isRemembering = this.#rememberedIdentifierName !== null;

        for (const selectAllRows of this.selectAllRowsTargets) {
            selectAllRows.hidden = !isRemembering || !isPageSelected || this.#areAllRowsSelected;
        }
    }

    #updateBatchActionBar() {
        if (!this.hasBatchActionBarTarget) {
            return;
        }

        const hasSelection = this.#getSelectedCount(this.#getSelection()) > 0;
        const hasMessage = this.hasMessageTarget && this.messageTarget.textContent !== '';
        // A hidden bar would hide its open dialog too, and leave the page blocked.
        const hasOpenDialog = this.batchActionBarTarget.querySelector('dialog[open], .modal[aria-modal="true"]') !== null;

        this.batchActionBarTarget.hidden = !hasSelection && !hasMessage && !hasOpenDialog;
    }

    #getSelection() {
        if (this.#rememberedIdentifierName === null) {
            return this.#getCheckedIdentifiers();
        }

        const identifiers = this.#readRememberedIdentifiers();

        return new Map(identifiers.size > 0 ? [[this.#rememberedIdentifierName, identifiers]] : []);
    }

    #getCheckedIdentifiers() {
        const selection = new Map();

        for (const checkbox of this.selectRowCheckboxTargets.filter(checkbox => checkbox.checked)) {
            const identifierName = this.#getIdentifierName(checkbox);
            const identifiers = selection.get(identifierName) ?? new Set();

            identifiers.add(checkbox.value);
            selection.set(identifierName, identifiers);
        }

        return selection;
    }

    #countIdentifiers(selection) {
        return [...selection.values()].reduce((count, identifiers) => count + identifiers.size, 0);
    }

    #getSelectedCount(selection) {
        if (this.#rememberedIdentifierName !== null || this.#hasSingleCheckboxColumn()) {
            return this.#countIdentifiers(selection);
        }

        const selectedIndexes = this.selectRowCheckboxTargets
            .filter(checkbox => checkbox.checked)
            .map(checkbox => checkbox.dataset.index);

        return new Set(selectedIndexes).size;
    }

    #getHiddenCount(selection) {
        const shownIdentifiers = new Set(this.selectRowCheckboxTargets.map(checkbox => checkbox.value));
        const selectedIdentifiers = [...selection.values()].flatMap(identifiers => [...identifiers]);

        return selectedIdentifiers.filter(identifier => !shownIdentifiers.has(identifier)).length;
    }

    #findRememberedIdentifierName() {
        if (!this.hasSelectionKeyValue || !this.hasClearSelectionTarget || !this.#hasSingleCheckboxColumn()) {
            return null;
        }

        try {
            window.sessionStorage.getItem(this.#storageKey);
        } catch (exception) {
            return null;
        }

        const [identifierName] = this.#getPageIdentifierNames();

        return identifierName ?? null;
    }

    #readRememberedIdentifiers() {
        let identifiers;

        try {
            identifiers = JSON.parse(window.sessionStorage.getItem(this.#storageKey));
        } catch (exception) {
            return new Set();
        }

        if (!Array.isArray(identifiers) || identifiers.length > this.selectionLimitValue) {
            return new Set();
        }

        return new Set(identifiers.map(String));
    }

    #writeRememberedIdentifiers(identifiers) {
        try {
            // Removed first: when the write fails, no outdated ticks stay behind.
            window.sessionStorage.removeItem(this.#storageKey);

            if (identifiers.size > 0) {
                window.sessionStorage.setItem(this.#storageKey, JSON.stringify([...identifiers]));
            }
        } catch (exception) {
            this.#rememberedIdentifierName = null;
        }
    }

    get #storageKey() {
        return 'kreyu-data-table-batch-selection:' + this.selectionKeyValue;
    }

    get #controllerSelector() {
        return `[data-controller~="${this.identifier}"]`;
    }

    #showMessage(name) {
        if (!this.hasMessageTarget) {
            console.warn(`The batch action was stopped ("${name}"). To show the reason to users, render the "batch_action_bar_selection" block in your data table theme.`);

            return;
        }

        this.messageTarget.textContent = this.messageTarget.dataset[name];
        this.#updateBatchActionBar();
    }

    #clearMessage() {
        if (this.hasMessageTarget) {
            this.messageTarget.textContent = '';
        }
    }

    #hasSingleCheckboxColumn() {
        return this.selectAllCheckboxTargets.length <= 1 && this.#getPageIdentifierNames().size <= 1;
    }

    #getPageIdentifierNames() {
        const checkboxes = [...this.selectAllCheckboxTargets, ...this.selectRowCheckboxTargets];

        return new Set(checkboxes.map(checkbox => this.#getIdentifierName(checkbox)));
    }

    #getSelectRowCheckboxes(identifierName) {
        return this.selectRowCheckboxTargets
            .filter(checkbox => this.#getIdentifierName(checkbox) === identifierName);
    }

    #getIdentifierName(checkbox) {
        return checkbox.dataset.identifierName || 'id';
    }
}
