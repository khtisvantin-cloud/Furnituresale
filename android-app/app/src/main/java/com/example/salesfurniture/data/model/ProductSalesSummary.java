package com.example.salesfurniture.data.model;

import java.math.BigDecimal;

public class ProductSalesSummary {
    private String productId;
    private String productName;
    private int quantitySold;
    private BigDecimal totalRevenue;

    public ProductSalesSummary() {
        this.totalRevenue = BigDecimal.ZERO;
    }

    public ProductSalesSummary(String productId, String productName, int quantitySold, BigDecimal totalRevenue) {
        this.productId = productId;
        this.productName = productName;
        this.quantitySold = quantitySold;
        this.totalRevenue = totalRevenue != null ? totalRevenue : BigDecimal.ZERO;
    }

    public String getProductId() { return productId; }
    public void setProductId(String productId) { this.productId = productId; }

    public String getProductName() { return productName; }
    public void setProductName(String productName) { this.productName = productName; }

    public int getQuantitySold() { return quantitySold; }
    public void setQuantitySold(int quantitySold) { this.quantitySold = quantitySold; }

    public BigDecimal getTotalRevenue() { return totalRevenue; }
    public void setTotalRevenue(BigDecimal totalRevenue) { this.totalRevenue = totalRevenue; }
}
