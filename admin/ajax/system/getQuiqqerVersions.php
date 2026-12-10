<?php

use QUI\Package\CoreVersionCatalog;

QUI::getAjax()->registerFunction(
    'ajax_system_getQuiqqerVersions',
    static function ($includeCatalog = ''): array {
        $installedVersion = QUI::getPackageManager()->getVersion();
        $Catalog = new CoreVersionCatalog();
        $result = $Catalog->refresh($installedVersion);

        if ($includeCatalog) {
            return $result;
        }

        $options = [$installedVersion];
        $latest = $result['versions'][0] ?? '';

        if (preg_match('/^v?(\d+)\.(\d+)/i', $latest, $matches)) {
            $options[] = $matches[1] . '.*';
            $options[] = $matches[1] . '.' . $matches[2] . '.*';
        }

        usort($options, static fn(string $left, string $right): int => version_compare($left, $right));

        return $options;
    },
    ['includeCatalog'],
    [
        'Permission::checkAdminUser',
        'quiqqer.system.update'
    ]
);
