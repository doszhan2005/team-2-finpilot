# FinPilot Android (Java + XML)

Android Studio → Open → select the `android/` directory. JDK 17, Android SDK 35, Gradle wrapper 8.11.1. Minimum Android 8 (API 26).

Windows terminal:
```powershell
cd android
.\gradlew.bat testDebugUnitTest assembleDebug
```

Debug APK: `app/build/outputs/apk/debug/app-debug.apk`. This is a debug build, not a signed release. For live tests use disposable accounts only; before real users are onboarded rotate the previously exposed server secrets.

API: HTTPS `/api/v1/` on the deployed FinPilot Laravel service. The client sends JSON and Bearer JWT, keeps the session only in memory and requests a new login after expiry/process restart. Production traffic is HTTPS-only. Debug instrumentation uses a local mock endpoint; tests do not change the production database.

## Implemented in source
- Login, registration, logout and profile with role display.
- Account creation and individual currency balances; dashboard totals KZT only.
- Income and expense creation; history, filtering, editing, confirmed deletion and restore.
- Category and account CRUD; budget, warning, previous-limit restore and 50-30-20/equal planning.
- Date/period/currency statistics and category bars; PDF and CSV export via Android file picker, CSV import (generic interchange formats), exchange rates.
- Admin-only user list and role changes, enforced by the backend.
- Repository + Observer refresh after successful financial changes.

## Verification
- Android CI builds debug APK, runs JVM tests and emulator tests.
- JVM tests: decimal validation, currency separation, Observer lifecycle, Retrofit headers and filters.
- UI tests: login/add income/refresh/logout and invalid credentials/registration against an isolated mock API.
- CI success and real-device testing must be verified; source implementation is not evidence of passing tests.
- Offline write synchronization and real bank-specific integrations are not implemented; the server currently has no idempotency contract for safely replaying uncertain writes. Release signing must be done by the team with its own key.
