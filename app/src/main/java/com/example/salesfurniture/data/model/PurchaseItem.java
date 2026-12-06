package com.example.salesfurniture.data.model;

import java.math.BigDecimal;

public class PurchaseItem {
    private String productId;
    private String productName;
    private int quantityReceived;
    private BigDecimal unitCost;
    private BigDecimal subtotal;

    public PurchaseItem() {
        this.unitCost = BigDecimal.ZERO;
        this.subtotal = BigDecimal.ZERO;
    }

    public PurchaseItem(String productId, String productName, int quantityReceived, BigDecimal unitCost) {
        this.productId = productId;
        this.productName = productName;
        this.quantityReceived = quantityReceived;
        this.unitCost = unitCost != null ? unitCost : BigDecimal.ZERO;
        this.subtotal = this.unitCost.multiply(BigDecimal.valueOf(quantityReceived));
    }

    public String getProductId() { return productId; }
    public void setProductId(String productId) { this.productId = productId; }

    public String getProductName() { return productName; }
    public void setProductName(String productName) { this.productName = productName; }

    public int getQuantityReceived() { return quantityReceived; }
    public void setQuantityReceived(int quantityReceived) { this.quantityReceived = quantityReceived; }

    public BigDecimal getUnitCost() { return unitCost; }
    public void setUnitCost(BigDecimal unitCost) { this.unitCost = unitCost; }

    public BigDecimal getSubtotal() { return subtotal; }
    public void setSubtotal(BigDecimal subtotal) { this.subtotal = subtotal; }
}
