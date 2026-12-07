define('controls/users/password/VisibilityToggle', [
    'qui/controls/Control',
    'css!controls/users/password/VisibilityToggle.css'
], function (QUIControl) {
    'use strict';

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
