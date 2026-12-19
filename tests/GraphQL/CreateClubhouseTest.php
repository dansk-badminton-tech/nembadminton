<?php

namespace Tests\GraphQL;

use App\Enums\Role;
use App\Models\Club;
use App\Models\Clubhouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Creating a Clubhouse: the logged-in User becomes its only User.
 */
class CreateClubhouseTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    protected string $seeder = 'RolesAndPermissionsSeeder';

    private function createClubhouseMutation(array $input): TestResponse
    {
        return $this->graphQL(/** @lang GraphQL */ '
            mutation($input: CreateClubhouseInput!) {
                createClubhouse(input: $input) {
                    id
                    name
                    email
                    users { id }
                    clubs { id }
                }
            }
        ', ['input' => $input]);
    }

    #[Test]
    public function it_makes_the_creator_the_only_user_of_the_new_clubhouse(): void
    {
        $club = Club::query()->create(['id' => 10007, 'badmintonPlayerId' => 10007, 'name1' => 'Fixture Club']);
        $creator = User::factory()->create(['clubhouse_id' => null]);
        $this->actingAs($creator, 'api');

        $response = $this->createClubhouseMutation([
            'name' => 'Mit klubhus',
            'email' => 'klubhus@example.com',
            'clubs' => ['connect' => [(string) $club->id]],
        ]);

        $response->assertGraphQLErrorFree();
        $clubhouseId = $response->json('data.createClubhouse.id');
        $response->assertJsonPath('data.createClubhouse.users', [['id' => (string) $creator->id]]);
        $response->assertJsonPath('data.createClubhouse.clubs', [['id' => (string) $club->id]]);

        $creator->refresh();
        $this->assertSame((int) $clubhouseId, $creator->clubhouse_id);
        $this->assertSame([(int) $clubhouseId], $creator->clubhouses()->pluck('clubhouses.id')->all());
        setPermissionsTeamId($clubhouseId);
        $this->assertTrue($creator->hasRole(Role::CLUB_ADMIN->value));
    }

    #[Test]
    public function it_does_not_let_the_creator_attach_another_user(): void
    {
        $otherClubhouse = Clubhouse::factory()->create();
        $other = User::factory()->create(['clubhouse_id' => $otherClubhouse->id]);
        $other->clubhouses()->attach($otherClubhouse);
        $creator = User::factory()->create(['clubhouse_id' => null]);
        $this->actingAs($creator, 'api');

        $response = $this->createClubhouseMutation([
            'name' => 'Mit klubhus',
            'email' => 'klubhus@example.com',
            'user' => ['connect' => [(string) $creator->id, (string) $other->id]],
            'users' => ['connect' => [(string) $creator->id, (string) $other->id]],
            'clubs' => ['connect' => []],
        ]);

        $this->assertStringContainsString('Field "user" is not defined', $response->json('errors.0.message'));
        $this->assertSame(1, Clubhouse::query()->count());
        $other->refresh();
        $this->assertSame($otherClubhouse->id, $other->clubhouse_id);
        $this->assertSame([$otherClubhouse->id], $other->clubhouses()->pluck('clubhouses.id')->all());
    }
}
