<?php

/**
 * This file contains QUI\Users\Auth\Handler
 */

namespace QUI\Users\Auth;

use Composer\Semver\Semver;
use QUI;
use QUI\Database\Exception;
use QUI\Interfaces\Users\User;
use QUI\Users\AuthenticatorInterface;
use QUI\Verification\Interface\VerificationFactoryInterface;
use QUI\Verification\VerificationFactory;

use function array_flip;
use function array_merge;
use function array_unique;
use function class_exists;
use function class_implements;
use function filter_var;
use function is_array;
use function is_null;
use function is_string;
use function is_subclass_of;
use function parse_url;
use function preg_match;
use function str_replace;
use function strcmp;
use function strtolower;
use function strpbrk;
use function time;
use function trim;
use function usort;

/**
 * Class Handler
 * Main Class, Handling class for authenticators
 */
class Handler
{
    private const PASSWORD_RESET_MAIL_THROTTLE_SECONDS = 60;

    private const LOGIN_CSP_DIRECTIVES = [
        'script-src' => true,
        'style-src' => true,
        'connect-src' => true,
        'frame-src' => true,
        'img-src' => true,
        'font-src' => true
    ];

    /**
     * global instance
     */
    protected static ?Handler $Instance = null;

    public function __construct(private ?VerificationFactoryInterface $verificationFactory = null)
    {
        if (is_null($this->verificationFactory) && $this->isQuiqqerVerificationPackageInstalled()) {
            $this->verificationFactory = new VerificationFactory();
        }
    }

    /**
     * Return the global QUI\Users\Auth\Handler instance
     */
    public static function getInstance(): Handler
    {
        if (is_null(self::$Instance)) {
            self::$Instance = new self();
        }

        return self::$Instance;
    }

    /**
     * @throws Exception
     */
    public static function onSetupAllEnd(QUI\Interfaces\System\SystemOutput $Output): void
    {
        $packages = QUI::getPackageManager()->getInstalled();

        $Output->writeLn('> Import authentication permissions');

        foreach ($packages as $entry) {
            $package = $entry['name'];

            try {
                $Package = QUI::getPackage($package);
            } catch (\Exception) {
                continue;
            }

            if (!$Package->isQuiqqerPackage()) {
                continue;
            }

            // create auth provider as user permissions
            $authProviders = $Package->getProvider('auth');

            if (empty($authProviders)) {
                continue;
            }

            $Output->writeLn('>> ' . $Package->getName());

            // <permission name="quiqqer.auth.AUTH.canUse" type="bool" />
            $Locale = new QUI\Locale();
            $Permissions = new QUI\Permissions\Manager();
            $User = QUI::getUserBySession();

            $Locale->no_translation = true;

            foreach ($authProviders as $authProvider) {
                if (trim($authProvider, '\\') === QUIQQER::class) {
                    continue 2;
                }

                /* @var $Authenticator AuthenticatorInterface */
                $Authenticator = new $authProvider($User->getUsername());
                $permissionName = Helper::parseAuthenticatorToPermission($authProvider);

                $Permissions->addPermission([
                    'name' => $permissionName,
                    'title' => str_replace(['[', ']'], '', $Authenticator->getTitle($Locale)),
                    'desc' => str_replace(['[', ']'], '', $Authenticator->getDescription($Locale)),
                    'type' => 'bool',
                    'area' => '',
                    'src' => $Package->getName(),
                    'defaultvalue' => 0
                ]);
            }
        }
    }

    /**
     * Return all global active authenticators for the frontend authentication
     * - alias for getGlobalFrontendAuthenticators
     *
     * @return list<class-string<AuthenticatorInterface>>
     */
    public function getGlobalAuthenticators(): array
    {
        return $this->getGlobalFrontendAuthenticators();
    }

    /**
     * Return all global active authenticators for the frontend authentication
     *
     * @return list<class-string<AuthenticatorInterface>>
     */
    public function getGlobalFrontendAuthenticators(): array
    {
        if (empty(QUI::conf('auth_frontend'))) {
            return [];
        }

        $authenticators = $this->getAuthenticatorFromConfig(QUI::conf('auth_frontend'));
        $authenticators = array_filter($authenticators, static function ($class) {
            return (new $class())->isPrimaryAuthentication();
        });

        return array_values($authenticators);
    }

    /**
     * @return list<class-string<AuthenticatorInterface>>
     */
    public function getGlobalFrontendSecondaryAuthenticators(): array
    {
        if (empty(QUI::conf('auth_frontend_secondary'))) {
            return [];
        }

        $authenticators = $this->getAuthenticatorFromConfig(QUI::conf('auth_frontend_secondary'));
        $authenticators = array_filter($authenticators, static function ($class) {
            return (new $class())->isSecondaryAuthentication();
        });

        return array_values($authenticators);
    }

