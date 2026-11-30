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
import java.util.Arrays;
import java.util.HashMap;
import java.util.Map;
import android.graphics.Color;

public class MainActivity extends Activity {
    // Only debug instrumentation can replace the URL with its isolated mock server.
    static volatile String debugTestUrl;
    private final Session session = new Session();
    private FinanceRepository repo;
    private FrameLayout content;
    private LinearLayout navigation;
    private ProgressBar loading;
    private int generation = 0;
    private String screen = "auth";
    private boolean busy = false;
    private String filterType, filterFrom, filterTo, filterSearch;
    private Long filterCategory;
    private long deletedId;
    private final FinanceRepository.Observer observer = () -> {
        if (!session.active()) return;
        if ("history".equals(screen)) history(1);
        else if ("budget".equals(screen)) budget();
        else if ("categories".equals(screen)) categories();
        else dashboard();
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
        repo = new FinanceRepository(ApiClient.create(BuildConfig.DEBUG && debugTestUrl != null ? debugTestUrl : BuildConfig.API_URL, session));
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
                endSession(); toast("Сессия аяқталды. Қайта кіріңіз.");
            } else failure.error(status);
        });
    }
    @Override public void onBackPressed() {
        if (busy) return;
        if (session.active() && !"home".equals(screen)) dashboard();
        else super.onBackPressed();
    }
    private void endSession() {
        session.clear(); filterType = filterFrom = filterTo = filterSearch = null;
        filterCategory = null; deletedId = 0; auth(false);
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
        if (!android.util.Patterns.EMAIL_ADDRESS.matcher(value(email)).matches() || password.length() < 8 || password.getBytes(java.nio.charset.StandardCharsets.UTF_8).length > 72 ||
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
        click(R.id.dashboard_logout, () -> request(repo.api.logout(), result -> endSession()));
        click(R.id.dashboard_profile, this::profile);
        click(R.id.dashboard_categories, this::categories);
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
        Spinner type = select(c, Arrays.asList("cash", "card", "deposit"));
        Spinner currency = select(c, Arrays.asList("KZT", "USD", "EUR", "RUB"));
        EditText opening = field(c, "Бастапқы баланс (міндетті емес)", InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_FLAG_DECIMAL);
        button(c, "Сақтау", () -> {
            if (value(name).isEmpty()) { toast("Атау енгізіңіз."); return; }
            JsonObject data = new JsonObject();
            data.addProperty("name", value(name)); data.addProperty("type", type.getSelectedItem().toString());
            data.addProperty("currency", currency.getSelectedItem().toString());
            try { data.addProperty("opening_balance", value(opening).isEmpty() || value(opening).matches("0([.,]0{1,2})?") ? "0.00" : Money.positive(value(opening))); }
            catch (RuntimeException e) { toast("Бастапқы балансты тексеріңіз."); return; }
            request(repo.api.createAccount(data), a -> { toast("Шот қосылды."); repo.publish(); });
        });
    }
    private void transaction(String type) { transaction(type, null); }
    private void transaction(String type, Api.Transaction existing) {
        LinearLayout c = page("transaction", existing != null ? "Операцияны өңдеу" : ("income".equals(type) ? "Кіріс қосу" : "Шығыс қосу"));
        request(repo.api.accounts(), accounts -> {
            if (accounts.isEmpty() && existing == null) { label(c, "Алдымен шот қосыңыз.", 16); button(c, "Шот қосу", this::accountForm); return; }
            request(repo.api.categories(), all -> {
                List<Api.Category> categories = new ArrayList<>();
                for (Api.Category cat : all) if (type.equals(cat.type)) categories.add(cat);
                if (categories.isEmpty()) { label(c, "Санат жоқ.", 16); return; }
                transactionFields(c, type, accounts, categories, existing);
            });
        });
    }
    private void transactionFields(LinearLayout c, String type, List<Api.Account> accounts, List<Api.Category> categories, Api.Transaction existing) {
        label(c, "Шот және санат", 16);
        List<Api.Account> options = new ArrayList<>(accounts);
        if (existing != null && existing.account_id == null) {
            Api.Account legacy = new Api.Account(); legacy.name = "Шотсыз"; legacy.currency = "KZT";
            options.add(0, legacy);
        }
        Spinner account = select(c, options), category = select(c, categories);
        category.setId(R.id.transaction_category);
        EditText amount = field(c, "Сома", InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_FLAG_DECIMAL);
        amount.setId(R.id.transaction_amount);
        EditText date = field(c, "ЖЖЖЖ-АА-КК", InputType.TYPE_CLASS_TEXT);
        date.setText(existing == null ? LocalDate.now().toString() : existing.transaction_date);
        EditText description = field(c, "Сипаттама", InputType.TYPE_CLASS_TEXT);
        description.setId(R.id.transaction_description);
        if (existing != null) {
            amount.setText(existing.amount); description.setText(existing.description);
            for (int i = 0; i < options.size(); i++) if (existing.account_id != null && options.get(i).id == existing.account_id) account.setSelection(i);
            for (int i = 0; i < categories.size(); i++) if (categories.get(i).id == existing.category_id) category.setSelection(i);
        }
        button(c, "Сақтау", () -> {
            JsonObject data = new JsonObject();
            try { data.addProperty("amount", Money.positive(value(amount))); data.addProperty("transaction_date", LocalDate.parse(value(date)).toString()); }
            catch (RuntimeException e) { toast("Сома немесе күн қате."); return; }
            data.addProperty("type", type);
            long accountId = ((Api.Account)account.getSelectedItem()).id;
            if (accountId == 0) data.add("account_id", com.google.gson.JsonNull.INSTANCE);
            else data.addProperty("account_id", accountId);
            data.addProperty("category_id", ((Api.Category)category.getSelectedItem()).id);
            data.addProperty("description", value(description));
            request(existing == null ? repo.api.createTransaction(data) : repo.api.updateTransaction(existing.id, data), result -> { toast("Транзакция сақталды."); repo.publish(); });
        }).setId(R.id.transaction_save);
    }
    private void history(int page) {
        LinearLayout c = page("history", "Транзакциялар тарихы");
        button(c, "Іздеу және сүзгі", this::historyFilters);
        if (deletedId != 0) button(c, "Соңғы жоюды қайтару", () ->
            request(repo.api.restoreTransaction(deletedId), restored -> { deletedId = 0; repo.publish(); }));
        request(repo.api.categories(), categories -> {
            Map<Long, String> names = new HashMap<>();
            for (Api.Category category : categories) names.put(category.id, category.name);
            request(repo.api.accounts(), accounts -> {
                Map<Long, Api.Account> byId = new HashMap<>();
                for (Api.Account account : accounts) byId.put(account.id, account);
                request(repo.api.transactions(page, 20, filterType, filterFrom, filterTo, filterSearch, filterCategory),
                    result -> historyRows(c, page, result, names, byId));
            });
        });
    }
    private void historyRows(LinearLayout c, int page, Api.Page result, Map<Long, String> names, Map<Long, Api.Account> accounts) {
        if (result.data == null || result.data.isEmpty()) label(c, "Транзакциялар жоқ.", 16);
        else for (Api.Transaction t : result.data) {
            boolean income = "income".equals(t.type);
            Api.Account account = accounts.get(t.account_id);
            String currency = account == null ? "KZT" : account.currency;
            TextView row = label(c, (income ? "+" : "−") + t.amount + " " + currency + " · " + names.getOrDefault(t.category_id, "Санат") +
                "\n" + t.transaction_date + " · " + (t.description == null ? "" : t.description), 16);
            row.setTextColor(Color.parseColor(income ? "#087F5B" : "#B91C1C"));
            row.setOnClickListener(v -> { if (!busy) transactionActions(t); });
        }
        label(c, "Өңдеу үшін операцияны басыңыз. Бет " + result.current_page + " / " + result.last_page, 14);
        if (page > 1) button(c, "Алдыңғы", () -> history(page - 1));
        if (page < result.last_page) button(c, "Келесі", () -> history(page + 1));
    }
    private void transactionActions(Api.Transaction t) {
        new AlertDialog.Builder(this).setTitle("Операция")
            .setItems(new String[]{"Өзгерту", "Жою"}, (d, which) -> {
                if (which == 0) transaction(t.type, t);
                else new AlertDialog.Builder(this).setMessage("Операцияны жою керек пе?")
                    .setNegativeButton("Жоқ", null).setPositiveButton("Жою", (dialog, w) ->
                        request(repo.api.deleteTransaction(t.id), ignored -> { deletedId = t.id; repo.publish(); })).show();
            }).show();
    }
    private String optional(EditText field) { return value(field).isEmpty() ? null : value(field); }
    private void historyFilters() {
        LinearLayout c = page("filter", "Іздеу және сүзгі");
        Spinner type = select(c, Arrays.asList("Барлығы", "income", "expense"));
        if ("income".equals(filterType)) type.setSelection(1);
        if ("expense".equals(filterType)) type.setSelection(2);
        EditText from = field(c, "Бастапқы күн (ЖЖЖЖ-АА-КК)", InputType.TYPE_CLASS_TEXT);
        EditText to = field(c, "Соңғы күн (ЖЖЖЖ-АА-КК)", InputType.TYPE_CLASS_TEXT);
        EditText search = field(c, "Сипаттама бойынша іздеу", InputType.TYPE_CLASS_TEXT);
        from.setText(filterFrom); to.setText(filterTo); search.setText(filterSearch);
        request(repo.api.categories(), cats -> {
            Api.Category all = new Api.Category(); all.name = "Барлық санаттар";
            List<Api.Category> options = new ArrayList<>(); options.add(all); options.addAll(cats);
            Spinner category = select(c, options);
            if (filterCategory != null) for (int i = 0; i < options.size(); i++)
                if (options.get(i).id == filterCategory) category.setSelection(i);
            button(c, "Қолдану", () -> {
                try {
                    if (optional(from) != null) LocalDate.parse(value(from));
                    if (optional(to) != null) LocalDate.parse(value(to));
                    if (optional(from) != null && optional(to) != null && LocalDate.parse(value(from)).isAfter(LocalDate.parse(value(to)))) throw new IllegalArgumentException();
                } catch (RuntimeException e) { toast("Күн аралығын тексеріңіз."); return; }
                filterType = type.getSelectedItemPosition() == 0 ? null : type.getSelectedItem().toString();
                filterFrom = optional(from); filterTo = optional(to); filterSearch = optional(search);
                long id = ((Api.Category)category.getSelectedItem()).id;
                filterCategory = id == 0 ? null : id; history(1);
            });
            button(c, "Тазарту", () -> {
                filterType = filterFrom = filterTo = filterSearch = null; filterCategory = null; history(1);
            });
        });
    }
    private void profile() {
        LinearLayout c = page("profile", "Менің профилім");
        request(repo.api.profile(), p -> {
            label(c, "Рөл: " + p.role, 16);
            EditText name = field(c, "Аты-жөні", InputType.TYPE_CLASS_TEXT);
            name.setText(p.user.name);
            EditText email = field(c, "Email", InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_EMAIL_ADDRESS);
            email.setText(p.user.email);
            EditText password = field(c, "Email өзгерсе, қазіргі құпиясөз", InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
            button(c, "Сақтау", () -> {
                if (value(name).isEmpty() || !android.util.Patterns.EMAIL_ADDRESS.matcher(value(email)).matches()) { toast("Деректерді тексеріңіз."); return; }
                JsonObject data = new JsonObject(); data.addProperty("name", value(name)); data.addProperty("email", value(email));
                if (!value(email).equals(p.user.email)) data.addProperty("current_password", password.getText().toString());
                request(repo.api.updateProfile(data), result -> { password.setText(""); toast("Профиль сақталды."); profile(); });
            });
        });
    }
    private void categories() {
        LinearLayout c = page("categories", "Санаттар");
        EditText name = field(c, "Жаңа санат", InputType.TYPE_CLASS_TEXT);
        Spinner type = select(c, Arrays.asList("income", "expense"));
        button(c, "Қосу", () -> {
            if (value(name).isEmpty()) { toast("Санат атауын енгізіңіз."); return; }
            JsonObject data = new JsonObject(); data.addProperty("name", value(name)); data.addProperty("type", type.getSelectedItem().toString());
            request(repo.api.createCategory(data), category -> repo.publish());
        });
        request(repo.api.categories(), categories -> {
            for (Api.Category cat : categories) button(c, cat.name + " · " + cat.type, () -> categoryActions(cat));
        });
    }
    private void categoryActions(Api.Category category) {
        new AlertDialog.Builder(this).setTitle(category.name).setItems(new String[]{"Атауын өзгерту", "Жою"}, (d, w) -> {
            if (w == 1) new AlertDialog.Builder(this).setMessage("Санатты жою керек пе?")
                .setNegativeButton("Жоқ", null).setPositiveButton("Жою", (dialog, i) ->
                    request(repo.api.deleteCategory(category.id), ignored -> repo.publish())).show();
            else {
                EditText name = new EditText(this); name.setText(category.name);
                new AlertDialog.Builder(this).setTitle("Жаңа атауы").setView(name).setNegativeButton("Болдырмау", null)
                    .setPositiveButton("Сақтау", (dialog, i) -> {
                        if (value(name).isEmpty()) { toast("Атау енгізіңіз."); return; }
                        JsonObject data = new JsonObject(); data.addProperty("name", value(name));
                        request(repo.api.updateCategory(category.id, data), updated -> repo.publish());
                    }).show();
            }
        }).show();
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
            request(repo.api.createBudget(data), result -> repo.publish());
        });
        request(repo.api.budgets(month), budgets -> {
            if (budgets.isEmpty()) label(c, "Бюджет орнатылмаған.", 16);
            for (Api.Budget b : budgets) {
                label(c, "Лимит: " + b.amount + " " + b.currency + "\nШығыс: " + b.spent + "\nҚалды: " + b.remaining, 18);
                ProgressBar progress = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
                progress.setMax(100); progress.setProgress((int)Math.min(100, Math.max(0, b.used_percent))); c.addView(progress);
                label(c, b.used_percent + "% " + (b.warning ? " — лимитке жақындадыңыз!" : ""), 16);
                if (b.previous_amount != null) button(c, "Алдыңғы лимитті қайтару", () -> request(repo.api.restoreBudget(b.id), restored -> repo.publish()));
            }
        });
    }
    private void statistics() {
        LinearLayout c = page("statistics", "Қаржылық статистика");
        Spinner period = select(c, Arrays.asList("monthly", "daily", "yearly"));
        Spinner currency = select(c, Arrays.asList("KZT", "USD", "EUR", "RUB"));
        EditText date = field(c, "Есеп күні (ЖЖЖЖ-АА-КК)", InputType.TYPE_CLASS_TEXT);
        date.setText(LocalDate.now().toString());
        LinearLayout result = new LinearLayout(this); result.setOrientation(LinearLayout.VERTICAL);
        Runnable load = () -> {
            String day;
            try { day = LocalDate.parse(value(date)).toString(); } catch (RuntimeException e) { toast("Күнді тексеріңіз."); return; }
            request(repo.api.statistics(period.getSelectedItem().toString(), day, currency.getSelectedItem().toString()), s -> {
            result.removeAllViews(); label(result, "Кіріс: " + s.income + " " + s.currency, 20);
            label(result, "Шығыс: " + s.expense + " " + s.currency, 20);
            label(result, "Таза кіріс: " + s.balance + " " + s.currency, 20);
            if (s.categories != null) for (Api.Share share : s.categories) {
                label(result, share.name + ": " + share.amount + " " + s.currency, 16);
                ProgressBar bar = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
                double total = Double.parseDouble(s.expense);
                bar.setMax(100); bar.setProgress(total > 0 ? (int)Math.min(100, Math.round(Double.parseDouble(share.amount) / total * 100)) : 0);
                result.addView(bar);
            }
            });
        };
        button(c, "Есептеу", load); c.addView(result); load.run();
    }
}
