package kz.finpilot.app;

import org.junit.Test;
import com.google.gson.JsonObject;
import okhttp3.mockwebserver.MockResponse;
import okhttp3.mockwebserver.MockWebServer;
import okhttp3.mockwebserver.RecordedRequest;
import static org.junit.Assert.*;

public class ApiClientTest {
    @Test public void bearerAndJsonHeadersFollowSession() throws Exception {
        try (MockWebServer server = new MockWebServer()) {
            server.enqueue(new MockResponse().setBody("{\"token\":\"mock-token\",\"role\":\"user\"}"));
            server.enqueue(new MockResponse().setBody("[]"));
            server.enqueue(new MockResponse().setResponseCode(401).setBody("{}"));
            Session session = new Session();
            Api api = ApiClient.create(server.url("/api/v1/").toString(), session);
            JsonObject body = new JsonObject(); body.addProperty("email", "test@example.com"); body.addProperty("password", "test-password");
            Api.Auth auth = api.login(body).execute().body();
            assertNotNull(auth);
            RecordedRequest login = server.takeRequest();
            assertEquals("/api/v1/login", login.getPath());
            assertNull(login.getHeader("Authorization"));
            session.set(auth.token);
            assertTrue(api.accounts().execute().isSuccessful());
            RecordedRequest accounts = server.takeRequest();
            assertEquals("Bearer mock-token", accounts.getHeader("Authorization"));
            assertEquals("application/json", accounts.getHeader("Accept"));
            session.clear();
            assertEquals(401, api.accounts().execute().code());
            assertNull(server.takeRequest().getHeader("Authorization"));
        }
    }
    @Test public void filtersAndDeleteUseV1Contract() throws Exception {
        try (MockWebServer server = new MockWebServer()) {
            server.enqueue(new MockResponse().setBody("{\"data\":[],\"current_page\":1,\"last_page\":1}"));
            server.enqueue(new MockResponse().setResponseCode(204));
            Api api = ApiClient.create(server.url("/api/v1/").toString(), new Session());
            assertNotNull(api.transactions(1,20,"expense","2026-11-01","2026-11-30",null,2L).execute().body());
            RecordedRequest request = server.takeRequest();
            assertEquals("expense",request.getRequestUrl().queryParameter("type"));
            assertEquals("2",request.getRequestUrl().queryParameter("category_id"));
            assertEquals(204,api.deleteTransaction(2).execute().code());
            assertEquals("DELETE",server.takeRequest().getMethod());
        }
    }
}
