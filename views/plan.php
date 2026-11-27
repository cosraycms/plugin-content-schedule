<?php

declare(strict_types=1);

use function Cosray\escape;

// A dialog of the editor's publish menu: the time of a plan, worded by the
// state it meets, and the pending plan, which the dialog moves or removes.
// Receives: action, label, help, value, min, planned, form.

$action = (string) u($action);
$form = (string) u($form);
$planned = u($planned ?? null);
$id = "content-schedule-{$action}";
?>
<div class="cms-modal-body">
	<input type="hidden" name="action" value="<?= escape($action) ?>" form="<?= escape($form) ?>" />
	<div class="content-schedule-field">
		<label for="<?= escape($id) ?>"><?= escape((string) u($label)) ?></label>
		<input
			id="<?= escape($id) ?>"
			class="cms-input"
			type="datetime-local"
			name="due"
			value="<?= escape((string) u($value)) ?>"
			min="<?= escape((string) u($min)) ?>"
			aria-describedby="<?= escape($id) ?>-help"
			form="<?= escape($form) ?>"
			data-dialog-focus />
		<p class="content-schedule-help" id="<?= escape($id) ?>-help"><?= escape((string) u($help)) ?></p>
	</div>
	<?php if (is_string($planned)): ?>
		<p class="content-schedule-planned">
			<span><?= escape($planned) ?></span>
			<button
				type="submit"
				class="cms-button cms-button-secondary cms-button-small"
				name="do"
				value="cancel"
				form="<?= escape($form) ?>">
				<?= escape(__('content-schedule:remove')) ?>
			</button>
		</p>
	<?php endif ?>
</div>
<footer class="cms-modal-footer">
	<button type="button" class="cms-button cms-button-secondary" data-dialog-close><?= escape(__('content-schedule:cancel')) ?></button>
	<button type="submit" class="cms-button cms-button-primary" form="<?= escape($form) ?>"><?= escape(__('content-schedule:plan')) ?></button>
</footer>
