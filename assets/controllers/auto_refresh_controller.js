import { Controller } from '@hotwired/stimulus';

/*
 * Recharge à intervalle régulier le <turbo-frame> qui porte ce contrôleur (écran cuisine, R7).
 * Usage : <turbo-frame id="…" src="…" data-controller="auto-refresh" data-auto-refresh-interval-value="5000">
 */
export default class extends Controller {
    static values = { interval: { type: Number, default: 5000 } };

    connect() {
        this.timer = setInterval(() => {
            // Pas de rechargement pendant qu'une requête du cadre est en cours (clic sur un bouton).
            if (!this.element.hasAttribute('busy')) {
                this.element.reload();
            }
        }, this.intervalValue);
    }

    disconnect() {
        clearInterval(this.timer);
    }
}
