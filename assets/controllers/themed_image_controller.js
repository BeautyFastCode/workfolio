import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        dark: String,
        light: String,
    };

    connect() {
        this.load();
    }

    load() {
        const theme = document.documentElement.dataset.bsTheme ?? localStorage.getItem('theme');
        const source = theme === 'light' ? this.lightValue : this.darkValue;

        if (this.element.getAttribute('src') !== source) {
            this.element.setAttribute('src', source);
        }
    }
}
