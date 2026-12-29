import { Controller } from '@hotwired/stimulus'

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['dialog', 'content'];

    static values = {
        open: Boolean,
    };

    #loadingHtml = null;

    #contentRequest = null;

    #closeBeforeCache = () => {
        if (!this.openValue) {
            this.close();
        }

        this.#resetContent();
    };

    connect() {
        document.addEventListener('turbo:before-cache', this.#closeBeforeCache);

        if (this.openValue && this.hasDialogTarget) {
            this.#reopenAsModal();
        }
    }

    disconnect() {
        document.removeEventListener('turbo:before-cache', this.#closeBeforeCache);
    }

    open(event) {
        event.preventDefault();

        if (this.hasDialogTarget) {
            this.dialogTarget.showModal();
        }

        const url = event.currentTarget.getAttribute('href');

        if (this.hasContentTarget && url) {
            this.#loadContent(url);
        }
    }

    close() {
        if (this.hasDialogTarget) {
            this.dialogTarget.close();
        }
    }

    #reopenAsModal() {
        const dialog = this.dialogTarget;
        const isOpenFromSnapshot = dialog.open;

        if (isOpenFromSnapshot) {
            dialog.close();
        }

        dialog.showModal();
    }

    // Content of an earlier opening can hold a form for rows that are no longer selected.
    #resetContent() {
        this.#contentRequest?.abort();
        this.#contentRequest = null;

        if (this.hasContentTarget && this.#loadingHtml !== null) {
            this.contentTarget.innerHTML = this.#loadingHtml;
        }
    }

    #loadContent(url) {
        const content = this.contentTarget;

        this.#resetContent();
        this.#loadingHtml = content.innerHTML;

        const request = new AbortController();

        this.#contentRequest = request;

        fetch(url, { signal: request.signal })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error loading content.');
                }

                return response.text();
            })
            .then(html => {
                if (!request.signal.aborted) {
                    content.innerHTML = html;
                }
            })
            .catch(exception => {
                if (!request.signal.aborted) {
                    throw exception;
                }
            })
        ;
    }
}
