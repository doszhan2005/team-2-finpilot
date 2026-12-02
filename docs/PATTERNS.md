# FinPilot — Design Patterns және SOLID

Жобада бес GoF үлгісі үш топты қамтиды: Creational — Builder; Structural — Adapter; Behavioral — Strategy, Memento, Observer. Repository — қосымша архитектуралық үлгі. Төменде тек кодта бар кластар көрсетілген.

## 1. Repository (Architectural)

Мәселе: CRUD және иелікке қатысты дерекқор логикасын контроллерден бөлу. [TransactionStore](../backend/app/Repositories/TransactionStore.php) интерфейсі, [TransactionRepository](../backend/app/Repositories/TransactionRepository.php) іске асыруы. [AppServiceProvider](../backend/app/Providers/AppServiceProvider.php) DI binding.

```mermaid
classDiagram
    TransactionController --> TransactionStore
    TransactionStore <|.. TransactionRepository
    TransactionRepository --> Transaction
    TransactionRepository : create(userId,data)
    TransactionRepository : update(userId,id,data)
```

Баламасы — тікелей Eloquent сұраныстары. Артықшылығы: CRUD және иелікті орталықтандыру; кемшілігі: қосымша интерфейс және mapping. Барлық модельдер Repository арқылы жұмыс істейді деген тұжырым жасалмайды. Тест: [TransactionApiTest](../backend/tests/Feature/TransactionApiTest.php).

## 2. Adapter (Structural)

Мәселе: екі CSV форматын бірыңғай ішкі транзакцияға айналдыру. [CsvAdapter](../backend/app/Domain/Finance/CsvAdapter.php), [StandardCsvAdapter](../backend/app/Domain/Finance/StandardCsvAdapter.php), [SignedCsvAdapter](../backend/app/Domain/Finance/SignedCsvAdapter.php), [CsvImportController](../backend/app/Http/Controllers/CsvImportController.php).

```mermaid
classDiagram
    CsvImportController --> CsvAdapter
    CsvAdapter <|.. StandardCsvAdapter
    CsvAdapter <|.. SignedCsvAdapter
    CsvAdapter : delimiter()
    CsvAdapter : header()
    CsvAdapter : normalize(row)
```

Standard: date,type,amount,category,description. Signed: date;signed_amount;category;description. Екі адаптер бірдей ішкі формат береді; CSV импорты 500 жолға дейін атомарлы. Балама — бір үлкен if/else parser. Артықшылығы: формат қосу жеңіл; кемшілігі: әр форматты бөлек қолдау, нақты банк форматтарына кепілдік жоқ. Тест: [FinancePatternsTest](../backend/tests/Unit/FinancePatternsTest.php), [FinanceModulesTest](../backend/tests/Feature/FinanceModulesTest.php).

## 3. Strategy (Behavioral)

Мәселе: таңдалған кезеңге сәйкес статистика алгоритмін ауыстыру. [StatisticsStrategy](../backend/app/Domain/Finance/StatisticsStrategy.php), [DailyStatistics](../backend/app/Domain/Finance/DailyStatistics.php), [MonthlyStatistics](../backend/app/Domain/Finance/MonthlyStatistics.php), [YearlyStatistics](../backend/app/Domain/Finance/YearlyStatistics.php). Контекст — [StatisticsController](../backend/app/Http/Controllers/StatisticsController.php). Бюджет жоспарлау: [BudgetAllocationStrategy](../backend/app/Domain/Finance/BudgetAllocationStrategy.php), [FiftyThirtyTwenty](../backend/app/Domain/Finance/FiftyThirtyTwenty.php), [EqualEnvelopes](../backend/app/Domain/Finance/EqualEnvelopes.php).

```mermaid
classDiagram
    StatisticsController --> StatisticsStrategy
    StatisticsStrategy <|.. DailyStatistics
    StatisticsStrategy <|.. MonthlyStatistics
    StatisticsStrategy <|.. YearlyStatistics
    StatisticsStrategy : calculate(calculator,rows,date)
```

Баламасы — бір есептеу әдісінде барлық шарт. Артықшылығы: алгоритм бөлек, тестілеу ыңғайлы; кемшілігі: шағын кластар саны артады, controller жаңа стратегияны таңдауға бейімделуі керек. Тест: [FinanceCalculatorEdgeCasesTest](../backend/tests/Unit/FinanceCalculatorEdgeCasesTest.php), [FinancePatternsTest](../backend/tests/Unit/FinancePatternsTest.php).