    /**
     * Collect CSP sources for all enabled frontend login steps.
     *
     * @return array<string, list<string>>
     */
    public function getFrontendLoginContentSecurityPolicySources(): array
    {
        $authenticators = $this->getGlobalFrontendAuthenticators();

        if ((int)QUI::conf('auth_settings', 'secondary_frontend') !== 0) {
            $authenticators = array_merge($authenticators, $this->getGlobalFrontendSecondaryAuthenticators());
        }

        $sourcesByDirective = [];

        foreach (array_unique($authenticators) as $authenticator) {
            if (!is_subclass_of($authenticator, LoginContentSecurityPolicyProviderInterface::class)) {
                continue;
            }

            foreach ($authenticator::getLoginContentSecurityPolicySources() as $directive => $sources) {
                if (!isset(self::LOGIN_CSP_DIRECTIVES[$directive]) || !is_array($sources)) {
                    continue;
                }

                foreach ($sources as $source) {
                    $source = self::normalizeLoginCspSource($source);

                    if ($source !== null) {
                        $sourcesByDirective[$directive][$source] = true;
                    }
                }
            }
        }

        return array_map(array_keys(...), $sourcesByDirective);
    }

    private static function normalizeLoginCspSource(mixed $source): ?string
    {
        if (
            !is_string($source)
            || preg_match('/[^\x21-\x7e]/', $source) === 1
            || strpbrk($source, "\\*;,\"'?#") !== false
            || filter_var($source, FILTER_VALIDATE_URL) === false
        ) {
            return null;
        }

        $url = parse_url($source);

        if (
            !is_array($url)
            || strtolower($url['scheme'] ?? '') !== 'https'
            || !isset($url['host'])
            || isset($url['user'])
            || isset($url['pass'])
        ) {
            return null;
        }

        $port = $url['port'] ?? 443;

        if ($port === 0) {
            return null;
        }

        return 'https://' . strtolower($url['host']) . ($port === 443 ? '' : ':' . $port) . ($url['path'] ?? '');
    }

    /**
     * @return list<class-string<AuthenticatorInterface>>
     */
    protected function getAuthenticatorFromConfig(array $authenticatorConfig = []): array
    {
        if (empty($authenticatorConfig)) {
            return [
                QUIQQER::class
            ];
        }

        $result = [];

        $available = $this->getAvailableAuthenticators();
        $available = array_flip($available);

        foreach ($authenticatorConfig as $authenticator => $status) {
            if ($status != 1) {
                continue;
            }

            if (isset($available[$authenticator])) {
                $result[] = $authenticator;
            }
        }

        if (empty($result)) {
            return [
                QUIQQER::class
            ];
        }

        // sorting
        usort($result, static function ($a, $b): int {
            if ($a == QUIQQER::class) {
                return 1;
            }

            if ($b == QUIQQER::class) {
                return 1;
            }

            return strcmp($a, $b);
        });

        return $result;
    }

    /**
     * Return all available authenticators
     *
     * @return list<class-string<AuthenticatorInterface>>
     */
    public function getAvailableAuthenticators(): array
    {
        $cache = 'quiqqer/permissions/authenticator/available';

        try {
            return QUI\Cache\Manager::get($cache);
        } catch (QUI\Exception) {
        }

        $authList = [];
        $list = [];
        $installed = QUI::getPackageManager()->getInstalled();

        foreach ($installed as $package) {
            try {
                $Package = QUI::getPackage($package['name']);

                if (!$Package->isQuiqqerPackage()) {
                    continue;
                }

                $list = array_merge($list, $Package->getProvider('auth'));
            } catch (QUI\Exception) {
            }
        }

        foreach ($list as $provider) {
            try {
                if (!class_exists($provider)) {
                    continue;
                }

                $interfaces = class_implements($provider);

                if (isset($interfaces[AuthenticatorInterface::class])) {
                    $authList[] = trim($provider, '\\');
                }
            } catch (\Exception $Exception) {
                QUI\System\Log::writeException($Exception);
            }
        }

        QUI\Cache\Manager::set($cache, $authList);

        return $authList;
    }

    /**
     * Return all global active authenticators for the backend authentication
     *
     * @return list<class-string<AuthenticatorInterface>>
     */
    public function getGlobalBackendAuthenticators(): array
    {
        if (empty(QUI::conf('auth_backend'))) {
            return [];
        }

        $authenticators = $this->getAuthenticatorFromConfig(QUI::conf('auth_backend'));
        $authenticators = array_filter($authenticators, static function ($class) {
            return (new $class())->isPrimaryAuthentication();
        });

        return array_values($authenticators);
    }

