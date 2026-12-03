<?php

QUI::getAjax()->registerFunction(
    'ajax_system_validateQuiqqerVersion',
    static function ($version): string {
        try {
            if (!is_string($version)) {
                throw new UnexpectedValueException();
            }

            QUI::getPackageManager()->validateQuiqqerVersion($version);
        } catch (UnexpectedValueException) {
            return QUI::getLocale()->get('quiqqer/core', 'quiqqer.config.version.invalid');
        } catch (QUI\Exception $Exception) {
            return $Exception->getMessage();
        }

        return '';
    },
    ['version'],
    [
        'Permission::checkAdminUser',
        'quiqqer.system.update'
    ]
);
