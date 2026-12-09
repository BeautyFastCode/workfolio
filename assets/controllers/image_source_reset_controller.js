import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    clearSources({ detail: { newBody } }) {
        for (const image of newBody.querySelectorAll('img[data-controller~="themed-image"][src]')) {
            image.removeAttribute('src');
        }
    }
}
