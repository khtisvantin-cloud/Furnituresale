package com.example.salesfurniture.data.local;

import androidx.annotation.NonNull;
import androidx.room.Entity;
import androidx.room.Ignore;
import androidx.room.PrimaryKey;

import com.example.salesfurniture.data.model.Product;

import java.math.BigDecimal;

@Entity(tableName = "products")
public class ProductEntity {
    @PrimaryKey
    @NonNull
    public String id;
    public String categoryId;
    public String categoryName;
    public String name;
    public String sku;
    public String barcode;
    public String price;
    public int stockQuantity;
    public int reorderLevel;
    public String imageUrl;

    public ProductEntity() {
        this.id = "";
    }

    @Ignore
    public ProductEntity(@NonNull String id, String categoryId, String categoryName, String name, String sku, String barcode, String price, int stockQuantity, int reorderLevel, String imageUrl) {
        this.id = id;
        this.categoryId = categoryId;
        this.categoryName = categoryName;
        this.name = name;
        this.sku = sku;
        this.barcode = barcode;
        this.price = price;
        this.stockQuantity = stockQuantity;
        this.reorderLevel = reorderLevel;
        this.imageUrl = imageUrl;
    }

    public Product toDomain() {
        BigDecimal bdPrice = BigDecimal.ZERO;
        if (price != null && !price.isEmpty()) {
            try {
                bdPrice = new BigDecimal(price);
            } catch (Exception ignored) {}
        }
        return new Product(id, categoryId, categoryName, name, sku, barcode, bdPrice, stockQuantity, reorderLevel, imageUrl);
    }

    public static ProductEntity fromDomain(Product p) {
        return new ProductEntity(
                p.getId(),
                p.getCategoryId(),
                p.getCategoryName(),
                p.getName(),
                p.getSku(),
                p.getBarcode(),
                p.getPrice() != null ? p.getPrice().toPlainString() : "0.00",
                p.getStockQuantity(),
                p.getReorderLevel(),
                p.getImageUrl()
        );
    }
}
