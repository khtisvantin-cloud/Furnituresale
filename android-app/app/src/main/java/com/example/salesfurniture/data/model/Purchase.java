package com.example.salesfurniture.data.model;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.List;

public class Purchase {
    private String id;
    private String supplierId;
    private String supplierName;
    private String status; // "COMPLETED", "PENDING"
    private BigDecimal totalCost;
    private String purchasedAt;
    private List<PurchaseItem> items;

    public Purchase() {
        this.totalCost = BigDecimal.ZERO;
        this.status = "COMPLETED";
        this.items = new ArrayList<>();
    }

    public Purchase(String id, String supplierId, String supplierName, String status, BigDecimal totalCost, String purchasedAt, List<PurchaseItem> items) {
        this.id = id;
        this.supplierId = supplierId;
        this.supplierName = supplierName;
        this.status = status;
        this.totalCost = totalCost != null ? totalCost : BigDecimal.ZERO;
        this.purchasedAt = purchasedAt;
        this.items = items != null ? items : new ArrayList<>();
    }

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getSupplierId() { return supplierId; }
    public void setSupplierId(String supplierId) { this.supplierId = supplierId; }

    public String getSupplierName() { return supplierName; }
    public void setSupplierName(String supplierName) { this.supplierName = supplierName; }

    public String getStatus() { return status; }
    public void setStatus(String status) { this.status = status; }

    public BigDecimal getTotalCost() { return totalCost; }
    public void setTotalCost(BigDecimal totalCost) { this.totalCost = totalCost; }

    public String getPurchasedAt() { return purchasedAt; }
    public void setPurchasedAt(String purchasedAt) { this.purchasedAt = purchasedAt; }

    public List<PurchaseItem> getItems() { return items; }
    public void setItems(List<PurchaseItem> items) { this.items = items; }
}
