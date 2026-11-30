# FinPilot — MySQL ER диаграммасы

Дерекқор схемасы Laravel migration файлдарымен басқарылады. Төменде PR #32-де жүзеге асырылған негізгі бизнес-кестелер көрсетілген. Laravel қызметтік кестелері (sessions, cache, jobs және personal_access_tokens) ықшамдық үшін диаграммаға енгізілмеген.

```mermaid
erDiagram
    ROLES ||--o{ USERS : grants
    USERS ||--o{ CATEGORIES : owns
    USERS ||--o{ ACCOUNTS : owns
    USERS ||--o{ TRANSACTIONS : records
    USERS ||--o{ BUDGETS : sets
    USERS ||--o{ TAGS : owns
    USERS ||--o{ ACTIVITY_LOGS : generates
    USERS ||--o{ TRANSACTION_MEMENTOS : restores
    CATEGORIES ||--o{ TRANSACTIONS : classifies
    ACCOUNTS o|--o{ TRANSACTIONS : records
    BUDGETS ||--o{ BUDGET_CATEGORIES : scopes
    CATEGORIES ||--o{ BUDGET_CATEGORIES : includes
    TRANSACTIONS ||--o{ TRANSACTION_TAG : tagged
    TAGS ||--o{ TRANSACTION_TAG : links

    ROLES {
        bigint id PK
        string name UK
    }
    USERS {
        bigint id PK
        bigint role_id FK
        string name
        string email UK
        string password
    }
    CATEGORIES {
        bigint id PK
        bigint user_id FK
        string name
        string type
    }
    ACCOUNTS {
        bigint id PK
        bigint user_id FK
        string name
        string type
        string currency
        decimal opening_balance
    }
    TRANSACTIONS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        bigint account_id FK
        string type
        decimal amount
        date transaction_date
        text description
    }
    BUDGETS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        string scope
        date month
        string currency
        decimal amount
        decimal previous_amount
    }
    BUDGET_CATEGORIES {
        bigint budget_id PK,FK
        bigint category_id PK,FK
    }
    TAGS {
        bigint id PK
        bigint user_id FK
        string name
    }
    TRANSACTION_TAG {
        bigint transaction_id PK,FK
        bigint tag_id PK,FK
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        datetime created_at
    }
    TRANSACTION_MEMENTOS {
        bigint id PK
        bigint user_id FK
        bigint original_id
        json snapshot
        datetime expires_at
    }
```

## Байланыстар және тұтастық

- 1:N: user → accounts, transactions, categories, budgets, tags, activity_logs, transaction_mementos; role → users; category → transactions.
- M:N: budgets ↔ categories (`budget_categories`), transactions ↔ tags (`transaction_tag`). Екі аралық кестеде құрама бастапқы кілт бар.
- `transactions.account_id` nullable: бұрынғы жазбалар KZT болып саналады.
- Бюджеттің бірегейлігі: user_id + month + scope + currency. Scope жалпы немесе таңдалған санаттардың ретке келтірілген жиыны.
- Ақша DECIMAL(12,2) арқылы сақталады; есептеу integer minor units арқылы жүргізіледі. Әртүрлі валюталар автоматты қосылмайды.
- Пайдаланушыға тиесілі емес транзакция, шот, санат және тег қолданылмайды. Қолданыстағы шот/санатты жою 409 қайтаруы мүмкін.
- Құпиясөздер хэштеледі. JWT және Sanctum токендері дерекқорда хэш түрінде сақталады.
- Memento жазбасы транзакцияны бір рет 10 минут ішінде қалпына келтіруге арналған; жаңа ID беріледі.

## Migration және демо

- `backend/database/migrations/2026_11_26_185749_create_finpilot_core_tables.php`
- `backend/database/migrations/2026_11_30_090000_extend_finpilot_finance_tables.php`
- `backend/database/migrations/2026_11_30_090100_create_transaction_mementos.php`
- `backend/database/migrations/2026_11_30_090200_create_budget_categories_and_activity_logs.php`

`php artisan migrate` схема жасайды. `php artisan db:seed` local/testing ортасында демо user/admin, бастапқы санаттар мен шотты жасайды. Production ортасында демо деректер енгізілмейді.

API келісімі: [API.md](API.md).
