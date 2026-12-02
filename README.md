# FinPilot — Жеке қаржыны басқару жүйесі

**Team 2 · MVP 0.1.0 · Android + Laravel + MySQL**

[![Backend CI](https://github.com/doszhan2005/team-2-finpilot/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/doszhan2005/team-2-finpilot/actions/workflows/ci.yml)
[![Android CI](https://github.com/doszhan2005/team-2-finpilot/actions/workflows/android.yml/badge.svg?branch=main)](https://github.com/doszhan2005/team-2-finpilot/actions/workflows/android.yml)

## 1. Мәселе, мақсат және аудитория

Күнделікті кіріс пен шығыс әртүрлі жерде сақталса, артық шығынды анықтау және айлық бюджетті жоспарлау қиындайды. FinPilot — студенттерге, жас отбасыларға және жеке қаржысын бақылайтын пайдаланушыларға арналған мобильді қосымша. Мақсат — қаржылық операцияларды бір жерде тіркеу, бюджет пен қалдықты бақылау, статистиканы түсінікті көрсету.

## 2. Команда

| Қатысушы | Рөлі | Жауапкершілігі |
|---|---|---|
| [Аружан](https://github.com/arukxqw1a1a-hue) | Team Lead / Architect | Талаптар, архитектура, паттерндер, review, MVP қабылдау |
| [Еркін](https://github.com/erkinruslanuly-collab) | Backend Developer | Laravel/PHP, MySQL, REST API |
| [Жәнібек](https://github.com/zhanibekdalelkhan-collab) | Frontend / Mobile Developer | Android, Java/XML, Retrofit |
| [Досжан](https://github.com/doszhan2005) | QA & DevOps Engineer | CI, Docker, тестілеу, deployment |

## 3. Іске асырылған функциялар

- Email/құпиясөз арқылы тіркелу, кіру, шығу; User/Admin рөлдері.
- Шоттар: қолма-қол, карта, депозит; KZT/USD/EUR/RUB, Dashboard-та KZT шоттарының жиынтығы.
- Кіріс/шығыс, санаттар, тарих, іздеу, сүзгілеу, өзгерту, жою және соңғы жоюды қалпына келтіру.
- Айлық бюджет, лимит қалдығы, 80% ескерту, алдыңғы лимитті қайтару, 50/30/20 және тең бөлу.
- Күндік/айлық/жылдық статистика, санаттар үлесі, PDF/CSV экспорт, екі жалпы CSV импорт форматы, валюта бағамдары.
- Профиль; Admin үшін пайдаланушылар тізімі және рөл өзгерту. API иелік пен рөлді серверде тексереді.

[SRS және 12 User Story](SRS.md) — бастапқы талаптар. Нақты орындалу мен шектеулер төменде және [QA есебінде](docs/TESTING.md) көрсетілген.

## 4. Технологиялар

| Қабат | Технология |
|---|---|
| Mobile | Java 17, XML, Android SDK 35, minSdk 26, Gradle 8.11.1 |
| HTTP | Retrofit 2.11.0, OkHttp 4.12.0, Gson, HTTPS/JSON |
| Backend | PHP 8.5 (Docker), Laravel 13.x, Firebase PHP-JWT 7.2.2, Sanctum |
| Database | MySQL 8.4 (Docker/CI) |
| QA/DevOps | PHPUnit, Espresso, MockWebServer, Docker Compose, GitHub Actions, Northflank |

## 5. Архитектура және дерекқор

```mermaid
flowchart LR
    U[User / Admin] --> A[Android Java + XML]
    A <-->|HTTPS REST JSON /api/v1| B[Laravel API]
    B <-->|Eloquent / Repository| D[(MySQL)]
    B -->|HTTPS / cache| X[Exchange Rate API]
```

[C4 және sequence диаграммалар](docs/ARCHITECTURE.md) · [ER диаграммасы](docs/ER_DIAGRAM.md) · [ADR шешімдері](docs/ADR.md).

## 6. Іске қосу

**Демо (Android 8.0+):** [Android Studio жобасы](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498041131/artifacts/15415572273), [Debug APK архиві](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498041131/artifacts/15415467036). GitHub аккаунты қажет; Actions артефактілерінің сақтау мерзімі шектеулі. Архивті ашып APK орнатыңыз немесе Android Studio-да ішкі жоба қалтасын ашып Run басыңыз. Қосымша HTTPS демо серверіне қосылады. Тек тест аккаунтын пайдаланыңыз.

**Репозиторийден:**

```bash
git clone https://github.com/doszhan2005/team-2-finpilot.git
cd team-2-finpilot
docker compose up --build -d --wait
```

Local health: http://localhost:8000/up · Swagger: http://localhost:8000/swagger.html

Local демо деректері қажет болса: `docker compose exec app php artisan db:seed` (тек local/testing). Қолданыстағы Android build қашықтағы HTTPS API-ға бағытталған; local Docker API-мен байланыс автоматты түрде орнамайды. Жергілікті API қолдану үшін URL және қауіпсіз debug network конфигурациясын бөлек баптау қажет.

Android Studio → Open → `android/`, JDK 17 және SDK 35, Run. [Android build нұсқаулығы](android/README.md).

Production compose үшін [.env.production.example](.env.production.example) және [TESTING.md](docs/TESTING.md) қараңыз. APP_KEY, DB_PASSWORD, DB_ROOT_PASSWORD және доменді жеке орнатыңыз; құпия мәндерді GitHub-қа қоспаңыз.

## 7. Демонстрация және API

- [Health](https://p01--finpilot-backend--kttmpnmwx4bn.code.run/up)
- [Swagger UI](https://p01--finpilot-backend--kttmpnmwx4bn.code.run/swagger.html)
- API base: `https://p01--finpilot-backend--kttmpnmwx4bn.code.run/api/v1/`
- [API құжаттамасы](docs/API.md), [Postman collection](docs/FinPilot.postman_collection.json).
- [Пайдаланушы нұсқаулығы және демо сценарийі](docs/USER_GUIDE.md).

Экрандар: кіріс/тіркелу — [screen_auth.xml](android/app/src/main/res/layout/screen_auth.xml), Dashboard — [screen_dashboard.xml](android/app/src/main/res/layout/screen_dashboard.xml). Нақты интерфейс Android Studio-да немесе телефонда көрсетіледі; скриншоттар кейін жеке тіркеледі.

## 8. Design Patterns және SOLID

| Pattern | Тобы | Нақты іске асырылуы |
|---|---|---|
| Repository | Architectural | TransactionStore / TransactionRepository |
| Adapter | Structural | StandardCsvAdapter / SignedCsvAdapter |
| Strategy | Behavioral | Daily/Monthly/YearlyStatistics, бюджет жоспарлау стратегиялары |
| Builder | Creational | FinancialReportBuilder |
| Memento | Behavioral | BudgetMemento, TransactionUndo |
| Observer | Behavioral | FinanceRepository және MainActivity |

[Код сілтемелері, UML, баламалар, кемшіліктер және SOLID талдауы](docs/PATTERNS.md).

## 9. QA нәтижесі және GitHub workflow

Backend: [CI #46498040620](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498040620), 89 тест, 284 assertion, service/domain coverage 99,44% (179/180; бүкіл жоба емес). Құжаттама біріктірілгеннен кейінгі [Backend CI #46503976158](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46503976158) де сәтті. [Android CI #46498041131](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498041131): build, JVM, lint және 2 mock API UI тесті PASS. Нақты эмулятор/телефон сынақтары [TESTING.md](docs/TESTING.md) ішінде.

`main` → жеке branch → commit → PR → тәуелсіз review → CI → merge. [Issues](https://github.com/doszhan2005/team-2-finpilot/issues) · [PR](https://github.com/doszhan2005/team-2-finpilot/pulls).

## 10. Құжаттама, нұсқа және шектеулер

[SRS](SRS.md) · [Architecture](docs/ARCHITECTURE.md) · [Patterns](docs/PATTERNS.md) · [ER](docs/ER_DIAGRAM.md) · [Seed plan](docs/SEED_PLAN.md) · [ADR](docs/ADR.md) · [API](docs/API.md) · [Testing](docs/TESTING.md) · [User guide](docs/USER_GUIDE.md) · [Changelog](CHANGELOG.md).

Бұл оқу жобасының MVP демонстрациялық нұсқасы. APK — debug, жеке release кілтімен қолтаңбаланған тарату нұсқасы әлі дайын емес. Офлайн жазу синхрондауы, нақты банк API, автоматты қайталама операциялар, жинақ мақсаттары және қосымша өнім талаптары толық орындалмаған. CSV/PDF сақтау тексерілген, мазмұны бойынша толық қолмен қабылдау жүргізілмеген. Сервер құпияларын жаңарту қажет. Құжаттағы архитектуралық және қауіпсіздік сипаттамалары production аудитінің орнына жүрмейді.

Лицензия: жоба түбірінде LICENSE әзірге бекітілмеген; команда лицензияны жеке келіседі. Байланыс: команда GitHub профилдері және репозиторий Issues.
