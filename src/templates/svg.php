<svg<?php
foreach ($attr AS $key => $item) {
	echo ' '.htmlspecialchars($key).'="'.htmlspecialchars($item).'"';
} ?>>
	<defs>
		<?= implode("\n\t\t", $defs); ?>
	</defs>
	<?= $chart; ?>
</svg>
