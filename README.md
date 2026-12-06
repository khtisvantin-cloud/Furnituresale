<p align="center">
  <img src="assets/logo.svg" alt="Furniture Sales System Logo" width="110" height="110" />
</p>

<h1 align="center">🛋️ Furniture Sales & POS System</h1>

<p align="center">
  <strong>Full-Stack Showroom Management Platform — Laravel Website & REST API + Android POS Mobile App</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Android-3DDC84?style=for-the-badge&logo=android&logoColor=white" alt="Android" />
  <img src="https://img.shields.io/badge/Kotlin-7F52FF?style=for-the-badge&logo=kotlin&logoColor=white" alt="Kotlin" />
  <img src="https://img.shields.io/badge/Jetpack%20Compose-4285F4?style=for-the-badge&logo=jetpackcompose&logoColor=white" alt="Jetpack Compose" />
  <img src="https://img.shields.io/badge/Java-ED8B00?style=for-the-badge&logo=openjdk&logoColor=white" alt="Java" />
  <img src="https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel" />
  <img src="https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
</p>

---

## 📦 Project Modules

This repository separates the **Android POS App** and the **Laravel Website & API** into two clean folders:

| Icon | Folder | Description | Tech Stack |
| :---: | :--- | :--- | :--- |
| <img src="assets/android-icon.svg" width="42" /> | [`android-app/`](./android-app) | 📱 **Android POS & Inventory App** — Mobile cashier terminal, barcode/SKU lookup, full-screen product viewer, shifts, orders, and profile management | Kotlin, Jetpack Compose, Java, Retrofit, Room |
| <img src="assets/website-icon.svg" width="42" /> | [`website/`](./website) | 🌐 **Laravel Showroom Website & REST API** — Admin dashboard, inventory, sales, purchases, reports, bilingual UI (EN/KM), and Sanctum API | Laravel, PHP, Blade, MySQL, Sanctum |

---

## 🗂️ Repository Structure

```text
Furnituresale/
├── assets/                 # 🎨 Shared brand icons & logos (SVG)
│   ├── logo.svg            # Main Furniture POS brand logo
│   ├── android-icon.svg    # Android app icon preview
│   └── website-icon.svg    # Website favicon preview
├── android-app/            # 📱 Android Studio Project (Kotlin Compose + Java)
│   ├── app/
│   ├── gradle/
│   ├── build.gradle
│   └── README.md
├── website/                # 🌐 Laravel Web Application & REST API
│   ├── app/
│   ├── database/
│   ├── public/
│   ├── resources/
│   ├── routes/
│   └── composer.json
└── README.md
```

---

## ✨ Key Features

- 🛒 **Point of Sale (POS)** — Fast product grid, category filters, **Barcode & SKU lookup**, cart management, and shift-gated checkout.
- 🖼️ **Product Showroom & Full-Screen Preview** — Real furniture photos with pinch-to-zoom full-screen viewer.
- 📦 **Inventory & Stock Control** — Real-time stock levels, low-stock alerts, suppliers, purchases, and stock movement history.
- 🧾 **Orders, Payments & Returns** — Full/partial payments, balance tracking, and item return processing.
- 💼 **Cashier Shifts & Reports** — Shift opening/closing cash reconciliation, revenue analytics, and top-selling items.
- 👤 **Accounts & Profile** — Role-based access (`Admin` / `Cashier`), profile avatar upload, password management, and staff CRUD.

---

## 🚀 Quick Start

### 1. 🌐 Run the Website & API (`website/`)
```bash
cd website
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

### 2. 📱 Run the Android App (`android-app/`)
1. Open the **`android-app/`** folder in **Android Studio**.
2. Verify `BASE_URL` in `android-app/app/build.gradle`:
   - **Android Emulator:** `http://10.0.2.2:8000/api/` (default)
   - **Physical Phone (same Wi-Fi):** `http://<YOUR_PC_IP>:8000/api/`
3. Click **Run ▶** to build and launch the app.
