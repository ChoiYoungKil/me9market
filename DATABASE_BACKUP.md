# Me9Market 데이터베이스 백업

Laravel의 기본 MySQL 연결을 사용한다. PHP zlib, MySQL 8용 mysqldump, gzip이 필요하다.
mysqldump 실행 파일을 찾지 못하면 환경 변수 MYSQLDUMP_PATH에 절대 경로를 지정한다.
테이블과 데이터, 뷰, 트리거, 루틴, 이벤트를 읽을 권한이 필요하다.
InnoDB의 일관된 스냅샷을 사용하며 백업 중 테이블 구조 변경은 피한다.

## 실행과 확인

- `php artisan db:backup`은 한국 날짜 기준으로 하루 한 번 파일을 만든다. 수동 실행도 당일 정기 백업에 포함된다.
- `php artisan db:backup --status`는 오늘 파일을 풀어 gzip 오류와 빈 내용을 검사한다. 없거나 손상됐으면 종료 코드 1을 반환한다. 정오 전에는 아직 파일이 없을 수 있다.
- `php artisan schedule:list`에서 매일 한국 시각 12시 등록을 확인한다.
- 위치는 `storage/database/YYYY-MM-DD/DB이름.sql.gz`이다. 생성 과정에서 SQL과 압축 해제 결과의 SHA-256을 비교한다. 손상 파일은 자동 교체하지 않는다. 원인을 확인하고 별도 보관 후 다시 실행한다.
- Laravel 기본 로그에 생성, 중복 생략, 오류를 기록한다. 자동 삭제와 외부 전송은 하지 않는다. 파일은 암호화되지 않으므로 저장소 접근 권한과 여유 공간을 관리한다.

## 자동 실행 환경

현재 로컬 Mac에서는 로그인한 사용자의 `~/Library/LaunchAgents/local.me9market.database-backup.plist`가 Mac 시각 정오에 백업 명령만 실행한다. Mac 시각은 서울로 설정되어 있다. 결과는 `~/Library/Logs/me9market-backup.log`와 `~/Library/Logs/me9market-backup-error.log`에서 확인한다. 로그아웃, 전원 종료, 볼륨 분리 상태에서는 실행을 보장하지 않는다.

서버에 적용할 때는 공유 DB당 한 곳에서 Laravel 스케줄러를 실행한다. 기존 스케줄러가 있으면 추가하지 않는다. 여러 호스트가 스케줄러를 실행할 경우 onOneServer 잠금에 공용 캐시가 필요하다. 로컬 파일 캐시는 호스트 간 잠금을 공유하지 않는다.

## 복원 점검

운영 DB와 분리한 로컬 MySQL에 새 빈 DB를 준비한다. 아래 예시에서 파일과 사용자, 새 DB 이름을 실제 값으로 바꾼다. 암호는 프롬프트에서 입력한다.

```bash
set -o pipefail
gzip -t "$BACKUP_FILE" && gzip -dc "$BACKUP_FILE" | mysql --host=127.0.0.1 --user="$RESTORE_USER" -p "$EMPTY_TEST_DB"
```

복원 후 테이블 목록과 각 테이블의 행 수, 주요 주문 데이터를 확인한다. 같은 디스크의 백업은 디스크 장애에 대비한 외부 사본을 대체할 수 없다.

운영 me9market의 vw_mm_prm_base_coupon_on_goods 뷰가 MySQL 오류 1356을 반환할 때만 원본 SHOW CREATE VIEW 정의를 덤프 끝 SQL 주석으로 보존한다. 복원 시 의존성 및 권한을 복구한 후 별도로 생성해야 한다. 정상 뷰는 자동 복원 대상이다.