    /**
     * Return all global active authenticators for the backend authentication
     *
     * @return list<class-string<AuthenticatorInterface>>
     */
    public function getGlobalBackendSecondaryAuthenticators(): array
    {
        if (empty(QUI::conf('auth_backend_secondary'))) {
            return [];
        }

        $authenticators = $this->getAuthenticatorFromConfig(QUI::conf('auth_backend_secondary'));
        $authenticators = array_filter($authenticators, static function ($class) {
            return (new $class())->isSecondaryAuthentication();
        });

        return array_values($authenticators);
    }

    /**
     * Returns a specific authenticator
     *
     * @param string $authenticator - name of the authenticator
     * @param string|int|User|null $user - QUIQQER username / id / uuid / user object
     * @return AuthenticatorInterface
     *
     * @throws QUI\Users\Auth\Exception
     */
    public function getAuthenticator(
        string $authenticator,
        null | string | int | QUI\Interfaces\Users\User $user = null
    ): AuthenticatorInterface {
        $authenticators = $this->getAvailableAuthenticators();
        $authenticators = array_flip($authenticators);

        if (isset($authenticators[$authenticator])) {
            return new $authenticator($user);
        }

        throw new QUI\Users\Auth\Exception(
            ['quiqqer/core', 'exception.authenticator.not.found'],
            404
        );
    }

    /**
     * Send e-mail to the user to confirm password reset
     *
     *
     * @throws QUI\Exception
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function sendPasswordResetVerificationMail(QUI\Users\User $User): void
    {
        if (!$this->isQuiqqerVerificationPackageInstalled()) {
            throw new QUI\Exception([
                'quiqqer/core',
                'exception.user.auth.handler.verification_package_not_installed'
            ]);
        }

        $email = $User->getAttribute('email');

        if (empty($email)) {
            return;
        }

        $ThrottleDecision = QUI\Security\Throttle::acquireForUser(
            $User,
            'quiqqer/core',
            'users.password-reset-mail',
            self::PASSWORD_RESET_MAIL_THROTTLE_SECONDS
        );

        if (!$ThrottleDecision->isAllowed()) {
            return;
        }

        try {
            $this->sendPasswordResetVerificationMailNow($User, $email);
        } catch (\Throwable $Exception) {
            $ThrottleDecision->release();
            throw $Exception;
        }
    }

    /**
     * @throws QUI\Exception
     * @throws \PHPMailer\PHPMailer\Exception
     */
    private function sendPasswordResetVerificationMailNow(QUI\Users\User $User, string $email): void
    {
        $Project = QUI::getRewrite()->getProject();

        $verification = $this->verificationFactory->createLinkVerification(
            'resetpassword-' . $User->getUUID(),
            new PasswordResetVerification(),
            [
                'uuid' => $User->getUUID(),
                'project' => $Project->getName(),
                'projectLang' => $Project->getLang()
            ],
            true
        );

        $L = QUI::getLocale();
        $lg = 'quiqqer/core';
        $tplDir = QUI::getPackage('quiqqer/core')->getDir() . 'src/templates/mail/auth/';

        $mailerAttributes = [];

        if ($Project) {
            $mailerAttributes['Project'] = $Project;
        }

        $Mailer = new QUI\Mail\Mailer($mailerAttributes);
        $Engine = QUI::getTemplateManager()->getEngine();

        $Engine->assign([
            'body' => $L->get($lg, 'mail.auth.password_reset_confirm.body', [
                'username' => $User->getUsername(),
                'date' => $L->formatDate(time()),
                'confirmLink' => $verification->getVerificationUrl()
            ])
        ]);

        $template = $Engine->fetch($tplDir . 'password_reset_confirm.html');

        $Mailer->addRecipient($email);
        $Mailer->setSubject(
            $L->get($lg, 'mail.auth.password_reset_confirm.subject')
        );

        $Mailer->setBody($template);
        $Mailer->send();
    }

    /**
     * Check if the package "quiqqer/verification" is installed and has the minimal required version.
     */
    public function isQuiqqerVerificationPackageInstalled(): bool
    {
        if (!QUI::getPackageManager()->isInstalled('quiqqer/verification')) {
            return false;
        }

        try {
            $package = QUI::getPackage('quiqqer/verification');
            $requiredVersion = "^3|dev-*";

            return Semver::satisfies($package->getVersion(), $requiredVersion);
        } catch (\Exception $exception) {
            QUI\System\Log::writeDebugException($exception);
            return false;
        }
    }
}
