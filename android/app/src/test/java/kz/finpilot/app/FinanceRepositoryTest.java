package kz.finpilot.app;

import org.junit.Test;
import java.util.concurrent.atomic.AtomicInteger;
import static org.junit.Assert.*;

public class FinanceRepositoryTest {
    @Test public void notifiesAndRemovesObserver() {
        FinanceRepository repository = new FinanceRepository(null);
        AtomicInteger count = new AtomicInteger();
        FinanceRepository.Observer observer = count::incrementAndGet;
        repository.observe(observer); repository.publish();
        assertEquals(1, count.get());
        repository.remove(observer); repository.publish();
        assertEquals(1, count.get());
    }
}
