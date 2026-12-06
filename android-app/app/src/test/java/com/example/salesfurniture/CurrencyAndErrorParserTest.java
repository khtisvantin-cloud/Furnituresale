package com.example.salesfurniture;

import static org.junit.Assert.assertEquals;
import static org.junit.Assert.assertNotNull;
import static org.junit.Assert.assertTrue;

import com.example.salesfurniture.data.remote.LaravelErrorParser;
import com.example.salesfurniture.domain.CurrencyFormatter;

import org.junit.Test;

import java.math.BigDecimal;

public class CurrencyAndErrorParserTest {

    @Test
    public void testCurrencyFormatterFormat() {
        BigDecimal amount = new BigDecimal("1299.99");
        String formatted = CurrencyFormatter.format(amount);
        assertTrue(formatted.contains("1,299.99"));
    }

    @Test
    public void testCurrencyFormatterParseOrZero() {
        BigDecimal parsed = CurrencyFormatter.parseOrZero("$1,450.50");
        assertEquals(0, new BigDecimal("1450.50").compareTo(parsed));
    }

    @Test
    public void testLaravelErrorParser422Json() {
        String json = "{\n" +
                "  \"message\": \"The given data was invalid.\",\n" +
                "  \"errors\": {\n" +
                "    \"email\": [\"These credentials do not match our records.\"],\n" +
                "    \"openingCash\": [\"Opening cash must be 0 or greater.\"]\n" +
                "  }\n" +
                "}";

        LaravelErrorParser.ErrorResult result = LaravelErrorParser.parseErrorResponse(json);
        assertNotNull(result);
        assertEquals("The given data was invalid.", result.getMessage());
        assertEquals("These credentials do not match our records.", result.getFieldError("email"));
        assertEquals("Opening cash must be 0 or greater.", result.getFieldError("openingCash"));
    }
}
