package com.example.salesfurniture.data.model;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

public class SalesReport {
    private BigDecimal totalSales;
    private BigDecimal collectedPayments;
    private BigDecimal outstandingBalances;
    private BigDecimal totalReturns;
    private int orderCount;
    private Map<String, BigDecimal> paymentsByMethod;
    private List<ProductSalesSummary> topProducts;
    private int lowStockCount;

    public SalesReport() {
        this.totalSales = BigDecimal.ZERO;
        this.collectedPayments = BigDecimal.ZERO;
        this.outstandingBalances = BigDecimal.ZERO;
        this.totalReturns = BigDecimal.ZERO;
        this.orderCount = 0;
        this.paymentsByMethod = new HashMap<>();
        this.topProducts = new ArrayList<>();
        this.lowStockCount = 0;
    }

    public SalesReport(BigDecimal totalSales, BigDecimal collectedPayments, BigDecimal outstandingBalances, BigDecimal totalReturns, int orderCount, Map<String, BigDecimal> paymentsByMethod, List<ProductSalesSummary> topProducts, int lowStockCount) {
        this.totalSales = totalSales != null ? totalSales : BigDecimal.ZERO;
        this.collectedPayments = collectedPayments != null ? collectedPayments : BigDecimal.ZERO;
        this.outstandingBalances = outstandingBalances != null ? outstandingBalances : BigDecimal.ZERO;
        this.totalReturns = totalReturns != null ? totalReturns : BigDecimal.ZERO;
        this.orderCount = orderCount;
        this.paymentsByMethod = paymentsByMethod != null ? paymentsByMethod : new HashMap<>();
        this.topProducts = topProducts != null ? topProducts : new ArrayList<>();
        this.lowStockCount = lowStockCount;
    }

    public BigDecimal getTotalSales() { return totalSales; }
    public void setTotalSales(BigDecimal totalSales) { this.totalSales = totalSales; }

    public BigDecimal getCollectedPayments() { return collectedPayments; }
    public void setCollectedPayments(BigDecimal collectedPayments) { this.collectedPayments = collectedPayments; }

    public BigDecimal getOutstandingBalances() { return outstandingBalances; }
    public void setOutstandingBalances(BigDecimal outstandingBalances) { this.outstandingBalances = outstandingBalances; }

    public BigDecimal getTotalReturns() { return totalReturns; }
    public void setTotalReturns(BigDecimal totalReturns) { this.totalReturns = totalReturns; }

    public int getOrderCount() { return orderCount; }
    public void setOrderCount(int orderCount) { this.orderCount = orderCount; }

    public Map<String, BigDecimal> getPaymentsByMethod() { return paymentsByMethod; }
    public void setPaymentsByMethod(Map<String, BigDecimal> paymentsByMethod) { this.paymentsByMethod = paymentsByMethod; }

    public List<ProductSalesSummary> getTopProducts() { return topProducts; }
    public void setTopProducts(List<ProductSalesSummary> topProducts) { this.topProducts = topProducts; }

    public int getLowStockCount() { return lowStockCount; }
    public void setLowStockCount(int lowStockCount) { this.lowStockCount = lowStockCount; }
}
