<?php

declare(strict_types=1);

namespace Cosray\ContentSchedule\Panel;

use Cosray\ContentSchedule\Action;
use Override;

/** The publish menu's entry that plans to publish. */
final class PublishPlan extends PlanOption
{
	#[Override]
	protected function action(): Action
	{
		return Action::Publish;
	}
}
