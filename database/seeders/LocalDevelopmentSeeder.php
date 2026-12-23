<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\EducationLevel;
use App\Models\Region;
use App\Models\Subject;
use App\Models\SubjectAlias;
use App\Models\SubRegion;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class LocalDevelopmentSeeder extends Seeder
{
    private const array SUBJECTS = [
        'DRUM', 'KEYBOARD', 'PIANO POP', 'PIANO KLASIK', 'VOCAL', 'BIOLA', 'GITAR KLASIK', 'GITAR BASS', 'GITAR ELEKTRIK',
        'TEORI MUSIC', 'FLUTE', 'LITTLE MOZART', 'MUSIC DIGITAL', 'PERFORMANCE CLASS', 'SAXOPHONE', 'UKULELE', 'KELAS BAND',
        'ENSAMBLE BIOLA', 'EKSTRAKURIKULER', 'HOBY', 'CHOIR',
    ];

    private const array SPELLINGS = ['TEORI MUSIK' => 'TEORI MUSIC', 'VOKAL' => 'VOCAL', 'SASOPHONE' => 'SAXOPHONE'];

    /**
     * Seed one user per role and a few branches, all with the password "password".
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The local development seeder must not run in production.');
        }

        User::factory()->admin()->create($this->account('admin'));
        User::factory()->approver()->create($this->account('approver'));
        $owner = User::factory()->owner()->create($this->account('owner'));

        $jakarta = Region::factory()->create(['code' => 'JK', 'name' => 'Jakarta']);
        $westJava = Region::factory()->create(['code' => 'JB', 'name' => 'Jawa Barat']);
        $south = SubRegion::factory()->create(['code' => 'JKS', 'name' => 'Jakarta Selatan']);
        $bandung = SubRegion::factory()->create(['code' => 'BDG', 'name' => 'Bandung Raya']);

        $kemang = Branch::factory()->for($jakarta)->for($south)->for($owner, 'owner')
            ->create(['code' => 'KMG', 'name' => 'Kemang']);
        Branch::factory()->for($jakarta)->for($south)->for($owner, 'owner')
            ->create(['code' => 'TBT', 'name' => 'Tebet']);
        Branch::factory()->for($westJava)->for($bandung)
            ->create(['code' => 'DGO', 'name' => 'Dago']);

        User::factory()->branchUser($kemang)->create($this->account('branch'));

        foreach (self::SUBJECTS as $name) {
            Subject::factory()->create(['name' => $name]);
        }

        foreach (self::SPELLINGS as $spelling => $name) {
            SubjectAlias::factory()->for(Subject::query()->where('name', $name)->sole())->create(['name' => $spelling]);
        }

        foreach (['TK', 'SD', 'SMP', 'SMA', 'UNIVERSITAS', 'UMUM'] as $index => $name) {
            EducationLevel::factory()->create(['name' => $name, 'sort_order' => $index + 1]);
        }
    }

    /**
     * @return array{name: string, username: string, email: string}
     */
    private function account(string $username): array
    {
        return [
            'name' => ucfirst($username),
            'username' => $username,
            'email' => "{$username}@example.com",
        ];
    }
}
