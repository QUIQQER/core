define('controls/users/password/VisibilityToggle', [
    'qui/controls/Control',
    'css!controls/users/password/VisibilityToggle.css'
], function (QUIControl) {
    'use strict';

    const icon = `
        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="3"/>
            <path class="quiqqer-auth-login__eye-slash" d="m3 3 18 18"/>
        </svg>
    `;

    return new Class({
        Extends: QUIControl,
        Type: 'controls/users/password/VisibilityToggle',

        initialize: function (options) {
            this.parent(options);
            this.addEvent('onImport', () => {
                const toggle = this.getElm();
                const password = toggle.parentElement.querySelector('[data-name="password"]');
                if (!password) {
                    return;
                }

                toggle.innerHTML = icon;
                toggle.addEventListener('click', () => {
                    const show = password.type === 'password';
                    password.type = show ? 'text' : 'password';
                    toggle.setAttribute('aria-pressed', String(show));
                });
                toggle.hidden = false;
            });
        }
    });
});
