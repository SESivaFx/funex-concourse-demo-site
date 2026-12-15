<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Api\ApiException;
use App\Models\Order;
use App\Services\Concourse;
use App\Support\Csrf;
use App\Support\Log;
use App\Support\Response;
use App\Support\Seo;
use App\Support\View;

final class OrdersController
{
    public function __construct(private Concourse $api)
    {
    }

    public function index(): Response
    {
        $this->seo('Orders');
        $all = $this->api->orders(100);
        $q = mb_strtolower(trim(input($_GET, 'q')));
        $status = input($_GET, 'status');
        $statuses = array_values(array_unique(array_map(static fn(Order $o) => $o->status, $all)));
        sort($statuses);
        $orders = array_values(array_filter($all, static function (Order $o) use ($q, $status): bool {
            if ($status !== '' && $o->status !== $status) {
                return false;
            }
            if ($q === '') {
                return true;
            }
            $hay = mb_strtolower(implode(' ', [$o->orderNumber, $o->status, $o->guestName, $o->guestEmail, $o->partnerOrderRef, $o->attractionId, $o->productId]));
            return str_contains($hay, $q);
        }));

        $columns = [
            'order' => static fn(Order $o) => $o->orderNumber,
            'status' => static fn(Order $o) => $o->status,
            'ordered' => static fn(Order $o) => (string) $o->orderDate,
            'visit' => static fn(Order $o) => (string) $o->eventDate,
            'qty' => static fn(Order $o) => $o->quantity,
            'total' => static fn(Order $o) => $o->priceTotal ?? -1.0,
            'guest' => static fn(Order $o) => mb_strtolower($o->guestName),
            'ref' => static fn(Order $o) => mb_strtolower((string) $o->partnerOrderRef),
        ];
        $sort = input($_GET, 'sort');
        if (!isset($columns[$sort])) {
            $sort = 'ordered';
            $dir = 'desc';
        } else {
            $dir = input($_GET, 'dir') === 'desc' ? 'desc' : 'asc';
        }
        $key = $columns[$sort];
        usort($orders, static fn(Order $a, Order $b) => $dir === 'desc' ? $key($b) <=> $key($a) : $key($a) <=> $key($b));

        return Response::html(View::render('orders/index', [
            'orders' => $orders, 'total' => count($all), 'q' => input($_GET, 'q'), 'status' => $status,
            'statuses' => $statuses, 'sort' => $sort, 'dir' => $dir,
        ]));
    }

    public function show(string $number): Response
    {
        $order = $this->api->order($number);
        $this->seo('Order ' . $order->orderNumber);
        return Response::html(View::render('orders/show', ['order' => $order, 'policies' => $this->policies($order)]));
    }

    public function policy(string $number): Response
    {
        $order = $this->api->order($number);
        return new Response(200, View::partial('cancel_policy', ['policies' => $this->policies($order)]), ['Content-Type' => 'text/html; charset=utf-8', 'X-Robots-Tag' => 'noindex']);
    }

    public function cancel(string $number): Response
    {
        Csrf::verify();
        $reason = input($_POST, 'reason');
        try {
            $this->api->cancel($number, $reason !== '' ? $reason : null);
        } catch (ApiException $e) {
            if ($e->status !== 409) {
                throw $e;
            }
            Log::warning('Order could not be cancelled', ['order' => $number, 'api' => $e->getMessage()]);
            $order = $this->api->order($number);
            $this->seo('Order ' . $order->orderNumber);
            return Response::html(View::render('orders/show', ['order' => $order, 'cancelError' => $e->getMessage(), 'policies' => $this->policies($order)]), 409);
        }
        if (input($_POST, 'from') === 'list') {
            return Response::redirect('/orders');
        }
        return Response::redirect('/orders/' . rawurlencode($number));
    }

    public function voucher(string $number): Response
    {
        $pdf = ($_GET['format'] ?? '') === 'pdf';
        $result = $this->api->voucher($number, $pdf);
        return new Response(200, $result['body'], ['Content-Type' => $result['contentType'] ?: ($pdf ? 'application/pdf' : 'text/html; charset=utf-8'), 'X-Robots-Tag' => 'noindex']);
    }

    private function policies(Order $order): array
    {
        $offerIds = array_filter(array_column($order->lines, 'offerId'));
        $productIds = array_values(array_unique(array_filter(array_merge([$order->productId], array_column($order->items, 'productId')))));
        $out = [];
        foreach ($productIds as $productId) {
            try {
                $product = $this->api->product($productId);
                $offers = $offerIds !== [] && $productId === $order->productId
                    ? array_values(array_filter($product->offers, static fn($o) => in_array($o->offerId, $offerIds, true)))
                    : $product->offers;
                $out[] = ['productId' => $productId, 'name' => $product->name, 'offers' => $offers, 'error' => null];
            } catch (ApiException $e) {
                $out[] = ['productId' => $productId, 'name' => '', 'offers' => [], 'error' => $e->getMessage()];
            }
        }
        return $out;
    }

    private function seo(string $title): void
    {
        $seo = Seo::current();
        $seo->title = $title;
        $seo->noindex = true;
    }
}
