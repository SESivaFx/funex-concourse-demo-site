<?php use App\Support\Admin; use App\Support\Config; ?>
<div class="container page-head"><h1>Booking confirmed</h1></div>
<div class="container narrow">
<?php if ($numbers === []): ?>
    <p>There is no recent cart order in this session.</p>
<?php else: ?>
    <p>Your tickets are booked. Keep the order numbers below.</p>
    <ul>
        <?php foreach ($numbers as $number): ?>
            <li><strong><?= e($number) ?></strong><?php if (Config::bool('site.orders_enabled') && Admin::isLoggedIn()): ?> <a href="/orders/<?= e(rawurlencode($number)) ?>">View order</a><?php endif; ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<p><a class="btn btn-primary" href="/my-bookings">My bookings</a> <a class="btn btn-ghost" href="/attractions">Browse attractions</a></p>
</div>
