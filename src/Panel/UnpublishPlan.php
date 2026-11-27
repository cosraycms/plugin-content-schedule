<?php

declare(strict_types=1);

namespace Cosray\ContentSchedule\Panel;

use Cosray\ContentSchedule\Action;
use Override;

/** The publish menu's entry that plans to take the node offline. */
final class UnpublishPlan extends PlanOption
{
	#[Override]
	protected function action(): Action
	{
		return Action::Unpublish;
	}
}
