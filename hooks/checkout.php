<?php
declare(strict_types=1);

use Loopress\Hooks\Attribute\Action;

/**
 * Cart and checkout: a packing fee on small orders, the grind the customer wants
 * (a checkout field, kept on the order, shown in wp-admin and the emails),
 * and the date of the next roast in the order emails.
 */
final class Checkout
{
    private const GRIND_FIELD = 'wrenfield/grind';

    /** Orders under the `roastery_info` threshold pay for their own box and padding. */
    #[Action('woocommerce_cart_calculate_fees')]
    public function smallOrderFee(WC_Cart $cart): void
    {
        $threshold = (float) RoasteryInfo::get('small_order_threshold');
        $fee = (float) RoasteryInfo::get('small_order_fee');
        if ($fee > 0 && $cart->get_subtotal() > 0 && $cart->get_subtotal() < $threshold) {
            $cart->add_fee(sprintf('Small order packing (under £%s)', wc_format_localized_price((string) $threshold)), $fee);
        }
    }

    /** Works with the checkout block WooCommerce puts on a new store, unlike the classic field filters. */
    #[Action('woocommerce_init')]
    public function grindField(): void
    {
        if (!function_exists('woocommerce_register_additional_checkout_field')) {
            return;
        }
        woocommerce_register_additional_checkout_field([
            'id' => self::GRIND_FIELD,
            'label' => 'Grind',
            'location' => 'order',
            'type' => 'select',
            'required' => true,
            'options' => [
                ['value' => 'whole-bean', 'label' => 'Whole bean, I grind at home'],
                ['value' => 'espresso', 'label' => 'Espresso'],
                ['value' => 'filter', 'label' => 'Filter and pour-over'],
                ['value' => 'cafetiere', 'label' => 'Cafetière'],
                ['value' => 'stovetop', 'label' => 'Stovetop'],
            ],
        ]);
    }

    /** Customer emails for a new or completed order say when the coffee is roasted. */
    #[Action('woocommerce_email_after_order_table', priority: 10, acceptedArgs: 4)]
    public function nextRoastNote(WC_Order $order, bool $sentToAdmin, bool $plainText, $email): void
    {
        if ($sentToAdmin || !in_array($email->id ?? '', ['customer_processing_order', 'customer_on_hold_order'], true)) {
            return;
        }
        $line = sprintf(
            'We roast on %s. Your order is roasted on %s and leaves North Street that afternoon. Give the coffee five days to rest before you open it.',
            RoasteryInfo::get('roast_days'),
            wp_date('l j F', RoasteryInfo::nextRoast()),
        );
        echo $plainText ? "\n" . $line . "\n" : '<p style="margin:24px 0">' . esc_html($line) . '</p>';
    }
}
