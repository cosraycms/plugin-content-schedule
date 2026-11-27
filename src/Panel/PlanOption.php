<?php

declare(strict_types=1);

namespace Cosray\ContentSchedule\Panel;

use Cosray\Cms;
use Cosray\Config;
use Cosray\ContentSchedule\Action;
use Cosray\ContentSchedule\Plans;
use Cosray\Context;
use Cosray\Contract\PublishOption;
use Cosray\Node\Types;
use Cosray\Node\Wrapper;
use Cosray\Panel\Inspector\Section;
use DateTimeImmutable;
use Override;

/**
 * An entry of the editor's publish menu that plans an action: a dialog
 * with the time, worded by the state the plan meets, and the pending plan,
 * which it moves or removes.
 */
abstract class PlanOption implements PublishOption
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

	abstract protected function action(): Action;

	#[Override]
	public function option(Wrapper $node): ?Section
	{
		if (!$this->plans->schedules(Wrapper::unwrap($node)::class)) {
			return null;
		}

		$uid = $node->meta->uid;
		$action = $this->action();
		$published = (bool) $node->meta->get('published');
		$pending = $this->plans->of($uid);

		// A node that is offline has nothing to take offline until a plan brings it online.
		if ($action === Action::Unpublish && !$published && !isset($pending[Action::Publish->value])) {
			return null;
		}

		$plan = $pending[$action->value] ?? null;
		$format = Format::of($this->context->request, $this->config);
		[$label, $help] = Labels::field($action, Plans::onlineAt($published, $pending, $action, $plan?->due));

		return new Section(
			"content-schedule-{$action->value}",
			Labels::option($action),
			'content-schedule:plan',
			[
				'action' => $action->value,
				'label' => $label,
				'help' => $help,
				'value' => $plan === null ? '' : $format->input($plan->due),
				'min' => $format->input(new DateTimeImmutable()),
				'planned' => $plan === null
					? null
					: __('content-schedule:planned-by', [
						'name' => $plan->plannerName,
						'date' => $format->dateTime($plan->planned),
					]),
			],
			rtrim($this->config->panel->path, '/') . "/content-schedule/nodes/{$uid}",
		);
	}
}
