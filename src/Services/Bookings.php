<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Session;

final class Bookings
{
    private const KEY = 'bookings';

    public static function items(): array
    {
        Session::start();
        return (array) ($_SESSION[self::KEY] ?? []);
    }

    public static function count(): int
    {
        if (!isset($_COOKIE['fxsid'])) {
            return 0;
        }
        return count(self::items());
    }

    public static function addPayment(string $ref): void
    {
        self::add(['ref' => $ref, 'orderNumber' => null]);
    }

    public static function addOrder(string $orderNumber): void
    {
        self::add(['ref' => null, 'orderNumber' => $orderNumber]);
    }

    public static function hasOrder(string $orderNumber): bool
    {
        return in_array($orderNumber, array_column(self::items(), 'orderNumber'), true);
    }

    private static function add(array $entry): void
    {
        $items = self::items();
        if (!in_array($entry, $items, true)) {
            $items[] = $entry;
            $_SESSION[self::KEY] = $items;
        }
    }
}
