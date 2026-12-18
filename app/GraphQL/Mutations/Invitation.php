<?php

namespace App\GraphQL\Mutations;

use App\Enums\Role;
use App\Models\Invitation as InvitationModel;
use App\Models\User;
use GraphQL\Error\UserError;
use GraphQL\Type\Definition\ResolveInfo;
use Illuminate\Support\Facades\Gate;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

class Invitation
{
    /**
     * @throws \Throwable
     */
    public function acceptInvitation($rootValue, array $args, GraphQLContext $context, ResolveInfo $resolveInfo)
    {
        $invitation = $this->findAnswerableInvitation($args['token']);

        // An invitation is for someone else; the inviter keeps the roles they have
        if ((int) $invitation->invited_by === (int) $context->user()->getAuthIdentifier()) {
            throw new UserError('Du kan ikke acceptere en invitation, du selv har sendt');
        }

        if (! $this->inviterCanGrantRole($invitation)) {
            throw new UserError('Invitationen er ikke længere gyldig');
        }

        $invitation->accept();
        $invitation->saveOrFail();

        $this->connectClubhouse($context->user(), $invitation);
        $this->assignRole($context->user(), $invitation);

        return $invitation;
    }

    public function declineInvitation($rootValue, array $args, GraphQLContext $context, ResolveInfo $resolveInfo)
    {
        $invitation = $this->findAnswerableInvitation($args['token']);
        $invitation->decline();
        $invitation->saveOrFail();

        return $invitation;
    }

    /**
     * A pending invitation that has not expired yet.
     */
    private function findAnswerableInvitation(string $token): InvitationModel
    {
        /** @var InvitationModel $invitation */
        $invitation = InvitationModel::query()->where('token', '=', $token)->where('status', '=', 'pending')->firstOrFail();

        if ($invitation->isExpired()) {
            throw new UserError('Invitationen er udløbet');
        }

        return $invitation;
    }

    /**
     * The inviter may still give the invitation's role in its Clubhouse. This also
     * catches invitations sent before invitations were limited to the inviter's roles.
     */
    private function inviterCanGrantRole(InvitationModel $invitation): bool
    {
        $inviter = $invitation->inviter;
        setPermissionsTeamId($invitation->clubhouse_id);
        $inviter->unsetRelation('roles');

        return Gate::forUser($inviter)->allows('create', [InvitationModel::class, ['role' => $invitation->role]]);
    }

    private function assignRole(User $user, InvitationModel $invitation): void
    {
        setPermissionsTeamId($user->clubhouse_id);
        $user->assignRole(Role::from($invitation->role));
        $user->primaryRole()->associate($user->roles->first());
        $user->save();
    }

    private function connectClubhouse(User $user, InvitationModel $invitation): void
    {
        $user->clubhouse()->associate($invitation->clubhouse);
        $user->clubhouses()->attach($invitation->clubhouse);
        $user->save();
    }
}
