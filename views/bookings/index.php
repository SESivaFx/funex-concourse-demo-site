<div class="container page-head">
    <h1>My bookings</h1>
    <p class="muted">Tickets booked in this browser session. They are no longer listed here after the session ends.</p>
</div>
<div class="container">
<?php if ($rows === []): ?>
    <p>No tickets have been booked in this session.</p>
    <p><a class="btn btn-primary" href="/attractions">Browse attractions</a></p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Ticket</th><th>Order</th><th>Status</th><th>Visit</th><th>Qty</th><th>Total</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): $order = $row['order']; $record = $row['record']; ?>
                <?php $status = $order?->status ?? ($record['status'] ?? ''); ?>
                <tr>
                    <td><?= e($row['name']) ?><?php if ($row['error'] !== null): ?><div class="error small" role="alert">Details are not available: <?= e($row['error']) ?></div><?php endif; ?></td>
                    <td><?= e($row['number']) ?></td>
                    <td><?php if ($status !== ''): ?><span class="badge badge-<?= e($status) ?>"><?= e($status) ?></span><?php endif; ?></td>
                    <td><?= e($order?->eventDate ? substr($order->eventDate, 0, 10) : '') ?></td>
                    <td><?= e($order?->quantity) ?></td>
                    <td><?= e($order ? money($order->priceTotal, $order->currency) : '') ?></td>
                    <td>
                        <?php if ($record !== null): $base = '/pay/result/' . rawurlencode($record['id']); ?>
                            <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>">Booking status</a>
                            <?php if ($record['status'] === 'booked' && !$order?->isCancelled()): $q = isset($record['items']) ? '?order=' . rawurlencode($row['number']) : ''; ?>
                                <a class="btn btn-primary btn-sm" href="<?= e($base . '/voucher' . $q) ?>" target="_blank" rel="noopener">View tickets</a>
                                <a class="btn btn-ghost btn-sm" href="<?= e($base . '/voucher' . ($q === '' ? '?' : $q . '&') . 'format=pdf') ?>">Download PDF</a>
                            <?php endif; ?>
                        <?php elseif ($order !== null && !$order->isCancelled()): $base = '/my-bookings/' . rawurlencode($row['number']) . '/voucher'; ?>
                            <a class="btn btn-primary btn-sm" href="<?= e($base) ?>" target="_blank" rel="noopener">View tickets</a>
                            <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>?format=pdf">Download PDF</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
