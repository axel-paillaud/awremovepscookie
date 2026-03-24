<?php
/**
 * Removes stale PrestaShop-* cookies accumulated during migrations.
 * Useful when the shop hash changes (domain, physical_uri, version bump)
 * and old cookies pile up until HTTP headers are exhausted.
 *
 * Uninstall once old cookies have naturally expired for all visitors
 * (typically a few weeks after going live).
 *
 * @author    Axel Paillaud <contact@axelweb.fr>
 * @copyright 2026 Axelweb
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class AwRemovePsCookie extends Module
{
    public function __construct()
    {
        $this->name = 'awremovepscookie';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Axelweb';
        $this->need_instance = 0;

        parent::__construct();

        $this->displayName = $this->trans('Remove stale PS cookies', [], 'Modules.Awremovepscookie.Admin');
        $this->description = $this->trans(
            'Clears accumulated PrestaShop-* cookies from previous shop configurations to prevent HTTP header overflow.',
            [],
            'Modules.Awremovepscookie.Admin'
        );

        $this->ps_versions_compliancy = [
            'min' => '8.0',
            'max' => _PS_VERSION_,
        ];
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook('actionFrontControllerInitBefore');
    }

    public function uninstall(): bool
    {
        return parent::uninstall();
    }

    /**
     * Earliest available front-office hook, called before any output is sent.
     *
     * Retrieves the active cookie name directly from the Context (authoritative source —
     * Cookie::getName() returns the already-computed name used by PrestaShop).
     * Deletes every PrestaShop-* cookie in the browser that does not match the active one.
     * Skips entirely if there is only one PS cookie (nominal case).
     *
     * The domain must be passed to setcookie() to match the one used at creation time.
     * PS Cookie::getDomain() uses Tools::getHttpHost() — we do the same here.
     * We also try without domain (empty string) as a fallback for cookies that may have
     * been set without an explicit domain attribute.
     */
    public function hookActionFrontControllerInitBefore(array $params): void
    {
        $psCookieNames = array_values(array_filter(
            array_keys($_COOKIE),
            static fn (string $name): bool => str_starts_with($name, 'PrestaShop-')
        ));

        if (count($psCookieNames) <= 1) {
            return;
        }

        $activeCookieName = Context::getContext()->cookie->getName();

        $host = Tools::getHttpHost(false, false); // e.g. dev.website.com
        $parts = explode('.', $host);
        // Parent domain = last two segments (e.g. website.com from dev.website.com)
        $parentDomain = implode('.', array_slice($parts, -2));

        // Cover all domain variants observed in the wild:
        // PS may set cookies with or without leading dot, on the exact host or parent domain
        $domains = array_unique([
            $host,           // dev.website.com
            '.' . $host,     // .dev.website.com
            $parentDomain,   // website.com 
            '.' . $parentDomain, // .website.com
            '',              // no domain attribute (browser default)
        ]);

        foreach ($psCookieNames as $name) {
            if ($name === $activeCookieName) {
                continue;
            }

            foreach (['/', __PS_BASE_URI__] as $path) {
                foreach ($domains as $d) {
                    setcookie($name, '', time() - 3600, $path, $d);
                }
            }
            unset($_COOKIE[$name]);
        }
    }
}
