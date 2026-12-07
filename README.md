# 🛋️ ប្រព័ន្ធគ្រប់គ្រងការលក់គ្រឿងសង្ហារិម — កម្មវិធី Android POS

**Furniture POS** គឺជាកម្មវិធីទូរស័ព្ទ Android សម្រាប់គ្រប់គ្រងការលក់នៅហាង (Point of Sale), ស្តុកទំនិញ, ការបញ្ជាទិញ, វេនការងារបេឡាករ, និងរបាយការណ៍លក់សម្រាប់ហាងលក់គ្រឿងសង្ហារិម។ កម្មវិធីនេះត្រូវបានអភិវឌ្ឍដោយប្រើ **Jetpack Compose (Kotlin)** សម្រាប់ផ្ទាំង UI ទំនើប រួមជាមួយស្រទាប់ទិន្នន័យ **Java (Repository + Retrofit + Room)** ដែលតភ្ជាប់ផ្ទាល់ទៅកាន់ **Laravel REST API (Sanctum)**។

---

## 📑 មាតិកា

1. [មុខងារសំខាន់ៗ](#-មុខងារសំខាន់ៗ)
2. [សិទ្ធិអ្នកប្រើប្រាស់ (Roles & Permissions)](#-សិទ្ធិអ្នកប្រើប្រាស់-roles--permissions)
3. [បច្ចេកវិទ្យាដែលប្រើប្រាស់ (Tech Stack)](#-បច្ចេកវិទ្យាដែលប្រើប្រាស់-tech-stack)
4. [រចនាសម្ព័ន្ធកូដក្នុង Project](#-រចនាសម្ព័ន្ធកូដក្នុង-project)
5. [ការតភ្ជាប់ API ជាមួយ Laravel Backend](#-ការតភ្ជាប់-api-ជាមួយ-laravel-backend)
6. [តម្រូវការមុនដំឡើង (Prerequisites)](#-តម្រូវការមុនដំឡើង-prerequisites)
7. [ជំហានដំឡើង និងដំណើរការកម្មវិធី](#-ជំហានដំឡើង-និងដំណើរការកម្មវិធី)
8. [ដំណោះស្រាយបញ្ហាទូទៅ (Troubleshooting)](#-ដំណោះស្រាយបញ្ហាទូទៅ-troubleshooting)

---

## ✨ មុខងារសំខាន់ៗ

### 1. 🔐 ការចូលប្រើប្រាស់ និងសុវត្ថិភាព (Authentication)
- ចូលប្រើប្រាស់តាមរយៈ **Email និង Password** ដោយប្រើ **Laravel Sanctum Bearer Token**។
- រក្សាទុក Session (`token`, ព័ត៌មានអ្នកប្រើ, និងរូបភាព Profile Avatar) ដោយស្វ័យប្រវត្តិក្នុង `SessionManager` ដូច្នេះមិនចាំបាច់ Login ឡើងវិញរាល់ពេលបើកកម្មវិធីឡើយ។
- គាំទ្រការវាយពី **PC Keyboard** លើ Emulator (`ImeAction.Next` ផ្លាស់ពី Email ទៅ Password និង `ImeAction.Done` ដើម្បី Sign In ភ្លាមៗ)។

### 2. 🛒 ផ្ទាំងលក់ទំនិញ (Point of Sale — POS)
- បង្ហាញបញ្ជីផលិតផលគ្រឿងសង្ហារិមជាទម្រង់ Grid ស្អាត រួមជាមួយរូបភាពពិត តម្លៃ SKU និងស្ថានភាពស្តុក។
- តម្រងតាម **ប្រភេទទំនិញ (Categories)** និងស្វែងរករហ័សតាមឈ្មោះ, SKU ឬ Barcode។
- **ស្វែងរកតាម Barcode / SKU (`BarcodeScannerDialog`)**៖ គាំទ្រទាំងការវាយ/ស្កេន **Barcode** និង **SKU** (ឧ. `FS-SOF-027`) ដោយចុច `Enter` ដើម្បីបញ្ចូលទំនិញទៅកន្ត្រកភ្លាមៗ។
- **មើលព័ត៌មានលម្អិត និងរូបភាពពេញអេក្រង់ (`ProductDetailSheet`)**៖ ចុចលើផលិតផលដើម្បីមើល SKU, Barcode, ស្តុក, ការពិពណ៌នា និងចុចលើរូបភាពដើម្បីបើក **Full-Screen Viewer** ដែលអាច **Pinch-to-Zoom / Double-Tap Zoom** បាន។
- គ្រប់គ្រងកន្ត្រកទំនិញ (បន្ថែម/បន្ថយចំនួន, គណនាសរុបស្វ័យប្រវត្តិ) និងការពារការលក់ពេលមិនទាន់បើកវេន (**Shift Gate**).
- គាំទ្រការទូទាត់ពេញ (Full Payment) ឬទូទាត់មួយផ្នែក (Partial Payment) តាម **CASH**, **CARD**, ឬ **BANK TRANSFER**។

### 3. 📦 ការគ្រប់គ្រងស្តុក និងផលិតផល (Inventory Management)
- មើលបញ្ជីផលិតផលទាំងអស់ តម្រងតាមប្រភេទ និងតម្រង **Low Stock** (ទំនិញជិតអស់ស្តុក)។
- សម្រាប់ **Admin**៖ អាចបង្កើតប្រភេទទំនិញថ្មី (Add Category), បន្ថែមផលិតផលថ្មី និងកែសម្រួលផលិតផល (ឈ្មោះ, តម្លៃ, ស្តុក, SKU, Barcode)។

### 4. 🧾 ការបញ្ជាទិញ, ការទូទាត់ និងការប្តូរ/សងទំនិញ (Orders, Payments & Returns)
- មើលប្រវត្តិវិក្កយបត្រលក់ទាំងអស់ ស្ថានភាពទូទាត់ (`PAID`, `PARTIAL`, `RETURNED`, `CANCELLED`) និងសមតុល្យនៅសល់។
- កត់ត្រាការបង់ប្រាក់បន្ថែមសម្រាប់វិក្កយបត្រដែលបង់មិនទាន់គ្រប់។
- ដំណើរការ **Order Return** (សងទំនិញវិញ) និងកត់ត្រាប្រាក់សងអតិថិជន។

### 5. 🚚 ការទិញចូលស្តុក និងចលនាស្តុក (Purchases & Stock Movements)
- គ្រប់គ្រងអ្នកផ្គត់ផ្គង់ (**Suppliers**) និងបង្កើតការបញ្ជាទិញចូលស្តុក (**Purchases**)។
- តាមដានប្រវត្តិចលនាស្តុក (**Stock Movements**) ដូចជា ការលក់ (`SALE`), ការទិញចូល (`PURCHASE`), និងការកែតម្រូវស្តុក (`ADJUSTMENT`)។

### 6. 💼 វេនការងារបេឡាករ និងរបាយការណ៍ (Cashier Shifts & Reports)
- **បើកវេន (Open Shift)** ដោយបញ្ចូលទឹកប្រាក់ដើមគ្រា (Opening Cash)។
- **បិទវេន (Close Shift)** ដោយផ្ទៀងផ្ទាត់ទឹកប្រាក់រាប់ជាក់ស្តែង (Counted Cash) ធៀបនឹងទឹកប្រាក់រំពឹងទុក (Expected Cash) និងកំណត់ចំណាំភាពខុសគ្នា (Discrepancy Note)។
- **របាយការណ៍លក់ (Sales Reports)**៖ បង្ហាញចំណូលសរុប ចំនួនវិក្កយបត្រ និងបញ្ជីផលិតផលលក់ដាច់បំផុត (Top-Selling Products)។

### 7. 👤 គណនី, ប្រវត្តិរូប និងការគ្រប់គ្រងបុគ្គលិក (Account & Profile)
- **Set Profile**៖ កែឈ្មោះ, អ៊ីមែល និងបង្ហោះរូបភាព Profile Avatar (បង្រួមទំហំ JPEG 512px ស្វ័យប្រវត្តិ និងរក្សាទុកជាប់លើ Server និងទូរស័ព្ទ)។
- **Change Password**៖ ប្តូរពាក្យសម្ងាត់ផ្ទាល់ខ្លួនដោយសុវត្ថិភាព។
- **Admin Staff CRUD**៖ សម្រាប់ Admin អាចបង្កើត កែសម្រួល និងលុបគណនីបុគ្គលិក (`Admin` / `Cashier`) ដោយផ្ទាល់ពីកម្មវិធី។

---

## 👥 សិទ្ធិអ្នកប្រើប្រាស់ (Roles & Permissions)

| មុខងារ | Admin (អ្នកគ្រប់គ្រង) | Cashier (បេឡាករ) |
| :--- | :---: | :---: |
| លក់ទំនិញ POS & ស្វែងរក Barcode/SKU | ✅ | ✅ |
| បើក / បិទវេនការងារ (Cashier Shift) | ✅ | ✅ |
| មើលវិក្កយបត្រ, បង់ប្រាក់បន្ថែម, សងទំនិញ | ✅ | ✅ |
| មើលស្តុកទំនិញ (Inventory) | ✅ | ✅ |
| បន្ថែម / កែសម្រួល ផលិតផល & ប្រភេទទំនិញ | ✅ | ❌ |
| គ្រប់គ្រងការទិញចូល (Purchases) & របាយការណ៍ | ✅ | ✅ (មើលតាមសិទ្ធិ) |
| កែប្រវត្តិរូប, រូបភាព Avatar, ប្តូរ Password | ✅ | ✅ |
| គ្រប់គ្រងគណនីបុគ្គលិក (CRUD Accounts) | ✅ | ❌ |

---

## 🛠️ បច្ចេកវិទ្យាដែលប្រើប្រាស់ (Tech Stack)

- **ភាសាកម្មវិធី:** Kotlin (UI / Jetpack Compose) & Java (Data / Repository / Room / Retrofit)
- **UI Framework:** Jetpack Compose, Material Design 3 (Deep Forest Green `#1C3B2C` & Warm Sand Theme)
- **ការផ្ទុករូបភាព:** Coil (`coil-compose`)
- **Networking / API:** Retrofit 2, OkHttp 4, Gson, Sanctum Bearer Auth Interceptor
- **Local Storage:** Room Database (Offline Cache) & SharedPreferences (`SessionManager`)
- **Backend API:** Laravel + MySQL + Laravel Sanctum

---

## 🗂️ រចនាសម្ព័ន្ធកូដក្នុង Project

```text
app/src/main/java/com/example/salesfurniture/
├── MainActivity.java                 # Activity ចម្បងចូលទៅ Jetpack Compose UI
├── data/
│   ├── local/                        # Room Database, ProductDao, CategoryDao, SessionManager
│   ├── model/                        # Domain Models (Product, Order, User, CashierShift, ...)
│   ├── remote/                       # ApiService, AuthInterceptor, LaravelApiModels, LaravelMapper
│   └── repository/
│       └── AppRepository.java        # មជ្ឈមណ្ឌលគ្រប់គ្រងទិន្នន័យ (API + Cache + Validation)
├── domain/
│   └── CurrencyFormatter.java        # ទម្រង់រូបិយប័ណ្ណ ($)
└── ui/
    ├── MainComposeContent.kt         # Root Compose Container
    ├── account/                      # AccountScreen & AccountViewModel (Profile + Staff CRUD)
    ├── components/                   # CommonComponents, ProductDetailSheet, BarcodeScannerView
    ├── inventory/                    # InventoryScreen & InventoryViewModel
    ├── login/                        # LoginScreen & LoginViewModel
    ├── navigation/                   # AppNavigation & NavRoutes (Bottom Navigation Bar)
    ├── orders/                       # OrdersScreen & OrdersViewModel
    ├── pos/                          # PosScreen & PosViewModel
    ├── purchases/                    # PurchasesScreen & PurchasesViewModel
    ├── reports/                      # ReportsScreen & ReportsViewModel
    ├── shift/                        # ShiftScreen & ShiftViewModel
    └── theme/                        # Color, Theme, Typography
```

---

## 🔗 ការតភ្ជាប់ API ជាមួយ Laravel Backend

| ក្រុមមុខងារ | Endpoint សំខាន់ៗ |
| :--- | :--- |
| **Authentication & Profile** | `POST /api/login`, `POST /api/logout`, `GET /api/me`, `POST /api/me`, `PUT /api/me/password` |
| **Staff Accounts (Admin)** | `GET /api/users`, `POST /api/users`, `PUT /api/users/{id}`, `DELETE /api/users/{id}` |
| **Products & Categories** | `GET /api/categories`, `POST /api/categories`, `GET /api/products`, `POST /api/products`, `PUT /api/products/{id}` |
| **Customers & Orders** | `GET /api/customers`, `POST /api/customers`, `GET /api/orders`, `POST /api/orders`, `POST /api/orders/{id}/payments`, `POST /api/orders/{id}/returns` |
| **Shifts, Purchases & Reports** | `GET /api/shifts/current`, `POST /api/shifts/open`, `POST /api/shifts/{id}/close`, `GET /api/purchases`, `POST /api/purchases`, `GET /api/reports/sales` |

---

## 📋 តម្រូវការមុនដំឡើង (Prerequisites)

- **Android Studio** (Ladybug / Meerkat ឬថ្មីជាងនេះ) ជាមួយ **JDK 11+** (ឬ Android Studio JBR)
- **Android SDK:** `minSdk 27` (Android 8.1+) | `compileSdk / targetSdk 36`
- **Laravel Backend** កំពុងដំណើរការជាមួយ MySQL Database (`furniture_db`)

---

## 🚀 ជំហានដំឡើង និងដំណើរការកម្មវិធី

### ជំហានទី ១៖ បើក Laravel Server (Backend)
នៅក្នុង folder `website/` (Laravel project) សូមរត់៖
```bash
php artisan serve --host=0.0.0.0 --port=8000
```
*(ត្រូវប្រាកដថា MySQL កំពុងដំណើរការ និងបានរត់ `php artisan storage:link` ដើម្បីឲ្យរូបភាពផលិតផល និង Avatar បង្ហាញបាន)*

### ជំហានទី ២៖ កំណត់អាសយដ្ឋាន API (`BASE_URL`)
បើកឯកសារ `app/build.gradle` ហើយពិនិត្យត្រង់ `defaultConfig`៖
```gradle
buildConfigField "String", "BASE_URL", "\"http://10.0.2.2:8000/api/\""
buildConfigField "boolean", "USE_MOCK_DATA", "false"
```
- **សម្រាប់ Android Emulator:** ប្រើ `http://10.0.2.2:8000/api/` (លំនាំដើម)។
- **សម្រាប់ទូរស័ព្ទពិត (Wi-Fi តែមួយជាមួយ PC):** ប្តូរ `10.0.2.2` ទៅជា IPv4 របស់កុំព្យូទ័រអ្នក (ឧ. `http://192.168.1.10:8000/api/`)។
- **សាកល្បងដោយគ្មាន Server (Mock Mode):** ប្តូរ `USE_MOCK_DATA` ទៅជា `"true"`។

### ជំហានទី ៣៖ Build និង Run ក្នុង Android Studio
1. បើក folder Project នេះក្នុង **Android Studio**។
2. រង់ចាំ **Gradle Sync** បញ្ចប់។
3. ជ្រើសរើស Emulator (ឧ. `Pixel 9`) ឬទូរស័ព្ទ Android រួចចុចប៊ូតុង **Run (▶)**។

---

## 🔧 ដំណោះស្រាយបញ្ហាទូទៅ (Troubleshooting)

- **មិនអាចភ្ជាប់ទៅ Server (`Network error`)**
  - ពិនិត្យថា Laravel កំពុងរត់ជាមួយ `--host=0.0.0.0 --port=8000` (មិនមែន `127.0.0.1` តែឯងទេ បើប្រើទូរស័ព្ទពិត)។
  - ពិនិត្យ `BASE_URL` ក្នុង `app/build.gradle`។
- **រូបភាពផលិតផល ឬ Avatar មិនបង្ហាញ**
  - រត់ `php artisan storage:link` នៅក្នុង folder Laravel។
- **ចង់វាយដោយប្រើ PC Keyboard លើ Emulator ដោយមិនឲ្យ Gboard បាំងអេក្រង់**
  - រត់ពាក្យបញ្ជា៖ `adb shell settings put secure show_ime_with_hard_keyboard 0`
- **ស្វែងរក Barcode ឬ SKU**
  - អ្នកអាចវាយ ឬស្កេនទាំងលេខ **Barcode** (ឧ. `885100000050`) ឬ **SKU** (ឧ. `FS-SOF-027`) ក្នុងប្រអប់ Barcode Lookup ហើយចុច `Enter` បានភ្លាមៗ។
