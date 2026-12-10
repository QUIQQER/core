define('controls/users/LoginWindowHeader', [], function () {
    'use strict';

    const element = function (tag, name, text) {
        const Element = document.createElement(tag);
        Element.dataset.name = name;

        if (typeof text === 'string') {
            Element.textContent = text;
        }

        return Element;
    };

    return function (id, title, description, logo) {
        const Header = element('header', 'login-header');
        Header.className = 'quiqqer-loginWindow-header';
        const branding = window.QUIQQER?.loginBranding || {
            logo: window.QUIQQER_PROJECT?.logo,
            alt: window.QUIQQER_PROJECT?.name
        };
        const fallbackLogo = (window.URL_BIN_DIR || '') + 'quiqqer_logo.svg';
        let logoUrl = logo || branding.logo || fallbackLogo;

        try {
            const LogoUrl = new URL(logoUrl, document.baseURI);

            if (!['https:', 'http:'].includes(LogoUrl.protocol)) {
                logoUrl = fallbackLogo;
            }
        } catch (error) {
            logoUrl = fallbackLogo;
        }

        const Logo = element('img', 'login-logo');
        Logo.className = 'quiqqer-loginWindow-logo';
        Logo.src = logoUrl;
        Logo.alt = logo ? '' : (branding.alt || 'QUIQQER');
        Logo.addEventListener('error', () => {
            if (Logo.getAttribute('src') !== fallbackLogo) {
                Logo.src = fallbackLogo;
                Logo.alt = 'QUIQQER';
            }
        }, {once: true});
        const Heading = element('h2', 'login-title', title);
        Heading.id = 'quiqqer-login-window-title-' + id;
        const Intro = element('p', 'login-intro', description);
        Intro.className = 'quiqqer-loginWindow-intro';
        Intro.hidden = !description;
        Intro.id = 'quiqqer-login-window-intro-' + id;
        Header.append(Logo, Heading, Intro);

        return {Header, Heading, Intro};
    };
});
