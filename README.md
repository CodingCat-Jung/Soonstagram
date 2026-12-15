# Soonstagram (`SCH Instagram` with Cloud)

PHP·MySQL 기반의 소셜 네트워크 웹 애플리케이션으로, 로컬 DB 프로그래밍 텀프로젝트(XAMPP + PHP/PDO + MySQL)를 시작으로 **Google Cloud Platform(GCP Compute Engine, Cloud SQL, Cloud Storage)** 환경으로 확장·배포한 프로젝트입니다.

---

## 브랜치 구조

이 레포지토리는 산출물과 개발 단계에 따라 브랜치가 분리되어 있습니다.

| 브랜치 | 역할 | 주요 포함 내용 |
| :--- | :--- | :--- |
| **`main`** | 프로젝트 종합 안내 | `README.md`, `.gitignore` *(학번·클라우드 설정이 포함된 발표·보고서 원문은 보안상 공개 레포에서 제외)* |
| **`DB`** | 웹 애플리케이션 소스 코드 및 DB 스키마 | 보안 패치된 PHP 소스(`src/`), DDL 스키마(`database/schema.sql`), ERD, 기능 화면 스크린샷 |
| **`Cloud`** | 클라우드 인프라 구축 과정 기록 | AWS(EC2/RDS) 및 GCP(Compute Engine/Cloud SQL/GCS/IAM) 구축 스크린샷 |

```bash
# PHP 소스 코드 및 DB 스키마 확인
git checkout DB

# 클라우드 구축 과정 자료 확인
git checkout Cloud
```

---

## 기술 스택

- **Backend**: PHP 8.2 (PDO Prepared Statements), Apache HTTP Server
- **Database**: MySQL 8.0 (로컬 XAMPP / GCP Cloud SQL) — 5개 테이블 (`soonstagramusers`, `posts`, `comments`, `likes`, `follows`)
- **Frontend**: Server-Rendered HTML5 / CSS3
- **Cloud & Storage**: GCP Compute Engine, Cloud SQL, Google Cloud Storage (`google/cloud-storage` via Composer)

---

## 주요 기능

- **회원 인증 및 프로필**: 회원가입, 세션 기반 로그인/로그아웃, 본인 프로필(이름·나이) 수정
- **팔로우 및 검색**: 사용자 검색, 팔로우/언팔로우, 팔로워·팔로잉 목록 조회
- **게시물(피드)**: 이미지 게시물 작성·수정·삭제, 팔로잉 기반 홈 피드 조회
- **소셜 상호작용**: 게시물 좋아요 토글, 댓글 작성·수정·삭제

---

## 로컬 실행 방법 (`DB` 브랜치)

```bash
git checkout DB
cp .env.example .env
```

1. **데이터베이스 초기화**: MySQL에 접속하여 `database/schema.sql`을 실행하고 전용 최소 권한 DB 계정을 생성합니다.
2. **환경변수 설정**: `.env.example`을 참고하여 웹 서버(Apache `SetEnv` 또는 셸 환경변수)에 `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`를 설정합니다.
   ```bash
   export DB_HOST=127.0.0.1
   export DB_NAME=soonstagram
   export DB_USER=soonstagram_app
   export DB_PASS="<strong-db-password>"
   ```
3. **로컬 서버 실행**:
   ```bash
   php -S 127.0.0.1:8000 -t src
   ```
   접속 주소: `http://127.0.0.1:8000/main.php`

---

## 보안 참고 사항
- DB 자격 증명은 환경변수(`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`)로만 주입하며, PDO는 `utf8mb4` 및 `ATTR_EMULATE_PREPARES => false`로 구성되어 있습니다.
- 모든 보호 엔드포인트는 `src/bootstrap.php`를 통해 세션 인증(`require_auth`), CSRF 토큰 검증(`hash_equals`), 출력 이스케이프(`htmlspecialchars`), `finfo` 기반 실제 이미지 MIME 검증 및 랜덤 파일명 저장을 적용합니다.
- `src/photo/.htaccess`로 업로드 디렉터리 내 스크립트 실행을 차단하며, 운영(GCP) 배포 시 HTTPS(TLS)와 `APP_HTTPS=true`, Cloud SQL Private IP 및 최소 권한 VM 서비스 계정 사용을 권장합니다.
