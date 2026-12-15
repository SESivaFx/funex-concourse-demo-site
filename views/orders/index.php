<?php echo App\Support\View::partial('admin_nav'); ?>
<div class="container page-head">
    <h1>Orders</h1>
    <p class="muted">Showing <?= e(count($orders)) ?> of <?= e($total) ?> orders returned by the API for this key.</p>
</div>
<div class="container">
    <form class="order-filter" method="get" action="/orders" role="search">
        <label class="sr-only" for="o-q">Search orders</label>
        <input id="o-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search order, guest, email, reference">
        <label class="sr-only" for="o-status">Status</label>
        <select id="o-status" name="status">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= $s === $status ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select>
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <input type="hidden" name="dir" value="<?= e($dir) ?>">
        <button class="btn btn-primary btn-sm" type="submit">Search</button>
        <?php if ($q !== '' || $status !== ''): ?><a class="btn btn-ghost btn-sm" href="/orders?sort=<?= e($sort) ?>&amp;dir=<?= e($dir) ?>">Clear</a><?php endif; ?>
    </form>
    <?php if ($orders === []): ?><div class="notice" role="status">No orders match this search.</div><?php endif; ?>
    <div class="table-wrap">
        <table class="table table-orders">
            <thead><tr>
                <?php foreach (['order' => 'Order', 'status' => 'Status', 'ordered' => 'Ordered', 'visit' => 'Visit', 'qty' => 'Qty', 'total' => 'Total', 'guest' => 'Guest', 'ref' => 'Ref'] as $col => $label):
                    $active = $sort === $col;
                    $next = $active && $dir === 'asc' ? 'desc' : 'asc';
                    $href = '/orders?' . http_build_query(array_filter(['q' => $q, 'status' => $status, 'sort' => $col, 'dir' => $next], static fn($v) => $v !== '')); ?>
                    <th aria-sort="<?= $active ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a class="sort<?= $active ? ' is-active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?><?= $active ? ($dir === 'asc' ? ' &#9650;' : ' &#9660;') : '' ?></a></th>
                <?php endforeach; ?>
                <th>Actions</th>
            </tr></thead>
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
                        <details class="row-menu">
                            <summary aria-label="Actions for <?= e($o->orderNumber) ?>"><span class="dots" aria-hidden="true"></span></summary>
                            <div class="row-menu-panel">
                                <button type="button" data-policy="/orders/<?= e(rawurlencode($o->orderNumber)) ?>/policy" data-order="<?= e($o->orderNumber) ?>">Cancellation policy</button>
                                <?php if (!$o->isCancelled()): ?>
                                    <a href="/orders/<?= e(rawurlencode($o->orderNumber)) ?>/voucher" target="_blank" rel="noopener">View ticket</a>
                                <?php endif; ?>
                                <?php if ($o->canCancel()): ?>
                                    <form action="/orders/<?= e(rawurlencode($o->orderNumber)) ?>/cancel" method="post" data-confirm="Cancel order <?= e($o->orderNumber) ?>?">
                                        <?= App\Support\Csrf::field() ?>
                                        <input type="hidden" name="from" value="list">
                                        <button class="danger" type="submit">Cancel order</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </details>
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
