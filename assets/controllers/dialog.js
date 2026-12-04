import { Controller } from '@hotwired/stimulus'

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['dialog', 'content'];

    static values = {
        open: Boolean,
    };

    #closeBeforeCache = () => {
        if (!this.openValue) {
            this.close();
        }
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

    #loadContent(url) {
        const content = this.contentTarget;

        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error loading content.');
                }

                return response.text();
            })
            .then(html => {
                content.innerHTML = html;
            })
        ;
    }
}
