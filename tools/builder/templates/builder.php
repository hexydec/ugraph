<!DOCTYPE html>
<html>
	<head>
		<title>uGraph Builder</title>
		<style>
			body {
				font-family: Segoe UI, Verdana, Arial, Helvetica, sans-serif;
			}
		</style>
	</head>
	<body>
		<h1>uGraph Builder</h1>
		<h3>Load Config</h3>
		<form action="" method="post" accept-charset="<?= mb_internal_encoding(); ?>" enctype="multipart/form-data">
			<input type="file" name="file" value="" />
			<input type="submit" value="Load" />
		</form>
		<h3>Create New</h3>
		<form action="" method="post" accept-charset="<?= mb_internal_encoding(); ?>">
			<label for="source">Source Data (JSON)</label>
			<textarea name="source" id="source" style="width:100%; height: 20vh;"><?= $source ? htmlspecialchars(json_encode($source)) : ''; ?></textarea>
			<label for="axes">No. of Axes</label>
			<input type="number" name="axes" id="axes" value="<?= htmlspecialchars($axes); ?>" />
			<?php if ($source) { ?>
				<h3>Chart Config</h3>
				<label for="type">Type</labels>
				<fieldset id="type">
					<?php foreach (['line' => 'Line', 'bar' => 'Bar', 'radar' => 'Radar', 'pie' => 'Pie'] AS $value => $name) { ?>
						<label><input type="radio" name="type" value="<?= $value; ?>"<?= ($config['type'] ?? 'line') === $value ? ' checked="checked"' : '' ?> /><?= $name; ?></label>
					<?php } ?>
				</fieldset>
				<label for="labels">Labels</labels>
				<select name="labels" id="labels">
					<option value="">-- Select Label Field --</option>
					<?php foreach ($source[0] AS $key => $item) {
						if (is_string($item) && !is_numeric($item)) { ?>
							<option value="<?= htmlspecialchars($key); ?>"<?= ($config['labels']['field'] ?? null) == $key ? ' selected="selected"' : ''; ?>><?= htmlspecialchars($key); ?></option>
						<?php }
					} ?>
				</select>
				<h3>Axes Config</h3>
				<table>
					<thead>
						<tr>
							<th>Axis</th>
							<th>Title</th>
							<th>Position</th>
							<th>Grid</th>
							<th>Min</th>
							<th>Max</th>
							<th>Step</th>
						</tr>
					</thead>
					<tbody>
						<?php for ($i = 1; $i <= $axes; $i++) { ?>
							<tr>
								<td><?= $i; ?></td>
								<td><input type="input" name="axis[<?= $i; ?>][title]" value="<?= htmlspecialchars($config['axes'][$i]['title'] ?? ''); ?>" /></td>
								<td>
									<select name="axis[<?= $i; ?>][position]">
										<option value="left"<?= ($config['axes'][$i]['position'] ?? '') == 'left' ? ' selected="selected"' : ''; ?>>Left</option>
										<option value="right"<?= ($config['axes'][$i]['position'] ?? '') == 'right' ? ' selected="selected"' : ''; ?>>Right</option>
									</select>
								</td>
								<td style="text-align:center;">
									<input type="checkbox" name="axis[<?= $i; ?>][grid]" value="1"<?= ($config['axes'][$i]['grid']['display'] ?? false) ? ' checked="checked"' : ''; ?> />
								</td>
								<td><input type="number" name="axis[<?= $i; ?>][min]" value="<?= htmlspecialchars($config['axes'][$i]['min'] ?? ''); ?>" /></td>
								<td><input type="number" name="axis[<?= $i; ?>][max]" value="<?= htmlspecialchars($config['axes'][$i]['max'] ?? ''); ?>" /></td>
								<td><input type="number" name="axis[<?= $i; ?>][steps]" value="<?= htmlspecialchars($config['axes'][$i]['steps'] ?? ''); ?>" /></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
				<h3>Data Mapping</h3>
				<table>
					<thead>
						<tr>
							<th>Field</th>
							<th>Title</th>
							<th>Axis</th>
							<th>Color</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($source[0] AS $key => $item) {
							if (is_numeric($item)) { ?>
								<tr>
									<td>
										<input type="checkbox" name="datasets[<?= htmlspecialchars($key); ?>][active]" value="1"<?= in_array($key, array_keys($config['datasets'] ?? [])) ? ' checked="checked"' : ''; ?> />
										<?= htmlspecialchars($key); ?>
									</td>
									<td>
										<input type="input" name="datasets[<?= htmlspecialchars($key); ?>][title]" value="<?= htmlspecialchars($config['datasets'][$key]['title'] ?? ''); ?>" />
									</td>
									<td>
										<select name="datasets[<?= htmlspecialchars($key); ?>][axis]">
											<?php for ($i = 1; $i <= $axes; $i++) { ?>
												<option value="<?= $i; ?>"<?= ($config['datasets'][$key]['axis'] ?? -1) == $i ? ' selected="selected"' : '' ?>>Axis <?= $i; ?></option>
											<?php } ?>
										</select>
									</td>
									<td>
										<input type="input" name="datasets[<?= htmlspecialchars($key); ?>][color]" value="<?= htmlspecialchars($config['datasets'][$key]['color'] ?? ''); ?>" />
									</td>
								</tr>
							<?php }
						} ?>
					</tbody>
				</table>
				<button type="submit" name="action" value="save">Save Config</button>
			<?php } ?>
			<input type="submit" value="<?= $source ? 'Build' : 'Configure'; ?>" />
		</form>
		<?php if ($error) { ?>
			<p style="padding:5px 10px;background:red;color:#fff;"><?= htmlspecialchars($error); ?></p>
		<?php } ?>
		<?= $graph; ?>
	</body>
</html>
