/**
 * @event onSaveBegin [self]
 * @event onSaveEnd [self]
 * @event onSave [self]
 */
define('controls/users/password/Password', [

    'qui/QUI',
    'qui/controls/Control',
    'Ajax',
    'Locale',
    'controls/users/password/VisibilityToggle',

    'css!controls/users/password/Password.css'

], function (QUI, QUIControl, QUIAjax, QUILocale, VisibilityToggle) {
    "use strict";

    const lg = 'quiqqer/core';

    return new Class({
        Extends: QUIControl,
        Type: 'controls/users/password/Password',

        Binds: [
            '$onInject'
        ],

        options: {
            uid: false,
            mustChange: false
        },

        initialize: function (options) {
            this.parent(options);

            if (!this.getAttribute('uid')) {
                let uid = false;

                if (typeof USER !== 'undefined') {
                    uid = USER.id;
                } else if (typeof QUIQQER_USER !== 'undefined') {
                    uid = QUIQQER_USER.id;
                }

                this.setAttribute('uid', uid);
            }

            this.addEvents({
                onInject: this.$onInject
            });
        },

        /**
         * Create the domnode element
         *
         * @returns {HTMLFormElement}
         */
        create: function () {
            const form = document.createElement('form');
            form.className = 'qui-control-user-password';
            form.id = 'qui-password-form-' + this.getId();

            const fields = {
                oldPassword: 'user.panel.password.old',
                password: 'user.panel.password.new',
                password2: 'user.panel.password.repeat'
            };

            for (const [name, localeKey] of Object.entries(fields)) {
                const input = document.createElement('input');
                input.id = form.id + '-' + name;
                input.type = 'password';
                input.name = name;
                input.required = true;
                input.autocomplete = name === 'oldPassword' ? 'current-password' : 'new-password';
                input.dataset.name = 'password';

                const label = document.createElement('label');
                label.className = 'qui-control-user-password-title';
                label.htmlFor = input.id;
                label.id = input.id + '-label';
                label.textContent = QUILocale.get(lg, localeKey);

                const toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.id = input.id + '-toggle';
                toggle.className = 'quiqqer-password-toggle';
                toggle.dataset.name = 'password-toggle';
                toggle.setAttribute('aria-label', QUILocale.get(lg, 'quiqqer.auth.login.show_password'));
                toggle.setAttribute('aria-labelledby', toggle.id + ' ' + label.id);
                toggle.setAttribute('aria-controls', input.id);
                toggle.setAttribute('aria-pressed', 'false');

                const wrapper = document.createElement('div');
                wrapper.className = 'quiqqer-password-field';
                wrapper.append(input, toggle);
                form.append(label, wrapper);
                new VisibilityToggle().imports(toggle);
            }

            form.addEventListener('submit', event => {
                event.preventDefault();
                this.fireEvent('submit', [this]);
            });

            this.$Elm = form;
            return this.$Elm;
        },

        /**
         * event : on inject
         */
        $onInject: function () {
            this.$Elm.elements.oldPassword.focus();
        },

        /**
         * Save the password
         *
         * @returns {Promise}
         */
        save: function () {
            if (!this.getAttribute('uid')) {
                return Promise.resolve();
            }

            this.fireEvent('saveBegin', [this]);

            return new Promise(function (resolve, reject) {
                QUIAjax.post('ajax_users_set_passwordChange', function () {
                    resolve();
                    this.fireEvent('save', [this]);
                    this.fireEvent('saveEnd', [this]);
                }.bind(this), {
                    uid: this.getAttribute('uid'),
                    newPassword: this.$Elm.elements.password.value,
                    passwordRepeat: this.$Elm.elements.password2.value,
                    oldPassword: this.$Elm.elements.oldPassword.value,
                    onError: reject
                });
            }.bind(this));
        }
    });
});
