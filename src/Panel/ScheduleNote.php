<?php

declare(strict_types=1);

namespace Cosray\ContentSchedule\Panel;

use Cosray\Cms;
use Cosray\Config;
use Cosray\ContentSchedule\Plans;
use Cosray\Context;
use Cosray\Contract\StatusNote;
use Cosray\Node\Types;
use Cosray\Node\Wrapper;
use Override;

/** What the pending plans of a node will do, in their order, as a line of its status. */
final class ScheduleNote implements StatusNote
{
	private readonly Plans $plans;

	public function __construct(
		private readonly Context $context,
		Cms $cms,
		Types $types,
		private readonly Config $config,
	) {
		$this->plans = new Plans($context, $cms, $types);
	}

	#[Override]
	public function note(Wrapper $node): ?string
	{
		if (!$this->plans->schedules(Wrapper::unwrap($node)::class)) {
			return null;
		}

		$pending = $this->plans->of($node->meta->uid);

		if ($pending === []) {
			return null;
		}

		$format = Format::of($this->context->request, $this->config);
		$published = (bool) $node->meta->get('published');
		$lines = [];

		foreach ($pending as $plan) {
			$lines[] = Labels::note(
				$plan->action,
				Plans::onlineAt($published, $pending, $plan->action, $plan->due),
				$format->dateTime($plan->due),
			);
		}

		return __('content-schedule:note', ['plans' => implode(' · ', $lines)]);
	}
}
