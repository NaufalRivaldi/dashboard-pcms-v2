<?php

namespace App\Support\OldData;

use App\Enums\ReportPartType;
use App\Support\Analysis\Money;
use App\Support\Reports\ReportMonths;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PDOException;
use stdClass;

/**
 * The only place that knows the tables and columns of the old app. Months are written as 2024-03.
 *
 * @phpstan-type Summary array{
 *     id: int, branch_id: int, month: string, is_approved: bool, registration_revenue: string, course_revenue: string,
 *     active_students_count: int, new_students_count: int, leaving_students_count: int, on_leave_students_count: int,
 *     created_by: int, approved_by: int|null, created_at: string|null, updated_at: string|null,
 * }
 * @phpstan-type OldFile array{
 *     type: ReportPartType, id: int, branch_id: int, month: string, count: int|null, user_id: int, created_at: string|null,
 * }
 * @phpstan-type Count array{parent_id: int|null, record_id: int|null, students_count: int}
 */
final readonly class OldDatabase
{
    private const array TABLES = [
        'wilayah', 'sub_wilayah', 'cabang', 'materi', 'pendidikan', 'summary', 'summary_sa_materi', 'summary_sa_pendidikan', 'users',
        'pembayaran', 'pembayaran_detail', 'siswa_aktif', 'siswa_aktif_detail', 'siswa_aktif_pendidikan',
        'siswa_aktif_pendidikan_detail', 'siswa_baru', 'siswa_cuti', 'siswa_inaktif',
    ];

    private const array FILES = [
        'pembayaran' => ReportPartType::Payments,
        'siswa_aktif' => ReportPartType::Subjects,
        'siswa_aktif_pendidikan' => ReportPartType::EducationLevels,
        'siswa_baru' => ReportPartType::NewStudents,
        'siswa_inaktif' => ReportPartType::LeavingStudents,
        'siswa_cuti' => ReportPartType::OnLeaveStudents,
    ];

    /** The old app was delivered with random reports of 2021 under these numbers. */
    private const int LAST_DEMO_REPORT = 24;

    private const string DEMO_YEAR = '2021';

    private function __construct(private Connection $connection) {}

    public static function open(): self
    {
        $connection = DB::connection('old');

        try {
            $schema = $connection->getSchemaBuilder();
            $missing = array_filter(self::TABLES, fn (string $table): bool => ! $schema->hasTable($table));
        } catch (PDOException) {
            throw new OldDataException('The old database cannot be opened. Check the OLD_DB settings.');
        }

        if ($missing !== []) {
            throw new OldDataException('The old database is incomplete. Missing tables: '.implode(', ', $missing).'.');
        }

        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $connection->statement('set session transaction read only');
        }

        return new self($connection);
    }

    public static function isPossible(string $month): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month) === 1
            && $month >= ReportMonths::first()->format('Y-m')
            && $month <= ReportMonths::latest()->format('Y-m');
    }

    /**
     * @return Collection<int, stdClass>
     */
    public function regions(): Collection
    {
        return $this->connection->table('wilayah')->orderBy('id')->get(['id', 'kode as code', 'nama as name', 'status as is_active', 'deleted_at']);
    }

    /**
     * @return Collection<int, stdClass>
     */
    public function subRegions(): Collection
    {
        return $this->connection->table('sub_wilayah')->orderBy('id')->get(['id', 'kode as code', 'nama as name', 'status as is_active', 'deleted_at']);
    }

    /**
     * @return Collection<int, stdClass>
     */
    public function branches(): Collection
    {
        return $this->connection->table('cabang')->orderBy('id')->get([
            'id', 'kode as code', 'nama as name', 'latitude', 'longitude', 'status as is_active',
            'wilayah_id as region_id', 'sub_wilayah_id as sub_region_id', 'user_id as owner_id',
            'deleted_at',
        ]);
    }

    /**
     * @return Collection<int, stdClass>
     */
    public function users(): Collection
    {
        return $this->connection->table('users')->orderBy('id')->get([
            'id', 'nama as name', 'username', 'email', 'email_verified_at', 'status as is_active', 'cabang_id as branch_id',
            'level_id', 'created_at', 'updated_at',
        ]);
    }

    /**
     * @return Collection<int, stdClass>
     */
    public function subjects(): Collection
    {
        return $this->connection->table('materi')->orderBy('id')->get(['id', 'nama as name', 'status as is_active', 'deleted_at']);
    }

    /**
     * @return Collection<int, stdClass>
     */
    public function educationLevels(): Collection
    {
        return $this->connection->table('pendidikan')->orderBy('id')->get(['id', 'nama as name', 'warna as color']);
    }

    /**
     * The monthly totals by number, without the demo reports.
     *
     * @return Collection<int, Summary>
     */
    public function summaries(): Collection
    {
        return $this->connection->table('summary')->orderBy('id')->get()
            ->reject($this->isDemo(...))
            ->mapWithKeys(fn (stdClass $row): array => [(int) $row->id => [
                'id' => (int) $row->id,
                'branch_id' => (int) $row->cabang_id,
                'month' => $this->month($row),
                'is_approved' => (bool) $row->status,
                'registration_revenue' => (string) Money::fromSum($row->uang_pendaftaran),
                'course_revenue' => (string) Money::fromSum($row->uang_kursus),
                'active_students_count' => (int) $row->siswa_aktif,
                'new_students_count' => (int) $row->siswa_baru,
                'leaving_students_count' => (int) $row->siswa_keluar,
                'on_leave_students_count' => (int) $row->siswa_cuti,
                'created_by' => (int) $row->user_id,
                'approved_by' => $row->user_approve_id === null ? null : (int) $row->user_approve_id,
                'created_at' => $this->text($row->created_at),
                'updated_at' => $this->text($row->updated_at),
            ]]);
    }

    /**
     * The sums of the monthly totals, added up by the old database itself.
     *
     * @return array<array-key, array<string, string>>
     */
    public function totalsPerYear(): array
    {
        return $this->connection->table('summary')
            ->where(fn (Builder $query) => $query->where('id', '>', self::LAST_DEMO_REPORT)->orWhere('tahun', '<>', self::DEMO_YEAR))
            ->groupByRaw('trim(tahun)')
            ->selectRaw('trim(tahun) as year, count(*) as reports, sum(status) as approved, sum(uang_pendaftaran) as registration, sum(uang_kursus) as course')
            ->selectRaw('sum(siswa_aktif) as active, sum(siswa_baru) as new_students, sum(siswa_keluar) as leaving, sum(siswa_cuti) as on_leave')
            ->get()
            ->mapWithKeys(fn (stdClass $row): array => [(string) $row->year => [
                'reports' => (string) $row->reports,
                'approved' => (string) $row->approved,
                'registration_revenue' => (string) Money::fromSum($row->registration),
                'course_revenue' => (string) Money::fromSum($row->course),
                'active_students_count' => (string) $row->active,
                'new_students_count' => (string) $row->new_students,
                'leaving_students_count' => (string) $row->leaving,
                'on_leave_students_count' => (string) $row->on_leave,
            ]])
            ->all();
    }

    /**
     * @return list<int>
     */
    public function demoReports(): array
    {
        return array_values($this->connection->table('summary')->orderBy('id')->limit(self::LAST_DEMO_REPORT)->get()
            ->filter($this->isDemo(...))
            ->map(fn (stdClass $row): int => (int) $row->id)
            ->all());
    }

    /**
     * Students per subject of the monthly totals.
     *
     * @return Collection<int, Count>
     */
    public function subjectCounts(): Collection
    {
        return $this->counts('summary_sa_materi', 'summary_id', 'materi_id');
    }

    /**
     * Students per education level of the monthly totals.
     *
     * @return Collection<int, Count>
     */
    public function educationCounts(): Collection
    {
        return $this->counts('summary_sa_pendidikan', 'summary_id', 'pendidikan_id');
    }

    /**
     * Every uploaded file, of all six kinds.
     *
     * @return Collection<int, OldFile>
     */
    public function files(): Collection
    {
        $files = [];

        foreach (self::FILES as $table => $type) {
            foreach ($this->connection->table($table)->orderBy('id')->get() as $row) {
                $files[] = [
                    'type' => $type,
                    'id' => (int) $row->id,
                    'branch_id' => (int) $row->cabang_id,
                    'month' => $this->month($row),
                    'count' => $type->canBeConfirmedAsZero() ? (int) $row->jumlah : null,
                    'user_id' => (int) $row->user_id,
                    'created_at' => $this->text($row->created_at),
                ];
            }
        }

        return new Collection($files);
    }

    /**
     * Students per subject in uploaded files.
     *
     * @return Collection<int, Count>
     */
    public function subjectFileCounts(): Collection
    {
        return $this->counts('siswa_aktif_detail', 'siswa_aktif_id', 'materi_id', 'siswa_aktif');
    }

    /**
     * Students per education level in uploaded files.
     *
     * @return Collection<int, Count>
     */
    public function educationFileCounts(): Collection
    {
        return $this->counts('siswa_aktif_pendidikan_detail', 'siswa_aktif_pendidikan_id', 'pendidikan_id', 'siswa_aktif_pendidikan');
    }

    /**
     * @return Collection<int, array{type: string, payer_name: string|null, amount: string}>
     */
    public function payments(int $fileId): Collection
    {
        return $this->connection->table('pembayaran_detail')
            ->where('pembayaran_id', $fileId)
            ->orderBy('id')
            ->get(['type', 'nama_pembayar', 'nominal'])
            ->map(fn (stdClass $row): array => [
                'type' => (string) $row->type,
                'payer_name' => $this->text($row->nama_pembayar),
                'amount' => (string) Money::fromSum($row->nominal),
            ]);
    }

    public function paymentsWithoutFile(): int
    {
        return $this->connection->table('pembayaran_detail')
            ->leftJoin('pembayaran', 'pembayaran.id', '=', 'pembayaran_detail.pembayaran_id')
            ->whereNull('pembayaran.id')
            ->count();
    }

    /**
     * @return Collection<int, Count>
     */
    private function counts(string $table, string $parentColumn, string $recordColumn, ?string $parentTable = null): Collection
    {
        return $this->connection->table($table)
            ->when($parentTable !== null, fn ($query) => $query->whereIn($parentColumn, $this->connection->table((string) $parentTable)->select('id')))
            ->orderBy('id')
            ->get([$parentColumn, $recordColumn, 'jumlah'])
            ->map(fn (stdClass $row): array => [
                'parent_id' => $row->{$parentColumn} === null ? null : (int) $row->{$parentColumn},
                'record_id' => $row->{$recordColumn} === null ? null : (int) $row->{$recordColumn},
                'students_count' => (int) $row->jumlah,
            ]);
    }

    private function isDemo(stdClass $summary): bool
    {
        return $summary->id <= self::LAST_DEMO_REPORT && trim($summary->tahun) === self::DEMO_YEAR;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function month(stdClass $row): string
    {
        return sprintf('%s-%02d', trim($row->tahun), (int) $row->bulan);
    }
}
