package kz.finpilot.app;

import android.os.SystemClock;
import android.view.View;
import android.widget.TextView;
import androidx.test.core.app.ActivityScenario;
import androidx.test.ext.junit.runners.AndroidJUnit4;
import androidx.test.platform.app.InstrumentationRegistry;
import okhttp3.mockwebserver.Dispatcher;
import okhttp3.mockwebserver.MockResponse;
import okhttp3.mockwebserver.MockWebServer;
import okhttp3.mockwebserver.RecordedRequest;
import org.junit.After;
import org.junit.Before;
import org.junit.Test;
import org.junit.runner.RunWith;
import java.util.concurrent.atomic.AtomicBoolean;
import java.util.concurrent.atomic.AtomicInteger;
import static androidx.test.espresso.Espresso.onView;
import static androidx.test.espresso.action.ViewActions.*;
import static androidx.test.espresso.matcher.ViewMatchers.*;
import static org.junit.Assert.*;

@RunWith(AndroidJUnit4.class)
public class FinanceUiTest {
    private MockWebServer server;
    private final AtomicInteger balance = new AtomicInteger(50000);
    private final AtomicBoolean revoked = new AtomicBoolean(false);

    @Before public void setup() throws Exception {
        server = new MockWebServer();
        server.setDispatcher(new Dispatcher() {
            @Override public MockResponse dispatch(RecordedRequest r) {
                String path = r.getRequestUrl().encodedPath();
                if (path.endsWith("/login") || path.endsWith("/register")) {
                    if (r.getBody().readUtf8().contains("wrong-password")) return json(401,"{}");
                    return json(path.endsWith("/register") ? 201 : 200,"{\"token\":\"isolated-test-token\",\"role\":\"user\"}");
                }
                if (revoked.get() || !"Bearer isolated-test-token".equals(r.getHeader("Authorization"))) return json(401,"{}");
                if (path.endsWith("/accounts")) return json(200,"[{\"id\":1,\"name\":\"Cash\",\"currency\":\"KZT\",\"balance\":\""+balance.get()+".00\"}]");
                if (path.endsWith("/categories")) return json(200,"[{\"id\":1,\"name\":\"Жалақы\",\"type\":\"income\"}]");
                if (path.endsWith("/statistics")) return json(200,"{\"income\":\"1000.00\",\"expense\":\"0.00\",\"balance\":\"1000.00\",\"currency\":\"KZT\",\"categories\":[]}");
                if (path.endsWith("/transactions") && "POST".equals(r.getMethod())) {
                    if (!r.getBody().readUtf8().contains("\"amount\":\"1000.00\"")) return json(422,"{}");
                    balance.addAndGet(1000); return json(201,"{\"id\":1,\"amount\":\"1000.00\"}");
                }
                if (path.endsWith("/logout")) { revoked.set(true); return json(200,"{\"message\":\"ok\"}"); }
                return json(404,"{}");
            }
        });
        server.start();
        MainActivity.debugTestUrl = server.url("/api/v1/").toString();
    }

    @After public void cleanup() throws Exception {
        MainActivity.debugTestUrl = null;
        server.shutdown();
    }

    private MockResponse json(int code, String body) {
        return new MockResponse().setResponseCode(code).setHeader("Content-Type","application/json").setBody(body);
    }

    private void waitFor(ActivityScenario<MainActivity> scenario, int id, String text) {
        long deadline = SystemClock.uptimeMillis() + 15000;
        while (SystemClock.uptimeMillis() < deadline) {
            AtomicBoolean ready = new AtomicBoolean();
            scenario.onActivity(activity -> {
                View v = activity.findViewById(id);
                View loading = activity.findViewById(R.id.loading);
                ready.set(v != null && v.isShown() && loading.getVisibility() != View.VISIBLE &&
                    (text == null || (v instanceof TextView && ((TextView)v).getText().toString().equals(text))));
            });
            if (ready.get()) return;
            SystemClock.sleep(100);
        }
        fail("Screen did not settle: " + id + " expected " + text);
    }
    private void login(String password) {
        onView(withId(R.id.auth_email)).perform(scrollTo(), replaceText("ui@example.com"), closeSoftKeyboard());
        onView(withId(R.id.auth_password)).perform(scrollTo(), replaceText(password), closeSoftKeyboard());
        onView(withId(R.id.auth_submit)).perform(scrollTo(), click());
    }

    @Test public void loginAddIncomeRefreshesBalanceAndLogout() {
        try (ActivityScenario<MainActivity> scenario = ActivityScenario.launch(MainActivity.class)) {
            login("test-password");
            waitFor(scenario,R.id.dashboard_balance,"50000.00 ₸");
            onView(withId(R.id.add_income)).perform(scrollTo(),click());
            waitFor(scenario,R.id.transaction_amount,null);
            onView(withId(R.id.transaction_amount)).perform(scrollTo(),replaceText("1000"),closeSoftKeyboard());
            onView(withId(R.id.transaction_save)).perform(scrollTo(),click());
            waitFor(scenario,R.id.dashboard_balance,"51000.00 ₸");
            onView(withId(R.id.dashboard_logout)).perform(scrollTo(),click());
            waitFor(scenario,R.id.auth_submit,"Кіру");
            assertTrue(revoked.get());
        }
    }
    @Test public void wrongPasswordShowsErrorThenRegistrationSucceeds() {
        try (ActivityScenario<MainActivity> scenario = ActivityScenario.launch(MainActivity.class)) {
            login("wrong-password");
            waitFor(scenario,R.id.auth_error,"Email немесе құпиясөз қате.");
            onView(withId(R.id.auth_switch)).perform(scrollTo(),click());
            onView(withId(R.id.auth_name)).perform(scrollTo(),replaceText("UI Demo"),closeSoftKeyboard());
            onView(withId(R.id.auth_email)).perform(scrollTo(),replaceText("ui@example.com"),closeSoftKeyboard());
            onView(withId(R.id.auth_password)).perform(scrollTo(),replaceText("test-password"),closeSoftKeyboard());
            onView(withId(R.id.auth_confirm)).perform(scrollTo(),replaceText("test-password"),closeSoftKeyboard());
            onView(withId(R.id.auth_submit)).perform(scrollTo(),click());
            waitFor(scenario,R.id.dashboard_balance,"50000.00 ₸");
        }
    }
}
