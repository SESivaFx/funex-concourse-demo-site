<?php foreach ($policies as $policy): ?>
    <div class="policy">
        <?php if (count($policies) > 1 || $policy['name'] !== ''): ?><h4><?= e($policy['name'] !== '' ? $policy['name'] : $policy['productId']) ?></h4><?php endif; ?>
        <?php if ($policy['error'] !== null): ?>
            <div class="notice error" role="alert">The policy could not be loaded. <?= e($policy['error']) ?></div>
        <?php else: ?>
            <ul class="policy-list">
                <?php foreach ($policy['offers'] as $o): ?>
                    <li>
                        <strong><?= e($o->label) ?></strong>:
                        <?php if ($o->cancellable === true): ?><span class="badge badge-confirmed">Cancellable</span>
                        <?php elseif ($o->cancellable === false): ?><span class="badge badge-cancelled">Non-cancellable</span>
                        <?php else: ?><span class="muted">Cancellable: not provided</span><?php endif; ?>
                        <?php if ($o->cancellationTerms): ?><br><?= e($o->cancellationTerms) ?><?php endif; ?>
                        <?php if ($o->cutoffMinutes !== null): ?><br><span class="small muted">Cut-off: <?= e($o->cutoffMinutes) ?> minutes before the visit.</span><?php endif; ?>
                        <?php if (!$o->cancellationTerms && $o->cutoffMinutes === null && $o->cancellable === null): ?><br><span class="muted">The supplier did not provide cancellation terms.</span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
