package kz.finpilot.app;

/** Process-local session: never stores credentials or bearer tokens on disk. */
final class Session {
    private volatile String token;
    String token() { return token; }
    void set(String value) { token = value; }
    void clear() { token = null; }
    boolean active() { return token != null && !token.isEmpty(); }
}
