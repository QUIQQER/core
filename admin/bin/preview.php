<?php

/**
 * Einfache Vorschau
 *
 * @author www.pcsg.de (Henning Leutz)
 */

define('QUIQQER_SYSTEM', true);
define('ETC_DIR', dirname(__FILE__, 6) . '/etc/');
define('QUIQQER_PREVIEW', true);

require_once dirname(__FILE__, 3) . '/bootstrap.php';

if (!QUI::getUserBySession()->canUseBackend()) {
    header("HTTP/1.1 404 Not Found");
    exit;
}

if (
    !isset($_POST['project']) ||
    !isset($_POST['lang']) &&
    !isset($_POST['id'])
) {
    header("HTTP/1.1 404 Not Found");
    echo "Site not found";
    exit;
}

$Rewrite = QUI::getRewrite();
$Response = QUI::getGlobalResponse();
$Project = QUI::getProject($_POST['project'], $_POST['lang']);
$Site = new QUI\Projects\Site\Edit($Project, $_POST['id']);

$Rewrite->setSite($Site);
$Rewrite->setPath($Site->getParents());
$Rewrite->addSiteToPath($Site);

if (isset($_POST['siteData']['type'])) {
    $Site->setAttribute('type', $_POST['siteData']['type']);
}

$Site->load();

if (!isset($_POST['siteData'])) {
    $_POST['siteData'] = [];
}

if (!isset($_POST['siteDataJSON'])) {
    $_POST['siteDataJSON'] = [];
}

// site data
foreach ($_POST['siteData'] as $key => $value) {
    $Site->setAttribute($key, $value);
}

foreach ($_POST['siteDataJSON'] as $key => $value) {
    $Site->setAttribute($key, \json_decode($value, true));
}

$Template = QUI::getTemplateManager();
$content = $Template->fetchSite($Site);
$content = QUI\Control\Manager::setCSSToHead($content);

$Output = new QUI\Output();
$content = $Output->parse($content);

// Preview gives legacy listeners a separate buffer.
$_content = $content;
QUI::getEvents()->fireEvent('requestOutput', [&$_content]);

$Event = new \QUI\Events\Http\RequestOutputEvent($content);
QUI::getEvents()->dispatch($Event);

$Response->headers->set("X-XSS-Protection", "0"); // <<<--- BAD
$Response->setContent($Event->getContent());
$Response->send();
exit;
