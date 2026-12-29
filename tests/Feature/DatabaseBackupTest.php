<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    private string $root;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/me9-backup-'.bin2hex(random_bytes(8));
        mkdir($this->root, 0700);
        $this->app->useStoragePath($this->root);
        $this->travelTo(Carbon::parse('2026-12-29 15:30:00 UTC'));
        config(['database.connections.mysql.database' => 'backup_fixture']);
        $this->file = storage_path('database/2026-12-30/backup_fixture.sql.gz');
        $this->fakeDump(0);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    private function fakeDump(int $exitCode): void
    {
        $script = $this->root.'/mock dump';
        file_put_contents($script, "#!/bin/sh\necho 'SELECT 1;'\nexit $exitCode\n");
        chmod($script, 0700);
        config(['database.mysqldump' => $script]);
    }

    public function test_daily_schedule_is_locked_and_uses_seoul_time(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'db:backup'));
        $this->assertSame('0 12 * * *', $event->expression);
        $this->assertSame('Asia/Seoul', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertTrue($event->onOneServer);
    }

    public function test_verified_daily_backup_is_not_overwritten(): void
    {
        $this->artisan('db:backup --status')->assertFailed();
        $this->assertFileDoesNotExist($this->file);
        $this->artisan('db:backup')->assertSuccessful();
        $this->assertSame("SELECT 1;\n", gzdecode(file_get_contents($this->file)));
        $this->assertSame(0600, fileperms($this->file) & 0777);
        $this->fakeDump(1);
        $this->artisan('db:backup')->expectsOutputToContain('중복 생성 생략')->assertSuccessful();
        $this->artisan('db:backup --status')->assertSuccessful();
    }

    public function test_failed_dump_never_publishes_partial_sql_and_can_retry(): void
    {
        $this->fakeDump(2);
        $this->artisan('db:backup')->assertFailed();
        $this->assertFileDoesNotExist($this->file);
        $this->assertFileDoesNotExist($this->file.'.part');
        $this->fakeDump(0);
        $this->artisan('db:backup')->assertSuccessful();
    }

    public function test_corrupted_archive_is_reported_and_preserved(): void
    {
        $this->artisan('db:backup')->assertSuccessful();
        file_put_contents($this->file, 'damaged');
        $this->artisan('db:backup --status')->assertFailed();
        $this->artisan('db:backup')->assertFailed();
        $this->assertSame('damaged', file_get_contents($this->file));
    }

    public function test_manual_execution_respects_the_same_lock(): void
    {
        mkdir(storage_path('database'), 0700);
        $lock = fopen(storage_path('database/.backup_fixture.lock'), 'c');
        flock($lock, LOCK_EX);
        try {
            $this->artisan('db:backup')->expectsOutputToContain('이미 백업')->assertFailed();
            $this->assertFileDoesNotExist($this->file);
        } finally {
            fclose($lock);
        }
    }
}
