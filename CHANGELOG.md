# FinPilot — CHANGELOG

Нұсқалар төменде құжатталған. Бұл жазба Git tag немесе GitHub Release жарияланды дегенді білдірмейді.

## [0.1.0 MVP] — 02.12.2026 (демонстрациялық baseline, release жариялау күтілуде)

### Added
- Laravel/MySQL API v1, JWT, User/Admin, шоттар, санаттар, транзакциялар, бюджет, статистика, CSV адаптерлері, валюта бағамы, PDF/CSV есептері.
- Android Java/XML клиенті, Retrofit, кіріс/шығыс CRUD, history, dashboard, profile, budget және құралдар.
- Repository, Adapter, Strategy, Builder, Memento, Observer.
- Docker Compose, backend және Android GitHub Actions, Swagger және Postman.
- SRS, ER, Architecture, Patterns, ADR, QA, User Guide.

### Fixed
- [PR #33](https://github.com/doszhan2005/team-2-finpilot/pull/33): авторизациясыз API сұранысының 500 қатесі.
- [PR #34](https://github.com/doszhan2005/team-2-finpilot/pull/34): Android SDK/lint және UI жаңарту.

### Verified
- [PR #32](https://github.com/doszhan2005/team-2-finpilot/pull/32) backend; PR #34 mobile; [PR #35](https://github.com/doszhan2005/team-2-finpilot/pull/35) QA report.
- [Backend CI](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498040620): 89 тест, 99,44% service/domain coverage.
- [Android CI](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498041131): debug build, JVM, lint, екі mock UI test. Телефонға debug APK орнатылып, тіркелу және желі қалпына келуі қолмен тексерілді.

### Remaining / release checklist
- Құжаттама PR review/merge; MVP tag `v0.1-mvp` және GitHub Release (бекітілген commit-қа, debug APK нақты белгіленсін).
- Release APK: команда жеке keystore жасап, құпияларын GitHub-қа жарияламай sign/verify етуі тиіс.
- PDF/CSV мазмұнын қабылдау; User/Admin скриншоттары; сервер құпияларын жаңарту.
- Offline write sync және SRS-тен тыс қосымша мүмкіндіктер толық дайын емес.
- Кейінгі `v0.2`, `v1.0-final` тегтері тиісті milestone аяқталғанда ғана жасалады.
