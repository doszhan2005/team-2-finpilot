package kz.finpilot.app;

import org.junit.Test;
import java.util.Arrays;
import static org.junit.Assert.*;

public class MoneyTest {
    @Test public void parsesDecimalComma() { assertEquals("12.50", Money.positive("12,5")); }
    @Test public void preservesCents() { assertEquals("0.01", Money.positive("0.01")); }
    @Test(expected=IllegalArgumentException.class) public void rejectsZero() { Money.positive("0"); }
    @Test(expected=IllegalArgumentException.class) public void rejectsNegative() { Money.positive("-1"); }
    @Test(expected=ArithmeticException.class) public void rejectsFractionalCents() { Money.positive("1.001"); }
    @Test(expected=IllegalArgumentException.class) public void rejectsOverflow() { Money.positive("10000000000"); }
    @Test public void neverAddsCurrenciesTogether() {
        Api.Account a = new Api.Account(); a.currency = "KZT"; a.balance = "12.34";
        Api.Account b = new Api.Account(); b.currency = "KZT"; b.balance = "0.66";
        Api.Account c = new Api.Account(); c.currency = "USD"; c.balance = "200.00";
        assertEquals("13.00", Money.sumKzt(Arrays.asList(a,b,c)));
    }
}
