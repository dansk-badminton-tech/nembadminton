<?php

namespace Tests\GraphQL;

use App\Models\Club;
use App\Models\Clubhouse;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MemberStatsTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    protected string $seeder = 'RolesAndPermissionsSeeder';

    private const MEMBER_STATS = /** @lang GraphQL */ '
        query($id: ID!) {
            memberStats(id: $id) { member { id name } single { points } }
        }
    ';

    private const MEMBERS_STATS = /** @lang GraphQL */ '
        query($ids: [ID!]!) {
            membersStats(ids: $ids) { member { id name } single { points } }
        }
    ';

    private const HIGHEST_POINT_GAIN = /** @lang GraphQL */ '
        query($clubhouseId: ID!) {
            highestPointGain(clubhouseId: $clubhouseId, category: HS, limit: 3, orderBy: DESC, vintages: [SEN]) {
                member { id }
                totalIncrease
            }
        }
    ';

    #[Test]
    public function member_stats_require_a_logged_in_user(): void
    {
        $member = $this->member();

        $this->graphQL(self::MEMBER_STATS, ['id' => $member->id])
            ->assertGraphQLErrorMessage('Unauthenticated.');
    }

    #[Test]
    public function a_logged_in_user_sees_member_stats(): void
    {
        $member = $this->member();
        $this->actingAs($this->userIn(Clubhouse::factory()->create()), 'api');

        $this->graphQL(self::MEMBER_STATS, ['id' => $member->id])
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.memberStats.member.name', 'Stats Player');
    }

    #[Test]
    public function bulk_member_stats_require_a_logged_in_user(): void
    {
        $member = $this->member();

        $this->graphQL(self::MEMBERS_STATS, ['ids' => [$member->id]])
            ->assertGraphQLErrorMessage('Unauthenticated.');
    }

    #[Test]
    public function a_logged_in_user_sees_bulk_member_stats(): void
    {
        $member = $this->member();
        $this->actingAs($this->userIn(Clubhouse::factory()->create()), 'api');

        $this->graphQL(self::MEMBERS_STATS, ['ids' => [$member->id]])
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.membersStats.0.member.name', 'Stats Player');
    }

    #[Test]
    public function highest_point_gain_requires_a_logged_in_user(): void
    {
        $clubhouse = Clubhouse::factory()->create();

        $this->graphQL(self::HIGHEST_POINT_GAIN, ['clubhouseId' => $clubhouse->id])
            ->assertGraphQLErrorMessage('Unauthenticated.');
    }

    #[Test]
    public function a_user_sees_highest_point_gain_for_their_own_clubhouse(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $clubhouse->clubs()->attach(Club::create([
            'name1'             => 'Test Club',
            'badmintonPlayerId' => 1234,
            'initialized'       => true,
        ]));
        $this->actingAs($this->userIn($clubhouse), 'api');

        $this->graphQL(self::HIGHEST_POINT_GAIN, ['clubhouseId' => $clubhouse->id])
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.highestPointGain', []);
    }

    #[Test]
    public function it_denies_highest_point_gain_for_another_clubhouse(): void
    {
        $ownClubhouse = Clubhouse::factory()->create();
        $otherClubhouse = Clubhouse::factory()->create();
        $this->actingAs($this->userIn($ownClubhouse), 'api');

        $this->graphQL(self::HIGHEST_POINT_GAIN, ['clubhouseId' => $otherClubhouse->id])
            ->assertGraphQLErrorMessage('This action is unauthorized.')
            ->assertJsonPath('data.highestPointGain', null);
    }

    private function member(): Member
    {
        return Member::create([
            'refId'             => '12345',
            'name'              => 'Stats Player',
            'gender'            => 'M',
            'inactive'          => false,
            'override_inactive' => 'AUTO',
        ]);
    }

    private function userIn(Clubhouse $clubhouse): User
    {
        return User::factory()->create([
            'clubhouse_id'    => $clubhouse->id,
            'primary_role_id' => null,
        ]);
    }
}
