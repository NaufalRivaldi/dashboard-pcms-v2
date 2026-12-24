<?php

namespace Database\Seeders;

use App\Enums\PaymentType;
use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Enums\ReportStep;
use App\Models\Branch;
use App\Models\EducationLevel;
use App\Models\MonthlyReport;
use App\Models\Region;
use App\Models\ReportPart;
use App\Models\ReportPayment;
use App\Models\Subject;
use App\Models\SubjectAlias;
use App\Models\SubRegion;
use App\Models\User;
use App\Support\Reports\ReportMonths;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Sequence;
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
     * Seed one user per role, all with the password "password", and a few branches and reports.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The local development seeder must not run in production.');
        }

        User::factory()->admin()->create($this->account('admin'));
        $approver = User::factory()->approver()->create($this->account('approver'));
        $owner = User::factory()->owner()->create($this->account('owner'));

        $jakarta = Region::factory()->create(['code' => 'JK', 'name' => 'Jakarta']);
        $westJava = Region::factory()->create(['code' => 'JB', 'name' => 'Jawa Barat']);
        $south = SubRegion::factory()->create(['code' => 'JKS', 'name' => 'Jakarta Selatan']);
        $bandung = SubRegion::factory()->create(['code' => 'BDG', 'name' => 'Bandung Raya']);

        $kemang = Branch::factory()->for($jakarta)->for($south)->for($owner, 'owner')
            ->create(['code' => 'KMG', 'name' => 'Kemang', 'latitude' => -6.2607, 'longitude' => 106.8137]);
        $tebet = Branch::factory()->for($jakarta)->for($south)->for($owner, 'owner')
            ->create(['code' => 'TBT', 'name' => 'Tebet', 'latitude' => -6.2263, 'longitude' => 106.8586]);
        $dago = Branch::factory()->for($westJava)->for($bandung)
            ->create(['code' => 'DGO', 'name' => 'Dago', 'latitude' => -6.8847, 'longitude' => 107.6136]);

        $branchUser = User::factory()->branchUser($kemang)->create($this->account('branch'));

        foreach (self::SUBJECTS as $name) {
            Subject::factory()->create(['name' => $name]);
        }

        foreach (self::SPELLINGS as $spelling => $name) {
            SubjectAlias::factory()->for(Subject::query()->where('name', $name)->sole())->create(['name' => $spelling]);
        }

        foreach (['TK', 'SD', 'SMP', 'SMA', 'UNIVERSITAS', 'UMUM'] as $index => $name) {
            EducationLevel::factory()->create(['name' => $name, 'sort_order' => $index + 1]);
        }

        $latest = ReportMonths::latest();
        $this->addApprovedReports($kemang, $branchUser, $approver, $latest->subMonths(14), 11);
        $this->addApprovedReports($tebet, $branchUser, $approver, $latest->subMonths(14), 14);
        $this->addApprovedReports($dago, $branchUser, $approver, $latest->subMonths(9), 8);

        $submitted = MonthlyReport::factory()->for($kemang)->submitted()->create(['period' => $latest->subMonths(3), 'submitted_by' => $branchUser]);
        $this->fillReport($submitted, $branchUser, ReportPartType::cases());
        $submitted->events()->create(['step' => ReportStep::Submit, 'user_id' => $branchUser->id]);

        $approved = MonthlyReport::factory()->for($kemang)->approved()->create([
            'period' => $latest->subMonths(2), 'submitted_by' => $branchUser, 'approved_by' => $approver,
        ]);
        $this->fillReport($approved, $branchUser, ReportPartType::cases());
        $approved->events()->createMany([
            ['step' => ReportStep::Submit, 'user_id' => $branchUser->id],
            ['step' => ReportStep::Return, 'user_id' => $approver->id, 'note' => 'Mohon periksa kembali jumlah siswa cuti.'],
            ['step' => ReportStep::Submit, 'user_id' => $branchUser->id],
            ['step' => ReportStep::Approve, 'user_id' => $approver->id],
        ]);

        $this->fillReport(MonthlyReport::factory()->for($kemang)->create(['period' => $latest->subMonth()]), $branchUser, ReportPartType::cases());
        $this->fillReport(MonthlyReport::factory()->for($kemang)->create(['period' => $latest]), $branchUser, [ReportPartType::Payments, ReportPartType::Subjects]);
    }

    /**
     * Add typed-in reports of consecutive months, so that the analysis has something to show.
     */
    private function addApprovedReports(Branch $branch, User $user, User $approver, CarbonImmutable $firstMonth, int $months): void
    {
        $subjects = Subject::query()->orderBy('id')->limit(6)->get();
        $levels = EducationLevel::query()->orderBy('sort_order')->get();

        foreach (range(0, $months - 1) as $index) {
            $perSubject = $subjects->map(fn (Subject $subject, int $position): array => [
                'subject_id' => $subject->id,
                'students_count' => 30 - $position * 4 + ($index * 3 + $branch->id) % 7,
            ]);
            $active = (int) $perSubject->sum('students_count');
            $perLevel = intdiv($active, $levels->count());

            $report = MonthlyReport::factory()->for($branch)->approved()->create([
                'period' => $firstMonth->addMonths($index),
                'submitted_by' => $user,
                'approved_by' => $approver,
                'registration_revenue' => (4 + $index % 5) * 350_000,
                'course_revenue' => $active * 425_000,
                'active_students_count' => $active,
                'new_students_count' => 4 + $index % 5,
                'leaving_students_count' => 1 + $index % 4,
                'on_leave_students_count' => $index % 3,
            ]);
            $report->subjectCounts()->createMany($perSubject);
            $report->educationCounts()->createMany($levels->map(fn (EducationLevel $level, int $position): array => [
                'education_level_id' => $level->id,
                'students_count' => $position === 0 ? $active - $perLevel * ($levels->count() - 1) : $perLevel,
            ]));
            $report->parts()->createMany(array_map(fn (ReportPartType $type): array => [
                'type' => $type,
                'source' => ReportPartSource::Manual,
                'user_id' => $user->id,
            ], ReportPartType::cases()));
        }
    }

    /**
     * @param  list<ReportPartType>  $types
     */
    private function fillReport(MonthlyReport $report, User $user, array $types): void
    {
        foreach ($types as $type) {
            ReportPart::factory()->for($report, 'report')->for($user)->create([
                'type' => $type,
                'original_filename' => $report->expectedFilename($type),
            ]);
        }

        if (in_array(ReportPartType::Payments, $types, true)) {
            ReportPayment::factory()->count(30)->for($report, 'report')->sequence(fn (Sequence $sequence): array => [
                'type' => $sequence->index % 5 === 0 ? PaymentType::Registration : PaymentType::Course,
                'order_code' => sprintf('KMG-OR/%s/%03d', $report->period->format('y/m'), $sequence->index + 1),
            ])->create();
            $report->recalculateRevenue();
        }

        if (in_array(ReportPartType::Subjects, $types, true)) {
            $report->subjectCounts()->createMany(Subject::query()->limit(4)->get()
                ->map(fn (Subject $subject): array => ['subject_id' => $subject->id, 'students_count' => 12]));
            $report->update(['active_students_count' => 48]);
        }

        if (in_array(ReportPartType::EducationLevels, $types, true)) {
            $report->educationCounts()->createMany(EducationLevel::query()->limit(4)->get()
                ->map(fn (EducationLevel $level): array => ['education_level_id' => $level->id, 'students_count' => 12]));
            $report->update(['new_students_count' => 5, 'leaving_students_count' => 2, 'on_leave_students_count' => 1]);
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
