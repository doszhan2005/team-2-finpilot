# FinPilot — Тестілеу (QA & DevOps)

## 1. Тестілеу стратегиясы

| Түрі | Құрал | Қорытынды талап | Тексеріс |
|---|---|---|---|
| Unit | PHPUnit | ≥ 40 | Қаржылық есептеу, шекаралық мәндер, валидация |
| Integration | Laravel Testing + MySQL | ≥ 10 | REST API, рөлдер, токен, CRUD, деректерді оқшаулау |
| E2E / UI | Android instrumentation / Espresso | ≥ 2 | Нақты мобильді қосымшаның негізгі пайдаланушы жолдары |
| Coverage | PCOV + PHPUnit | ≥ 60% | Service/domain қабатының орындалған жолдары |

Тесттер оқшауланған және анық assertions қолданады. Integration тесттеріне жеке тест дерекқоры қолданылады; production дерекқорында тесттерді іске қосуға болмайды.

## 2. Автоматтандырылған тесттер

| Файл | Тест сценарийлері | Мақсаты |
|---|---:|---|
| [FinanceCalculatorTest.php](../backend/tests/Unit/FinanceCalculatorTest.php) | 10 | Кіріс, шығыс, баланс, бюджет, статистика |
| [FinanceCalculatorEdgeCasesTest.php](../backend/tests/Unit/FinanceCalculatorEdgeCasesTest.php) | 30 | Бос тізім, шекаралық сома, артық шығыс, қате түр, күнтізбелік шекаралар |
| [AuthenticationApiTest.php](../backend/tests/Feature/AuthenticationApiTest.php) | 10 | Тіркелу, пароль хэші, токен, рөлдер, рұқсат |
| [TransactionApiTest.php](../backend/tests/Feature/TransactionApiTest.php) | 13 | CRUD, санаттар, сома валидациясы, басқа пайдаланушының жазбасын қорғау |
| [ExampleTest.php](../backend/tests/Feature/ExampleTest.php) | 1 | Web түбірлік маршруттың қолжетімділігі |
| [FinancePatternsTest.php](../backend/tests/Unit/FinancePatternsTest.php) | 5 | Ақша есептеуі, Strategy, Builder, CSV Adapter |
| [FinanceModulesTest.php](../backend/tests/Feature/FinanceModulesTest.php) | 9 | Шоттар, бюджет, статистика, CSV, тегтер, сыртқы API fake, Memento |
| [JwtApiTest.php](../backend/tests/Feature/JwtApiTest.php) | 4 | JWT, legacy үйлесімділік, мерзім және қолтаңба |
| [BackendContractTest.php](../backend/tests/Feature/BackendContractTest.php) | 4 | Профиль, Admin, M:N бюджет, бірыңғай қате форматы |
| [MonthlyReportTest.php](../backend/tests/Feature/MonthlyReportTest.php) | 1 | Айлық JSON/CSV есебі және қауіпсіз экспорт |

## 3. Расталған нәтиже

### Соңғы біріктірілген main нұсқасы — 01.12.2026

