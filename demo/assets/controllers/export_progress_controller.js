import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        failedMessage: String,
    };

    #abortController = null;
    #container = null;
    #bar = null;
    #label = null;

    async start(event) {
        event.preventDefault();

        const submitButton = event.submitter;

        submitButton.disabled = true;
        this.#abortController = new AbortController();
        this.#renderProgress();

        try {
            const downloadUrl = await this.#export();

            this.#bar.value = this.#bar.max;
            window.location.assign(downloadUrl);
        } catch {
            this.#bar.remove();
            this.#label.textContent = this.failedMessageValue;
        } finally {
            submitButton.disabled = false;
        }
    }

    disconnect() {
        this.#abortController?.abort();
        this.#container?.remove();
    }

    async #export() {
        const response = await fetch(this.element.action, {
            method: 'POST',
            body: new FormData(this.element),
            signal: this.#abortController.signal,
        });
        const reader = response.body.pipeThrough(new TextDecoderStream()).getReader();
        let unfinishedLine = '';

        while (true) {
            const { value, done } = await reader.read();

            if (done) {
                throw new Error('The export stopped before the file was ready.');
            }

            const lines = (unfinishedLine + value).split('\n');
            unfinishedLine = lines.pop();

            for (const line of lines) {
                const progress = JSON.parse(line);

                this.#showProgress(progress);

                if (progress.downloadUrl !== null) {
                    return progress.downloadUrl;
                }
            }
        }
    }

    #renderProgress() {
        this.#container?.remove();

        this.#container = document.createElement('div');
        this.#container.className = 'demo-export-progress';
        this.#container.dataset.testid = 'kreyu-demo-export-progress';
        this.#bar = document.createElement('progress');
        this.#label = document.createElement('span');

        this.#container.append(this.#bar, this.#label);
        this.element.append(this.#container);
    }

    // A <progress> without a value shows the browser's moving bar, which fits an unknown total.
    #showProgress({ label, exported, total }) {
        this.#label.textContent = label;

        if (total !== null) {
            this.#bar.max = total;
            this.#bar.value = exported;
        }
    }
}
