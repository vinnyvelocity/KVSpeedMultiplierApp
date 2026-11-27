<?php if (!empty($messages)): ?>
    <div class="flashes" role="status" aria-live="polite">
        <?php foreach ($messages as $message): ?>
            <?php $type = in_array($message['type'], ['success', 'error', 'info', 'warning'], true) ? $message['type'] : 'info'; ?>
            <div class="flash flash--<?= e($type) ?>">
                <span class="flash-icon"><?= icon($type === 'success' ? 'check' : ($type === 'error' ? 'alert' : 'info')) ?></span>
                <span class="flash-text"><?= e($message['message']) ?></span>
                <button type="button" class="flash-close" data-dismiss aria-label="Dismiss"><?= icon('close') ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
