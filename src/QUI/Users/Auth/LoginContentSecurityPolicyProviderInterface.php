<?php

namespace QUI\Users\Auth;

/**
 * Optional for authenticators that load external resources during frontend login.
 */
interface LoginContentSecurityPolicyProviderInterface
{
    /**
     * Declare explicit HTTPS sources grouped by CSP directive.
     *
     * Supported directives are script-src, style-src, connect-src, frame-src, img-src and font-src.
     *
     * @return array<string, list<string>>
     */
    public static function getLoginContentSecurityPolicySources(): array;
}
