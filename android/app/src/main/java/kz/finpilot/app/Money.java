package kz.finpilot.app;

import java.math.BigDecimal;
import java.math.RoundingMode;

final class Money {
    private Money() {}
    static String positive(String raw) {
        BigDecimal amount = new BigDecimal(raw.trim().replace(',', '.'));
        if (amount.signum() <= 0 || amount.compareTo(new BigDecimal("9999999999.99")) > 0)
            throw new IllegalArgumentException("amount");
        return amount.setScale(2, RoundingMode.UNNECESSARY).toPlainString();
    }
    static String sumKzt(java.util.List<Api.Account> accounts) {
        BigDecimal total = BigDecimal.ZERO;
        for (Api.Account account : accounts)
            if ("KZT".equals(account.currency)) total = total.add(new BigDecimal(account.balance));
        return total.setScale(2, RoundingMode.UNNECESSARY).toPlainString();
    }
}
