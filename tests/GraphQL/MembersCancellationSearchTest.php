<?php

namespace Tests\GraphQL;

use App\Models\CancellationCollector;
use App\Models\Club;
use App\Models\Clubhouse;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MembersCancellationSearchTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    protected string $seeder = 'RolesAndPermissionsSeeder';

    private const QUERY = /** @lang GraphQL */ '
        query($sharingId: String!, $name: String) {
            membersCancellationSearch(sharingId: $sharingId, name: $name, first: 10) {
                data { id name refId }
            }
        }
    ';

    #[Test]
    public function it_finds_members_of_the_collectors_clubs_by_name(): void
    {
        $club = $this->createClub(20001);
        $collector = $this->createCollector([$club]);
        $anna = $this->createMember('Anna Andersen', 'ref-anna', $club);
        $this->createMember('Bo Berg', 'ref-bo', $club);

        $this->graphQL(self::QUERY, ['sharingId' => $collector->sharing_id, 'name' => 'anna'])
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.membersCancellationSearch.data', [
                ['id' => (string) $anna->id, 'name' => 'Anna Andersen', 'refId' => 'ref-anna'],
            ]);
    }

    #[Test]
    public function it_leaves_out_members_of_clubs_not_on_the_collector(): void
    {
        $club = $this->createClub(20001);
        $otherClub = $this->createClub(20002);
        $collector = $this->createCollector([$club]);
        $this->createMember('Anna Andersen', 'ref-anna', $club);
        $this->createMember('Bo Berg', 'ref-bo', $otherClub);

        $this->graphQL(self::QUERY, ['sharingId' => $collector->sharing_id])
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.membersCancellationSearch.data.*.refId', ['ref-anna']);
    }

    #[Test]
    public function it_returns_no_members_without_a_valid_sharing_id(): void
    {
        $club = $this->createClub(20001);
        $this->createCollector([$club]);
        $this->createMember('Anna Andersen', 'ref-anna', $club);

        $this->graphQL(self::QUERY, ['sharingId' => 'not-a-sharing-id'])
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.membersCancellationSearch.data', []);
    }

    #[Test]
    public function it_no_longer_accepts_club_ids(): void
    {
        $club = $this->createClub(20001);
        $this->createMember('Anna Andersen', 'ref-anna', $club);

        $this->graphQL(/** @lang GraphQL */ '
            query($clubIds: [Int!]!) {
                membersCancellationSearch(clubIds: $clubIds, first: 10) { data { id } }
            }
        ', ['clubIds' => [$club->id]])
            ->assertGraphQLErrorMessage('Unknown argument "clubIds" on field "membersCancellationSearch" of type "Query".');
    }

    #[Test]
    public function it_exposes_only_the_fields_needed_to_send_a_cancellation(): void
    {
        $club = $this->createClub(20001);
        $collector = $this->createCollector([$club]);
        $this->createMember('Anna Andersen', 'ref-anna', $club);

        $this->graphQL(/** @lang GraphQL */ '
            query($sharingId: String!) {
                membersCancellationSearch(sharingId: $sharingId, first: 10) { data { birthday } }
            }
        ', ['sharingId' => $collector->sharing_id])
            ->assertGraphQLErrorMessage('Cannot query field "birthday" on type "CancellationMember".');
    }

    /**
     * @param  array<int, Club>  $clubs
     */
    private function createCollector(array $clubs): CancellationCollector
    {
        $clubhouse = Clubhouse::factory()->create();
        $user = User::factory()->create(['clubhouse_id' => $clubhouse->id, 'primary_role_id' => null]);

        $collector = CancellationCollector::query()->create([
            'email' => 'afbud@example.com',
            'user_id' => $user->id,
            'clubhouse_id' => $clubhouse->id,
        ]);
        $collector->clubs()->attach(collect($clubs)->pluck('id'));

        return $collector;
    }

    private function createClub(int $id): Club
    {
        return Club::query()->create(['id' => $id, 'badmintonPlayerId' => $id, 'name1' => "Klub $id"]);
    }

    private function createMember(string $name, string $refId, Club $club): Member
    {
        $member = Member::query()->create([
            'name' => $name,
            'refId' => $refId,
            'gender' => 'M',
            'playable' => true,
        ]);
        $member->clubs()->attach($club->id);

        return $member;
    }
}
