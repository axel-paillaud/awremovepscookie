# awremovepscookie

Clears stale `PrestaShop-*` session cookies accumulated in visitors' browsers during PrestaShop migrations.

## Why this exists

PrestaShop generates a unique cookie name based on `_PS_VERSION_`, the shop name, and the domain. Each time one of these values changes (version upgrade, domain change, shop reconfiguration), a new cookie is created while the old one remains in the browser. Over time, these orphaned cookies pile up and exceed the HTTP header size limit, causing blank pages and memory exhaustion errors.

## How it works

On every front-office request, the module compares all `PrestaShop-*` cookies sent by the browser against the active cookie name (retrieved directly from `Context::getContext()->cookie->getName()`). Any cookie that does not match the active one is expired immediately, across all relevant domain variants (e.g. `dev.rsrc.biz`, `.dev.rsrc.biz`, `rsrc.biz`, `.rsrc.biz`).

The active session is never touched.

## When to uninstall

Once the migration is stable in production, uninstall this module after **~3 weeks** — enough time for all visitors' stale cookies to have naturally expired (PS default cookie lifetime is 20 days).
