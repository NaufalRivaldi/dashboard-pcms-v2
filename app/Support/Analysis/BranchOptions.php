<?php

namespace App\Support\Analysis;

use App\Enums\BranchGroup;
use App\Models\Branch;
use App\Models\Region;
use App\Models\SubRegion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The branches, regions and sub-regions a user may analyse. Everything that is not listed here is refused.
 *
 * @phpstan-type Option array{id: int, name: string}
 */
final class BranchOptions
{
    /** @var array<value-of<BranchGroup>, list<Option>>|null */
    private ?array $options = null;

    public function __construct(private readonly User $user) {}

    /**
     * @return array<value-of<BranchGroup>, list<Option>>
     */
    public function all(): array
    {
        return $this->options ??= [
            BranchGroup::Branch->value => array_values($this->branches()
                ->orderBy('code')
                ->get(['id', 'code', 'name'])
                ->map(fn (Branch $branch): array => ['id' => $branch->id, 'name' => "{$branch->code} - {$branch->name}"])
                ->all()),
            BranchGroup::Region->value => array_values(Region::query()
                ->whereIn('id', $this->branches()->select('region_id'))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Region $region): array => ['id' => $region->id, 'name' => $region->name])
                ->all()),
            BranchGroup::SubRegion->value => array_values(SubRegion::query()
                ->whereIn('id', $this->branches()->select('sub_region_id'))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (SubRegion $subRegion): array => ['id' => $subRegion->id, 'name' => $subRegion->name])
                ->all()),
        ];
    }

    /**
     * @return Option|null
     */
    public function find(BranchGroup $group, int $id): ?array
    {
        return array_find($this->all()[$group->value], fn (array $option): bool => $option['id'] === $id);
    }

    /**
     * @return Builder<Branch>
     */
    private function branches(): Builder
    {
        return Branch::query()->where('is_active', true)->visibleTo($this->user);
    }
}
