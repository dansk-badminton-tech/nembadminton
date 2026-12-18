<?php

namespace App\GraphQL\Queries;

use App\Models\CancellationCollector;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;

class MembersCancellationSearch
{
    /**
     * Members of the clubs on the collector the sharing ID points to.
     * An unknown sharing ID finds no members.
     *
     * @param  array{sharingId: string, name?: string|null}  $args
     * @return Builder<Member>
     */
    public function __invoke(mixed $root, array $args): Builder
    {
        $collector = CancellationCollector::query()
            ->where('sharing_id', $args['sharingId'])
            ->first();

        if ($collector === null) {
            return Member::query()->whereRaw('1 = 0');
        }

        $clubIds = $collector->clubs()->pluck('clubs.id')->all();

        return Member::query()
            ->scopes(['clubs' => [$clubIds]])
            ->when($args['name'] ?? null, fn (Builder $query, string $name) => $query->where('name', 'like', '%'.$name.'%'))
            ->orderBy('name');
    }
}
