<?php
declare(strict_types=1);

use Loopress\Hooks\Attribute\Action;

/**
 * The roastery's own facts, read from the `roastery_info` option (options/roastery_info.json)
 * so pages, widgets, the checkout and emails never repeat them:
 * [roastery_hours], [roastery_phone], [roast_days] and [next_roast].
 */
final class RoasteryInfo
{
    #[Action('init')]
    public function registerShortcodes(): void
    {
        add_shortcode('roastery_hours', [$this, 'hours']);
        add_shortcode('roastery_phone', fn (): string => esc_html(self::get('phone')));
        add_shortcode('roast_days', fn (): string => esc_html(self::get('roast_days')));
        add_shortcode('next_roast', fn (): string => esc_html(wp_date('l j F', self::nextRoast())));
    }

    public function hours(): string
    {
        return '<p class="c-hours">' . esc_html(self::get('weekday_hours')) . '<br>' . esc_html(self::get('sunday_hours')) . '</p>';
    }

    public static function get(string $key): string
    {
        $info = get_option('roastery_info', []);

        return is_array($info) ? (string) ($info[$key] ?? '') : '';
    }

    /** Timestamp of the next roast day named in `roast_days` ("Tuesday and Friday"), today excluded. */
    public static function nextRoast(): int
    {
        $days = [];
        foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $i => $name) {
            if (stripos(self::get('roast_days'), $name) !== false) {
                $days[] = $i + 1;
            }
        }
        $day = current_datetime()->setTime(0, 0);
        for ($i = 1; $i <= 7; $i++) {
            $day = $day->modify('+1 day');
            if ($days === [] || in_array((int) $day->format('N'), $days, true)) {
                return $day->getTimestamp();
            }
        }

        return $day->getTimestamp();
    }
}
