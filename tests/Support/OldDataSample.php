<?php

namespace Tests\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

/**
 * A small copy of the old app's database with invented data. Branch AAA has an approved report of March 2024,
 * including its payment lines.
 */
final readonly class OldDataSample
{
    private function __construct(public Connection $old) {}

    public static function create(): self
    {
        config(['database.connections.old' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('old');

        $sample = new self(DB::connection('old'));
        $sample->createTables();
        $sample->fill();

        return $sample;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function add(string $table, array $row): void
    {
        $this->old->table($table)->insert($row);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function addUser(int $id, string $username, array $changes = []): void
    {
        $this->add('users', [
            'id' => $id, 'nama' => "Person {$id}", 'username' => $username, 'email' => "Person{$id}@Example.com",
            'password' => 'old-hash', 'status' => 1, 'cabang_id' => 11, 'level_id' => 4,
            'created_at' => '2022-01-02 03:04:05', 'updated_at' => '2022-01-02 03:04:05', ...$changes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function addSummary(int $id, string $year, string $month, array $changes = []): void
    {
        $this->add('summary', [
            'id' => $id, 'tahun' => $year, 'bulan' => $month, 'uang_pendaftaran' => 500000.0, 'uang_kursus' => 1500000.5,
            'siswa_aktif' => 10, 'siswa_baru' => 2, 'siswa_cuti' => 1, 'siswa_keluar' => 3, 'status' => 1,
            'cabang_id' => 11, 'user_id' => 4, 'user_approve_id' => 3,
            'created_at' => '2024-04-02 03:00:00', 'updated_at' => '2024-04-05 06:00:00', ...$changes,
        ]);
    }

    /**
     * An uploaded file: a row in one of the six tables that hold them.
     *
     * @param  array<string, mixed>  $changes
     */
    public function addFile(string $table, int $id, string $year, string $month, array $changes = []): void
    {
        $this->add($table, [
            'id' => $id, 'tahun' => $year, 'bulan' => $month, 'user_id' => 4, 'cabang_id' => 11,
            'created_at' => '2024-04-01 01:00:00', 'updated_at' => '2024-04-01 01:00:00', ...$changes,
        ]);
    }

    public function addPayment(int $fileId, string $type, float $amount, ?string $payer = 'Secret Payer'): void
    {
        $this->add('pembayaran_detail', ['type' => $type, 'nama_pembayar' => $payer, 'nominal' => $amount, 'pembayaran_id' => $fileId]);
    }

    private function createTables(): void
    {
        $schema = $this->old->getSchemaBuilder();

        foreach (['wilayah', 'sub_wilayah'] as $name) {
            $schema->create($name, function (Blueprint $table): void {
                $table->id();
                $table->string('kode');
                $table->string('nama');
                $table->boolean('status')->default(true);
                $table->softDeletes();
            });
        }

        $schema->create('cabang', function (Blueprint $table): void {
            $table->id();
            $table->string('kode');
            $table->string('nama')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->boolean('status')->default(true);
            $table->integer('wilayah_id')->nullable();
            $table->integer('sub_wilayah_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->softDeletes();
        });
        $schema->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('username');
            $table->string('email');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('status');
            $table->integer('cabang_id')->nullable();
            $table->integer('level_id');
            $table->timestamps();
        });
        $schema->create('materi', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->boolean('status')->default(true);
            $table->softDeletes();
        });
        $schema->create('pendidikan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('warna')->nullable();
        });
        $schema->create('summary', function (Blueprint $table): void {
            $table->id();
            $table->string('bulan');
            $table->string('tahun');
            $table->double('uang_pendaftaran');
            $table->double('uang_kursus');
            $table->integer('siswa_aktif');
            $table->integer('siswa_baru');
            $table->integer('siswa_cuti');
            $table->integer('siswa_keluar');
            $table->boolean('status');
            $table->integer('cabang_id');
            $table->integer('user_id');
            $table->integer('user_approve_id')->nullable();
            $table->timestamps();
        });

        foreach (['summary_sa_materi' => 'materi_id', 'summary_sa_pendidikan' => 'pendidikan_id'] as $name => $column) {
            $schema->create($name, function (Blueprint $table) use ($column): void {
                $table->id();
                $table->integer('jumlah');
                $table->integer($column);
                $table->integer('summary_id');
            });
        }

        foreach (['pembayaran', 'siswa_aktif', 'siswa_aktif_pendidikan', 'siswa_baru', 'siswa_cuti', 'siswa_inaktif'] as $name) {
            $schema->create($name, function (Blueprint $table): void {
                $table->id();
                $table->string('bulan');
                $table->string('tahun');
                $table->integer('jumlah')->nullable();
                $table->integer('user_id');
                $table->integer('cabang_id');
                $table->timestamps();
            });
        }

        $schema->create('pembayaran_detail', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->string('nama_pembayar')->nullable();
            $table->double('nominal');
            $table->integer('pembayaran_id')->nullable();
        });
        $schema->create('siswa_aktif_detail', function (Blueprint $table): void {
            $table->id();
            $table->integer('jumlah');
            $table->integer('materi_id')->nullable();
            $table->integer('siswa_aktif_id')->nullable();
        });
        $schema->create('siswa_aktif_pendidikan_detail', function (Blueprint $table): void {
            $table->id();
            $table->integer('jumlah');
            $table->integer('pendidikan_id')->nullable();
            $table->integer('siswa_aktif_pendidikan_id')->nullable();
        });
    }

    private function fill(): void
    {
        $this->add('wilayah', ['id' => 1, 'kode' => '01', 'nama' => 'Jabodetabek']);
        $this->add('sub_wilayah', ['id' => 7, 'kode' => '0101', 'nama' => 'Jakarta Selatan']);
        $this->addUser(1, 'kepala', ['level_id' => 1, 'cabang_id' => null]);
        $this->addUser(2, 'pemilik', ['level_id' => 2, 'cabang_id' => null]);
        $this->addUser(3, 'penyetuju', ['level_id' => 3, 'cabang_id' => null]);
        $this->addUser(4, 'cabang.a');
        $this->add('cabang', [
            'id' => 11, 'kode' => 'AAA', 'nama' => 'Branch AAA', 'latitude' => "-6.2607\t", 'longitude' => "\t106.8137",
            'wilayah_id' => 1, 'sub_wilayah_id' => 7, 'user_id' => 2,
        ]);
        $this->add('cabang', [
            'id' => 12, 'kode' => 'BBB', 'nama' => 'Branch BBB', 'latitude' => '0', 'longitude' => '0',
            'wilayah_id' => null, 'sub_wilayah_id' => null, 'user_id' => 2,
        ]);

        foreach ([1 => 'DRUM', 2 => 'VOCAL', 3 => 'TEORI MUSIC', 4 => 'SAXOPHONE'] as $id => $name) {
            $this->add('materi', ['id' => $id, 'nama' => $name]);
        }

        $this->add('pendidikan', ['id' => 1, 'nama' => 'TK']);
        $this->add('pendidikan', ['id' => 2, 'nama' => 'SD', 'warna' => '#ff2e2e']);

        $this->addSummary(101, '2024', '03');
        $this->add('summary_sa_materi', ['summary_id' => 101, 'materi_id' => 1, 'jumlah' => 6]);
        $this->add('summary_sa_materi', ['summary_id' => 101, 'materi_id' => 2, 'jumlah' => 4]);
        $this->add('summary_sa_pendidikan', ['summary_id' => 101, 'pendidikan_id' => 1, 'jumlah' => 3]);
        $this->add('summary_sa_pendidikan', ['summary_id' => 101, 'pendidikan_id' => 2, 'jumlah' => 7]);
        $this->addFile('pembayaran', 900, '2024', '03');
        $this->addPayment(900, '1', 500000);
        $this->addPayment(900, '2', 1000000);
        $this->addPayment(900, '2', 500000.5, payer: null);
    }
}
