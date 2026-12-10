define('controls/system/settings/CoreVersion', [
    'qui/controls/Control',
    'qui/controls/loader/Loader',
    'Ajax',
    'Locale',
    'css!controls/system/settings/CoreVersion.css'
], function (QUIControl, QUILoader, Ajax, QUILocale) {
    'use strict';

    const lg = 'quiqqer/core';

    return new Class({
        Extends: QUIControl,
        Type: 'controls/system/settings/CoreVersion',
        Binds: ['$onImport'],

        initialize: function (options) {
            this.parent(options);
            this.addEvent('onImport', this.$onImport);
        },

        $onImport: function () {
            const Input = this.getElm();
            const Field = document.createElement('div');
            Field.className = 'quiqqer-system-core-version';

            const Edit = document.createElement('button');
            const title = QUILocale.get(lg, 'quiqqer.config.version.edit');
            Edit.type = 'button';
            Edit.className = 'btn quiqqer-system-core-version-edit';
            Edit.setAttribute('aria-label', title);
            Edit.setAttribute('aria-haspopup', 'dialog');

            const Icon = document.createElement('span');
            Icon.className = 'fa fa-pencil quiqqer-system-core-version-icon';
            Icon.setAttribute('aria-hidden', 'true');

            const Values = document.createElement('span');
            Values.className = 'quiqqer-system-core-version-values';
            Values.id = this.getId() + '-versions';
            const Configured = this.$createVersion(
                'quiqqer.config.version.configured',
                Input.value,
                'badge-primary-light'
            );
            Values.append(
                Configured.Badge,
                this.$createVersion(
                    'quiqqer.config.version.installed',
                    QUIQQER_VERSION,
                    'badge-dark'
                ).Badge
            );
            Edit.setAttribute('aria-describedby', Values.id);
            Edit.addEventListener('click', () => this.$openPopup(Edit, title, Input.value, (version) => {
                Input.value = version;
                Configured.Value.textContent = version;
                Input.dispatchEvent(new Event('change', {bubbles: true}));
            }));

            Edit.append(Values, Icon);
            Input.before(Field);
            Field.append(Input, Edit);
        },

        $createVersion: function (label, version, badgeVariant) {
            const Badge = document.createElement('span');
            Badge.classList.add('badge', 'badge-pill', badgeVariant);

            const Label = document.createElement('span');
            Label.textContent = QUILocale.get(lg, label);

            const Value = document.createElement('strong');
            Value.textContent = version || '—';

            Badge.append(Label, ' ', Value);
            return {Badge, Value};
        },

        $openPopup: function (Edit, title, version, onApply) {
            const Dialog = document.createElement('dialog');
            Dialog.className = 'quiqqer-system-core-version-dialog';
            const Loader = new QUILoader({
                cssclass: 'quiqqer-system-core-version-loader',
                closetime: 0
            });

            const EditIcon = document.createElement('span');
            EditIcon.className = 'fa fa-pencil quiqqer-system-core-version-icon';
            EditIcon.setAttribute('aria-hidden', 'true');

            const Heading = document.createElement('h2');
            Heading.id = this.getId() + '-title';
            Heading.textContent = title;

            const Description = document.createElement('p');
            Description.id = this.getId() + '-description';
            Description.textContent = QUILocale.get(lg, 'quiqqer.config.version.edit.description');

            const Close = document.createElement('button');
            Close.type = 'button';
            Close.className = 'btn btn-close';
            Close.setAttribute('aria-label', QUILocale.get(lg, 'close'));
            Close.addEventListener('click', () => Dialog.close());

            const Icon = document.createElement('span');
            Icon.className = 'fa fa-close';
            Icon.setAttribute('aria-hidden', 'true');
            Close.append(Icon);

            Dialog.setAttribute('aria-labelledby', Heading.id);
            Dialog.setAttribute('aria-describedby', Description.id);
            const {Form, loadReleases} = this.$createEditor(Dialog, version, onApply, Loader);
            Dialog.append(EditIcon, Heading, Description, Close, Form);
            Dialog.addEventListener('close', () => {
                Loader.hide();
                Loader.destroy();
                Dialog.remove();
                Edit.focus();
            });

            document.body.append(Dialog);
            Loader.inject(Dialog);
            Loader.getElm().setAttribute('aria-hidden', 'true');
            Dialog.showModal();
            loadReleases();
        },

        $createEditor: function (Dialog, version, onApply, Loader) {
            const Form = document.createElement('form');
            Form.className = 'quiqqer-system-core-version-form';

            const Label = document.createElement('label');
            const Input = document.createElement('input');
            Input.id = this.getId() + '-version';
            Input.type = 'text';
            Input.value = version;
            Input.required = true;
            Input.autofocus = true;
            Input.spellcheck = false;
            Input.autocomplete = 'off';
            Label.htmlFor = Input.id;
            Label.textContent = QUILocale.get(lg, 'quiqqer.config.version.input');

            const Presets = document.createElement('div');
            Presets.className = 'quiqqer-system-core-version-presets';
            const selectVersion = (value) => {
                Input.value = value;
                Input.dispatchEvent(new Event('input', {bubbles: true}));
                Input.focus({preventScroll: true});
            };
            const createChoice = (value, variant) => {
                const Button = document.createElement('button');
                Button.type = 'button';
                Button.classList.add('badge', 'badge-pill', variant);
                Button.textContent = value;
                Button.addEventListener('click', () => selectVersion(value));
                return Button;
            };

            const installed = QUIQQER_VERSION.match(/^v?(\d+)\.(\d+)/i);
            const major = installed?.[1] ?? QUIQQER_VERSION.match(/^dev-next-(\d+)\.x$/i)?.[1];
            const installedSeries = installed ? `${installed[1]}.${installed[2]}.*` : '';

            if (major) {
                Presets.append(createChoice(`${major}.*`, 'badge-primary-light'));
            }

            if (installedSeries) {
                Presets.append(createChoice(installedSeries, 'badge-primary-light'));
            }

            const ReleaseLabel = document.createElement('h3');
            ReleaseLabel.id = this.getId() + '-releases';
            ReleaseLabel.textContent = QUILocale.get(lg, 'quiqqer.config.version.releases');
            const Releases = document.createElement('div');
            Releases.className = 'quiqqer-system-core-version-releases';
            Releases.setAttribute('role', 'toolbar');
            Releases.setAttribute('aria-labelledby', ReleaseLabel.id);
            let releaseButtons = [];

            Releases.addEventListener('keydown', (event) => {
                const current = releaseButtons.indexOf(event.target);
                const target = {
                    ArrowLeft: current - 1,
                    ArrowRight: current + 1,
                    Home: 0,
                    End: releaseButtons.length - 1
                }[event.key];

                if (current === -1 || target === undefined) {
                    return;
                }

                const next = (target + releaseButtons.length) % releaseButtons.length;
                event.preventDefault();
                releaseButtons[current].tabIndex = -1;
                releaseButtons[next].tabIndex = 0;
                releaseButtons[next].focus();
            });

            const Feedback = document.createElement('div');
            Feedback.className = 'quiqqer-system-core-version-feedback';
            const Status = document.createElement('span');
            Status.setAttribute('role', 'status');
            const Retry = document.createElement('button');
            Retry.type = 'button';
            Retry.className = 'btn btn-link';
            Retry.hidden = true;
            Retry.textContent = QUILocale.get(lg, 'quiqqer.config.version.retry');
            Feedback.append(Status, Retry);

            const showError = () => {
                Status.textContent = QUILocale.get(lg, 'quiqqer.config.version.load.error');
                Retry.hidden = false;
            };
            const loadReleases = () => {
                Status.textContent = QUILocale.get(lg, 'quiqqer.config.version.loading');
                Retry.hidden = true;
                Releases.setAttribute('aria-busy', 'true');
                Loader.show();

                const finish = () => {
                    Releases.removeAttribute('aria-busy');
                    Loader.hide();
                };

                Ajax.get('ajax_system_getQuiqqerVersions', ({versions, stale}) => {
                    if (!Dialog.open) {
                        return;
                    }

                    if (versions.length) {
                        releaseButtons = [];
                        const series = new Set([installedSeries]);

                        for (const release of versions) {
                            const [releaseMajor, minor] = release.replace(/^v/i, '').split('.');
                            const wildcard = `${releaseMajor}.${minor}.*`;

                            if (!series.has(wildcard)) {
                                series.add(wildcard);
                                releaseButtons.push(createChoice(wildcard, 'badge-primary-light'));
                            }

                            releaseButtons.push(createChoice(release, 'badge-secondary-light'));
                        }

                        releaseButtons.forEach((Button, index) => {
                            Button.tabIndex = index === 0 ? 0 : -1;
                        });
                        Releases.replaceChildren(...releaseButtons);
                    }

                    Status.textContent = versions.length ? '' : QUILocale.get(lg, 'quiqqer.config.version.load.empty');

                    if (stale) {
                        showError();
                    }

                    finish();
                }, {
                    includeCatalog: 1,
                    showError: false,
                    onError: () => {
                        if (Dialog.open) {
                            showError();
                            finish();
                        }
                    }
                });
            };
            Retry.addEventListener('click', loadReleases);

            const Actions = document.createElement('div');
            Actions.className = 'quiqqer-system-core-version-actions';
            const Cancel = document.createElement('button');
            Cancel.type = 'button';
            Cancel.className = 'btn btn-secondary-outline';
            Cancel.textContent = QUILocale.get(lg, 'cancel');
            Cancel.addEventListener('click', () => Dialog.close());

            const Apply = document.createElement('button');
            Apply.type = 'submit';
            Apply.className = 'btn btn-primary';
            Apply.textContent = QUILocale.get(lg, 'accept');
            Actions.append(Cancel, Apply);

            const Validation = document.createElement('div');
            Validation.id = this.getId() + '-version-error';
            Validation.className = 'quiqqer-system-core-version-error';
            Validation.setAttribute('role', 'alert');
            Input.setAttribute('aria-describedby', Validation.id);
            Input.addEventListener('input', () => {
                Validation.textContent = '';
                Input.removeAttribute('aria-invalid');
            });

            Form.append(Presets, ReleaseLabel, Releases, Feedback, Label, Input, Validation, Actions);
            Form.addEventListener('submit', (event) => {
                event.preventDefault();
                const requested = Input.value.trim();
                Input.value = requested;

                if (!Input.reportValidity() || Apply.disabled) {
                    return;
                }

                Validation.textContent = '';
                Input.removeAttribute('aria-invalid');
                Apply.disabled = true;

                const validate = (message) => {
                    if (!Dialog.open) {
                        return;
                    }

                    Apply.disabled = false;

                    if (Input.value.trim() !== requested) {
                        return;
                    }

                    if (message) {
                        Validation.textContent = message;
                        Input.setAttribute('aria-invalid', 'true');
                        Input.focus();
                        return;
                    }

                    onApply(requested);
                    Dialog.close();
                };

                Ajax.post('ajax_system_validateQuiqqerVersion', validate, {
                    version: requested,
                    showError: false,
                    onError: (error) => validate(error.getMessage() || QUILocale.get(lg, 'exception.network.error'))
                });
            });

            return {Form, loadReleases};
        }
    });
});
