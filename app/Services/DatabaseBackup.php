<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class DatabaseBackup
{
    public function run(string $date, bool $status): string
    {
        $config = DB::connection()->getConfig();
        $name = $config['database'];
        if ($config['driver'] !== 'mysql' || ! preg_match('/^[a-zA-Z0-9_][a-zA-Z0-9_-]*$/D', $name)) {
            throw new DomainException('지원되지 않는 DB 설정입니다.');
        }

        $root = storage_path('database');
        $directory = "$root/$date";
        $path = "$directory/$name.sql.gz";
        if ($status && ! is_file($path)) {
            throw new DomainException("오늘 백업이 없습니다. $path");
        }

        File::ensureDirectoryExists($root, 0700);
        $lock = fopen("$root/.$name.lock", 'c');
        try {
            if (! flock($lock, LOCK_EX | LOCK_NB)) {
                throw new DomainException('이미 백업이 실행 중입니다.');
            }
            if (is_file($path)) {
                $this->verify($path);
                $message = $status ? '백업 정상' : '기존 백업 정상, 중복 생성 생략';
            } else {
                if ($status) {
                    throw new DomainException('백업 파일이 없습니다.');
                }
                File::ensureDirectoryExists($directory, 0700);
                $partial = "$path.part";
                try {
                    $digest = $this->dump($config, $partial);
                    $this->verify($partial, $digest);
                    if (! rename($partial, $path)) {
                        throw new DomainException('백업 파일 저장 실패');
                    }
                } finally {
                    if (is_file($partial)) {
                        unlink($partial);
                    }
                }
                $message = '백업 완료';
            }

            return "$message $path (".filesize($path).' bytes)';
        } finally {
            fclose($lock);
        }
    }

    private function dump(array $config, string $path): string
    {
        $args = [config('database.mysqldump', 'mysqldump'), '--no-defaults',
            '--single-transaction', '--quick', '--skip-lock-tables', '--no-tablespaces',
            '--set-gtid-purged=OFF', '--default-character-set=utf8mb4', '--hex-blob',
            '--routines', '--events', '--triggers', '--user='.$config['username']];
        if ($config['unix_socket']) {
            $args[] = '--socket='.$config['unix_socket'];
        } else {
            $args[] = '--protocol=TCP';
            $args[] = '--host='.$config['host'];
            $args[] = '--port='.$config['port'];
        }
        if ($ca = $config['options'][\PDO::MYSQL_ATTR_SSL_CA] ?? null) {
            $args[] = '--ssl-ca='.$ca;
            $args[] = '--ssl-mode=VERIFY_CA';
        }
        // Keep the original DDL for the legacy invalid view without breaking table restores.
        $appendix = '';
        $view = 'vw_mm_prm_base_coupon_on_goods';
        if ($config['database'] === 'me9market') {
            try {
                DB::select("SHOW FIELDS FROM `$view`");
            } catch (\Illuminate\Database\QueryException $e) {
                $error = $e->errorInfo[1] ?? null;
                if ($error === 1356) {
                    $ddl = (array) DB::selectOne("SHOW CREATE VIEW `$view`");
                    if (empty($ddl['Create View'])) {
                        throw new DomainException('뷰 정의 조회 실패');
                    }
                    $args[] = '--ignore-table='.$config['database'].'.'.$view;
                    $appendix = "\n-- Invalid source view (1356). Repair dependencies before recreating.\n-- "
                        .str_replace(["\r", "\n"], "\n-- ", $ddl['Create View']).";\n";
                } elseif ($error !== 1146) {
                    throw $e;
                }
            }
        }
        $args[] = $config['database'];
        $process = new Process($args, null, ['MYSQL_PWD' => $config['password']]);
        $process->disableOutput()->setTimeout(7200);
        $hash = hash_init('sha256');
        $stream = gzopen($path, 'wb6');
        try {
            chmod($path, 0600);
            $code = $process->run(function ($type, $chunk) use ($stream, $hash) {
                if ($type === Process::OUT) {
                    if (gzwrite($stream, $chunk) !== strlen($chunk)) {
                        throw new DomainException('압축 파일 쓰기 실패');
                    }
                    hash_update($hash, $chunk);
                }
            });
            if ($code === 0 && $appendix !== '') {
                if (gzwrite($stream, $appendix) !== strlen($appendix)) {
                    throw new DomainException('뷰 정의 저장 실패');
                }
                hash_update($hash, $appendix);
            }
        } finally {
            gzclose($stream);
        }
        if ($code !== 0) {
            throw new DomainException("mysqldump 실패 (종료 코드 $code). DB 연결 및 권한을 확인하세요.");
        }

        return hash_final($hash);
    }

    private function verify(string $path, ?string $expected = null): void
    {
        $process = new Process(['gzip', '-dc', $path]);
        $process->disableOutput()->setTimeout(1800);
        $hash = hash_init('sha256');
        $code = $process->run(function ($type, $chunk) use ($hash) {
            if ($type === Process::OUT) {
                hash_update($hash, $chunk);
            }
        });
        $actual = hash_final($hash);
        if ($code !== 0 || $actual === hash('sha256', '') || ($expected !== null && $actual !== $expected)) {
            throw new DomainException("백업 무결성 검사 실패. $path");
        }
    }
}
