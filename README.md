# TVTCommerce_SizeGuide

**Free** Magento 2.4.x extension from [TVT Commerce](https://tvtcommerce.com).

Adds an admin-manageable "Size Guide" popup to the product page. Create one or more size
guides (a title + a WYSIWYG size chart), assign each to one or more categories (e.g. "Shoes",
"Men's Shirts"), and a **Size Guide** link automatically appears near the product options on
every product that belongs to an assigned category — showing the guide's content in a modal
window when clicked.

## What it does

- **Admin > Size Guide > Size Guides** — a CRUD grid to add/edit/delete size guides. Every
  guide has: a Title, Content (a WYSIWYG editor, same as CMS block content), a Status
  (Active/Inactive), and a **Categories** multiselect (an indented, flattened list of every
  category in the store).
- **Stores > Configuration > TVTCommerce > Size Guide** — a single Enable/Disable switch,
  website scope.
- **Product page** — a "Size Guide" link is injected right after the product's option fields
  (size/color selects, swatches, etc.). Clicking it opens a modal showing the resolved guide's
  Content. The link (and the whole feature) is completely absent from the page — not rendered,
  not hidden via CSS — when the module is disabled, the product has no categories, or none of
  its categories has an assigned **active** guide.
- **Assignment scope is categories, not products.** A guide assigned to "Shoes" automatically
  applies to every current and future product in that category — no per-product bookkeeping.
  If a product belongs to more than one category with a guide assigned, the first matching,
  active guide (in the order stored guides are loaded) wins; see
  `Model/Resolver/CategoryGuideResolver.php`.

## The modal mechanism — reused exactly from Magento core

This module does **not** ship a custom modal widget or a bespoke popup implementation. It
reuses Magento's own `Magento_Ui/js/modal/modal` component — the exact same JS Magento itself
uses for admin system-message popups, the customer authentication popup, checkout's Terms &
Conditions agreement popup, and many other core "click something, see a modal" flows.

**How it's wired (`view/frontend/templates/product/size_guide_link.phtml`):** the guide's
Content is rendered inside a hidden `<div>` carrying a `data-mage-init` attribute that declares
the `Magento_Ui/js/modal/modal` component with a `trigger` selector pointing at the "Size Guide"
link's id. This is declarative — no custom JS file is shipped by this module at all. It's the
identical pattern core itself uses in
`vendor/magento/module-admin-notification/view/adminhtml/templates/notification/window.phtml`
(lines 12–20), which puts `data-mage-init='{"Magento_Ui/js/modal/modal": {...}}'` directly on
the element that becomes the modal's content:

```html
<ul class="message-system-list"
    data-mage-init='{
        "Magento_Ui/js/modal/modal": {
            "autoOpen": true,
            "buttons": false,
            "modalClass": "modal-system-messages",
            "title": "..."
        }
    }'>
```

The only difference is this module sets `autoOpen: false` (implicitly — it's the widget's
default) and a `trigger` selector instead, so the modal opens on a link click rather than on
page load — the same `trigger` option
`vendor/magento/module-checkout-agreements/view/frontend/web/js/model/agreements-modal.js`
(lines 21–44) uses for its own click-triggered Terms & Conditions modal:

```js
options = {
    'type': 'popup',
    'modalClass': 'agreements-modal',
    'responsive': true,
    'innerScroll': true,
    'trigger': '.show-modal',
    ...
};
modal(options, $(this.modalWindow));
```

The widget itself is defined in
`vendor/magento/module-ui/view/base/web/js/modal/modal.js`: it's registered as the jQuery UI
widget `mage.modal` (`$.widget('mage.modal', {...})`, line 48), the AMD module returns
`$.mage.modal` (line 462, `return $.mage.modal;`), its `options.trigger` (line 79) is the CSS
selector clicking which toggles the modal open (wired in `_create()`, line 137–138:
`if (this.options.trigger) { $(document).on('click', this.options.trigger, ...); }`), and
`options.type: 'popup'` (line 51) selects the popup (as opposed to slide-out) template. This
module's `data-mage-init` block sets exactly these three options (`type`, `modalClass`,
`trigger`) plus `title` and an empty `buttons` array (no default "Ok" button; the modal's own
close (×) icon, rendered by the popup template, is enough to dismiss it).

No RequireJS module, Knockout binding, or custom widget subclass was written for this — it's
the same declarative `data-mage-init` + `Magento_Ui/js/modal/modal` combination used all over
Magento core, applied to a size guide's content instead of a CMS/admin notice.

## Trust model for Content

Content is a WYSIWYG field (same element Magento uses for CMS block/page content), rendered
raw inside the modal, not escaped — see
`view/frontend/templates/product/size_guide_link.phtml`. This is intentional and matches the
same trust boundary a CMS block already has: only admins holding the
`TVTCommerce_SizeGuide::guide_save` ACL resource can write it. It is **not** raw customer
input — no storefront visitor, guest or logged-in, can influence what's stored in a guide's
Content field, so there is no reflected/stored XSS path through this feature. Everything
*around* the admin-authored HTML (the link text, the modal title attribute, category option
labels) goes through `$escaper->escapeHtml()` / `escapeHtmlAttr()` as usual.

## Installation

1. Add the module as a Composer path repository (or copy it into
   `<magento-root>/app/code/TVTCommerce/SizeGuide`):

   ```json
   {
       "repositories": {
           "tvtcommerce-sizeguide": {
               "type": "path",
               "url": "../path/to/module-size-guide"
           }
       }
   }
   ```

   then:

   ```bash
   composer require tvtcommerce/module-size-guide:@dev
   ```

2. Enable the module and run setup upgrade:

   ```bash
   bin/magento module:enable TVTCommerce_SizeGuide
   bin/magento setup:upgrade
   bin/magento cache:flush
   ```

3. Go to **Stores > Configuration > TVTCommerce > Size Guide** to enable it.
4. Go to **Size Guide > Size Guides** in the admin menu to create your first guide and assign
   it to one or more categories.

## Permissions (ACL)

- `TVTCommerce_SizeGuide::root` — root resource
  - `TVTCommerce_SizeGuide::guide` — view the size guides grid/form
    - `TVTCommerce_SizeGuide::guide_save` — add/edit guides
    - `TVTCommerce_SizeGuide::guide_delete` — delete guides
- `TVTCommerce_SizeGuide::config` — nested under `Magento_Config::config`, controls access to
  the settings page

## Configuration reference

| Field | Path | Default |
|---|---|---|
| Enable | `tvtcommerce_sizeguide/general/enabled` | No |

## Also from TVT Commerce

This module is a free, general-purpose tool. If you're looking for more AI-powered features on
top of your Magento admin, TVT Commerce also builds:

- **AI Copilot** — an in-admin AI assistant that can answer questions and (with your
  confirmation) perform actions across catalog, CMS, customers, top bar, and more.
- **AI Merchandiser** — AI-generated merchandising suggestions (pricing, reorder, dead-stock)
  reviewed and approved from an admin grid.
- **Admin Audit Log** — records who did what and when across the entire admin panel.

Learn more at [tvtcommerce.com](https://tvtcommerce.com).

## License

MIT
