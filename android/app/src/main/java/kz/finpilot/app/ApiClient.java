package kz.finpilot.app;

import okhttp3.OkHttpClient;
import okhttp3.Request;
import retrofit2.Retrofit;
import retrofit2.converter.gson.GsonConverterFactory;
import java.util.concurrent.TimeUnit;

final class ApiClient {
    private ApiClient() {}

    static Api create(String baseUrl, Session session) {
        OkHttpClient http = new OkHttpClient.Builder()
            .connectTimeout(15, TimeUnit.SECONDS)
            .readTimeout(25, TimeUnit.SECONDS)
            .retryOnConnectionFailure(false)
            .followRedirects(false)
            .followSslRedirects(false)
            .addInterceptor(chain -> {
                Request original = chain.request();
                Request.Builder request = original.newBuilder().header("Accept", "application/json");
                String token = session.token();
                if (token != null && !token.isEmpty()) request.header("Authorization", "Bearer " + token);
                return chain.proceed(request.build());
            })
            .build();
        return new Retrofit.Builder().baseUrl(baseUrl).client(http)
            .addConverterFactory(GsonConverterFactory.create()).build().create(Api.class);
    }
}
