<?php

declare(strict_types=1);

namespace Cosray\ContentSchedule\Tests\Integration;

use Cosray\Actor;
use Cosray\ContentSchedule\Action;
use Cosray\ContentSchedule\Tests\Fixtures\Note;
use Cosray\ContentSchedule\Tests\Fixtures\Setting;
use Cosray\ContentSchedule\Tests\TestCase;
use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMXPath;
use Psr\Http\Message\ResponseInterface as Response;

/**
 * Planning in the node editor: the entries of the publish menu and their
 * dialogs, the line the plans add to the status, and what posting a
 * dialog does.
 *
 * @internal
 *
 * @coversNothing
 */
final class EditorTest extends TestCase
{
	private const string MENU = '//*[@id="editor-publish-menu"]';

	public function testAnOfflineNodeIsOfferedToPlanItsPublication(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('fresh', 'Fresh');

		$html = $this->html($this->get('/panel/node/fresh'));

		$this->assertSame(['Plan publishing…'], $this->entries($html));
		$this->assertSame('Online from', $this->label('publish', $html));
		$this->assertStringContainsString('The entry goes online, with every change saved by then.', $html);
		$this->assertSame(1, $this->found(
			$this->dialog('publish')
				. '/form[@id="cms-publish-form-content-schedule-publish" and @action="/panel/content-schedule/nodes/fresh"]'
				. '//input[@type="datetime-local" and @name="due" and @value=""]',
			$html,
		));
	}

	public function testAnOnlineNodeIsOfferedToPublishItsChangesAndToGoOffline(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('live', 'Live', published: true);

		$html = $this->html($this->get('/panel/node/live'));

		$this->assertSame(['Plan publishing…', 'Plan taking offline…'], $this->entries($html));
		$this->assertSame('Publish changes on', $this->label('publish', $html));
		$this->assertSame('Offline from', $this->label('unpublish', $html));
		$this->assertStringContainsString('Every change saved by then is published.', $html);
	}

	public function testATimeToComeBackAfterGoingOfflineGoesOnline(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('pause', 'Pause', published: true);
		$this->plans()->plan('pause', Action::Unpublish, $this->in(24), Actor::system());

		$this->assertSame('Online from', $this->label('publish', $this->html($this->get('/panel/node/pause'))));

		$this->plans()->plan('pause', Action::Publish, $this->in(12), Actor::system());

		$this->assertSame('Publish changes on', $this->label('publish', $this->html($this->get('/panel/node/pause'))));
	}

	public function testATypeWithoutARouteIsWordedAsAPageIs(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('setting', 'Setting', class: Setting::class);

		$this->assertSame('Online from', $this->label('publish', $this->html($this->get('/panel/node/setting'))));
	}

	public function testATypeWithoutTheAttributeHasNoSchedule(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('plain', 'Plain', class: Note::class);

		$html = $this->html($this->get('/panel/node/plain'));

		$this->assertSame(0, $this->found(self::MENU, $html));
		$this->assertStringNotContainsString('Planned:', $html);
		$this->assertSame(
			404,
			$this->plan('plain', ['action' => 'publish', 'due' => $this->input('+1 day')])->getStatusCode(),
		);
	}

