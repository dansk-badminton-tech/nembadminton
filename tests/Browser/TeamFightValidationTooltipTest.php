<?php

namespace Tests\Browser;

use App\Models\SquadMember;
use App\Models\TeamRound;
use Database\Seeders\YouthTeamRoundSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Pages\LoginPage;
use Tests\Browser\Pages\TeamFightEditPage;
use Tests\DuskTestCase;

/**
 * The validation tooltip on a placed player lists the players they are
 * ranked above. Player names are shown exactly as they are stored.
 */
class TeamFightValidationTooltipTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected $seeder = 'TestingDataSeeder';

    public function test_player_names_in_the_validation_tooltip_are_shown_as_written(): void
    {
        $name = '<i>Hansen</i> & Søn';
        $teamRound = TeamRound::where('name', YouthTeamRoundSeeder::CONFLICT_ROUND)->sole();

        // Jakob Christensen is listed in Aske Groth Jensen's tooltip on this round.
        SquadMember::where('name', 'Jakob Christensen')
            ->whereHas('category.squad', fn ($squad) => $squad->where('team_round_id', $teamRound->id))
            ->update(['name' => $name]);

        $this->browse(function (Browser $browser) use ($teamRound, $name) {
            $browser->visit(new LoginPage)
                ->loginSPA('testing@gmail.com', 'Test1234')
                ->visit(new TeamFightEditPage($teamRound->clubhouse_id, $teamRound->id))
                ->waitForText('Holdene i holdrunden')
                ->waitForTextIn("[dusk='squad-1']", 'Mathilde Hay-Schmidt')
                ->assertAllValidationsOk();

            $browser->assertPlayerTooltipContains(0, '3. HS', 'Aske Groth Jensen', "Spiller for højt på holdet i kategorien: {$name}");
        });
    }
}
