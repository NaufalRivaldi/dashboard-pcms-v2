<?php

namespace App\Actions;

use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class SaveSubject
{
    /**
     * Save a subject and replace its other spellings. A renamed subject keeps its old name
     * as a spelling, so upload files with that name are still recognised.
     *
     * @param  list<string>  $aliases
     */
    public function handle(Subject $subject, string $name, bool $isActive, array $aliases): void
    {
        $previousName = $subject->name ?? $name;
        $aliases = array_values(array_diff(array_unique([...$aliases, $previousName]), [$name]));

        DB::transaction(function () use ($subject, $name, $isActive, $aliases): void {
            $subject->fill(['name' => $name, 'is_active' => $isActive])->save();

            $subject->aliases()->whereNotIn('name', $aliases)->delete();

            foreach ($aliases as $alias) {
                $subject->aliases()->firstOrCreate(['name' => $alias]);
            }
        });
    }
}
