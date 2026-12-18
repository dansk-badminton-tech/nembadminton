<?php

namespace App\GraphQL\Mutations;

use App\Models\Clubhouse;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

class CreateClubhouse
{
    /**
     * Creates a Clubhouse with the logged-in User as its only User and makes
     * it their primary Clubhouse.
     *
     * @param  array{name: string, email: string, clubs: array{connect?: array<int, string>}}  $args
     */
    public function resolve(mixed $rootValue, array $args, GraphQLContext $context): Clubhouse
    {
        /** @var User $user */
        $user = $context->user();

        return DB::transaction(function () use ($args, $user): Clubhouse {
            $clubhouse = Clubhouse::query()->create([
                'name' => $args['name'],
                'email' => $args['email'],
            ]);
            $clubhouse->clubs()->sync($args['clubs']['connect'] ?? []);
            $clubhouse->users()->attach($user);

            $user->clubhouse()->associate($clubhouse);
            $user->save();

            return $clubhouse;
        });
    }
}
