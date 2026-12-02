# FinPilot — Architecture Decision Records

Күні: 02.12.2026. Төмендегі шешімдер іске асырылған кодқа негізделген ретроспективалық ADR; командалық review арқылы бекітіледі.

## ADR-001 — Android/Laravel/MySQL клиент-сервер архитектурасы

Күйі: іске асырылған. Контекст: бір мобильді клиент, орталық дерекқор, ортақ авторизация.
Шешім: Android Java/XML + Retrofit арқылы HTTPS REST JSON; Laravel/PHP бизнес-логикасы; MySQL.
Баламалар: тікелей MySQL клиенті, Firebase, Flutter. Тікелей DB қауіпсіздік пен бизнес-логиканы клиентке таратады; балама технологиялар бекітілген стекке сәйкес емес.
Салдары: сервер қолжетімділігіне тәуелділік, API келісімін қолдау қажет; клиент пен сервер тәуелсіз дамиды.
Дәлел: [Architecture](ARCHITECTURE.md), [ApiClient](../android/app/src/main/java/kz/finpilot/app/ApiClient.java).

## ADR-002 — Интерфейстік DI және Repository

Күйі: іске асырылған. Контекст: транзакция CRUD кодын контроллерден бөлу, есептеулерді тестілеу.
Шешім: TransactionStore → TransactionRepository, StatisticsCalculator → FinanceCalculator binding.
Баламасы: контроллер ішінде тікелей Eloquent және есептеу. Салдары: қосымша абстракция, тәуелділікті ауыстыруға мүмкіндік; барлық модельдер Repository-ге көшірілмеген.
Дәлел: [AppServiceProvider](../backend/app/Providers/AppServiceProvider.php), [Patterns](PATTERNS.md).

## ADR-003 — JWT және сессияны қайтарып алу

Күйі: іске асырылған. Контекст: мобильді REST API, User/Admin, logout.
Шешім: JWT HS256, HTTPS, Sanctum жазбасындағы хэш арқылы revoke; Android токені тек process memory-де. Legacy opaque token үйлесімді.
Баламасы: тек opaque token, OAuth2 сыртқы провайдері, токенді дискіде сақтау.
Салдары: қайта кіру қажет болуы мүмкін; revoke үшін дерекқор тексеріледі. APP_KEY ауыстыру белсенді токендерге әсер етеді; бұрын ашылып қалған құпияларды жаңарту қажет.
Дәлел: [JwtSession](../backend/app/Domain/Auth/JwtSession.php), [Session](../android/app/src/main/java/kz/finpilot/app/Session.java), [QA](TESTING.md).

## ADR-004 — Ақша дәлдігі және валюта оқшаулауы

Күйі: іске асырылған. Контекст: floating-point дөңгелектеу қатесі және валюталарды тікелей қосудың мағынасыздығы.
Шешім: DB DECIMAL, backend integer minor units, Android BigDecimal, API decimal string. KZT баланс тек KZT шоттарын қамтиды.
Баламасы: double/float, автоматты FX conversion. Салдары: дәлдік, бірақ форматтау/валидация коды қажет; валюталарды бөлек қарау керек.
Дәлел: [Backend Money](../backend/app/Domain/Finance/Money.php), [Android Money](../android/app/src/main/java/kz/finpilot/app/Money.java).

## ADR-005 — Offline write sync-ты кейінге қалдыру

Күйі: MVP шектеуі. Контекст: желі үзілгенде POST орындалды ма белгісіз болуы мүмкін; қайта жіберу қос транзакцияға әкеледі.
Шешім: желілік қате хабарламасы, автоматты retry жоқ, қайта қосылғанда оқу сұранысын жаңарту; тұрақты offline write queue әзірге жоқ.
Баламасы: Room + outbox + idempotency key + conflict resolution. Бұл бөлек серверлік келісім мен тесттерді талап етеді.
Салдары: жазу үшін интернет керек; нақты телефонда желі үзілуі/қалпына келуі тексерілген.
Дәлел: [ApiClient](../android/app/src/main/java/kz/finpilot/app/ApiClient.java), [QA](TESTING.md).
