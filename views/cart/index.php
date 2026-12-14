<?php use App\Support\Csrf; use App\Support\Legal; ?>
<div class="container page-head"><h1>Your cart</h1></div>
<div class="container narrow">
<?php if ($rows === []): ?>
    <p>Your cart is empty.</p>
    <p><a class="btn btn-primary" href="/attractions">Browse attractions</a></p>
<?php else: ?>
    <?php foreach ($rows as $row): $item = $row['item']; ?>
        <section class="cart-item">
            <div class="cart-item-head">
                <div>
                    <h2><?= e($item['productName']) ?></h2>
                    <p class="muted"><?= e($item['attractionName']) ?><?php if ($item['visitDate'] !== ''): ?> | <?= e((new DateTimeImmutable($item['visitDate']))->format('l, j F Y')) ?><?php endif; ?></p>
                </div>
                <form method="post" action="/cart/remove/<?= e(rawurlencode($item['id'])) ?>">
                    <?= Csrf::field() ?>
                    <button class="btn btn-ghost" type="submit">Remove</button>
                </form>
            </div>
            <ul class="cart-lines">
                <?php foreach ($item['quantities'] as $offerId => $qty): ?>
                    <li><?= e($qty) ?> x <?= e($row['labels'][$offerId] ?? $offerId) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($row['error'] !== null): ?>
                <div class="notice error" role="alert"><?= e($row['error']) ?></div>
            <?php else: ?>
                <p><strong><?= e(money($row['amount'], $row['currency'])) ?></strong></p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <?php if ($currency !== null && !$blocked): ?><p class="cart-total"><span class="muted">Total</span> <strong><?= e(money($total, $currency)) ?></strong></p><?php endif; ?>

    <form method="post" action="/cart/checkout" class="booking" novalidate>
        <?= Csrf::field() ?>
        <h2>Guest details</h2>
        <div class="form-grid">
            <label>First name<input name="guest[first]" required value="<?= e($guest['first'] ?? '') ?>"></label>
            <label>Last name<input name="guest[last]" required value="<?= e($guest['last'] ?? '') ?>"></label>
            <label>Email<?= $paying ? ' *' : '' ?><input type="email" name="guest[email]"<?= $paying ? ' required' : '' ?> value="<?= e($guest['email'] ?? '') ?>"></label>
            <?php if ($paying): ?><label>Phone *<input type="tel" name="guest[phone]" required inputmode="tel" autocomplete="tel" value="<?= e($guest['phone'] ?? '') ?>"></label><?php endif; ?>
        </div>
        <?php $policies = Legal::available(); if ($policies): ?>
        <p class="agree"><label class="check"><input type="checkbox" name="agree" value="1" required> I agree to the <?php $n = 0; foreach ($policies as $slug => $title): ?><?= $n++ > 0 ? ', ' : '' ?><a href="/<?= e($slug) ?>" target="_blank" rel="noopener"><?= e(mb_strtolower($title)) ?></a><?php endforeach; ?>.</label></p>
        <?php endif; ?>
        <p>
            <button type="submit" class="btn btn-primary"<?= $blocked ? ' disabled' : '' ?>><?= $paying ? 'Pay and book' : 'Book now' ?></button>
            <a class="btn btn-ghost" href="/attractions">Add more tickets</a>
        </p>
        <?php if ($blocked): ?><p class="error small">Fix or remove the items marked above before checking out.</p><?php endif; ?>
    </form>
<?php endif; ?>
</div>
