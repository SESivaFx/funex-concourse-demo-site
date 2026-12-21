<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Api\ApiException;
use App\Payments\Gateway;
use App\Services\Bookings;
use App\Services\Cart;
use App\Services\Concourse;
use App\Support\Config;
use App\Support\Csrf;
use App\Support\Legal;
use App\Support\Response;
use App\Support\Seo;
use App\Support\View;
use RuntimeException;

final class CartController
{
    public function __construct(private Concourse $api, private Gateway $gateway, private BookingController $booking)
    {
    }

    public function add(string $attractionId, string $productId): Response
    {
        Csrf::verify();
        $parts = $this->booking->compile($attractionId, $productId);
        $attraction = $this->api->attraction($attractionId);
        Cart::add([
            'attractionId' => $attractionId,
            'attractionName' => $attraction->name,
            'productId' => $productId,
            'productName' => $parts['product']->name,
            'visitDate' => $parts['visitDate'],
            'eventKey' => $parts['eventKey'],
            'quantities' => $parts['quantities'],
            'guest' => $parts['guest'],
            'lines' => $parts['lines'],
            'travellers' => $parts['travellers'],
            'answers' => $parts['answers'],
        ]);
        return Response::redirect('/cart');
    }

    public function index(): Response
    {
        $rows = [];
        $currency = null;
        $total = 0.0;
        $blocked = false;
        foreach (Cart::items() as $item) {
            $product = $this->api->product($item['productId']);
            $labels = [];
            foreach ($product->offers as $offer) {
                $labels[$offer->offerId] = $offer->label;
            }
            $row = ['item' => $item, 'labels' => $labels, 'amount' => null, 'currency' => null, 'error' => null];
            try {
                $quote = $this->gateway->checkout()->quote($item['attractionId'], $product, $item['quantities'], $item['eventKey'], $item['visitDate']);
                $row['amount'] = $quote['amount'];
                $row['currency'] = $quote['currency'];
                if ($currency !== null && $currency !== $quote['currency']) {
                    $row['error'] = 'This item is priced in ' . $quote['currency'] . ' but another item is priced in ' . $currency . '. Items in different currencies cannot be booked together.';
                    $blocked = true;
                }
                $currency ??= $quote['currency'];
                $total += $quote['amount'];
            } catch (RuntimeException | ApiException $e) {
                $row['error'] = $e->getMessage();
                $blocked = true;
            }
            $rows[] = $row;
        }
        $seo = Seo::current();
        $seo->title = 'Cart | ' . Config::string('site.name');
        $seo->noindex = true;
        $first = $rows !== [] ? (array) ($rows[array_key_first($rows)]['item']['guest'] ?? []) : [];
        return Response::html(View::render('cart/index', [
            'rows' => $rows,
            'total' => $total,
            'currency' => $currency,
            'blocked' => $blocked,
            'guest' => $first,
            'paying' => $this->gateway->enabled(),
        ]));
    }

    public function remove(string $id): Response
    {
        Csrf::verify();
        Cart::remove($id);
        return Response::redirect('/cart');
    }

    public function checkout(): Response
    {
        Csrf::verify();
        $items = Cart::items();
        if ($items === []) {
            throw new RuntimeException('The cart is empty.');
        }
        if (Legal::available() !== [] && input($_POST, 'agree') !== '1') {
            throw new RuntimeException('Please accept the policies linked above the checkout button to continue.');
        }
        $guest = (array) ($_POST['guest'] ?? []);
        if (trim((string) ($guest['first'] ?? '')) === '' || trim((string) ($guest['last'] ?? '')) === '') {
            throw new RuntimeException('Guest first and last name are required.');
        }
        foreach ($items as $id => $item) {
            $items[$id]['body'] = $this->booking->body($item, $guest, 'WEB-' . substr($item['idempotencyKey'], 0, 12));
        }

        if ($this->gateway->enabled()) {
            $email = trim((string) ($guest['email'] ?? ''));
            $rawPhone = trim((string) ($guest['phone'] ?? ''));
            $phone = (str_starts_with($rawPhone, '+') ? '+' : '') . (preg_replace('/[^\d]/', '', $rawPhone) ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('A valid email address is required to pay.');
            }
            if (strlen(ltrim($phone, '+')) < 10 || strlen(ltrim($phone, '+')) > 15) {
                throw new RuntimeException('A valid phone number (10 to 15 digits) is required to pay.');
            }
            $customer = ['first' => trim((string) $guest['first']), 'last' => trim((string) $guest['last']), 'email' => $email, 'phone' => $phone];
            $ref = $this->gateway->checkout()->startCart(array_values($items), $customer);
            Bookings::addPayment($ref);
            Cart::clear();
            return Response::redirect('/pay/checkout/' . rawurlencode($ref));
        }

        $numbers = [];
        foreach ($items as $id => $item) {
            if (!empty($item['orderNumber'])) {
                $numbers[] = $item['orderNumber'];
                continue;
            }
            try {
                $order = $this->api->purchase($item['attractionId'], $item['productId'], $item['body'], $item['idempotencyKey']);
            } catch (ApiException $e) {
                if ($e->errorCode === 'SOLD_OUT' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $item['visitDate']) === 1) {
                    $this->api->availability($item['attractionId'], $item['productId'], $item['visitDate'], $item['visitDate'], true);
                }
                throw $e;
            }
            Cart::markBooked($id, $order->orderNumber);
            Bookings::addOrder($order->orderNumber);
            $numbers[] = $order->orderNumber;
        }
        Cart::clear();
        Cart::setDone($numbers);
        return Response::redirect('/cart/done');
    }

    public function done(): Response
    {
        $seo = Seo::current();
        $seo->title = 'Order placed | ' . Config::string('site.name');
        $seo->noindex = true;
        return Response::html(View::render('cart/done', ['numbers' => Cart::done()]));
    }
}
