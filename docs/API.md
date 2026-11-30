# FinPilot REST API

Base URL: `/api/v1/`. Legacy `/api/` routes remain available for older clients.
Use HTTPS, Accept: application/json and Authorization: Bearer <token> for protected routes.
Versioned register/login returns HS256 JWT access tokens (1-hour lifetime), signed using a key derived from APP_KEY and stored only as SHA-256 hashes for revocation. Logout revokes the current token. Legacy /api/register and /api/login still return opaque Sanctum tokens; protected endpoints accept both. Do not log or share tokens. This is JWT authentication, not OAuth2.

| Method | Route | Request / purpose |
|---|---|---|
| POST | /register | name, email, password |
| POST | /login | email, password |
| POST | /logout | Revoke current token |
| GET / PUT | /profile | Own profile / name, email, current_password (required for email change) |
| GET | /categories | Owned categories |
| POST | /categories | name, type |
| PUT / DELETE | /categories/{id} | Rename (name) / delete unused category |
| GET | /transactions | v1: paginated data; page, per_page (1–100), type, from, to, search, category_id, account_id |
| POST | /transactions | category_id, optional account_id, type, amount, transaction_date, description |
| GET / PUT / DELETE | /transactions/{id} | Owned transaction |
| POST | /transactions/{id}/restore | Undo deletion within 10 minutes, returns a new transaction ID; one use |
| POST | /transactions/import | format, csv (UTF-8 text), optional account_id; max 500 rows |
| GET / POST | /accounts | List balances / name, type (cash/card/deposit), currency, opening_balance |
| PUT / DELETE | /accounts/{id} | Rename / delete unused account |
| GET / POST | /budgets | month (YYYY-MM) / month, amount, optional category_id OR category_ids (1–30 expense categories), currency |
| POST | /budgets/{id}/restore | Restore previous amount once |
| POST | /budgets/plan | income, strategy (50-30-20/equal) |
| GET | /statistics | period (daily/monthly/yearly), date (YYYY-MM-DD), currency |
| GET | /reports/monthly | month (YYYY-MM), currency; JSON report for mobile PDF rendering |
| GET | /reports/monthly.csv | month, currency; downloadable UTF-8 CSV (Excel compatible, not XLSX) |
| GET / POST | /tags | List / name |
| PUT | /transactions/{id}/tags | tag_ids (array of owned tag IDs) |
| GET | /exchange-rates | base (KZT/USD/EUR/RUB); external provider, one-hour cache |
| GET | /admin/users | Admin only, v1 paginated |
| PUT | /admin/users/{id}/role | Admin only; role (user/admin); cannot change own role |

Amount responses use decimal strings. Statistics and budget amounts are in the selected currency; legacy transactions without an account are KZT. Statistics balance is transaction net flow (not total account opening balances). Budget status includes spent, remaining, used_percent and warning (>=80%).
HTTP 200/201/204 success; 400 malformed JSON; 401 unauthenticated; 403 forbidden; 404 missing or not owned; 409 conflict; 422 validation (message and errors); 429 rate limit; 503 FX provider unavailable.

All API error responses use {"status": 422, "message": "Validation failed", "errors": {"field": ["reason"]}} (errors is an empty object for non-validation failures). Request logs contain route template, method, status and duration; successful authenticated mutations record only action and owner in activity_logs, not payloads or credentials.

## CSV formats

Standard comma-separated:
```csv
date,type,amount,category,description
2026-11-30,income,10000,Salary,November
```

Signed semicolon-separated (negative = expense):
```csv
date;signed_amount;category;description
2026-11-30;-2500,50;Food;Lunch
```

Import validates every row before saving; malformed input does not partially import. These are documented interchange formats, not verified bank-specific exports. Re-importing a file currently creates duplicate transactions.

## Patterns

Repository: TransactionRepository. Adapter: StandardCsvAdapter, SignedCsvAdapter.
Strategy: DailyStatistics, MonthlyStatistics, YearlyStatistics, FiftyThirtyTwenty, EqualEnvelopes.
Builder: FinancialReportBuilder. Memento: BudgetMemento (previous amount).
Swagger UI: /swagger.html. Exchange rate data: https://www.exchangerate-api.com (not financial trading quotes).

Local seed: `php artisan db:seed` creates a demo user, default categories and cash account only in local/testing environments. Never use local demo credentials in production.

## Сұраныс және жауап мысалдары

Тіркелу / кіру: `POST /api/v1/login` → `{"email":"demo@example.com","password":"demo-only-password"}`.
Сәтті жауапта `message`, `user`, `role`, `token` болады. JWT-ді Bearer ретінде жіберу керек.

`POST /api/v1/transactions`:
```json
{"category_id":1,"type":"income","amount":"150000.00","transaction_date":"2026-11-30","description":"Жалақы"}
```
201 жауабының үлгісі:
```json
{"id":12,"user_id":1,"category_id":1,"account_id":null,"type":"income","amount":"150000.00","transaction_date":"2026-11-30","description":"Жалақы"}
```
Нақты category_id және account_id мәндерін өз аккаунтыңыздың API жауабынан алу керек.

`POST /api/v1/budgets` → `{"month":"2026-11","amount":"100000.00","currency":"KZT"}`.
Жауапта spent, remaining, used_percent, warning көрсетіледі. Мысалы, spent=80000.00 кезінде used_percent=80 және warning=true.

`GET /api/v1/transactions?page=1&per_page=20` → пагинация объектісі: current_page, data, per_page, total, last_page.

`GET /api/v1/reports/monthly?month=2026-11&currency=KZT` → period, date, currency, income, expense, balance, categories.

## Postman

[FinPilot.postman_collection.json](FinPilot.postman_collection.json) файлын Postman Import арқылы ашыңыз. Әдепкі URL жергілікті Docker серверіне бағытталған; тек арнайы тесттік базаны пайдаланыңыз. Email-ды бірегей демо мәнге өзгертіңіз. Register/Login сәтті болса token, кейін қажетті ID-лар collection variables арқылы сақталады. Admin сұраныстары бөлек және қолмен іске қосылады. Нақты токенді ортақ репозиторийге сақтамаңыз.

## Backend SOLID мысалдары

- SRP: CsvImportController импортты үйлестіреді, CsvAdapter дерек пішінін түрлендіреді.
- OCP: жаңа CSV немесе есептеу алгоритмі тиісті интерфейсті жүзеге асыра алады.
- LSP: DailyStatistics, MonthlyStatistics, YearlyStatistics бір StatisticsStrategy келісіміне сәйкес.
- ISP: StatisticsCalculator тек кезеңдік есептеу әдістерін қамтиды; TransactionStore сақтау әрекеттерін бөледі.
- DIP: TransactionController және TransactionUndo TransactionStore интерфейсіне, статистика StatisticsCalculator интерфейсіне тәуелді. Байланыстыру AppServiceProvider арқылы орындалады.