	public function testPlanningKeepsThePlanAndOpensTheEditorAgain(): void
	{
		$editor = $this->user(roles: ['editor']);
		$this->actingAs($editor);
		$this->node('launch', 'Launch');
		$due = $this->input('+2 days');

		$response = $this->plan('launch', ['action' => 'publish', 'due' => $due]);

		$this->assertSame(200, $response->getStatusCode());
		$this->assertSame(
			'/panel/node/launch',
			json_decode($response->getHeaderLine('HX-Location'), true)['path'] ?? null,
		);
		$this->assertSame(1, $this->found(
			'//*[@data-toast="success"][contains(., "Planned")]',
			$this->html($response),
		));

		$plan = $this->plans()->of('launch')[Action::Publish->value];
		$this->assertSame($editor->id, $plan->planner);
		$this->assertSame($due, $plan->due->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i'));
	}

	public function testThePlansJoinTheStatusAndTheirDialogsNameWhoPlannedThem(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('window', 'Window', published: true);
		$this->plans()->plan('window', Action::Unpublish, $this->in(48), Actor::system());
		$this->plans()->plan('window', Action::Publish, $this->in(24), Actor::system());

		$html = $this->html($this->get('/panel/node/window'));

		$this->assertMatchesRegularExpression(
			'~<p class="cms-status-summary-note">Planned: changes get published on [^<]+ · goes offline on [^<]+</p>~',
			$html,
		);
		$this->assertSame(1, $this->found(
			$this->dialog('unpublish') . '//button[@name="do" and @value="cancel"]',
			$html,
		));
		$this->assertStringContainsString('Planned by ', $html);
	}

	public function testPlanningAgainMovesThePlanAndAnUnchangedTimeKeepsIt(): void
	{
		$first = $this->user(roles: ['editor']);
		$this->node('moved', 'Moved', published: true);
		$this->plans()->plan('moved', Action::Publish, new DateTimeImmutable('+2 days'), new Actor($first->id));
		$kept = $this->plans()->of('moved')[Action::Publish->value];
		$this->actingAs($this->user(roles: ['editor']));

		$unchanged = $this->plan('moved', ['action' => 'publish', 'due' => $this->shown($kept->due)]);

		// Sent back as it was shown, the plan keeps its time to the second and its planner.
		$this->assertEquals($kept->due, $this->plans()->of('moved')[Action::Publish->value]->due);
		$this->assertSame($first->id, $this->plans()->of('moved')[Action::Publish->value]->planner);
		$this->assertSame(0, $this->found('//*[@data-toast]', $this->html($unchanged)));

		$this->plan('moved', ['action' => 'publish', 'due' => $this->input('+3 days')]);

		$this->assertEqualsWithDelta(
			time() + (3 * 86400),
			$this->plans()->of('moved')[Action::Publish->value]->due->getTimestamp(),
			60,
		);
	}

	public function testRemovingCancelsThePlanOfTheDialog(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('removed', 'Removed', published: true);
		$this->plans()->plan('removed', Action::Publish, new DateTimeImmutable('+2 days'), Actor::system());
		$this->plans()->plan('removed', Action::Unpublish, new DateTimeImmutable('+3 days'), Actor::system());

		$response = $this->plan('removed', [
			'action' => 'unpublish',
			'do' => 'cancel',
			'due' => $this->input('+9 days'),
		]);

		$this->assertSame([Action::Publish->value], array_keys($this->plans()->of('removed')));
		$this->assertSame(1, $this->found(
			'//*[@data-toast="success"][contains(., "Plan removed")]',
			$this->html($response),
		));
		$this->assertNotSame('', $response->getHeaderLine('HX-Location'));
	}

	public function testAnOfflineNodeIsPlannedToGoOfflineOnlyAfterItGoesOnline(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('draft', 'Draft');
		$refused = '//*[@data-toast="error"][contains(., "The entry is offline by then: plan an earlier publication first.")]';

		$html = $this->html($this->get('/panel/node/draft'));
		$alone = $this->plan('draft', ['action' => 'unpublish', 'due' => $this->input('+2 days')]);

		$this->assertSame(0, $this->found($this->dialog('unpublish'), $html));
		$this->assertSame(1, $this->found($refused, $this->html($alone)));
		$this->assertSame('', $alone->getHeaderLine('HX-Location'));
		$this->assertSame([], $this->plans()->of('draft'));

		$this->plan('draft', ['action' => 'publish', 'due' => $this->input('+3 days')]);
		$late = $this->plan('draft', ['action' => 'unpublish', 'due' => $this->input('+2 days')]);
		$this->plan('draft', ['action' => 'unpublish', 'due' => $this->input('+4 days')]);

		$this->assertSame(1, $this->found($refused, $this->html($late)));
		$this->assertSame([Action::Publish->value, Action::Unpublish->value], array_keys($this->plans()->of('draft')));
	}

	public function testAnOfflineNodeKeepsItsTimeToGoOnlineWhileItIsPlannedToGoOffline(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('event', 'Event');
		$this->plans()->plan('event', Action::Publish, new DateTimeImmutable('+1 day'), Actor::system());
		$this->plans()->plan('event', Action::Unpublish, new DateTimeImmutable('+2 days'), Actor::system());

		$removed = $this->html($this->plan('event', ['action' => 'publish', 'do' => 'cancel']));

		$this->assertSame(1, $this->found('//*[@data-toast="error"]', $removed));
		$this->assertSame([Action::Publish->value, Action::Unpublish->value], array_keys($this->plans()->of('event')));
	}

	public function testBothTimesInOneMinuteAreRefused(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('both', 'Both', published: true);
		$this->plans()->plan('both', Action::Publish, new DateTimeImmutable('+2 days 30 seconds'), Actor::system());
		$planned = $this->plans()->of('both')[Action::Publish->value]->due;

		// The pending plan's seconds are not shown, and still fall in the minute.
		$html = $this->html($this->plan('both', ['action' => 'unpublish', 'due' => $this->shown($planned)]));

		$this->assertSame(1, $this->found(
			'//*[@data-toast="error"][contains(., "Publishing and taking offline need different times.")]',
			$html,
		));
		$this->assertSame([Action::Publish->value], array_keys($this->plans()->of('both')));
	}

	public function testATimeInThePastIsRefusedAndNothingIsSaved(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('past', 'Past', published: true);

		$response = $this->plan('past', ['action' => 'unpublish', 'due' => $this->input('-1 hour')]);

		$this->assertSame([], $this->plans()->of('past'));
		$this->assertSame(1, $this->found(
			'//*[@data-toast="error"][contains(., "Choose a time in the future.")]',
			$this->html($response),
		));
		// The dialog stays as the user filled it in.
		$this->assertSame('', $response->getHeaderLine('HX-Location'));
	}

	public function testWhatIsNoTimeIsRefused(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('nonsense', 'Nonsense');

		$html = $this->html($this->plan('nonsense', ['action' => 'publish', 'due' => 'tomorrow']));

		$this->assertSame([], $this->plans()->of('nonsense'));
		$this->assertSame(1, $this->found('//*[@data-toast="error"][contains(., "Enter a date and a time.")]', $html));
	}

	public function testADialogNamesItsAction(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('unnamed', 'Unnamed');

		$this->assertSame(400, $this->plan('unnamed', ['due' => $this->input('+1 day')])->getStatusCode());
	}

	public function testAUserWhoMayNotChangeTheNodeMayNotPlan(): void
	{
		$this->actingAs($this->user(roles: ['reader']));
		$this->node('guarded', 'Guarded');

		$response = $this->plan('guarded', ['action' => 'publish', 'due' => $this->input('+1 day')]);

		$this->assertSame(403, $response->getStatusCode());
		$this->assertSame([], $this->plans()->of('guarded'));
	}

	public function testTheMenuFollowsANodeThatWentOnlineByHand(): void
	{
		$this->actingAs($this->user(roles: ['editor']));
		$this->node('byhand', 'By hand');
		$this->plans()->plan('byhand', Action::Publish, new DateTimeImmutable('+2 days'), Actor::system());

		$html = $this->html($this->post(
			'/panel/node/byhand',
			['apply' => 'publish', '_complete' => '1'],
			['HX-Request' => 'true'],
		));

		$this->assertSame([], $this->plans()->of('byhand'));
		$this->assertSame('Publish changes on', $this->label('publish', $html));
		$this->assertSame(1, $this->found('//*[@id="editor-actions" and @hx-swap-oob="true"]', $html));
	}

	public function testTheHistoryNamesAPlansRunAsPlanned(): void
	{
		$editor = $this->user(roles: ['editor']);
		$this->actingAs($editor);
		$this->node('timed', 'Timed');
		$this->plans()->plan('timed', Action::Publish, $this->in(1), new Actor($editor->id));
		$this->due('timed', Action::Publish);
		$this->plans()->run();

		$html = $this->html($this->get('/panel/node/timed/history'));

		$this->assertStringContainsString('Published, planned', $html);
	}

	/** @param array<string, string> $form */
	private function plan(string $uid, array $form): Response
	{
		return $this->post("/panel/content-schedule/nodes/{$uid}", $form, ['HX-Request' => 'true']);
	}

	/** A time as a `datetime-local` input sends it; the test app's panel shows UTC. */
	private function input(string $when): string
	{
		return new DateTimeImmutable($when, new DateTimeZone('UTC'))->format('Y-m-d\TH:i');
	}

	private function shown(DateTimeImmutable $due): string
	{
		return $due->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i');
	}

	private function dialog(string $action): string
	{
		return "//dialog[@data-dialog=\"publish-option-content-schedule-{$action}\"]";
	}

	/** @return list<string> the entries of the publish menu that open a dialog */
	private function entries(string $html): array
	{
		$entries = [];

		foreach ($this->xpath($html)->query(self::MENU . '/button[@data-dialog-open]') ?: [] as $entry) {
			$entries[] = trim((string) preg_replace('/\s+/', ' ', (string) $entry->textContent));
		}

		return $entries;
	}

	private function label(string $action, string $html): string
	{
		return trim(
			(string) $this
				->xpath($html)
				->query($this->dialog($action) . '//label')
				?->item(0)
				?->textContent,
		);
	}

	private function found(string $expression, string $html): int
	{
		$nodes = $this->xpath($html)->query($expression);

		return $nodes === false ? 0 : $nodes->length;
	}

	private function xpath(string $html): DOMXPath
	{
		$document = new DOMDocument();
		// The panel's markup has elements libxml's HTML 4 parser does not know.
		$before = libxml_use_internal_errors(true);
		$document->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
		libxml_clear_errors();
		libxml_use_internal_errors($before);

		return new DOMXPath($document);
	}
}
