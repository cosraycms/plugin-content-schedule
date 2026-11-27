<?php

declare(strict_types=1);

namespace Cosray\ContentSchedule\Panel;

use Celema\Core\Exception\HttpBadRequest;
use Celema\Core\Exception\HttpForbidden;
use Celema\Core\Exception\HttpNotFound;
use Celema\Core\Factory\Factory;
use Celema\Core\Response;
use Cosray\Cms;
use Cosray\ContentSchedule\Action;
use Cosray\ContentSchedule\Plan;
use Cosray\ContentSchedule\Plans;
use Cosray\Context;
use Cosray\Controller\Panel\Panel;
use Cosray\Node\Types;
use Cosray\Node\Wrapper;
use Cosray\Security\NodeAccess;
use DateTimeImmutable;

/**
 * Where the dialogs of the publish menu post to. A user plans for the
 * nodes they may change.
 */
final class Planner extends Panel
{
	/**
	 * Plans the action the dialog names for its time, moves its pending plan
	 * there, or, with `do=cancel`, removes it. Done, the editor opens again,
	 * as the plan changes its status and its menu; refused, the dialog stays
	 * as the user filled it in and a toast says why.
	 *
	 * @return Response|array<string, mixed>
	 */
	public function plan(Context $context, Cms $cms, Factory $factory, string $uid): Response|array
	{
		$node = $cms->node->working($uid) ?? throw new HttpNotFound($this->request);
		$class = Wrapper::unwrap($node)::class;
		$types = $this->container->instance(Types::class);
		$plans = new Plans($context, $cms, $types);

		if (!$plans->schedules($class)) {
			throw new HttpNotFound($this->request);
		}

		$access = $this->container->instance(NodeAccess::class);

		if (!$this->permits($access->permission($class, NodeAccess::CHANGE))) {
			throw new HttpForbidden($this->request);
		}

		$form = $this->formData();
		$action = Action::tryFrom((string) ($form['action'] ?? '')) ?? throw new HttpBadRequest($this->request);
		$online = (bool) $node->meta->get('published');
		[$kind, $message] = ($form['do'] ?? null) === 'cancel'
			? $this->remove($plans, $uid, $action, $online)
			: $this->save($plans, $uid, $action, (string) ($form['due'] ?? ''), $online);

		if ($kind === 'error') {
			return ['kind' => $kind, 'message' => $message];
		}

		return $this->reloadEditor(
			$this->render($factory, 'content-schedule:planned', ['kind' => $kind, 'message' => $message], 200),
			$uid,
		);
	}

	/**
	 * Nothing is saved unless the time is a time in the future and the
	 * schedule it makes is one a node in its state can follow.
	 *
	 * @return array{string, ?string} the kind and the message of the toast
	 */
	private function save(Plans $plans, string $uid, Action $action, string $due, bool $online): array
	{
		$format = Format::of($this->request, $this->config);
		$pending = $plans->of($uid);
		$plan = $pending[$action->value] ?? null;
		$at = $format->parse($due);

		if ($at === null) {
			return ['error', __('content-schedule:invalid-time')];
		}

		// A pending plan sent back as it is stays as it is, the minute its input shows included.
		if ($plan !== null && $format->input($plan->due) === $format->input($at)) {
			return ['success', null];
		}

		if ($at <= new DateTimeImmutable()) {
			return ['error', __('content-schedule:past-time')];
		}

		$times = self::times($pending);
		$times[$action->value] = $at;
		$refusal = self::refusal($times, $online);

		if ($refusal !== null) {
			return ['error', $refusal];
		}

		$plans->plan($uid, $action, $at, $this->actor());

		return ['success', __('content-schedule:saved')];
	}

	/** @return array{string, ?string} the kind and the message of the toast */
	private function remove(Plans $plans, string $uid, Action $action, bool $online): array
	{
		$times = self::times($plans->of($uid));
		unset($times[$action->value]);
		$refusal = self::refusal($times, $online);

		if ($refusal !== null) {
			return ['error', $refusal];
		}

		return ['success', $plans->cancel($uid, $action) ? __('content-schedule:removed') : null];
	}

	/**
	 * Two times in one minute would run in no certain order. A node that is
	 * offline has nothing to take offline until a plan brings it online,
	 * which has to come first.
	 *
	 * @param array<string, DateTimeImmutable> $times the due times by action
	 */
	private static function refusal(array $times, bool $online): ?string
	{
		$publish = $times[Action::Publish->value] ?? null;
		$unpublish = $times[Action::Unpublish->value] ?? null;

		if (
			$publish !== null
			&& $unpublish !== null
			&& intdiv($publish->getTimestamp(), 60) === intdiv($unpublish->getTimestamp(), 60)
		) {
			return Labels::same();
		}

		if ($online || $unpublish === null || $publish !== null && $publish < $unpublish) {
			return null;
		}

		return Labels::alone();
	}

	/**
	 * @param array<string, Plan> $pending
	 * @return array<string, DateTimeImmutable>
	 */
	private static function times(array $pending): array
	{
		return array_map(static fn(Plan $plan): DateTimeImmutable => $plan->due, $pending);
	}
}
