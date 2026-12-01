# Laravel Scheduled Cleanup

This Laravel 13 example deletes expired completed export records in batches of at most 500. It rechecks status and expiration when deleting, so a record that becomes ineligible after selection is preserved.

## Run the example tests

~~~sh
composer install
composer test
~~~

## Add this to an existing Laravel project

1. Use Laravel 13 on PHP 8.3+ and a configured database. Enable PDO SQLite if you want to run this repository's in-memory PHPUnit tests.
2. Create the example table with `php artisan make:migration create_export_runs_table`, or adapt the service to your existing export metadata table. In the migration, use the fields and index below, then run `php artisan migrate`.

   ~~~php
   Schema::create('export_runs', function (Blueprint $table) {
       $table->id();
       $table->string('status');
       $table->timestamp('expires_at')->nullable();
       $table->index(['status', 'expires_at', 'id']);
   });
   ~~~

3. Copy `PruneExpiredExports.php` to `app/Services/PruneExpiredExports.php`, change its namespace to `App\Services`, and keep timestamps in UTC. Laravel resolves `ConnectionInterface` to the default database connection. Bind a named connection explicitly if your export table lives elsewhere.
4. In `routes/console.php`, import `App\Services\PruneExpiredExports`, `Illuminate\Support\Facades\Artisan`, and `Illuminate\Support\Facades\Schedule`. Register an Artisan entry point and schedule it. The example is invoked from the scheduler.

   ~~~php
   Artisan::command('exports:prune', function (PruneExpiredExports $pruner) {
       $deleted = $pruner->prune(now('UTC'));
       $this->info("Pruned {$deleted} expired export rows.");
   });

   Schedule::command('exports:prune')
       ->everyFiveMinutes()
       ->withoutOverlapping(10);
   ~~~

5. On multiple scheduler hosts, configure a shared supported cache such as Redis and add `->onOneServer()` to the schedule. Configure the host scheduler to invoke `php artisan schedule:run` every minute from the application directory.
6. On a development database, insert a completed export with a past expiration, a running export with a past expiration, and a completed export with a future expiration. Run `php artisan exports:prune` and check that only the expired completed record was deleted. Run it again and expect zero deletions. Use `php artisan schedule:list` to verify the interval.
7. Copy `PruneExpiredExportsTest.php` into `tests/Unit/PruneExpiredExportsTest.php`, update the service import, then run `php artisan test --filter=PruneExpiredExportsTest`. If export rows own files or require Eloquent delete events, define that cleanup separately before scheduling this query-builder example.

[Laravel scheduling documentation](https://laravel.com/docs/13.x/scheduling)
