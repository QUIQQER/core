/**
 * @event onSuccess [this]
 * @event onError [this]
 */
define('controls/users/password/Window', [

    'qui/QUI',
    'qui/controls/windows/SimpleConfirmWindow',
    'controls/users/password/Password',
    'Locale',
    'controls/users/LoginWindowHeader',

    'css!controls/users/LoginWindow.css',
    'css!controls/users/password/Window.css'

], function (QUI, SimpleConfirmWindow, Password, QUILocale, createHeader) {
    "use strict";

    return new Class({
        Extends: SimpleConfirmWindow,
        Type: 'controls/users/password/Password',

        Binds: [
            'create'
        ],

        options: {
            'class': 'qui-controls-user-password-quiWindow',
            icon: 'fa fa-key',
            title: QUILocale.get('quiqqer/core', 'menu.profile.userPassword.text'),
            maxHeight: false,
            maxWidth: 480,
            resizable: false,
            autoresize: true,
            uid: false,
            autoclose: false,
            message: false,
            mustChange: false,
            showCloseButton: true,
            closeButtonText: QUILocale.get('quiqqer/core', 'close'),
            buttonSubmit: {
                text: QUILocale.get('quiqqer/core', 'menu.profile.userPassword.text'),
                icon: false,
                order: 1,
                'class': 'btn btn-primary'
            },
            buttonCancel: {
                text: QUILocale.get('quiqqer/core', 'cancel'),
                icon: false,
                order: 2,
                'class': 'btn btn-link-body'
            }
        },

        initialize: function (options) {
            options = options || {};

            if (options.ok_button && !options.buttonSubmit) {
                options.buttonSubmit = {
                    text: options.ok_button.text || false,
                    icon: options.ok_button.textimage || false,
                    'class': 'btn btn-success'
                };
            }

            if (options.cancel_button && !options.buttonCancel) {
                options.buttonCancel = {
                    text: options.cancel_button.text || false,
                    icon: options.cancel_button.textimage || false,
                    'class': 'btn btn-link-body'
                };
            }

            if (options.mustChange) {
                options.autoclose = false;
                options.backgroundClosable = false;
                options.buttonCancel = false;
                options.showCloseButton = false;
            }

            this.parent(options);

            if (!this.getAttribute('uid')) {
                this.setAttribute('uid', USER.id);
            }

            const backdrop = this.Background.getElm();
            backdrop.classList.add('quiqqer-loginWindow-backdrop');
            backdrop.style.removeProperty('background-color');
            this.Background.setAttribute('opacity', 1);

            this.$saving = false;
            this.addEvents({
                onOpenBegin: () => this.$createPasswordForm(),
                onOpen: () => this.$Password?.getElm().elements.oldPassword.focus(),
                onCloseBegin: () => this.$disposePasswordForm(),
                onDestroy: () => this.$disposePasswordForm()
            });
        },

        create: function () {
            if (this.$Elm) {
                return this.$Elm;
            }

            const dialog = this.parent();
            const content = this.getContent();
            if (!this.getAttribute('showCloseButton')) {
                dialog.querySelector(':scope > button[name="close"]')?.remove();
            }

            const introKey = this.getAttribute('mustChange') ? 'message.set.new.password' : 'user.panel.password.intro';
            const description = this.getAttribute('message') || QUILocale.get('quiqqer/core', introKey);
            const {Header, Heading, Intro} = createHeader(this.getId(), this.getAttribute('title'), description);
            Header.classList.add('qui-controls-user-password-window-header');
            dialog.setAttribute('aria-labelledby', Heading.id);
            dialog.setAttribute('aria-describedby', Intro.id);
            content.append(Header);

            const body = document.createElement('div');
            body.className = 'qui-controls-user-password-window';
            content.append(body);

            this.$Message = document.createElement('div');
            this.$Message.className = 'q-message q-message-error';
            this.$Message.setAttribute('role', 'alert');
            this.$Message.hidden = true;
            body.append(this.$Message);

            dialog.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    event.stopPropagation();
                    this.cancel();
                }
            });
            return dialog;
        },

        $createPasswordForm: function () {
            if (this.$Password) {
                return;
            }

            this.$Password = new Password({
                uid: this.getAttribute('uid'),
                events: {onSubmit: () => this.submit()}
            });

            // Control.inject() schedules a load that can recreate the form after an immediate close.
            const form = this.$Password.getElm();
            form.dataset.quiid = this.$Password.getId();
            this.$Message.parentElement.append(form);
            const submit = this.$Buttons.querySelector('button[name="submit"]');
            if (submit) {
                submit.type = 'submit';
                submit.setAttribute('form', form.id);
            }
        },

        $disposePasswordForm: function () {
            if (this.$Password) {
                this.$Password.getElm().reset();
                this.$Password.destroy();
                this.$Password = null;
                if (this.$saving) {
                    this.$saving = false;
                    this.Loader.hide();
                }
            }
        },

        getOpeningHeight: function () {
            const preferred = this.parent();
            if (this.getAttribute('mobileMode') === 'fullScreen') {
                return preferred;
            }
            const height = Math.ceil(
                this.getContent().getBoundingClientRect().height + this.$Buttons.getBoundingClientRect().height
            );
            return Math.min(preferred, height, Math.max(QUI.getWindowSize().y - 24, 0));
        },

        submit: function (event) {
            // The confirm window also invokes this handler directly on button clicks.
            event?.preventDefault();
            const password = this.$Password;
            if (!password || this.$saving || !password.getElm().reportValidity()) {
                return;
            }

            this.$saving = true;
            this.Loader.show();
            password.save().then(() => {
                if (this.$Password === password) {
                    this.close();
                    this.fireEvent('success', [this]);
                }
            }).catch(error => {
                if (this.$Password === password) {
                    this.$Message.textContent = error.getMessage();
                    this.$Message.hidden = false;
                    this.fireEvent('error', [this]);
                }
            }).finally(() => {
                if (this.$Password === password) {
                    this.$saving = false;
                    this.Loader.hide();
                }
            });
        },

        cancel: function () {
            if (this.getAttribute('mustChange')) {
                return;
            }

            this.parent();
        }
    });
});
