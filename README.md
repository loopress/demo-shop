# Wrenfield Roasters

An independent coffee and tea roaster's WooCommerce shop, built only with [Loopress](https://loopress.dev) resources: no custom plugin, no code typed in wp-admin. It runs on a classic theme (Storefront), the shape most WooCommerce shops have, and shows that a Loopress project reproduces a whole shop on any environment.

## What's inside

| Resource | Where |
|----------|-------|
| WooCommerce, ACF and Storefront, pinned | `loopress.json` (`plugins`, `themes`) |
| `origin` taxonomy on products (Ethiopia, Colombia, Japan...), next to WooCommerce's categories and tags | `taxonomies/` |
| Cup profile fields on products: tasting notes, producer, region, then process, roast and altitude for a coffee or water temperature and steep time for a tea (conditional on the `kind` field) | `acf/field-groups/` |
| Product page: tasting notes and spec list under the price, a Brewing tab | `hooks/cup-profile.php` |
| Cart and checkout: a packing fee on orders under £15, a required "Grind" field on the checkout block, the next roast date in the customer emails | `hooks/checkout.php` |
| `[roast_ledger]`, the home page's list of coffees and teas | `hooks/roast-ledger.php` |
| `[roastery_hours]`, `[roastery_phone]`, `[roast_days]`, `[next_roast]`, read from the `roastery_info` option | `hooks/roastery-info.php` |
| Storefront tweaks (no search box, no credit link, three footer columns, bare front page) and the loader of the skin below | `hooks/storefront-skin.php` |
| Theme CSS, self-hosted fonts (Fraunces, Work Sans), page photos | `apps/storefront-skin/dist/` |
| Pages (home, the roastery, brew guide, visit) | `pages/` |
| Main and account menus, Storefront menu locations | `menus/` |
| Footer widgets (block widgets and their sidebars) | `options/widget_block.json`, `options/sidebars_widgets.json` |
| Site title, tagline, store address, currency, selling countries, product image crop, "pay when you collect" gateway, coming soon mode off, roastery hours and fee threshold | `options/` |

Loopress ships configuration and code, not content. The products, their categories, origins and photos, the delivery zone and four sample orders live in `content/` and are seeded once per site with `content/seed.py`.

## Deploy it on a site

On any WordPress site with Loopress Full:

```bash
lps theme version push         # installs Storefront: theme versions stay out of `lps push`
lps theme activate storefront  # Loopress never switches the active theme on its own
lps push                       # plugins, taxonomy, ACF, hooks, pages, menus, options
lps app push storefront-skin   # the theme CSS, fonts and photos
python3 content/seed.py https://shop.example admin "<application password>" [ca-file]
```

The push replaces the site's sidebar widgets and menu locations. When they were changed on the site since this machine last pushed (the default widgets of a site that was reset, for instance), it stops and lists them instead of overwriting them: check with `lps diff`, then run `lps push --overwrite`. Activate Storefront before the push, so the footer widgets land in Storefront's sidebars. The seed is idempotent: it skips categories, origins, products, the delivery zone and orders that already exist. A second `lps push` then leaves the site as it is, and `lps diff` reports everything in sync.

## Limits

- **Theme CSS on a classic theme.** A Loopress child theme needs a block theme as its parent, so Storefront cannot get one. The CSS, the two fonts and the page photos ship as a Loopress app instead (`apps/storefront-skin/`), and `hooks/storefront-skin.php` loads its stylesheet on every page. An app needs a JavaScript module entry to be pushed, hence the empty `skin.js`.
- **Shipping zones** live in WooCommerce's own tables, not in options: the seed script creates the delivery zone.
- **Page IDs in WooCommerce settings.** The shop, cart, checkout and account pages are the ones WooCommerce creates on activation, so no option here points at a page ID.

## Photos and fonts

Photos from Wikimedia Commons, public domain or CC0: no attribution required, credited here anyway. Most are shown cropped by CSS (`object-fit`), not edited.

| File | Source |
|------|--------|
| `content/images/kochere.jpg` | [Roasted coffee beans.jpg](https://commons.wikimedia.org/wiki/File:Roasted_coffee_beans.jpg) |
| `content/images/la-esperanza.jpg` | [Coffee cherries of varying ripeness, on a tree in Colombia (by Brian Smith).jpg](https://commons.wikimedia.org/wiki/File:Coffee_cherries_of_varying_ripeness,_on_a_tree_in_Colombia_(by_Brian_Smith).jpg) |
| `content/images/tarrazu-honey.jpg` | [Coffee-cherries-afternoon-in-san-marcos-tarrazu-costa-rica.jpg](https://commons.wikimedia.org/wiki/File:Coffee-cherries-afternoon-in-san-marcos-tarrazu-costa-rica.jpg) |
| `content/images/hearth-espresso.jpg` | [Roasted arabica coffee beans Minca.jpg](https://commons.wikimedia.org/wiki/File:Roasted_arabica_coffee_beans_Minca.jpg) |
| `content/images/night-shift-decaf.jpg` | [Roasted coffee beans (Unsplash).jpg](https://commons.wikimedia.org/wiki/File:Roasted_coffee_beans_(Unsplash).jpg) |
| `content/images/darjeeling-second-flush.jpg` | [Loose leaf darjeeling tea twinings.jpg](https://commons.wikimedia.org/wiki/File:Loose_leaf_darjeeling_tea_twinings.jpg) |
| `content/images/gyokuro.jpg` | [Gyokuro-after-steeping.jpg](https://commons.wikimedia.org/wiki/File:Gyokuro-after-steeping.jpg) |
| `content/images/longjing.jpg` | [Green tea 3 appearances.jpg](https://commons.wikimedia.org/wiki/File:Green_tea_3_appearances.jpg) |
| `apps/storefront-skin/dist/img/pour-over.jpg` | [Manual drip (pour-over) coffee.jpg](https://commons.wikimedia.org/wiki/File:Manual_drip_(pour-over)_coffee.jpg) |
| `apps/storefront-skin/dist/img/cherry.jpg` | [Open coffee cherry.jpg](https://commons.wikimedia.org/wiki/File:Open_coffee_cherry.jpg) |

Fonts: [Fraunces](https://fonts.google.com/specimen/Fraunces) and [Work Sans](https://fonts.google.com/specimen/Work+Sans), SIL Open Font License, latin subset of the variable fonts from [Fontsource](https://fontsource.org/).

The shop, its people, farms and orders are made up. Phone numbers are from the range Ofcom reserves for fiction, emails use `example.org`.
