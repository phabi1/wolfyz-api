<?php

namespace App\Event\Model;

/**
 * Payment methods of an event (event.payment_methods, configured in the club
 * app): [{id, title, type, options: {periods: ['YYYY-MM-DD', ...]}}].
 */
final class PaymentMethods
{
    public const CREDIT_CARD = 'credit_card';
    public const CREDIT_CARD_X = 'credit_card_x';
    public const BANK_TRANSFER = 'bank_transfer';
    public const CHECK = 'check';

    /** Billing strategy (wolf-billing.create_payment "payment_method") of each type. */
    private const STRATEGIES = [
        self::CREDIT_CARD => 'helloasso',
        self::CREDIT_CARD_X => 'multiplehelloasso',
        self::BANK_TRANSFER => 'bank_transfer',
        self::CHECK => 'check',
    ];

    /**
     * Methods of the event as arrays (the JSON column is decoded as objects),
     * without the ones of an unknown type.
     *
     * @return array<int, array{id: string, title: string, type: string, options: array}>
     */
    public static function of(\stdClass $event): array
    {
        $methods = json_decode(json_encode($event->payment_methods ?? []), true);
        if (!is_array($methods)) {
            return [];
        }

        $res = [];
        foreach ($methods as $method) {
            if (!is_array($method) || !isset(self::STRATEGIES[$method['type'] ?? ''])) {
                continue;
            }
            $res[] = [
                'id' => (string) ($method['id'] ?? ''),
                'title' => (string) ($method['title'] ?? ''),
                'type' => $method['type'],
                'options' => is_array($method['options'] ?? null) ? $method['options'] : [],
            ];
        }
        return $res;
    }

    public static function find(\stdClass $event, ?string $id): ?array
    {
        if ($id === null || $id === '') {
            return null;
        }
        foreach (self::of($event) as $method) {
            if ($method['id'] === $id) {
                return $method;
            }
        }
        return null;
    }

    public static function strategy(array $method): string
    {
        return self::STRATEGIES[$method['type']];
    }

    /**
     * Installments of a "credit_card_x" method for an amount: the first one is
     * charged now, the next ones at the configured dates. Dates already passed
     * are dropped (the amount is then spread on fewer installments). The
     * rounding remainder goes on the first installment.
     *
     * @return array<int, array{amount: int, date: int}>
     */
    public static function installments(array $method, int $amount, int $now): array
    {
        $periods = $method['options']['periods'] ?? [];
        $periods = is_array($periods) ? array_values($periods) : [];
        sort($periods);

        // The first period is the one charged at registration.
        $dates = [];
        foreach (array_slice($periods, 1) as $period) {
            $date = strtotime((string) $period);
            if ($date !== false && $date > $now) {
                $dates[] = $date;
            }
        }

        $count = 1 + count($dates);
        $base = intdiv($amount, $count);

        $terms = [['amount' => $base + ($amount - $base * $count), 'date' => $now]];
        foreach ($dates as $date) {
            $terms[] = ['amount' => $base, 'date' => $date];
        }
        return $terms;
    }

    /**
     * Public view of the methods (registration form): no internal options,
     * the number of installments still possible instead of the dates.
     */
    public static function forRegistration(\stdClass $event, int $now): array
    {
        return array_map(function (array $method) use ($now) {
            $view = ['id' => $method['id'], 'title' => $method['title'], 'type' => $method['type']];
            if ($method['type'] === self::CREDIT_CARD_X) {
                $view['installments'] = count(self::installments($method, 0, $now));
            }
            return $view;
        }, self::of($event));
    }
}
