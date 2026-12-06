package com.example.salesfurniture.data.model;

public class StockMovement {
    private String id;
    private String productId;
    private String productName;
    private String type; // "SALE", "RETURN", "PURCHASE", "ADJUSTMENT"
    private int quantityChange;
    private String reference;
    private String createdAt;

    public StockMovement() {}

    public StockMovement(String id, String productId, String productName, String type, int quantityChange, String reference, String createdAt) {
        this.id = id;
        this.productId = productId;
        this.productName = productName;
        this.type = type;
        this.quantityChange = quantityChange;
        this.reference = reference;
        this.createdAt = createdAt;
    }

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getProductId() { return productId; }
    public void setProductId(String productId) { this.productId = productId; }

    public String getProductName() { return productName; }
    public void setProductName(String productName) { this.productName = productName; }

    public String getType() { return type; }
    public void setType(String type) { this.type = type; }

    public int getQuantityChange() { return quantityChange; }
    public void setQuantityChange(int quantityChange) { this.quantityChange = quantityChange; }

    public String getReference() { return reference; }
    public void setReference(String reference) { this.reference = reference; }

    public String getCreatedAt() { return createdAt; }
    public void setCreatedAt(String createdAt) { this.createdAt = createdAt; }
}
