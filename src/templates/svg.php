<svg viewBox="0 0 <?= htmlspecialchars($width); ?> <?= htmlspecialchars($height); ?>" xmlns="http://www.w3.org/2000/svg">
	<defs>
		<?= implode("\n\t\t", $defs); ?>
	</defs>
	<?= $chart; ?>
</svg>
