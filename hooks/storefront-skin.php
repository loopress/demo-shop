<?php
declare(strict_types=1);

use Loopress\Hooks\Attribute\Action;
use Loopress\Hooks\Attribute\Filter;

/**
 * Storefront, dressed as Wrenfield. A Loopress child theme needs a block parent, so the theme
 * CSS, the two self-hosted fonts and the page photos ship as the `storefront-skin` app
 * (apps/storefront-skin/dist/), and this loads its stylesheet after Storefront's own.
 */
final class StorefrontSkin
{
    private const APP = 'storefront-skin';

    #[Action('wp_enqueue_scripts', priority: 20)]
    public function enqueue(): void
    {
        $file = WP_CONTENT_DIR . '/loopress/apps/' . self::APP . '/skin.css';
        if (!is_file($file)) {
            return;
        }
        // Storefront's Source Sans Pro comes from Google's servers: the skin brings its own fonts.
        wp_dequeue_style('storefront-fonts');
        wp_enqueue_style(
            'wrenfield-skin',
            content_url('loopress/apps/' . self::APP . '/skin.css'),
            ['storefront-style', 'storefront-woocommerce-style'],
            (string) filemtime($file),
        );
    }

    #[Action('wp_head', priority: 1)]
    public function preloadFonts(): void
    {
        foreach (['fraunces.woff2', 'work-sans.woff2'] as $font) {
            printf(
                '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
                esc_url(content_url('loopress/apps/' . self::APP . '/fonts/' . $font)),
            );
        }
    }

    /** The front page is its own layout: no "Home" title above it. */
    #[Action('wp')]
    public function bareFrontPage(): void
    {
        if (is_front_page()) {
            remove_action('storefront_page', 'storefront_page_header', 10);
        }
    }

    #[Filter('storefront_footer_widget_columns')]
    public function footerColumns(): int
    {
        return 3;
    }

    #[Filter('storefront_credit_link')]
    public function noCreditLink(): bool
    {
        return false;
    }

    #[Filter('storefront_copyright_text')]
    public function copyright(): string
    {
        return '&copy; ' . wp_date('Y') . ' Wrenfield Roasters Ltd, 41 North Street, Bristol BS3 1EN';
    }

    /** The search box takes the header's whole right side: a roaster with eight products needs none. */
    #[Action('init')]
    public function trimHeader(): void
    {
        remove_action('storefront_header', 'storefront_product_search', 40);
        // The previous and next product thumbnails pinned to the window edges read as clipped photos.
        remove_action('woocommerce_after_single_product_summary', 'storefront_single_product_pagination', 30);
    }
}
