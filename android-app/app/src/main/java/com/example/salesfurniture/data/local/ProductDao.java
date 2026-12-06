package com.example.salesfurniture.data.local;

import androidx.room.Dao;
import androidx.room.Insert;
import androidx.room.OnConflictStrategy;
import androidx.room.Query;

import java.util.List;

@Dao
public interface ProductDao {
    @Query("SELECT * FROM products ORDER BY name ASC")
    List<ProductEntity> getAllProducts();

    @Query("SELECT * FROM products WHERE LOWER(TRIM(barcode)) = LOWER(TRIM(:barcode)) OR LOWER(TRIM(sku)) = LOWER(TRIM(:barcode)) LIMIT 1")
    ProductEntity getProductByBarcode(String barcode);

    @Query("SELECT * FROM products WHERE categoryId = :categoryId ORDER BY name ASC")
    List<ProductEntity> getProductsByCategory(String categoryId);

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insertAll(List<ProductEntity> products);

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void insert(ProductEntity product);

    @Query("DELETE FROM products")
    void deleteAll();
}
