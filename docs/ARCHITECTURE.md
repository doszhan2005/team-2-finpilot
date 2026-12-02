# FinPilot — Жүйе архитектурасы

## 1. Контекст және контейнерлер (C4)

```mermaid
flowchart LR
    U["User: жеке қаржысын басқарады"]
    A["Admin: пайдаланушылар рөлдерін басқарады"]
    subgraph F["FinPilot System"]
      M["Mobile: Java/XML + Retrofit"]
      B["API: PHP / Laravel 13"]
      D[("MySQL 8.4")]
      M <-->|HTTPS JSON /api/v1| B
      B <-->|SQL / Eloquent| D
    end
    U --> M
    A --> M
    B -->|HTTPS, cached| X["External exchange-rate API"]
```

Android MySQL-ға тікелей қосылмайды. Laravel валидацияны, авторизацияны, бизнес-логиканы, дерекқорға жазуды басқарады. Құпиясөз бен Bearer токен логқа шығарылмайды.

## 2. Компоненттер және нақты файлдар

| Компонент | Қызметі / код |
|---|---|
| Presentation | [MainActivity.java](../android/app/src/main/java/kz/finpilot/app/MainActivity.java), [XML](../android/app/src/main/res/layout): экрандар, енгізу, навигация |
| Network | [Api.java](../android/app/src/main/java/kz/finpilot/app/Api.java), [ApiClient.java](../android/app/src/main/java/kz/finpilot/app/ApiClient.java): Retrofit, Gson, OkHttp |
| Mobile state | [Session.java](../android/app/src/main/java/kz/finpilot/app/Session.java), [FinanceRepository.java](../android/app/src/main/java/kz/finpilot/app/FinanceRepository.java): жедел жадтағы сессия, async сұраныс, observer |
| API routes | [routes/api.php](../backend/routes/api.php): v1 және legacy үйлесімді маршруттар |
| HTTP layer | [Controllers](../backend/app/Http/Controllers), [Middleware](../backend/app/Http/Middleware): validation, JWT, рөл/иелік |
| Domain/service | [Finance](../backend/app/Domain/Finance), [FinanceCalculator.php](../backend/app/Services/FinanceCalculator.php): есеп, импорт, бюджет, undo |
| Data access | [Repositories](../backend/app/Repositories), [Models](../backend/app/Models), [AppServiceProvider.php](../backend/app/Providers/AppServiceProvider.php): интерфейстік DI, Eloquent |
| Database | [Migrations](../backend/database/migrations), [Seeders](../backend/database/seeders) |

Android құрылымы қазіргі уақытта бір негізгі Activity және бірнеше XML экраннан тұрады; қалған формалар Java-да динамикалық құрылады. MVVM/LiveData қолданылды деп есептелмейді. MainActivity көлемі үлкен: оны экрандық компоненттерге бөлу кейінгі refactoring міндеті.

## 3. Sequence 1 — тіркелу/кіру

```mermaid
sequenceDiagram
    actor U as User
    participant A as MainActivity
    participant R as Retrofit
    participant L as AuthController
    participant D as MySQL
    U->>A: Email/password
    A->>A: Клиенттік validation
    A->>R: register немесе login
    R->>L: POST /api/v1/login (register баламасы)
    L->>D: Пайдаланушыны тексеру/жасау
    D-->>L: User + role
    alt Деректер дұрыс
        L->>D: Токен хэшін сақтау
        L-->>R: 200 login / 201 register + JWT
        R-->>A: Auth DTO
        A->>A: Session.set(token), dashboard()
    else Қате деректер
        L-->>R: 401/422
        R-->>A: Қате хабарламасы
    end
```

Жүйеде JWT HS256 қолданылады; Sanctum жазбасы арқылы сессияны қайтарып алуға болады, legacy opaque token үйлесімділігі сақталған. Токен Android құрылғысында файлға жазылмайды.

## 4. Sequence 2 — шығыс енгізу және UI жаңарту

```mermaid
sequenceDiagram
    actor U as User
    participant A as MainActivity
    participant R as FinanceRepository/Retrofit
    participant C as TransactionController
    participant S as TransactionStore
    participant D as MySQL
    U->>A: Шот, санат, сома, күн
    A->>A: Money.positive + date validation
    A->>R: createTransaction(data)
    R->>C: POST /api/v1/transactions + Bearer
    C->>C: JWT, validation, ownership
    C->>S: create(userId, data)
    S->>D: INSERT
    D-->>S: Transaction
    S-->>C: Model
    C-->>R: 201 JSON
    R-->>A: Success callback
    A->>R: publish()
    R-->>A: Observer.changed()
    A->>R: GET accounts/statistics
    R-->>A: Жаңартылған сервер деректері
    A-->>U: Баланс және кіріс/шығыс
```

Сәтсіз сұраныста observer жарияланбайды. Желілік қате клиентте status 0 ретінде өңделеді; сервер HTTP 401 болса белсенді сессия тазаланады. Қайта қосылғанда экранды қайта ашып деректі жүктеуге болады. Офлайн жазу кезегі жоқ.

## 5. API, ER және деректер тұтастығы

[API.md](API.md) — толық v1 келісімі, [ER_DIAGRAM.md](ER_DIAGRAM.md) — нақты кестелер. 1:N — user→accounts/transactions/budgets; M:N — budget↔category және transaction↔tag. Ақша MySQL DECIMAL(12,2), серверде бүтін minor units, Android-та BigDecimal арқылы өңделеді. KZT жалпы баланс пен айлық таза кіріс бір ұғым емес: шоттың бастапқы қалдығы балансқа кіреді.

## 6. Deployment және CI

```mermaid
flowchart TB
    G[GitHub main] --> CI[Actions backend / android]
    CI --> A[Debug APK artifact]
    G --> N["Northflank Laravel / Apache"]
    P[Android phone] -->|HTTPS| N
    N -->|Private connection| M[(MySQL add-on)]
```

Local: `docker compose up --build -d --wait`; local DB сыртқы портқа шығарылмайды. Қашықтағы HTTPS сервер бұрын қолмен тексерілген. [QA және DevOps](TESTING.md). Production compose конфигурациясы бөлек, Northflank ортасымен бірдей деп есептелмейді.

## 7. Design Review — MVP

- [PATTERNS.md](PATTERNS.md): алты нақты паттерн, SOLID және шектеулер.
- [ADR.md](ADR.md): клиент-сервер, DI, JWT, ақша дәлдігі, offline стратегиясы.
- Бөлінген controller/domain/repository тестілеуді жеңілдетеді, бірақ барлық класс толық SOLID немесе барлық әдіс 30 жолдан қысқа деп расталмаған.
- CI 89 backend тесті мен екі оқшауланған UI сынағын растады; нақты телефон сынақтары QA есебінде бөлек.
- Release signing, бұрын жария болған сервер құпияларын ауыстыру, офлайн синхрондау, экспорт мазмұнын қабылдау және UI refactoring — ашық шектеулер.

Team Lead / Architect: Аружан. Бұл құжат іске асырылған main кодының архитектуралық шолуы; бұрынғы жоспарды алмастырады.
