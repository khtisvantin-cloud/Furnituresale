package com.example.salesfurniture.data.local;

import androidx.annotation.NonNull;
import androidx.room.Entity;
import androidx.room.Ignore;
import androidx.room.PrimaryKey;

import com.example.salesfurniture.data.model.Category;

@Entity(tableName = "categories")
public class CategoryEntity {
    @PrimaryKey
    @NonNull
    public String id;
    public String name;

    public CategoryEntity() {
        this.id = "";
        this.name = "";
    }

    @Ignore
    public CategoryEntity(@NonNull String id, String name) {
        this.id = id;
        this.name = name;
    }

    public Category toDomain() {
        return new Category(id, name);
    }

    public static CategoryEntity fromDomain(Category category) {
        return new CategoryEntity(category.getId(), category.getName());
    }
}
