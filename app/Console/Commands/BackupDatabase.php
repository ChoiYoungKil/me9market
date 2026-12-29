<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--status : 오늘 백업의 존재 및 압축 무결성만 검사}';

    protected $description = 'MySQL 데이터베이스를 날짜별 gzip 파일로 백업합니다';

    public function handle(DatabaseBackup $backup): int
    {
        $date = now('Asia/Seoul')->toDateString();
        $status = $this->option('status');

        try {
            $result = $backup->run($date, $status);
            $this->info($result);
            if (! $status) {
                Log::info($result);
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            // Never log the process environment, SQL or command line.
            $message = $e instanceof \DomainException ? $e->getMessage() : '실행 파일과 저장 경로, 권한을 확인하세요.';
            $this->error("DB 백업 오류 ($date) $message");
            Log::error('DB 백업 오류', ['date' => $date, 'reason' => $message, 'exception_type' => $e::class]);

            return self::FAILURE;
        }
    }
}
