package kz.finpilot.app;

import com.google.gson.JsonObject;
import java.util.List;
import retrofit2.Call;
import retrofit2.http.*;

/** Versioned HTTPS contract; amounts are decimal strings. */
public interface Api {
    @POST("register") Call<Auth> register(@Body JsonObject body);
    @POST("login") Call<Auth> login(@Body JsonObject body);
    @POST("logout") Call<JsonObject> logout();
    @GET("accounts") Call<List<Account>> accounts();
    @POST("accounts") Call<Account> createAccount(@Body JsonObject body);
    @GET("categories") Call<List<Category>> categories();
    @POST("transactions") Call<Transaction> createTransaction(@Body JsonObject body);
    @GET("transactions") Call<Page> transactions(@Query("page") int page, @Query("per_page") int size);
    @GET("statistics") Call<Statistics> statistics(@Query("period") String period, @Query("date") String date, @Query("currency") String currency);
    @GET("budgets") Call<List<Budget>> budgets(@Query("month") String month);
    @POST("budgets") Call<Budget> createBudget(@Body JsonObject body);

    class Auth { public String token; public String role; }
    class Account {
        public long id;
        public String name, type, currency, balance;
        @Override public String toString() { return name + " · " + currency; }
    }
    class Category {
        public long id;
        public String name, type;
        @Override public String toString() { return name; }
    }
    class Transaction {
        public long id, category_id;
        public Long account_id;
        public String type, amount, description, transaction_date;
    }
    class Page { public List<Transaction> data; public int current_page, last_page; }
    class Statistics { public String income, expense, balance, currency; public List<Share> categories; }
    class Share { public String name, amount; }
    class Budget {
        public long id;
        public String month, amount, currency, spent, remaining;
        public double used_percent;
        public boolean warning;
    }
}
