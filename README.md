# Soonstagram (`SCH Instagram` with Cloud)

PHP·MySQL 기반의 소셜 네트워크 웹 애플리케이션으로, 로컬 DB 프로그래밍 텀프로젝트(XAMPP + PHP/PDO + MySQL)를 시작으로 **Google Cloud Platform(GCP Compute Engine, Cloud SQL, Cloud Storage)** 환경으로 확장·배포한 프로젝트입니다.

---

## 브랜치 구조

이 레포지토리는 산출물과 개발 단계에 따라 브랜치가 분리되어 있습니다.

| 브랜치 | 역할 | 주요 포함 내용 |
| :--- | :--- | :--- |
| **`main`** | 프로젝트 종합 안내 | `README.md`, `.gitignore` *(학번·클라우드 설정이 포함된 발표·보고서 원문은 보안상 공개 레포에서 제외)* |
| **`DB`** | 웹 애플리케이션 소스 코드 및 DB 스키마 | 보안 패치된 PHP 소스(`src/`), DDL 스키마(`database/schema.sql`), `.env.example`, ERD, 기능 화면 스크린샷 |
| **`Cloud`** | 클라우드 인프라 구축 과정 기록 | AWS(EC2/RDS) 및 GCP(Compute Engine/Cloud SQL/GCS) 구축 스크린샷 *(민감 정보 포함 캡처 제외)* |

```bash
# PHP 소스 코드 및 DB 스키마 확인
git checkout DB

# 클라우드 구축 과정 자료 확인
git checkout Cloud
```

---

## 기술 스택 및 데이터베이스 구성

- **Backend**: PHP 8.2 (PDO Prepared Statements), Apache HTTP Server
- **Database**: MySQL 8.0 (로컬 XAMPP / GCP Cloud SQL)
- **Frontend**: Server-Rendered HTML5 / CSS3
- **Cloud & Storage**: GCP Compute Engine, Cloud SQL, Google Cloud Storage (`google/cloud-storage` via Composer)

### 테이블 구조 (`DB` 브랜치 `database/schema.sql`)
| 테이블 | 설명 |
| :--- | :--- |
| `soonstagramusers` | 사용자 계정 (`username` UNIQUE, `password_hash` 저장) |
| `posts` | 이미지 게시물 및 설명 (`user_id` FK, `ON DELETE CASCADE`) |
| `comments` | 게시물 댓글 (`post_id`, `user_id` FK, `ON DELETE CASCADE`) |
| `likes` | 게시물 좋아요 (`(user_id, post_id)` UNIQUE, `ON DELETE CASCADE`) |
| `follows` | 팔로우 관계 (`(follower_id, followed_id)` PK, `ON DELETE CASCADE`) |

---

## 주요 기능 (`DB` 브랜치 `src/`)

- **회원 인증 및 프로필**: `main.php`, `login.php`, `logout.php`, `sign_up.php`, `profile.php` (본인 프로필 수정, 비밀번호 8자 이상 검증)
- **팔로우 및 검색**: `search.php`, `follow.php`, `unfollow.php`, `followers.php`, `following.php`
- **게시물(피드) 및 상호작용**: `home.php`, `add_post.php`, `edit_post.php`, `like_post.php`, `edit_comment.php`, `delete_comment.php`
- **공통 보안 모듈**: `bootstrap.php` (세션 쿠키 보안, CSRF, 인증 가드, 안전 파일 업로드), `SoonstagramDB.php` (환경변수 PDO 연결), `photo/.htaccess` (업로드 디렉터리 스크립트 실행 차단)

---

## 환경변수 설정 (`DB` 브랜치 `.env.example`)

| 변수명 | 설명 | 예시 |
| :--- | :--- | :--- |
| `DB_HOST` | MySQL / Cloud SQL 호스트 | `127.0.0.1` |
| `DB_NAME` | 데이터베이스 이름 | `soonstagram` |
| `DB_USER` | 전용 최소 권한 DB 사용자 | `soonstagram_app` |
| `DB_PASS` | DB 비밀번호 **(필수)** | `<strong-db-password>` |
| `APP_HTTPS` | HTTPS 운영 환경 시 `Secure` 쿠키 활성화 | `false` / `true` |
| `GCS_BUCKET` | GCP Cloud Storage 연동 시 버킷명 *(선택)* | `your-gcs-bucket` |
| `GOOGLE_APPLICATION_CREDENTIALS` | GCS 서비스 계정 키 경로 *(선택, 운영 시 VM 서비스 계정 권장)* | `/path/to/key.json` |

---

## 로컬 실행 방법 (`DB` 브랜치)

```bash
git checkout DB
cp .env.example .env
```

1. **데이터베이스 초기화**: MySQL에 접속하여 `database/schema.sql`을 실행하고 전용 최소 권한 DB 계정을 생성합니다.
2. **환경변수 설정**:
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

## 보안 강화 내역
- **인증·인가**: 전 보호 엔드포인트 `require_auth()` 강제, `profile.php` IDOR 차단(항상 세션 사용자 ID만 수정), 로그인 시 `session_regenerate_id(true)`로 세션 고정 방지
- **CSRF·XSS·Open Redirect**: 모든 상태 변경 요청을 `POST` + `hash_equals()` CSRF 토큰 검증으로 통일, 출력 전면 `htmlspecialchars()` 이스케이프 및 정수 ID 검증, `HTTP_REFERER` 리다이렉트 제거
- **파일 업로드·DB**: `finfo` 기반 실제 이미지 MIME 검증·5MB 제한·무작위 파일명 저장·`photo/.htaccess` 스크립트 실행 차단, `utf8mb4` + `ATTR_EMULATE_PREPARES => false` PDO 적용
