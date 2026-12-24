<?php

namespace Tests\Support;

use App\Models\Branch;
use App\Models\EducationLevel;
use App\Models\MonthlyReport;
use App\Models\Region;
use App\Models\Subject;
use App\Models\SubRegion;
use App\Models\User;

/**
 * A small set of reports whose figures were calculated by hand. See the plan of phase 5 for the expected results.
 */
final readonly class AnalysisSample
{
    /**
     * @param  array<string, Region>  $regions
     * @param  array<string, SubRegion>  $subRegions
     * @param  array<string, Branch>  $branches
     * @param  array<string, Subject>  $subjects
     */
    private function __construct(
        public User $owner,
        public User $otherOwner,
        public array $regions,
        public array $subRegions,
        public array $branches,
        public array $subjects,
        public EducationLevel $educationLevel,
    ) {}

    public static function create(): self
    {
        $owner = User::factory()->owner()->create();
        $otherOwner = User::factory()->owner()->create();
        $regions = ['R1' => Region::factory()->create(['name' => 'Region R1']), 'R2' => Region::factory()->create(['name' => 'Region R2'])];
        $subRegions = ['S1' => SubRegion::factory()->create(['name' => 'Sub-region S1']), 'S2' => SubRegion::factory()->create(['name' => 'Sub-region S2'])];

        $branch = fn (string $code, string $region, string $subRegion, User $owner, bool $isActive = true): Branch => Branch::factory()->create([
            'code' => $code,
            'name' => "Branch {$code}",
            'region_id' => $regions[$region],
            'sub_region_id' => $subRegions[$subRegion],
            'owner_id' => $owner,
            'is_active' => $isActive,
        ]);

        $sample = new self(
            $owner,
            $otherOwner,
            $regions,
            $subRegions,
            [
                'AAA' => $branch('AAA', 'R1', 'S1', $owner),
                'BBB' => $branch('BBB', 'R1', 'S2', $owner),
                'CCC' => $branch('CCC', 'R2', 'S1', $otherOwner),
                'DDD' => $branch('DDD', 'R1', 'S1', $owner, isActive: false),
            ],
            [
                'DRUM' => Subject::factory()->create(['name' => 'DRUM']),
                'PIANO' => Subject::factory()->create(['name' => 'PIANO']),
            ],
            EducationLevel::factory()->create(['name' => 'SD']),
        );

        $sample->report('AAA', '2025-11', '1000000.00', '5000000.00', [50, 5, 2, 1], ['DRUM' => 30, 'PIANO' => 20]);
        $sample->report('AAA', '2025-12', '500000.00', '5500000.00', [53, 4, 1, 2], ['DRUM' => 31, 'PIANO' => 22]);
        $sample->report('AAA', '2026-01', '750000.55', '5249999.50', [55, 3, 1, 0], ['DRUM' => 33, 'PIANO' => 22]);
        $sample->report('BBB', '2025-12', '200000.00', '2000000.00', [20, 2, 0, 1], ['PIANO' => 20]);
        $sample->report('BBB', '2026-01', '9000000.00', '9000000.00', [99, 9, 9, 9], ['DRUM' => 99], isApproved: false);
        $sample->report('CCC', '2025-11', '300000.00', '3000000.00', [30, 1, 3, 0], ['DRUM' => 30]);
        $sample->report('CCC', '2026-01', '0.00', '3500000.00', [28, 0, 2, 1], ['DRUM' => 28]);
        $sample->report('DDD', '2026-01', '7000000.00', '7000000.00', [77, 7, 7, 7], ['DRUM' => 77]);

        return $sample;
    }

    /**
     * @param  array{int, int, int, int}  $students  Active, new, leaving and on leave.
     * @param  array<string, int>  $subjects
     */
    public function report(
        string $branch,
        string $month,
        string $registration,
        string $course,
        array $students,
        array $subjects,
        bool $isApproved = true,
    ): MonthlyReport {
        [$active, $new, $leaving, $onLeave] = $students;
        $factory = MonthlyReport::factory()->for($this->branches[$branch]);

        $report = ($isApproved ? $factory->approved() : $factory->submitted())->create([
            'period' => "{$month}-01",
            'registration_revenue' => $registration,
            'course_revenue' => $course,
            'active_students_count' => $active,
            'new_students_count' => $new,
            'leaving_students_count' => $leaving,
            'on_leave_students_count' => $onLeave,
        ]);

        foreach ($subjects as $name => $count) {
            $report->subjectCounts()->create(['subject_id' => $this->subjects[$name]->id, 'students_count' => $count]);
        }

        $report->educationCounts()->create(['education_level_id' => $this->educationLevel->id, 'students_count' => $active]);

        return $report;
    }
}
