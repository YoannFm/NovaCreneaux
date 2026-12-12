<?php

namespace Tests\Feature\Plugins;

use App\Models\TipVote;
use App\Plugins\PluginTips;
use App\Plugins\TipVotes;
use App\Support\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Votes des comptes sur les astuces, rangés dans la table centrale `tip_votes` (App\Plugins\TipVotes). */
class TipVotesTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private TipVotes $votes;

    protected function setUp(): void
    {
        parent::setUp();
        $tips = app(PluginTips::class);
        $tips->add('demo', 'accueil', PluginTips::HOME, 'Astuce accueil', null, null, null);
        $tips->add('demo', 'perso', PluginTips::ADMIN, 'Astuce personnel', null, null, null);
        $tips->add('demo', 'ressources', PluginTips::HOME, 'Astuce ressources', null, Permission::RESOURCES, null);
        $this->votes = app(TipVotes::class);
    }

    public function test_a_user_votes_and_the_vote_is_recorded(): void
    {
        $user = $this->student();

        $this->assertTrue($this->votes->record($user, 'demo.accueil', TipVote::UP));

        $this->assertSame(['up' => 1, 'down' => 0], $this->votes->counts(['demo.accueil'])['demo.accueil']);
        $this->assertSame(['demo.accueil' => TipVote::UP], $this->votes->userVotes($user, ['demo.accueil']));
    }

    public function test_a_second_vote_replaces_the_first(): void
    {
        $user = $this->student();
        $this->votes->record($user, 'demo.accueil', TipVote::UP);
        $this->votes->record($user, 'demo.accueil', TipVote::DOWN);

        $this->assertSame(1, TipVote::where('user_id', $user->id)->count());
        $this->assertSame(['up' => 0, 'down' => 1], $this->votes->counts(['demo.accueil'])['demo.accueil']);
    }

    public function test_a_vote_can_be_cleared(): void
    {
        $user = $this->student();
        $this->votes->record($user, 'demo.accueil', TipVote::UP);

        $this->votes->clear($user, 'demo.accueil');

        $this->assertSame(['up' => 0, 'down' => 0], $this->votes->counts(['demo.accueil'])['demo.accueil']);
        $this->assertSame([], $this->votes->userVotes($user, ['demo.accueil']));
    }

    public function test_an_unknown_tip_cannot_be_voted(): void
    {
        $this->assertFalse($this->votes->record($this->student(), 'demo.inconnue', TipVote::UP));
        $this->assertSame(0, TipVote::count());
    }

    public function test_a_display_extension_can_authorize_votes_on_its_own_tips(): void
    {
        // Une astuce hors registre : une extension d'affichage autorise « demo.perso-5 », refuse « demo.perso-9 »
        app(PluginTips::class)->authorizeVotesWith(
            fn ($user, string $key) => str_starts_with($key, 'demo.perso-') ? $key === 'demo.perso-5' : null,
        );

        $this->assertTrue($this->votes->record($this->student(), 'demo.perso-5', TipVote::UP));
        $this->assertFalse($this->votes->record($this->student(), 'demo.perso-9', TipVote::UP));
        // Une cle qu'aucune autorisation ne reconnait reste refusee
        $this->assertFalse($this->votes->record($this->student(), 'autre.cle', TipVote::UP));
        $this->assertSame(1, TipVote::count());
    }

    public function test_an_invalid_value_is_refused(): void
    {
        $this->assertFalse($this->votes->record($this->student(), 'demo.accueil', 0));
        $this->assertFalse($this->votes->record($this->student(), 'demo.accueil', 2));
        $this->assertSame(0, TipVote::count());
    }

    public function test_a_student_cannot_vote_on_a_staff_tip(): void
    {
        $this->assertFalse($this->votes->record($this->student(), 'demo.perso', TipVote::UP));
        $this->assertTrue($this->votes->record($this->admin(), 'demo.perso', TipVote::UP));
    }

    public function test_a_permission_gated_tip_follows_its_permission(): void
    {
        $this->assertFalse($this->votes->record($this->student(), 'demo.ressources', TipVote::UP));
        $this->assertTrue($this->votes->record($this->staff([Permission::RESOURCES]), 'demo.ressources', TipVote::UP));
    }

    public function test_counts_aggregate_several_accounts_and_default_to_zero(): void
    {
        $this->votes->record($this->student(), 'demo.accueil', TipVote::UP);
        $this->votes->record($this->student(), 'demo.accueil', TipVote::UP);
        $this->votes->record($this->student(), 'demo.accueil', TipVote::DOWN);

        $counts = $this->votes->counts(['demo.accueil', 'demo.ressources']);
        $this->assertSame(['up' => 2, 'down' => 1], $counts['demo.accueil']);
        $this->assertSame(['up' => 0, 'down' => 0], $counts['demo.ressources']);
    }

    public function test_user_votes_only_returns_voted_keys(): void
    {
        $user = $this->student();
        $this->votes->record($user, 'demo.accueil', TipVote::DOWN);

        $this->assertSame(['demo.accueil' => TipVote::DOWN], $this->votes->userVotes($user, ['demo.accueil', 'demo.ressources']));
    }

    public function test_deleting_a_user_removes_their_votes(): void
    {
        $user = $this->student();
        $this->votes->record($user, 'demo.accueil', TipVote::UP);

        $user->delete();

        $this->assertSame(0, TipVote::count());
    }
}
