<?php

namespace Tests\GraphQL;

use App\Enums\Role;
use App\Models\Clubhouse;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    protected string $seeder = 'RolesAndPermissionsSeeder';

    private function userInClubhouse(Clubhouse $clubhouse, Role $role): User
    {
        $user = User::factory()->create(['clubhouse_id' => $clubhouse->id]);
        setPermissionsTeamId($clubhouse->id);
        $user->assignRole($role->value);
        $user->save();

        return $user->refresh();
    }

    private function invitationFor(Clubhouse $clubhouse, User $inviter, string $role = 'coach', string $inviteeEmail = 'invitee@example.com'): Invitation
    {
        return Invitation::query()->create([
            'clubhouse_id' => $clubhouse->id,
            'invited_by' => $inviter->id,
            'invitee_email' => $inviteeEmail,
            'role' => $role,
        ]);
    }

    private function deleteInvitationMutation(string $id): TestResponse
    {
        return $this->graphQL(/** @lang GraphQL */ '
            mutation($id: ID!) {
                deleteInvitation(id: $id) { id status }
            }
        ', ['id' => $id]);
    }

    #[Test]
    public function a_club_admin_can_delete_a_pending_invitation_in_their_clubhouse(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $admin = $this->userInClubhouse($clubhouse, Role::CLUB_ADMIN);
        $invitation = $this->invitationFor($clubhouse, $admin);

        $this->actingAs($admin, 'api');

        $this->deleteInvitationMutation((string) $invitation->id)
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.deleteInvitation.id', (string) $invitation->id);

        $this->assertDatabaseMissing('invitations', ['id' => $invitation->id]);
    }

    #[Test]
    public function a_club_admin_cannot_delete_another_clubhouses_invitation(): void
    {
        $ownClubhouse = Clubhouse::factory()->create();
        $otherClubhouse = Clubhouse::factory()->create();
        $admin = $this->userInClubhouse($ownClubhouse, Role::CLUB_ADMIN);
        $otherAdmin = $this->userInClubhouse($otherClubhouse, Role::CLUB_ADMIN);
        $invitation = $this->invitationFor($otherClubhouse, $otherAdmin);

        $this->actingAs($admin, 'api');

        $this->deleteInvitationMutation((string) $invitation->id)
            ->assertGraphQLErrorMessage('This action is unauthorized.');

        $this->assertDatabaseHas('invitations', ['id' => $invitation->id]);
    }

    #[Test]
    public function a_coach_cannot_delete_an_invitation(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $admin = $this->userInClubhouse($clubhouse, Role::CLUB_ADMIN);
        $coach = $this->userInClubhouse($clubhouse, Role::COACH);
        $invitation = $this->invitationFor($clubhouse, $admin);

        $this->actingAs($coach, 'api');

        $this->deleteInvitationMutation((string) $invitation->id)
            ->assertJsonPath('errors.0.message', fn ($message) => $message !== null);

        $this->assertDatabaseHas('invitations', ['id' => $invitation->id]);
    }

    #[Test]
    public function a_guest_cannot_accept_an_invitation(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $admin = $this->userInClubhouse($clubhouse, Role::CLUB_ADMIN);
        $invitation = $this->invitationFor($clubhouse, $admin, Role::CLUB_ADMIN->value);

        $this->graphQL(/** @lang GraphQL */ '
            mutation($token: ID!) {
                acceptInvitation(token: $token) { id status }
            }
        ', ['token' => $invitation->token])
            ->assertGraphQLErrorMessage('Unauthenticated.');

        $this->assertSame('pending', $invitation->refresh()->status);
    }

    private function inviteMutation(string $email, string $role): TestResponse
    {
        return $this->graphQL(/** @lang GraphQL */ '
            mutation($input: CreateInvitationInput!) {
                invite(input: $input) { id role status }
            }
        ', ['input' => ['email' => $email, 'role' => $role]]);
    }

    #[Test]
    public function a_coach_cannot_invite_a_club_admin(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $coach = $this->userInClubhouse($clubhouse, Role::COACH);

        $this->actingAs($coach, 'api');

        $this->inviteMutation('invitee@example.com', 'CLUB_ADMIN')
            ->assertGraphQLErrorMessage('This action is unauthorized.');

        $this->assertDatabaseMissing('invitations', ['invitee_email' => 'invitee@example.com']);
    }

    #[Test]
    public function a_coach_can_invite_a_coach_or_a_player(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $coach = $this->userInClubhouse($clubhouse, Role::COACH);

        $this->actingAs($coach, 'api');

        $this->inviteMutation('coach@example.com', 'COACH')
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.invite.role', 'coach');
        $this->inviteMutation('player@example.com', 'PLAYER')
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.invite.role', 'player');
    }

    #[Test]
    public function a_club_admin_can_invite_a_club_admin(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $admin = $this->userInClubhouse($clubhouse, Role::CLUB_ADMIN);

        $this->actingAs($admin, 'api');

        $this->inviteMutation('invitee@example.com', 'CLUB_ADMIN')
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.invite.role', 'club-admin');

        $this->assertDatabaseHas('invitations', [
            'invitee_email' => 'invitee@example.com',
            'clubhouse_id' => $clubhouse->id,
        ]);
    }

    #[Test]
    public function being_club_admin_in_another_clubhouse_does_not_let_a_coach_invite_a_club_admin(): void
    {
        $ownClubhouse = Clubhouse::factory()->create();
        $otherClubhouse = Clubhouse::factory()->create();
        $coach = $this->userInClubhouse($ownClubhouse, Role::COACH);
        setPermissionsTeamId($otherClubhouse->id);
        $coach->assignRole(Role::CLUB_ADMIN->value);
        $coach->clubhouses()->attach([$ownClubhouse->id, $otherClubhouse->id]);
        setPermissionsTeamId($ownClubhouse->id);
        $coach->unsetRelation('roles');

        $this->actingAs($coach, 'api');

        $this->inviteMutation('invitee@example.com', 'CLUB_ADMIN')
            ->assertGraphQLErrorMessage('This action is unauthorized.');

        $this->assertDatabaseMissing('invitations', ['invitee_email' => 'invitee@example.com']);
    }

    #[Test]
    public function a_user_cannot_accept_an_invitation_they_created(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $coach = $this->userInClubhouse($clubhouse, Role::COACH);
        // Sent to the coach's own email, before invitations were limited to the inviter's own roles
        $invitation = $this->invitationFor($clubhouse, $coach, Role::CLUB_ADMIN->value, $coach->email);

        $this->actingAs($coach, 'api');

        $this->graphQL(/** @lang GraphQL */ '
            mutation($token: ID!) {
                acceptInvitation(token: $token) { id status }
            }
        ', ['token' => $invitation->token])
            ->assertGraphQLErrorMessage('Du kan ikke acceptere en invitation, du selv har sendt');

        $this->assertSame('pending', $invitation->refresh()->status);
        setPermissionsTeamId($clubhouse->id);
        $this->assertSame([Role::COACH->value], $coach->refresh()->getRoleNames()->all());
    }

    #[Test]
    public function an_invitation_to_a_role_above_the_inviters_cannot_be_accepted(): void
    {
        $clubhouse = Clubhouse::factory()->create();
        $coach = $this->userInClubhouse($clubhouse, Role::COACH);
        // Made before invitations were limited to the inviter's own roles
        $invitation = $this->invitationFor($clubhouse, $coach, Role::CLUB_ADMIN->value);
        $invitee = User::factory()->create(['email' => 'invitee@example.com']);

        $this->actingAs($invitee, 'api');

        $this->graphQL(/** @lang GraphQL */ '
            mutation($token: ID!) {
                acceptInvitation(token: $token) { id status }
            }
        ', ['token' => $invitation->token])
            ->assertGraphQLErrorMessage('Invitationen er ikke længere gyldig');

        $this->assertSame('pending', $invitation->refresh()->status);
        $this->assertNull($invitee->refresh()->clubhouse_id);
    }
}
