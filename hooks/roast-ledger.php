<?php
declare(strict_types=1);

use Loopress\Hooks\Attribute\Action;

/**
 * [roast_ledger category="coffee"]: the home page's list of what is on the roaster, one line
 * per product like the roast log on the roastery wall: name, origin, tasting notes, price.
 */
final class RoastLedger
{
    #[Action('init')]
    public function registerShortcode(): void
    {
        add_shortcode('roast_ledger', [$this, 'render']);
    }

    public function render(array|string $atts = []): string
    {
        if (!function_exists('wc_get_products') || !function_exists('get_field')) {
            return '';
        }
        $atts = shortcode_atts(['category' => 'coffee'], $atts);
        $products = wc_get_products([
            'status' => 'publish',
            'category' => [$atts['category']],
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'limit' => 12,
        ]);

        $rows = '';
        foreach ($products as $product) {
            $id = $product->get_id();
            $origins = wp_get_post_terms($id, 'origin', ['fields' => 'names']);
            $detail = get_field('kind', $id) === 'tea'
                ? trim(get_field('steep_temperature', $id) . ' °C, ' . get_field('steep_time', $id), ', ')
                : (string) get_field('process', $id);
            $rows .= '<li class="c-ledger__row">'
                . '<a class="c-ledger__name" href="' . esc_url($product->get_permalink()) . '">' . esc_html($product->get_name()) . '</a>'
                . '<span class="c-ledger__origin">' . esc_html(is_array($origins) ? implode(' & ', $origins) : '') . '</span>'
                . '<span class="c-ledger__detail">' . esc_html($detail) . '</span>'
                . '<span class="c-ledger__notes">' . esc_html((string) get_field('tasting_notes', $id)) . '</span>'
                . '<span class="c-ledger__price">' . wp_kses_post($product->get_price_html())
                . ' <small>' . esc_html($product->get_weight() !== '' ? $product->get_weight() . ' g' : '') . '</small></span>'
                . '</li>';
        }

        return '<ol class="c-ledger">' . $rows . '</ol>';
    }
}
