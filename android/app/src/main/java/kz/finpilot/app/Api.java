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
    @PUT("accounts/{id}") Call<Account> updateAccount(@Path("id") long id, @Body JsonObject body);
    @DELETE("accounts/{id}") Call<Void> deleteAccount(@Path("id") long id);
    @POST("budgets/plan") Call<Plan> budgetPlan(@Body JsonObject body);
    @GET("exchange-rates") Call<Rates> rates(@Query("base") String base);
    @GET("reports/monthly") Call<Statistics> report(@Query("month") String month, @Query("currency") String currency);
    @GET("reports/monthly.csv") Call<okhttp3.ResponseBody> csvReport(@Query("month") String month, @Query("currency") String currency);
    @POST("transactions/import") Call<ImportResult> importCsv(@Body JsonObject body);
    @GET("admin/users") Call<UserPage> users(@Query("page") int page, @Query("per_page") int size);
    @PUT("admin/users/{id}/role") Call<JsonObject> updateRole(@Path("id") long id, @Body JsonObject body);
    @GET("categories") Call<List<Category>> categories();
    @POST("transactions") Call<Transaction> createTransaction(@Body JsonObject body);
    @GET("transactions") Call<Page> transactions(@Query("page") int page, @Query("per_page") int size,
            @Query("type") String type, @Query("from") String from, @Query("to") String to,
            @Query("search") String search, @Query("category_id") Long category);
    @PUT("transactions/{id}") Call<Transaction> updateTransaction(@Path("id") long id, @Body JsonObject body);
    @DELETE("transactions/{id}") Call<Void> deleteTransaction(@Path("id") long id);
    @POST("transactions/{id}/restore") Call<Transaction> restoreTransaction(@Path("id") long id);
    @GET("profile") Call<Profile> profile();
    @PUT("profile") Call<Profile> updateProfile(@Body JsonObject body);
    @POST("categories") Call<Category> createCategory(@Body JsonObject body);
    @PUT("categories/{id}") Call<Category> updateCategory(@Path("id") long id, @Body JsonObject body);
    @DELETE("categories/{id}") Call<Void> deleteCategory(@Path("id") long id);
    @POST("budgets/{id}/restore") Call<Budget> restoreBudget(@Path("id") long id);
    @GET("statistics") Call<Statistics> statistics(@Query("period") String period, @Query("date") String date, @Query("currency") String currency);
    @GET("budgets") Call<List<Budget>> budgets(@Query("month") String month);
    @POST("budgets") Call<Budget> createBudget(@Body JsonObject body);

    class User { public long id; public int role_id; public String name, email; }
    class Profile { public User user; public String role; }
    class Auth extends Profile { public String token; }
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
    class Statistics { public String income, expense, balance, currency, date, period; public List<Share> categories; }
    class Rates { public String base, updated_at, source; public java.util.Map<String, java.math.BigDecimal> rates; }
    class Plan { public String strategy; public java.util.Map<String, String> allocation; }
    class ImportResult { public int imported; }
    class UserPage { public List<User> data; public int current_page, last_page; }
    class Share { public String name, amount; }
    class Budget {
        public long id;
        public String month, amount, currency, spent, remaining, previous_amount;
        public double used_percent;
        public boolean warning;
    }
}
