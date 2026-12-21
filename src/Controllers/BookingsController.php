<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Api\ApiException;
use App\Payments\Gateway;
use App\Services\Bookings;
use App\Services\Concourse;
use App\Support\Config;
use App\Support\Log;
use App\Support\NotFoundException;
use App\Support\Response;
use App\Support\Seo;
use App\Support\View;

final class BookingsController
{
    private const PAID = ['paid', 'booked', 'booking_retry', 'booking_failed'];

    public function __construct(private Concourse $api, private Gateway $gateway)
    {
    }

    public function index(): Response
    {
        $rows = [];
        foreach (array_reverse(Bookings::items()) as $entry) {
            if ($entry['ref'] === null) {
                $rows[] = $this->row($entry['orderNumber'], null, null);
                continue;
            }
            $record = $this->gateway->pending()->get($entry['ref']);
            if ($record === null) {
                Log::warning('Payment record in session was not found', ['ref' => $entry['ref']]);
                continue;
            }
            if (!in_array($record['status'], self::PAID, true)) {
                continue;
            }
            foreach ($record['items'] ?? [$record] as $item) {
                $rows[] = $this->row($item['orderNumber'] ?? null, $item['productName'], $record);
            }
        }
        $seo = Seo::current();
        $seo->title = 'My bookings | ' . Config::string('site.name');
        $seo->noindex = true;
        return Response::html(View::render('bookings/index', ['rows' => $rows]));
    }

    public function voucher(string $number): Response
    {
        if (!Bookings::hasOrder($number)) {
            throw new NotFoundException('That order was not booked in this session.');
        }
        $pdf = ($_GET['format'] ?? '') === 'pdf';
        $result = $this->api->voucher($number, $pdf);
        return new Response(200, $result['body'], ['Content-Type' => $result['contentType'] ?: ($pdf ? 'application/pdf' : 'text/html; charset=utf-8'), 'X-Robots-Tag' => 'noindex']);
    }

    private function row(?string $number, ?string $productName, ?array $record): array
    {
        $row = ['number' => $number, 'name' => $productName, 'record' => $record, 'order' => null, 'error' => null];
        if ($number === null) {
            return $row;
        }
        try {
            $row['order'] = $this->api->order($number);
            $row['name'] ??= $this->api->product($row['order']->productId)->name;
        } catch (ApiException $e) {
            Log::exception($e, 'Could not load booked order ' . $number);
            $row['error'] = $e->getMessage();
        }
        return $row;
    }
}
