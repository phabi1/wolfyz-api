<?php

namespace App\Event\Model;

use App\Core\Entity\Exception\EntityValidationException;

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
            $type = is_array($method) ? ($method['type'] ?? null) : null;
            if (!is_string($type) || !isset(self::STRATEGIES[$type])) {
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

    /**
     * Method chosen at registration. Without any id (website plugin older
     * than the payment methods), the credit card one, else the first one.
     * An unknown id gives null.
     */
    public static function choose(\stdClass $event, ?string $id): ?array
    {
        if ($id !== null && $id !== '') {
            return self::find($event, $id);
        }
        $methods = self::of($event);
        foreach ($methods as $method) {
            if ($method['type'] === self::CREDIT_CARD) {
                return $method;
            }
        }
        return $methods[0] ?? null;
    }

    /**
     * Checks the methods sent to save an event, and returns them cleaned.
     *
     * @throws EntityValidationException
     */
    public static function normalize($methods): array
    {
        $fail = function (string $message) {
            throw new EntityValidationException('wolf-events.event', ['payment_methods' => $message]);
        };

        if ($methods === null) {
            return [];
        }
        if (!is_array($methods) || !array_is_list($methods)) {
            $fail('Payment methods must be a list.');
        }

        $res = [];
        $ids = [];
        foreach ($methods as $index => $method) {
            $id = is_array($method) ? ($method['id'] ?? null) : null;
            $title = is_array($method) ? ($method['title'] ?? null) : null;
            $type = is_array($method) ? ($method['type'] ?? null) : null;
            if (!is_string($id) || trim($id) === '' || isset($ids[$id])) {
                $fail("Payment method $index: a unique id is required.");
            }
            if (!is_string($title) || trim($title) === '') {
                $fail("Payment method $index: a title is required.");
            }
            if (!is_string($type) || !isset(self::STRATEGIES[$type])) {
                $fail("Payment method $index: unknown type.");
            }
            $ids[$id] = true;

            $clean = ['id' => $id, 'title' => trim($title), 'type' => $type];
            if ($type === self::CREDIT_CARD_X) {
                $periods = $method['options']['periods'] ?? null;
                if (!is_array($periods)) {
                    $fail("Payment method $index: installment dates are required.");
                }
                foreach ($periods as $period) {
                    if (!is_string($period) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $period) || strtotime($period) === false) {
                        $fail("Payment method $index: installment dates must be YYYY-MM-DD.");
                    }
                }
                $periods = array_values(array_unique($periods));
                sort($periods);
                if (count($periods) < 2) {
                    $fail("Payment method $index: at least 2 installment dates are required.");
                }
                $clean['options'] = ['periods' => $periods];
            }
            $res[] = $clean;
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
