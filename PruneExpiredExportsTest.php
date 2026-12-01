<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use LaravelExamples\ScheduledCleanup\PruneExpiredExports;
use PHPUnit\Framework\TestCase;

final class PruneExpiredExportsTest extends TestCase
{
    private Connection $database;

    protected function setUp(): void
    {
        $manager = new Manager();
        $manager->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->database = $manager->getConnection();

        $this->database->getSchemaBuilder()->create('export_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->timestamp('expires_at')->nullable();
        });
    }

    public function test_it_prunes_only_expired_completed_rows_in_bounded_batches(): void
    {
        $this->database->table('export_runs')->insert([
            ['id' => 1, 'status' => 'completed', 'expires_at' => '2026-01-01 00:00:00'],
            ['id' => 2, 'status' => 'completed', 'expires_at' => '2026-01-02 00:00:00'],
            ['id' => 3, 'status' => 'running', 'expires_at' => '2026-01-01 00:00:00'],
            ['id' => 4, 'status' => 'completed', 'expires_at' => '2026-02-01 00:00:00'],
            ['id' => 5, 'status' => 'completed', 'expires_at' => null],
        ]);
        $service = new PruneExpiredExports($this->database);
        $cutoff = new DateTimeImmutable('2026-01-02T00:00:00+00:00');

        self::assertSame(1, $service->prune($cutoff, 1));
        self::assertSame([2, 3, 4, 5], $this->database->table('export_runs')->orderBy('id')->pluck('id')->all());
        self::assertSame(1, $service->prune($cutoff));
        self::assertSame(0, $service->prune($cutoff));
    }

    public function test_it_rejects_an_invalid_batch_size(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PruneExpiredExports($this->database))->prune(new DateTimeImmutable(), 501);
    }
}
