<?php

declare(strict_types=1);

namespace Cosray\ContentSchedule\Panel;

use Cosray\ContentSchedule\Action;
use Cosray\ContentSchedule\Plan;

/**
 * The labels that depend on a state or an action. A plan to publish is
 * worded by the state it meets: a node offline by then goes online, one
 * online by then has its changes published. Literal message ids, so the
 * translation tooling finds them.
 */
final class Labels
{
	/** The entry of the publish menu that plans the action, and the title of its dialog. */
	public static function option(Action $action): string
	{
		return match ($action) {
			Action::Publish => __('content-schedule:plan-publish'),
			Action::Unpublish => __('content-schedule:plan-unpublish'),
		};
	}

	/**
	 * What the time in the action's dialog stands for, and its help line.
	 *
	 * @return array{string, string}
	 */
	public static function field(Action $action, bool $online): array
	{
		return match (true) {
			$action === Action::Unpublish => [
				__('content-schedule:offline-from'),
				__('content-schedule:offline-from-help'),
			],
			$online => [
				__('content-schedule:publish-changes-from'),
				__('content-schedule:publish-changes-help'),
			],
			default => [
				__('content-schedule:online-from'),
				__('content-schedule:online-from-help'),
			],
		};
	}

	/** What a pending plan will do. */
	public static function pending(Action $action, bool $online): string
	{
		return match (true) {
			$action === Action::Unpublish => __('content-schedule:unpublish'),
			$online => __('content-schedule:publish-changes'),
			default => __('content-schedule:publish'),
		};
	}

	/** What a pending plan will do, at its time, as a line of the node's status. */
	public static function note(Action $action, bool $online, string $date): string
	{
		return match (true) {
			$action === Action::Unpublish => __('content-schedule:note-unpublish', ['date' => $date]),
			$online => __('content-schedule:note-publish-changes', ['date' => $date]),
			default => __('content-schedule:note-publish', ['date' => $date]),
		};
	}

	/** Why a node that is offline may not be planned to go offline without going online before. */
	public static function alone(): string
	{
		return __('content-schedule:offline-alone');
	}

	/** Why the two times of a node may not fall in the same minute. */
	public static function same(): string
	{
		return __('content-schedule:offline-same');
	}

	public static function state(string $state): string
	{
		return match ($state) {
			Plan::FAILED => __('content-schedule:state-failed'),
			Plan::DONE => __('content-schedule:state-done'),
			default => __('content-schedule:state-pending'),
		};
	}

	/** What the overview says when a state holds no plans. */
	public static function none(string $state): string
	{
		return match ($state) {
			Plan::FAILED => __('content-schedule:empty-failed'),
			Plan::DONE => __('content-schedule:empty-done'),
			default => __('content-schedule:empty-pending'),
		};
	}

	public static function action(?Action $action): string
	{
		return match ($action) {
			Action::Publish => __('content-schedule:action-publish'),
			Action::Unpublish => __('content-schedule:action-unpublish'),
			null => __('content-schedule:action-all'),
		};
	}

	/** The content rail's section and entry, which the panel translates. */
	public static function nav(): string
	{
		return __('content-schedule:nav') . __('content-schedule:nav-section');
	}

	/**
	 * How a node's history words a write a plan made. Cosray finds the
	 * message by the source's name, so nothing here calls this: it stays
	 * for the translation tooling, which would take the message for unused.
	 */
	public static function cause(): string
	{
		return __('content-schedule:history-cause');
	}
}
