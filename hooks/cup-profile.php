<?php
declare(strict_types=1);

use Loopress\Hooks\Attribute\Action;
use Loopress\Hooks\Attribute\Filter;

/**
 * The product page reads like the card in the bag: the tasting notes, then a spec list
 * (producer, region, origin, process, roast or steeping), then a Brewing tab.
 * Fields from acf/field-groups/group_cup_profile.json, origins from taxonomies/origin.json.
 */
final class CupProfile
{
    /** Under the price, before the add to cart form. */
    #[Action('woocommerce_single_product_summary', priority: 15)]
    public function summary(): void
    {
        $id = get_the_ID();
        if (!$id || !function_exists('get_field')) {
            return;
        }
        $notes = (string) get_field('tasting_notes', $id);
        if ($notes !== '') {
            echo '<p class="c-notes">' . esc_html($notes) . '</p>';
        }

        $rows = ['Producer' => esc_html((string) get_field('producer', $id)), 'Region' => esc_html((string) get_field('region', $id))];
        $origins = get_the_term_list($id, 'origin', '', ', ');
        if (is_string($origins)) {
            $rows['Origin'] = $origins;
        }
        if (get_field('kind', $id) === 'tea') {
            $temperature = (string) get_field('steep_temperature', $id);
            $rows['Water'] = $temperature !== '' ? esc_html($temperature) . '&nbsp;&deg;C' : '';
            $rows['Steep'] = esc_html((string) get_field('steep_time', $id));
        } else {
            $rows['Process'] = esc_html((string) get_field('process', $id));
            $rows['Altitude'] = esc_html((string) get_field('altitude', $id));
            $rows['Roast'] = esc_html((string) get_field('roast', $id));
        }

        echo '<dl class="c-spec">';
        foreach (array_filter($rows) as $label => $value) {
            echo '<div><dt>' . esc_html($label) . '</dt><dd>' . $value . '</dd></div>';
        }
        echo '</dl>';
    }

    /** Coffees and teas only, no reviews here: the Brewing tab comes first. */
    #[Filter('woocommerce_product_tabs', priority: 20)]
    public function tabs(array $tabs): array
    {
        unset($tabs['additional_information']);
        $id = get_the_ID();
        if ($id && function_exists('get_field') && (string) get_field('brew_note', $id) !== '') {
            $tabs['brewing'] = ['title' => 'Brewing', 'priority' => 5, 'callback' => [$this, 'brewingTab']];
        }

        return $tabs;
    }

    public function brewingTab(): void
    {
        echo '<h2>How we brew it</h2>';
        echo wp_kses_post((string) get_field('brew_note', get_the_ID()));
    }

    /** In the shop grid, the tasting notes under each name. */
    #[Action('woocommerce_after_shop_loop_item_title', priority: 5)]
    public function loopNotes(): void
    {
        $notes = function_exists('get_field') ? (string) get_field('tasting_notes', get_the_ID()) : '';
        if ($notes !== '') {
            echo '<p class="c-loop-notes">' . esc_html($notes) . '</p>';
        }
    }
}
