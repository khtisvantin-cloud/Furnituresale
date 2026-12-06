package com.example.salesfurniture.domain;

import java.math.BigDecimal;
import java.math.RoundingMode;
import java.text.NumberFormat;
import java.util.Locale;

public class CurrencyFormatter {
    private static final NumberFormat CURRENCY_FORMAT = NumberFormat.getCurrencyInstance(Locale.US);

    public static String format(BigDecimal amount) {
        if (amount == null) {
            return CURRENCY_FORMAT.format(BigDecimal.ZERO);
        }
        return CURRENCY_FORMAT.format(amount.setScale(2, RoundingMode.HALF_UP));
    }

    public static String format(double amountDouble) {
        BigDecimal bd = BigDecimal.valueOf(amountDouble);
        return format(bd);
    }

    public static BigDecimal parseOrZero(String valueStr) {
        if (valueStr == null || valueStr.trim().isEmpty()) {
            return BigDecimal.ZERO;
        }
        try {
            String clean = valueStr.replaceAll("[^0-9.]", "");
            if (clean.isEmpty()) return BigDecimal.ZERO;
            return new BigDecimal(clean).setScale(2, RoundingMode.HALF_UP);
        } catch (Exception e) {
            return BigDecimal.ZERO;
        }
    }
}
