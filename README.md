# Furniture POS — Android App

Android Point-of-Sale (POS) & Inventory Management application for the **Furniture Sales System**, built with **Jetpack Compose (Kotlin)** and a **Java Repository / Room / Retrofit** data layer connected to the Laravel Sanctum backend API.

## Repository Branch Structure

| Branch | Description |
| --- | --- |
| `main` | Laravel Web Admin & REST API Backend (`furniture-system`) |
| `android-app` | Android POS Mobile App (this branch) |

## Key Features

- **Authentication & Role Access**: Laravel Sanctum token login (`admin` & `cashier`) with persistent session & profile avatar.
- **POS Checkout**: Category filtering, real-time search, **Barcode & SKU lookup**, full-screen zoomable product preview, cart management, and shift-gated sales checkout.
- **Inventory Management**: Product catalog, low-stock alerts, category creation, and Admin product add/edit with SKU & Barcode fields.
- **Orders, Payments & Returns**: View orders, record partial/full payments, and process item returns.
- **Purchases & Stock Movements**: Supplier management, purchase receiving, and stock movement audit trail.
- **Cashier Shifts & Reports**: Open/close shift with cash reconciliation, revenue summary, and top-selling products report.
- **Account & Profile**: Update profile info, upload compressed profile avatar, change password, and Admin staff account CRUD.

## Tech Stack

- **UI**: Kotlin, Jetpack Compose, Material 3, Coil
- **Data & Networking**: Java, Retrofit 2, OkHttp, Gson, Room Database
- **Backend API**: Laravel 12 + Sanctum (`main` branch)

## Getting Started

1. Start the Laravel backend from the `main` branch:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
2. Open this project in **Android Studio** (Gradle JDK 11+ / JBR).
3. Configure `BASE_URL` in `app/build.gradle`:
   - **Android Emulator**: `http://10.0.2.2:8000/api/` (default)
   - **Physical Device (same Wi-Fi)**: `http://<YOUR_PC_IP>:8000/api/`
4. Click **Run ▶** to build and launch on an emulator or device.
