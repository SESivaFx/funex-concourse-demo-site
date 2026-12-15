<?php echo App\Support\View::partial('admin_nav'); ?>
<div class="container page-head">
    <h1>Orders</h1>
    <p class="muted"><?= e(count($orders)) ?> orders returned by the API for this key.</p>
</div>
<div class="container">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>Status</th><th>Ordered</th><th>Visit</th><th>Qty</th><th>Total</th><th>Guest</th><th>Ref</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a href="/orders/<?= e(rawurlencode($o->orderNumber)) ?>"><?= e($o->orderNumber) ?></a></td>
                    <td><span class="badge badge-<?= e($o->status) ?>"><?= e($o->status) ?></span></td>
                    <td><?= e($o->orderDate ? substr($o->orderDate, 0, 10) : '') ?></td>
                    <td><?= e($o->eventDate ? substr($o->eventDate, 0, 10) : '') ?></td>
                    <td><?= e($o->quantity) ?></td>
                    <td><?= e(money($o->priceTotal, $o->currency)) ?></td>
                    <td><?= e($o->guestName) ?></td>
                    <td><?= e($o->partnerOrderRef) ?></td>
                    <td class="row-actions">
                        <button type="button" class="btn btn-ghost btn-sm" data-policy="/orders/<?= e(rawurlencode($o->orderNumber)) ?>/policy" data-order="<?= e($o->orderNumber) ?>">Policy</button>
                        <?php if ($o->canCancel()): ?>
                            <form action="/orders/<?= e(rawurlencode($o->orderNumber)) ?>/cancel" method="post" data-confirm="Cancel order <?= e($o->orderNumber) ?>?">
                                <?= App\Support\Csrf::field() ?>
                                <input type="hidden" name="from" value="list">
                                <button class="btn btn-danger btn-sm" type="submit">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<dialog id="policy-dialog" class="policy-dialog" aria-labelledby="policy-title">
    <div class="policy-head"><h2 id="policy-title">Cancellation policy</h2><button type="button" class="btn btn-ghost btn-sm" data-policy-close>Close</button></div>
    <div id="policy-body" aria-live="polite"></div>
</dialog>
