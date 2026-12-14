<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Session;
use RuntimeException;

final class Cart
{
    private const KEY = 'cart';
    public const MAX_ITEMS = 10;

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

    public static function add(array $item): string
    {
        $items = self::items();
        if (count($items) >= self::MAX_ITEMS) {
            throw new RuntimeException('The cart can hold at most ' . self::MAX_ITEMS . ' items. Remove one or check out first.');
        }
        $id = bin2hex(random_bytes(8));
        $item['id'] = $id;
        $item['idempotencyKey'] = bin2hex(random_bytes(16));
        $items[$id] = $item;
        $_SESSION[self::KEY] = $items;
        return $id;
    }

    public static function remove(string $id): void
    {
        $items = self::items();
        unset($items[$id]);
        $_SESSION[self::KEY] = $items;
    }

    public static function markBooked(string $id, string $orderNumber): void
    {
        $items = self::items();
        if (isset($items[$id])) {
            $items[$id]['orderNumber'] = $orderNumber;
            $_SESSION[self::KEY] = $items;
        }
    }

    public static function clear(): void
    {
        Session::start();
        unset($_SESSION[self::KEY]);
    }

    public static function setDone(array $orderNumbers): void
    {
        Session::start();
        $_SESSION['cart_done'] = $orderNumbers;
    }

    public static function done(): array
    {
        Session::start();
        return (array) ($_SESSION['cart_done'] ?? []);
    }
}
