package com.example.salesfurniture.data.local;

import android.content.Context;

import androidx.room.Database;
import androidx.room.Room;
import androidx.room.RoomDatabase;

@Database(entities = {CategoryEntity.class, ProductEntity.class}, version = 1, exportSchema = false)
public abstract class FurnitureDatabase extends RoomDatabase {

    private static volatile FurnitureDatabase INSTANCE;

    public abstract CategoryDao categoryDao();
    public abstract ProductDao productDao();

    public static FurnitureDatabase getInstance(Context context) {
        if (INSTANCE == null) {
            synchronized (FurnitureDatabase.class) {
                if (INSTANCE == null) {
                    INSTANCE = Room.databaseBuilder(
                            context.getApplicationContext(),
                            FurnitureDatabase.class,
                            "sales_furniture_db"
                    ).fallbackToDestructiveMigration().build();
                }
            }
        }
        return INSTANCE;
    }
}