## 4. Builder (Creational)

[FinancialReportBuilder](../backend/app/Domain/Finance/FinancialReportBuilder.php) есепті period → totals → categories → build кезеңдерімен құрады; [StatisticsController](../backend/app/Http/Controllers/StatisticsController.php) пайдаланады.

```mermaid
classDiagram
    StatisticsController --> FinancialReportBuilder
    FinancialReportBuilder : period(period,date,currency)
    FinancialReportBuilder : totals(totals)
    FinancialReportBuilder : categories(categories)
    FinancialReportBuilder : build()
```

Баламасы — бір үлкен array literal. Артықшылығы: кезеңдер анық, ақша форматтау бір жерде; кемшілігі: builder mutable және қадамдарды дұрыс шақыру жауапкершілігі клиентте. Тест: [FinancePatternsTest](../backend/tests/Unit/FinancePatternsTest.php), [MonthlyReportTest](../backend/tests/Feature/MonthlyReportTest.php).

## 5. Memento (Behavioral)

[BudgetMemento](../backend/app/Domain/Finance/BudgetMemento.php) previous_amount сақтап, қалпына келтіреді; [TransactionUndo](../backend/app/Domain/Finance/TransactionUndo.php) [TransactionMemento](../backend/app/Models/TransactionMemento.php) арқылы snapshot сақтайды. Жоюды 10 минут ішінде бір рет қайтаруға болады; қалпына келген транзакция жаңа ID алады.

```mermaid
classDiagram
    BudgetMemento --> Budget
    BudgetMemento : change(budget,amount)
    BudgetMemento : restore(budget)
    TransactionUndo --> TransactionMemento
    TransactionUndo --> TransactionStore
```

Баламасы — толық event sourcing немесе барлық өзгерісті сақтау. Артықшылығы: қарапайым undo; кемшілігі: шектеулі тарих, байланысты шот/санат сақталуы қажет. Тест: [FinanceModulesTest](../backend/tests/Feature/FinanceModulesTest.php).

## 6. Observer (Behavioral)

[FinanceRepository.java](../android/app/src/main/java/kz/finpilot/app/FinanceRepository.java) observe/remove/publish; [MainActivity.java](../android/app/src/main/java/kz/finpilot/app/MainActivity.java) өзгеріс туралы хабар алып, ағымдағы экран деректерін қайта сұрайды. LiveData қолданылмайды.

```mermaid
classDiagram
    FinanceRepository --> Observer
    MainActivity ..> Observer : callback
    FinanceRepository : observe(observer)
    FinanceRepository : remove(observer)
    FinanceRepository : publish()
    Observer : changed()
```

Баламасы — әр CRUD операциясынан кейін UI-ды тікелей қолмен жаңарту. Артықшылығы: ортақ хабарлау; кемшілігі: observer lifecycle және қосымша желілік сұраныстар. Бұл push notification емес. Тест: [FinanceRepositoryTest](../android/app/src/test/java/kz/finpilot/app/FinanceRepositoryTest.java), [FinanceUiTest](../android/app/src/androidTest/java/kz/finpilot/app/FinanceUiTest.java).

## 7. SOLID — нақты мысалдар және шектеулер

| Қағида | Кодтағы мысал |
|---|---|
| S — Single Responsibility | Money және FinancialReportBuilder есеп/форматтау міндеттерін бөледі. MainActivity бірнеше міндет атқарады, refactoring қажет. |
| O — Open/Closed | CsvAdapter арқылы жаңа формат қосуға болады; таңдау логикасын жаңарту қажет. |
| L — Liskov Substitution | StandardCsvAdapter және SignedCsvAdapter бір CsvAdapter келісімін сақтайды; StatisticsStrategy іске асырулары ортақ calculate келісіміне сәйкес. |
| I — Interface Segregation | CsvAdapter тек delimiter/header/normalize, TransactionStore тек транзакция CRUD ұсынады. |
| D — Dependency Inversion | TransactionStore және StatisticsCalculator интерфейстері AppServiceProvider-де нақты іске асыруларға bind етіледі. |

Бұл мысалдар барлық код SOLID-ке толық сәйкес деген аудит қорытындысы емес. Нақты тест нәтижелері [TESTING.md](TESTING.md) ішінде.
