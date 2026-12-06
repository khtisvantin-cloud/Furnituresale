package com.example.salesfurniture.data.model;

import java.math.BigDecimal;

public class OrderReturnItem {
    private String id;
    private String orderReturnId;
    private String orderItemId;
    private String productId;
    private String productName;
    private int quantityReturned;
    private BigDecimal unitPrice;
    private BigDecimal subtotalRefund;

    public OrderReturnItem() {
        this.id = "";
        this.orderReturnId = "";
        this.orderItemId = "";
        this.unitPrice = BigDecimal.ZERO;
        this.subtotalRefund = BigDecimal.ZERO;
    }

    public OrderReturnItem(String productId, String productName, int quantityReturned, BigDecimal unitPrice) {
        this.id = "";
        this.orderReturnId = "";
        this.orderItemId = "";
        this.productId = productId;
        this.productName = productName;
        this.quantityReturned = quantityReturned;
        this.unitPrice = unitPrice != null ? unitPrice : BigDecimal.ZERO;
        this.subtotalRefund = this.unitPrice.multiply(BigDecimal.valueOf(quantityReturned));
    }

    public OrderReturnItem(String id, String orderReturnId, String orderItemId, String productId, String productName, int quantityReturned, BigDecimal unitPrice) {
        this.id = id;
        this.orderReturnId = orderReturnId;
        this.orderItemId = orderItemId;
        this.productId = productId;
        this.productName = productName;
        this.quantityReturned = quantityReturned;
        this.unitPrice = unitPrice != null ? unitPrice : BigDecimal.ZERO;
        this.subtotalRefund = this.unitPrice.multiply(BigDecimal.valueOf(quantityReturned));
    }

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getOrderReturnId() { return orderReturnId; }
    public void setOrderReturnId(String orderReturnId) { this.orderReturnId = orderReturnId; }

    public String getOrderItemId() { return orderItemId; }
    public void setOrderItemId(String orderItemId) { this.orderItemId = orderItemId; }

    public String getProductId() { return productId; }
    public void setProductId(String productId) { this.productId = productId; }

    public String getProductName() { return productName; }
    public void setProductName(String productName) { this.productName = productName; }

    public int getQuantityReturned() { return quantityReturned; }
    public void setQuantityReturned(int quantityReturned) { this.quantityReturned = quantityReturned; }

    public BigDecimal getUnitPrice() { return unitPrice; }
    public void setUnitPrice(BigDecimal unitPrice) { this.unitPrice = unitPrice; }

    public BigDecimal getSubtotalRefund() { return subtotalRefund; }
    public void setSubtotalRefund(BigDecimal subtotalRefund) { this.subtotalRefund = subtotalRefund; }
}
