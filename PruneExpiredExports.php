<?php

declare(strict_types=1);

namespace LaravelExamples\ScheduledCleanup;

use DateTimeInterface;
use Illuminate\Database\ConnectionInterface;
use InvalidArgumentException;

final class PruneExpiredExports
{
    public function __construct(private readonly ConnectionInterface $database)
    {
    }

    public function prune(DateTimeInterface $cutoff, int $limit = 500): int
    {
        if ($limit < 1 || $limit > 500) {
            throw new InvalidArgumentException('The batch size must be between 1 and 500.');
        }

        $ids = $this->database->table('export_runs')
            ->where('status', 'completed')
            ->where('expires_at', '<=', $cutoff)
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return $this->database->table('export_runs')
            ->whereIn('id', $ids)
            ->where('status', 'completed')
            ->where('expires_at', '<=', $cutoff)
            ->delete();
    }
}
