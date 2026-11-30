package kz.finpilot.app;

import android.app.Activity;
import android.app.AlertDialog;
import android.os.Bundle;
import android.view.View;
import android.view.WindowInsets;
import android.widget.*;
import android.text.InputType;
import com.google.gson.JsonObject;
import retrofit2.Call;
import java.time.LocalDate;
import java.time.YearMonth;
import java.util.ArrayList;
import java.util.List;

public class MainActivity extends Activity {
    private final Session session = new Session();
    private FinanceRepository repo;
    private FrameLayout content;
    private LinearLayout navigation;
    private ProgressBar loading;
    private int generation = 0;
    private String screen = "auth";
    private boolean busy = false;
    private final FinanceRepository.Observer observer = () -> {
        if (session.active() && "home".equals(screen)) dashboard();
    };

    @Override public void onCreate(Bundle state) {
        super.onCreate(state);
        setContentView(R.layout.activity_main);
        content = findViewById(R.id.content);
        navigation = findViewById(R.id.navigation);
        loading = findViewById(R.id.loading);
        View root = findViewById(R.id.root);
        root.setOnApplyWindowInsetsListener((v, insets) -> {
            if (android.os.Build.VERSION.SDK_INT >= 30) {
                android.graphics.Insets bars = insets.getInsets(WindowInsets.Type.systemBars() | WindowInsets.Type.displayCutout());
                v.setPadding(bars.left, bars.top, bars.right, bars.bottom);
            } else v.setPadding(insets.getSystemWindowInsetLeft(), insets.getSystemWindowInsetTop(), insets.getSystemWindowInsetRight(), insets.getSystemWindowInsetBottom());
            return insets;
        });
        repo = new FinanceRepository(ApiClient.create(BuildConfig.API_URL, session));
        repo.observe(observer);
        auth(false);
    }
    @Override protected void onDestroy() {
        if (repo != null) repo.remove(observer);
        generation++;
        super.onDestroy();
    }
    private void open(String name, int layout) {
        generation++;
        busy = false;
        loading.setVisibility(View.INVISIBLE);
        screen = name;
        content.removeAllViews();
        if (layout != 0) getLayoutInflater().inflate(layout, content, true);
        nav();
    }
    private void nav() {
        navigation.removeAllViews();
        navigation.setVisibility(session.active() ? View.VISIBLE : View.GONE);
        if (!session.active()) return;
        navButton("Басты", R.id.nav_home, this::dashboard);
        navButton("Тарих", R.id.nav_history, () -> history(1));
        navButton("Бюджет", 0, this::budget);
        navButton("Есеп", 0, this::statistics);
    }
    private void navButton(String label, int id, Runnable action) {
        Button b = new Button(this);
        if (id != 0) b.setId(id);
        b.setText(label); b.setTextSize(12); b.setAllCaps(false);
        b.setMinWidth(0); b.setMinimumWidth(0);
        navigation.addView(b, new LinearLayout.LayoutParams(0, -2, 1));
        b.setOnClickListener(v -> { if (!busy) action.run(); });
    }
    private <T> void request(Call<T> call, FinanceRepository.Result<T> result) {
        request(call, result, this::error);
    }
    private <T> void request(Call<T> call, FinanceRepository.Result<T> result, FinanceRepository.Failure failure) {
        if (busy) return;
        busy = true;
        loading.setVisibility(View.VISIBLE);
        int g = generation;
        repo.request(call, value -> {
            if (isDestroyed() || g != generation) return;
            finishRequest(); result.success(value);
        }, status -> {
            if (isDestroyed() || g != generation) return;
            finishRequest();
            if (status == 401 && session.active()) {
                session.clear(); auth(false); toast("Сессия аяқталды. Қайта кіріңіз.");
            } else failure.error(status);
        });
    }
    private void finishRequest() { busy = false; loading.setVisibility(View.INVISIBLE); }
    private String message(int status) {
        switch (status) {
            case 0: return "Интернет байланысын тексеріңіз. Қайта көріңіз.";
            case 401: return "Email немесе құпиясөз қате.";
            case 403: return "Қолжетімділік жоқ.";
            case 409: return "Деректер қайшылығы.";
            case 422: return "Енгізілген деректерді тексеріңіз.";
            case 429: return "Сұраныс тым көп. Кейін қайталаңыз.";
            default: return "Сервер қатесі: " + status;
        }
    }
    private void error(int status) { toast(message(status)); }
    private void toast(String text) { Toast.makeText(this, text, Toast.LENGTH_LONG).show(); }
    private String value(EditText e) { return e.getText().toString().trim(); }
    private void click(int id, Runnable run) {
        findViewById(id).setOnClickListener(v -> { if (!busy) run.run(); });
    }
    private void auth(boolean register) {
        open("auth", R.layout.screen_auth);
        TextView title = findViewById(R.id.screen_title), error = findViewById(R.id.auth_error);
        EditText name = findViewById(R.id.auth_name), email = findViewById(R.id.auth_email);
        EditText pass = findViewById(R.id.auth_password), confirm = findViewById(R.id.auth_confirm);
        title.setText(register ? "Тіркелу" : "Жүйеге кіру");
        name.setVisibility(register ? View.VISIBLE : View.GONE);
        confirm.setVisibility(register ? View.VISIBLE : View.GONE);
        ((Button)findViewById(R.id.auth_submit)).setText(register ? "Тіркелу" : "Кіру");
        ((Button)findViewById(R.id.auth_switch)).setText(register ? "Аккаунтым бар" : "Жаңа аккаунт ашу");
        click(R.id.auth_switch, () -> auth(!register));
        click(R.id.auth_submit, () -> submitAuth(register, name, email, pass, confirm, error));
    }
    private void submitAuth(boolean register, EditText name, EditText email, EditText pass, EditText confirm, TextView error) {
        String password = pass.getText().toString();
        if (!android.util.Patterns.EMAIL_ADDRESS.matcher(value(email)).matches() || password.length() < 8 ||
                (register && (value(name).isEmpty() || !password.equals(confirm.getText().toString())))) {
            error.setText("Email, аты және құпиясөзді тексеріңіз (кемінде 8 таңба)."); return;
        }
        JsonObject data = new JsonObject();
        data.addProperty("email", value(email)); data.addProperty("password", password);
        if (register) data.addProperty("name", value(name));
        error.setText("");
        request(register ? repo.api.register(data) : repo.api.login(data), auth -> {
            if (auth.token == null || auth.token.isEmpty()) { error.setText("Токен алынбады."); return; }
            session.set(auth.token); dashboard();
        }, status -> error.setText(message(status)));
    }
    private void dashboard() {
        open("home", R.layout.screen_dashboard);
        click(R.id.add_income, () -> transaction("income"));
        click(R.id.add_expense, () -> transaction("expense"));
        click(R.id.add_account, this::accountForm);
        click(R.id.dashboard_refresh, this::dashboard);
        click(R.id.dashboard_logout, () -> request(repo.api.logout(), result -> { session.clear(); auth(false); }));
        request(repo.api.accounts(), accounts -> {
            ((TextView)findViewById(R.id.dashboard_balance)).setText(Money.sumKzt(accounts) + " ₸");
            StringBuilder rows = new StringBuilder();
            for (Api.Account a : accounts) rows.append(a.name).append("   ").append(a.balance).append(" ").append(a.currency).append("\n");
            ((TextView)findViewById(R.id.dashboard_accounts)).setText(rows.length() == 0 ? "Шот жоқ. Жаңа шот қосыңыз." : rows.toString());
            request(repo.api.statistics("monthly", LocalDate.now().toString(), "KZT"), s ->
                ((TextView)findViewById(R.id.dashboard_stats)).setText("Айлық кіріс: " + s.income + " ₸\nАйлық шығыс: " + s.expense + " ₸"));
        });
    }
    private LinearLayout page(String name, String title) {
        open(name, 0);
        ScrollView scroll = new ScrollView(this);
        LinearLayout column = new LinearLayout(this);
        column.setOrientation(LinearLayout.VERTICAL); column.setPadding(dp(20), dp(18), dp(20), dp(20));
        scroll.addView(column); content.addView(scroll);
        label(column, title, 26);
        return column;
    }
    private int dp(int n) { return Math.round(n * getResources().getDisplayMetrics().density); }
    private TextView label(LinearLayout c, String text, int size) {
        TextView t = new TextView(this); t.setText(text); t.setTextSize(size);
        t.setPadding(0, dp(8), 0, dp(8)); c.addView(t); return t;
    }
    private EditText field(LinearLayout c, String hint, int input) {
        EditText e = new EditText(this); e.setHint(hint); e.setInputType(input); c.addView(e); return e;
    }
    private Button button(LinearLayout c, String title, Runnable action) {
        Button b = new Button(this); b.setText(title); b.setAllCaps(false); c.addView(b);
        b.setOnClickListener(v -> { if (!busy) action.run(); }); return b;
    }
    private <T> Spinner select(LinearLayout c, List<T> items) {
        Spinner s = new Spinner(this);
        ArrayAdapter<T> adapter = new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, items);
        s.setAdapter(adapter); c.addView(s); return s;
    }
    private void accountForm() {
        LinearLayout c = page("account", "Жаңа шот");
        EditText name = field(c, "Шот атауы", InputType.TYPE_CLASS_TEXT);
        Spinner type = select(c, List.of("cash", "card", "deposit"));
        Spinner currency = select(c, List.of("KZT", "USD", "EUR", "RUB"));
        EditText opening = field(c, "Бастапқы баланс (міндетті емес)", InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_FLAG_DECIMAL);
        button(c, "Сақтау", () -> {
            if (value(name).isEmpty()) { toast("Атау енгізіңіз."); return; }
            JsonObject data = new JsonObject();
            data.addProperty("name", value(name)); data.addProperty("type", type.getSelectedItem().toString());
            data.addProperty("currency", currency.getSelectedItem().toString());
            try { data.addProperty("opening_balance", value(opening).isEmpty() || value(opening).matches("0([.,]0{1,2})?") ? "0.00" : Money.positive(value(opening))); }
            catch (RuntimeException e) { toast("Бастапқы балансты тексеріңіз."); return; }
            request(repo.api.createAccount(data), a -> { dashboard(); toast("Шот қосылды."); });
        });
    }
    private void transaction(String type) {
        LinearLayout c = page("transaction", "income".equals(type) ? "Кіріс қосу" : "Шығыс қосу");
        request(repo.api.accounts(), accounts -> {
            if (accounts.isEmpty()) { label(c, "Алдымен шот қосыңыз.", 16); button(c, "Шот қосу", this::accountForm); return; }
            request(repo.api.categories(), all -> {
                List<Api.Category> categories = new ArrayList<>();
                for (Api.Category cat : all) if (type.equals(cat.type)) categories.add(cat);
                if (categories.isEmpty()) { label(c, "Санат жоқ.", 16); return; }
                transactionFields(c, type, accounts, categories);
            });
        });
    }
    private void transactionFields(LinearLayout c, String type, List<Api.Account> accounts, List<Api.Category> categories) {
        Spinner account = select(c, accounts), category = select(c, categories);
        category.setId(R.id.transaction_category);
        EditText amount = field(c, "Сома", InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_FLAG_DECIMAL);
        amount.setId(R.id.transaction_amount);
        EditText date = field(c, "ЖЖЖЖ-АА-КК", InputType.TYPE_CLASS_DATETIME | InputType.TYPE_DATETIME_VARIATION_DATE);
        date.setText(LocalDate.now().toString());
        EditText description = field(c, "Сипаттама", InputType.TYPE_CLASS_TEXT);
        description.setId(R.id.transaction_description);
        button(c, "Сақтау", () -> {
            JsonObject data = new JsonObject();
            try { data.addProperty("amount", Money.positive(value(amount))); data.addProperty("transaction_date", LocalDate.parse(value(date)).toString()); }
            catch (RuntimeException e) { toast("Сома немесе күн қате."); return; }
            data.addProperty("type", type); data.addProperty("account_id", ((Api.Account)account.getSelectedItem()).id);
            data.addProperty("category_id", ((Api.Category)category.getSelectedItem()).id);
            data.addProperty("description", value(description));
            request(repo.api.createTransaction(data), result -> { dashboard(); toast("Транзакция сақталды."); });
        }).setId(R.id.transaction_save);
    }
    private void history(int page) {
        LinearLayout c = page("history", "Транзакциялар тарихы");
        request(repo.api.transactions(page, 20), result -> {
            if (result.data == null || result.data.isEmpty()) label(c, "Транзакциялар жоқ.", 16);
            else for (Api.Transaction t : result.data) {
                String sign = "income".equals(t.type) ? "+" : "−";
                TextView row = label(c, sign + t.amount + " · шот #" + t.account_id + "\n" + t.transaction_date + "   " + (t.description == null ? "" : t.description), 16);
                row.setTextColor(android.graphics.Color.parseColor("income".equals(t.type) ? "#087F5B" : "#B91C1C"));
            }
            label(c, "Бет " + result.current_page + " / " + result.last_page, 14);
            if (page > 1) button(c, "Алдыңғы", () -> history(page - 1));
            if (page < result.last_page) button(c, "Келесі", () -> history(page + 1));
        });
    }
    private void budget() {
        LinearLayout c = page("budget", "Айлық бюджет");
        String month = YearMonth.now().toString();
        label(c, month + " · KZT", 18);
        EditText amount = field(c, "Лимит", InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_FLAG_DECIMAL);
        button(c, "Бюджет орнату", () -> {
            JsonObject data = new JsonObject();
            try { data.addProperty("amount", Money.positive(value(amount))); }
            catch (RuntimeException e) { toast("Соманы тексеріңіз."); return; }
            data.addProperty("month", month); data.addProperty("currency", "KZT");
            request(repo.api.createBudget(data), result -> budget());
        });
        request(repo.api.budgets(month), budgets -> {
            if (budgets.isEmpty()) label(c, "Бюджет орнатылмаған.", 16);
            for (Api.Budget b : budgets) {
                label(c, "Лимит: " + b.amount + " " + b.currency + "\nШығыс: " + b.spent + "\nҚалды: " + b.remaining, 18);
                ProgressBar progress = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
                progress.setMax(100); progress.setProgress((int)Math.min(100, Math.max(0, b.used_percent))); c.addView(progress);
                label(c, b.used_percent + "% " + (b.warning ? " — лимитке жақындадыңыз!" : ""), 16);
            }
        });
    }
    private void statistics() {
        LinearLayout c = page("statistics", "Қаржылық статистика");
        Spinner period = select(c, List.of("monthly", "daily", "yearly"));
        Spinner currency = select(c, List.of("KZT", "USD", "EUR", "RUB"));
        LinearLayout result = new LinearLayout(this); result.setOrientation(LinearLayout.VERTICAL);
        Runnable load = () -> request(repo.api.statistics(period.getSelectedItem().toString(), LocalDate.now().toString(), currency.getSelectedItem().toString()), s -> {
            result.removeAllViews(); label(result, "Кіріс: " + s.income + " " + s.currency, 20);
            label(result, "Шығыс: " + s.expense + " " + s.currency, 20);
            label(result, "Таза кіріс: " + s.balance + " " + s.currency, 20);
            if (s.categories != null) for (Api.Share share : s.categories) label(result, share.name + ": " + share.amount, 16);
        });
        button(c, "Есептеу", load); c.addView(result); load.run();
    }
}
