<?php

declare(strict_types=1);

// The answer to a dialog of the publish menu: what happened, as a toast.
// Done, the editor opens again behind it. Receives: kind, message.

$message = u($message ?? null);

if (is_string($message) && $message !== '') {
	$this->include('component/toast', ['kind' => $kind, 'message' => $message]);
}
