<?php

namespace App\Support\OldData;

use App\Enums\Locale;
use App\Enums\UserRole;
use App\Support\NameNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use stdClass;

/**
 * Copies users, branches and the lists that reports refer to.
 */
final readonly class PeopleAndBranches
{
    private const array SPELLINGS = ['TEORI MUSIK' => 'TEORI MUSIC', 'VOKAL' => 'VOCAL', 'SASOPHONE' => 'SAXOPHONE'];

    private const int MAX_CODE_LENGTH = 20;

    private const int MAX_NAME_LENGTH = 100;

    private const int MIN_PASSWORD_LENGTH = 8;

    public function __construct(private NewDatabase $new) {}

    /**
     * @return array<int, int> The new number of every old subject.
     */
    public function import(OldDatabase $old, ImportReport $report): array
    {
        $regions = $old->regions();
        $subRegions = $old->subRegions();
        $branches = $old->branches();
        $users = $old->users();

        $this->new->insert('regions', $this->codedRows($regions, 'region', $report));
        $this->new->insert('sub_regions', $this->codedRows($subRegions, 'sub-region', $report));
        $this->new->insert('users', $this->userRows($users, $report));
        $this->new->insert('branches', $this->branchRows($branches, $regions, $subRegions, $users, $report));
        $this->assignBranches($users, $branches, $report);

        $subjectIds = $this->importSubjects($old->subjects(), $report);
        $this->new->insert('education_levels', $this->educationLevelRows($old->educationLevels()));
        $this->new->continueNumbering('regions', 'sub_regions', 'users', 'branches', 'subjects', 'education_levels');

        $report->count('Users', $users->count());
        $report->count('Branches', $branches->count());

        return $subjectIds;
    }

    /**
     * @param  Collection<int, stdClass>  $records
     * @return list<array<string, mixed>>
     */
    private function codedRows(Collection $records, string $kind, ImportReport $report): array
    {
        $this->ensureUnique($records->mapWithKeys(fn (stdClass $record): array => [$record->id => trim($record->code)]), $kind);

        return array_values($records->map(fn (stdClass $record): array => [
            'id' => $record->id,
            'code' => $this->fitting($record->code, self::MAX_CODE_LENGTH, "code of {$kind} {$record->id}"),
            'name' => trim($record->name),
            'is_active' => $this->isActive($record, $kind, $report),
            ...$this->now(),
        ])->all());
    }

    /**
     * @param  Collection<int, stdClass>  $users
     * @return list<array<string, mixed>>
     */
    private function userRows(Collection $users, ImportReport $report): array
    {
        $password = Hash::make($this->startingPassword());
        $usernames = $this->usernames($users, $report);
        $emails = [];
        $rows = [];

        foreach ($users as $user) {
            $email = mb_strtolower(trim($user->email));

            if (isset($emails[$email])) {
                throw new OldDataException("The email address of user {$user->id} is also used by user {$emails[$email]}.");
            }

            $emails[$email] = $user->id;
            $rows[] = [
                'id' => $user->id,
                'name' => trim($user->name),
                'username' => $usernames[$user->id],
                'email' => $email,
                'email_verified_at' => $user->email_verified_at,
                'password' => $password,
                'role' => $this->role($user)->value,
                'is_active' => (bool) $user->is_active,
                'must_change_password' => true,
                'locale' => Locale::Indonesian->value,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ];
        }

        return $rows;
    }

    private function startingPassword(): string
    {
        $password = trim(config()->string('reports.old_data_password'));

        return mb_strlen($password) >= self::MIN_PASSWORD_LENGTH
            ? $password
            : throw new OldDataException('OLD_DATA_PASSWORD needs at least '.self::MIN_PASSWORD_LENGTH.' characters.');
    }

    /**
     * The new app writes usernames in small letters. When two become the same, the later user gets a number.
     *
     * @param  Collection<int, stdClass>  $users
     * @return array<int, string>
     */
    private function usernames(Collection $users, ImportReport $report): array
    {
        $wanted = $users->mapWithKeys(fn (stdClass $user): array => [$user->id => mb_strtolower(trim($user->username))])->all();
        $usernames = [];
        $report->count(
            'Usernames written in small letters, capitals still work when logging in',
            $users->filter(fn (stdClass $user): bool => $wanted[$user->id] !== $user->username)->count(),
        );

        foreach ($users as $user) {
            $username = $wanted[$user->id];

            for ($number = 2; in_array($username, $usernames, true); $number++) {
                $numbered = "{$wanted[$user->id]}-{$number}";
                $username = in_array($numbered, $wanted, true) ? $username : $numbered;
            }

            if ($username !== $wanted[$user->id]) {
                $report->list('Usernames that were used twice, tell these people', "{$user->username} (user {$user->id}) is now {$username}");
            }

            $usernames[$user->id] = $this->fitting($username, self::MAX_NAME_LENGTH, "username of user {$user->id}");
        }

        return $usernames;
    }

    private function role(stdClass $user): UserRole
    {
        return match ((int) $user->level_id) {
            1 => UserRole::Admin,
            2 => UserRole::Owner,
            3 => UserRole::Approver,
            4 => UserRole::BranchUser,
            default => throw new OldDataException("The role of user {$user->id} is unknown: {$user->level_id}."),
        };
    }

    /**
     * @param  Collection<int, stdClass>  $branches
     * @param  Collection<int, stdClass>  $regions
     * @param  Collection<int, stdClass>  $subRegions
     * @param  Collection<int, stdClass>  $users
     * @return list<array<string, mixed>>
     */
    private function branchRows(Collection $branches, Collection $regions, Collection $subRegions, Collection $users, ImportReport $report): array
    {
        $this->ensureUnique($branches->mapWithKeys(fn (stdClass $branch): array => [$branch->id => trim($branch->code)]), 'branch');
        $rows = [];

        foreach ($branches as $branch) {
            $code = $this->fitting($branch->code, self::MAX_CODE_LENGTH, "code of branch {$branch->id}");
            $this->ensureKnown($branch->region_id, $regions, "region of branch {$code}");
            $this->ensureKnown($branch->sub_region_id, $subRegions, "sub-region of branch {$code}");
            $this->ensureKnown($branch->owner_id, $users, "owner of branch {$code}");
            [$latitude, $longitude] = $this->position($branch);

            if ($latitude === null) {
                $report->list('Branches without a position', $code);
            }

            $rows[] = [
                'id' => $branch->id,
                'code' => $code,
                'name' => trim($branch->name ?? '') ?: $code,
                'region_id' => $branch->region_id,
                'sub_region_id' => $branch->sub_region_id,
                'owner_id' => $branch->owner_id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'is_active' => $this->isActive($branch, 'branch', $report),
                ...$this->now(),
            ];
        }

        return $rows;
    }

    /**
     * @return array{string|null, string|null}
     */
    private function position(stdClass $branch): array
    {
        $latitude = trim($branch->latitude ?? '');
        $longitude = trim($branch->longitude ?? '');
        $isUsable = is_numeric($latitude) && is_numeric($longitude)
            && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180
            && ((float) $latitude !== 0.0 || (float) $longitude !== 0.0);

        return $isUsable
            ? [number_format((float) $latitude, 7, '.', ''), number_format((float) $longitude, 7, '.', '')]
            : [null, null];
    }

    /**
     * @param  Collection<int, stdClass>  $users
     * @param  Collection<int, stdClass>  $branches
     */
    private function assignBranches(Collection $users, Collection $branches, ImportReport $report): void
    {
        foreach ($users as $user) {
            if ($this->role($user) !== UserRole::BranchUser) {
                continue;
            }

            if ($user->branch_id === null) {
                $report->list('Branch users without a branch, who see nothing yet', "{$user->username} (user {$user->id})");

                continue;
            }

            $this->ensureKnown($user->branch_id, $branches, "branch of user {$user->id}");
            DB::table('users')->where('id', $user->id)->update(['branch_id' => $user->branch_id]);
        }
    }

    /**
     * @param  Collection<int, stdClass>  $subjects
     * @return array<int, int>
     */
    private function importSubjects(Collection $subjects, ImportReport $report): array
    {
        $ids = [];
        $idsByName = [];
        $rows = [];

        foreach ($subjects as $subject) {
            $name = $this->fitting(NameNormalizer::normalize($subject->name), self::MAX_NAME_LENGTH, "name of subject {$subject->id}");

            $isActive = $this->isActive($subject, 'subject', $report);

            if (isset($idsByName[$name])) {
                $rows[$name]['is_active'] = $rows[$name]['is_active'] || $isActive;
                $report->list('Subjects that existed twice', "{$name} ({$subject->id}) joined {$idsByName[$name]}");
            } else {
                $idsByName[$name] = $subject->id;
                $rows[$name] = ['id' => $subject->id, 'name' => $name, 'is_active' => $isActive, ...$this->now()];
            }

            $ids[$subject->id] = $idsByName[$name];
        }

        $this->new->insert('subjects', array_values($rows));
        $this->new->insert('subject_aliases', $this->spellingRows($idsByName));

        return $ids;
    }

    /**
     * @param  array<string, int>  $idsByName
     * @return list<array<string, mixed>>
     */
    private function spellingRows(array $idsByName): array
    {
        $rows = [];

        foreach (self::SPELLINGS as $spelling => $name) {
            if (isset($idsByName[$name]) && ! isset($idsByName[$spelling])) {
                $rows[] = ['subject_id' => $idsByName[$name], 'name' => $spelling, ...$this->now()];
            }
        }

        return $rows;
    }

    /**
     * @param  Collection<int, stdClass>  $levels
     * @return list<array<string, mixed>>
     */
    private function educationLevelRows(Collection $levels): array
    {
        $this->ensureUnique($levels->mapWithKeys(fn (stdClass $level): array => [$level->id => NameNormalizer::normalize($level->name)]), 'education level');

        return array_values($levels->map(fn (stdClass $level): array => [
            'id' => $level->id,
            'name' => $this->fitting(NameNormalizer::normalize($level->name), self::MAX_NAME_LENGTH, "name of education level {$level->id}"),
            'color' => preg_match('/^#[0-9a-f]{6}$/iD', $level->color ?? '') === 1 ? $level->color : null,
            'sort_order' => $level->id,
            ...$this->now(),
        ])->all());
    }

    /**
     * Deleting a record in the old app only hid it, because reports still refer to it.
     */
    private function isActive(stdClass $record, string $kind, ImportReport $report): bool
    {
        if ($record->deleted_at !== null) {
            $report->list('Deleted in the old app, copied as inactive', "{$kind} {$record->id}");

            return false;
        }

        return (bool) $record->is_active;
    }

    /**
     * @param  Collection<int, string>  $names
     */
    private function ensureUnique(Collection $names, string $kind): void
    {
        foreach ($names->duplicates() as $id => $name) {
            throw new OldDataException("The code or name of {$kind} {$id} is used twice: {$name}.");
        }
    }

    /**
     * @param  Collection<int, stdClass>  $records
     */
    private function ensureKnown(int|string|null $id, Collection $records, string $what): void
    {
        if ($id !== null && ! $records->contains('id', $id)) {
            throw new OldDataException("The {$what} does not exist: {$id}.");
        }
    }

    private function fitting(string $text, int $length, string $what): string
    {
        $text = trim($text);

        return $text !== '' && mb_strlen($text) <= $length
            ? $text
            : throw new OldDataException("The {$what} is empty or longer than {$length} characters.");
    }

    /**
     * The old app did not store when these records were made.
     *
     * @return array{created_at: string, updated_at: string}
     */
    private function now(): array
    {
        return ['created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()];
    }
}
