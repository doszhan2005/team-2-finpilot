package kz.finpilot.app;

import java.util.ArrayList;
import java.util.List;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/** Repository centralizes asynchronous calls and publishes successful financial changes. */
final class FinanceRepository {
    interface Result<T> { void success(T value); }
    interface Failure { void error(int status); }
    interface Observer { void changed(); }

    final Api api;
    private final List<Observer> observers = new ArrayList<>();
    FinanceRepository(Api api) { this.api = api; }
    void observe(Observer observer) { observers.add(observer); }
    void remove(Observer observer) { observers.remove(observer); }
    void publish() { for (Observer o : new ArrayList<>(observers)) o.changed(); }

    <T> void request(Call<T> call, Result<T> result, Failure failure) {
        call.enqueue(new Callback<T>() {
            @Override public void onResponse(Call<T> c, Response<T> response) {
                if (response.isSuccessful() && (response.body() != null || response.code() == 204)) result.success(response.body());
                else failure.error(response.code());
            }
            @Override public void onFailure(Call<T> c, Throwable error) { failure.error(0); }
        });
    }
}