Commit `86a85f8` (PR #34), [Backend CI №46498040620](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498040620):

| Көрсеткіш | Нәтиже |
|---|---|
| Unit | 45/45, 67 assertions |
| Feature (MySQL) | 44/44, 217 assertions |
| Барлығы | 89 tests, 284 assertions |
| Service/domain coverage | 99,44% (179/180), минимум 60% |
| Pint, Docker startup, health, нақты Apache HTTP JWT smoke | PASS |

[Android CI №46498041131](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498041131): Android build, JVM tests, lint, debug/release build және екі оқшауланған emulator UI сынағы сәтті аяқталды. Debug APK artifact — `finpilot-debug`; release build қолтаңбаланған тарату APK-сы дегенді білдірмейді.

### Алдыңғы Backend PR #32 нәтижесі

[CI run №46388835505](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46388835505), commit `004bb8f` (Backend PR #32):

| Көрсеткіш | Нәтиже |
|---|---|
| Unit | 45 passed, 67 assertions |
| Feature | 42 passed, 213 assertions (41 API integration + 1 web smoke) |
| Барлығы | 87 tests, 280 assertions |
| Service/domain line coverage | 99,44% (179/180), минимум 60% |
| Laravel Pint / MySQL 8.4 / Docker startup | PASS |

Coverage scope: `backend/app/Services` және `backend/app/Domain`. Unit және Feature suite бірге орындалып, coverage есептеледі. Сыртқы валюта API-ы тесттерде fake арқылы тексерілген; live provider қолжетімділігі бөлек тексеріледі.

### Бұрынғы QA baseline (тарихи нәтиже)

[CI run №46165515147](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46165515147), commit `e96ff45`:

| Көрсеткіш | Нәтиже |
|---|---|
| Unit | 40 passed, 55 assertions |
| Feature | 24 passed, 86 assertions (23 API integration + 1 web smoke) |
| Service line coverage | 100% (59/59), минимум 60% |
| Laravel Pint | PASS |
| MySQL integration | PASS |
| Coverage report | GitHub Actions artifact: `backend-service-coverage` |

Бұрынғы 100% coverage тек `backend/app/Services` (FinanceCalculator) кодына қатысты. Бұл тарихи өлшем; жаңа scope жоғарыда көрсетілген. Екі көрсеткіш те бүкіл Laravel немесе Android қосымшасының coverage-і емес.

## 4. Тесттерді іске қосу

Жобаның backend қалтасында:

```bash
composer install
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
vendor/bin/pint --test
```

Жергілікті Feature тесттері әдепкіде SQLite in-memory қолданады; CI арнайы MySQL 8.4 тест базасын іске қосады.

PCOV немесе Xdebug қолжетімді болғанда:

```bash
vendor/bin/phpunit --coverage-text --coverage-clover build/coverage.xml
```

CI: [workflow](../.github/workflows/ci.yml) — build → linter → unit → MySQL integration → coverage gate. Coverage 60%-дан төмен болса, CI сәтсіз аяқталады.

## 5. Docker және серверлік орта

Жергілікті іске қосу (репозиторий түбірінде, Docker Desktop/Engine және Compose қажет):

```bash
docker compose up --build -d --wait
docker compose ps
```

- Health: http://localhost:8000/up
- Swagger: http://localhost:8000/swagger.html
- API: http://localhost:8000/api
- MySQL сыртқы портқа шығарылмайды; дерекқор volume ішінде сақталады.
- Қолданба Apache/PHP арқылы іске қосылады. Жергілікті demo параметрлерін production-да қолдануға болмайды.
- `docker compose down` контейнерлерді тоқтатады; `down -v` дерекқорды жоятындықтан тек бір реттік CI ортасында қолданылады.

Production конфигурациясы: [compose.production.yaml](../compose.production.yaml). Қашықтағы серверге орналастыру үшін Docker орнатылған VPS, сол IP-ге бағытталған домен және ашық 80/443 порттары керек.

```bash
cp .env.production.example .env.production
chmod 600 .env.production
```

`.env.production` ішінде нақты доменді, кездейсоқ APP_KEY және екі бөлек күшті MySQL паролін орнату керек. APP_KEY үшін `openssl rand -base64 32` нәтижесінің алдына `base64:` қосылады. Парольдер үшін `openssl rand -hex 32` екі рет қолдануға болады. Бұл мәндер GitHub-қа жіберілмейді.

```bash
docker compose --env-file .env.production -f compose.production.yaml up --build -d --wait
docker compose --env-file .env.production -f compose.production.yaml ps
```

Caddy доменге HTTPS сертификатын автоматты алуға арналған; Laravel `APP_DEBUG=false`, JSON stderr логтары және ішкі MySQL желісі қолданылады. Деплойдың нақты нәтижесі VPS, DNS және HTTPS тексерілгеннен кейін ғана расталады.

## 6. Android автоматтандырылған тесттері

[FinanceUiTest.java](../android/app/src/androidTest/java/kz/finpilot/app/FinanceUiTest.java) — AndroidJUnit4, Espresso және MockWebServer:

| ID | Сценарий | Нәтиже |
|---|---|---|
| UI-01 | Кіру → 1 000 KZT кіріс → баланс 50 000-нан 51 000 KZT-ге жаңарады → logout | PASS |
| UI-02 | Қате пароль → ескерту → тіркелу → Dashboard | PASS |

Бұл тесттер нақты Android интерфейсін оқшауланған mock API арқылы тексереді; production MySQL-ды пайдаланбайды. Нақты HTTPS сервермен қолмен орындалған қабылдау сынақтары бөлек көрсетіледі.

Android жобасын жергілікті тексеру (JDK 17, Android SDK 35 және эмулятор қажет):

```powershell
cd android
.\gradlew.bat testDebugUnitTest lintDebug assembleDebug
.\gradlew.bat connectedDebugAndroidTest
```

## 7. QA қабылдау есебі — 01.12.2026

Жауапты рөл: QA & DevOps Engineer. Тексеру нысаны: FinPilot Java Android клиенті, Laravel REST API v1, MySQL. Тест ортасы: Android Studio эмуляторы, нақты Android телефон, Northflank HTTPS сервері. Дәлелдер: жоғарыдағы CI нәтижелері, PR #34 және команда мүшесінің қолмен сынау нәтижелері. Құрылғының моделі мен ОС нұсқасы нақты телефон үшін тіркелмеген.

| ID | Қабылдау сынағы | Нәтиже / дәлел |
|---|---|---|
| QA-01 | Debug APK орнату және қосымшаны ашу | PASS — эмулятор және нақты телефон |
| QA-02 | Тіркелу, басты бетті ашу | PASS — нақты телефонда пайдаланушы растады; UI-02 де PASS |
| QA-03 | Кіру, серверден дерек алу | PASS — эмулятор, телефон |
| QA-04 | Кіріс және шығыс қосу | PASS — эмулятор, нақты API |
| QA-05 | Тарих, өзгерту, жою, жоюды болдырмау | PASS — эмулятор |
| QA-06 | Бюджет және статистика | PASS — бюджет экраны және статистика тексерілді; соңғы бюджет сомасының жеке скриншоты алынбаған |
| QA-07 | Dashboard есептеуі | PASS — баланс 200 000 KZT, айлық кіріс 170 000 KZT, шығыс 20 000 KZT (тест деректері) |
| QA-08 | Интернетті өшіру, тарихты ашу | PASS — нақты телефонда «Интернет байланысын тексер» ескертуі көрсетілді |
| QA-09 | Интернетті қосу, тарихты қайта ашу | PASS — нақты телефонда деректер қайта көрсетілді |
| QA-10 | PDF/CSV экспорт | PARTIAL — файл сақтау расталды, экспорт мазмұны бөлек тексерілмеді |
| QA-11 | Қате пароль | PASS — mock API UI-02 |
| QA-12 | Авторизациясыз сұраныс, JWT | PASS — Backend CI, нақты Apache HTTP smoke |

Телефондағы QA-02, QA-08 және QA-09 — пайдаланушының тікелей растауы; автоматтандырылған CI нәтижесі ретінде есептелмейді.

## 8. Ақаулар және қайта тексеру

| Ақау | Түзету / нәтиже |
|---|---|
| Авторизациясыз API сұранысы 500 қайтарды | [PR #33](https://github.com/doszhan2005/team-2-finpilot/pull/33): API guest redirect түзетілді; нақты HTTP JWT сынағы қайта өтті |
| Android SDK / lint үйлесімділік мәселелері | [PR #34](https://github.com/doszhan2005/team-2-finpilot/pull/34): Android CI екі job сәтті аяқталды |

Қабылдау кезінде жаңа ақау расталмады. Анықталған бұрынғы ақаулар тиісті PR-ларда құжатталған. Жаңа ақау табылса, GitHub Issues-та орта, қайталау қадамдары, күтілетін және нақты нәтиже жазылады.

## 9. DevOps және демонстрация

- [GitHub Actions Backend](../.github/workflows/ci.yml) және [Android CI](../.github/workflows/android.yml) — автоматтандырылған build, тесттер, lint және артефактілер.
- Demo API: https://p01--finpilot-backend--kttmpnmwx4bn.code.run/api/v1/
- Health: https://p01--finpilot-backend--kttmpnmwx4bn.code.run/up
- Swagger: https://p01--finpilot-backend--kttmpnmwx4bn.code.run/swagger.html
- [Debug APK артефакті](https://github.com/doszhan2005/team-2-finpilot/actions/runs/46498041131/artifacts/15415467036) — GitHub аккаунты қажет.
- Қауіпсіздік: сервер құпиялары репозиторийге енгізілмейді; бұрын ашылып қалған құпияларды жаңарту қажет.

## 10. Қорытынды және шектеулер

Issue #16 бойынша негізгі Android қабылдау сынақтары және желі қалпына келу сынағы өтті. QA есебі команда review-ына ұсынылады. PDF/CSV мазмұнын қосымша тексеру, offline write synchronization, production құпияларын жаңарту және қолтаңбаланған release APK — қалған жұмыстар. Coverage тек backend service/domain қабатына қатысты. Нәтиже бүкіл өнімнің production-ға толық дайын екендігін білдірмейді.

[Issue #16](https://github.com/doszhan2005/team-2-finpilot/issues/16). Есеп AI көмегімен нақты CI журналдары мен команда мүшесінің қолмен сынау нәтижелері негізінде дайындалды.
