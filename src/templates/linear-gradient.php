<linearGradient id="<?= htmlspecialchars($id); ?>" x1="0" x2="0" y1="0" y2="1">
	<?php foreach ($colours AS $item) { ?>
		<stop stop-color="<?= htmlspecialchars($item['color']); ?>" offset="<?= htmlspecialchars($item['offset']); ?>"<?= array_key_exists('opacity', $item) ? ' stop-opacity="'.htmlspecialchars($item['opacity']).'"' : ''; ?>/>
	<?php } ?>
</linearGradient>
