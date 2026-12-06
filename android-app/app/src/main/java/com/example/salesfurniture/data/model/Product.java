package com.example.salesfurniture.data.model;

import java.math.BigDecimal;

public class Product {
    private String id;
    private String categoryId;
    private String categoryName;
    private String name;
    private String sku;
    private String barcode;
    private BigDecimal price;
    private int stockQuantity;
    private int reorderLevel;
    private String imageUrl;
    private String description;
    private String dimensions;
    private String material;

    public Product() {
        this.price = BigDecimal.ZERO;
        this.description = "";
        this.dimensions = "";
        this.material = "";
    }

    public Product(String id, String categoryId, String categoryName, String name, String sku, String barcode, BigDecimal price, int stockQuantity, int reorderLevel, String imageUrl) {
        this.id = id;
        this.categoryId = categoryId;
        this.categoryName = categoryName;
        this.name = name;
        this.sku = sku;
        this.barcode = barcode;
        this.price = price != null ? price : BigDecimal.ZERO;
        this.stockQuantity = stockQuantity;
        this.reorderLevel = reorderLevel;
        this.imageUrl = imageUrl;
        this.description = "";
        this.dimensions = "";
        this.material = "";
    }

    public Product(String id, String categoryId, String categoryName, String name, String sku, String barcode, BigDecimal price, int stockQuantity, int reorderLevel, String imageUrl, String dimensions, String material) {
        this.id = id;
        this.categoryId = categoryId;
        this.categoryName = categoryName;
        this.name = name;
        this.sku = sku;
        this.barcode = barcode;
        this.price = price != null ? price : BigDecimal.ZERO;
        this.stockQuantity = stockQuantity;
        this.reorderLevel = reorderLevel;
        this.imageUrl = imageUrl;
        this.dimensions = dimensions != null ? dimensions : "";
        this.material = material != null ? material : "";
    }

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getCategoryId() { return categoryId; }
    public void setCategoryId(String categoryId) { this.categoryId = categoryId; }

    public String getCategoryName() { return categoryName; }
    public void setCategoryName(String categoryName) { this.categoryName = categoryName; }

    public String getName() { return name; }
    public void setName(String name) { this.name = name; }

    public String getSku() { return sku; }
    public void setSku(String sku) { this.sku = sku; }

    public String getBarcode() { return barcode; }
    public void setBarcode(String barcode) { this.barcode = barcode; }

    public BigDecimal getPrice() { return price; }
    public void setPrice(BigDecimal price) { this.price = price; }

    public int getStockQuantity() { return stockQuantity; }
    public void setStockQuantity(int stockQuantity) { this.stockQuantity = stockQuantity; }

    public int getReorderLevel() { return reorderLevel; }
    public void setReorderLevel(int reorderLevel) { this.reorderLevel = reorderLevel; }

    public String getImageUrl() { return imageUrl; }
    public void setImageUrl(String imageUrl) { this.imageUrl = imageUrl; }

    public String getDescription() { return description != null ? description : ""; }
    public void setDescription(String description) { this.description = description != null ? description : ""; }

    public String getDimensions() { return dimensions; }
    public void setDimensions(String dimensions) { this.dimensions = dimensions; }

    public String getMaterial() { return material; }
    public void setMaterial(String material) { this.material = material; }

    public boolean isLowStock() {
        return stockQuantity <= reorderLevel;
    }
}
