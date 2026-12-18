<p align="center">
  <img src="public/images/brand-logo-banner.png" alt="FurnitureStore Logo" width="380">
</p>

# ប្រព័ន្ធគ្រប់គ្រងការលក់គ្រឿងសង្ហារិម (FurnitureStore Management System)

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-InnoDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![Sanctum](https://img.shields.io/badge/API-Laravel%20Sanctum-1E4433?style=flat-square)
![Language](https://img.shields.io/badge/Language-ខ្មែរ%20%7C%20EN-D9A05B?style=flat-square)

ប្រព័ន្ធគ្រប់គ្រងហាងលក់គ្រឿងសង្ហារិមពេញលេញ (Web POS + Inventory + REST API) បង្កើតដោយ **Laravel** និង **MySQL** គាំទ្រ **២ ភាសា (ខ្មែរ / English)** សម្រាប់គ្រប់គ្រងស្តុកទំនិញ ការលក់ ការទូទាត់ប្រាក់ វេនបេឡាធិការ ការប្ដូរ/សងទំនិញ អតិថិជន អ្នកផ្គត់ផ្គង់ របាយការណ៍ និងការជូនដំណឹងពេលបេឡាធិការលក់។

---

## ✨ មុខងារសំខាន់ៗ (Key Features)

### 1. 🔐 សិទ្ធិប្រើប្រាស់ និងសុវត្ថិភាព (Auth, Roles & 2FA)
- បែងចែកសិទ្ធិច្បាស់លាស់រវាង **អ្នកគ្រប់គ្រង (Admin)** និង **បេឡាធិការ (Cashier)**។
- **ការផ្ទៀងផ្ទាត់ ២ ជំហាន (2FA)** សម្រាប់ Admin តាមរយៈ Email OTP, Authenticator App (TOTP) និង Backup Recovery Codes។
- ទំព័រ **គណនីរបស់ខ្ញុំ (`/account`)** សម្រាប់កែប្រែឈ្មោះ អ៊ីមែល ប្ដូរពាក្យសម្ងាត់ និង **Upload រូបភាពប្រវត្តិរូប (Avatar)**។
- គាំទ្រការប្ដូរភាសា **ខ្មែរ (KH) / អង់គ្លេស (EN)** គ្រប់ទំព័រ ដោយប្រើពុម្ពអក្សរ **Plus Jakarta Sans + Noto Sans Khmer**។

### 2. 📦 គ្រប់គ្រងទំនិញ និងស្តុក (Inventory & Catalog)
- គ្រប់គ្រងប្រភេទទំនិញ (`categories`) និងបញ្ជីទំនិញ (`products`) ជាមួយរូបភាព SKU, Barcode និងការបញ្ចុះតម្លៃ (`discount_percent`)។
- ប្រព័ន្ធជូនដំណឹង **ស្តុកជិតអស់ (Low-Stock Alert)** កំណត់កម្រិតជូនដំណឹងតាមទំនិញនីមួយៗ (`reorder_level`)។
- កត់ត្រាប្រវត្តិចលនាស្តុកគ្រប់ប្រតិបត្តិការ (`stock_movements` — លក់, ទិញចូល, សងវិញ, កែសម្រួលស្តុក)។
- មាន **Product Seeder (ទំនិញគ្រឿងសង្ហារិម 50 មុខ)** រួចជាស្រេចសម្រាប់សាកល្បង។

### 3. 🛒 ការលក់ វិក្កយបត្រ និងវេនបេឡាធិការ (POS, Payments & Shifts)
- បង្កើតការលក់រហ័ស កាត់ស្តុកស្វ័យប្រវត្តិ គាំទ្រ **ការបង់ប្រាក់ពេញ ឬបង់ខ្លះ/កក់ប្រាក់ (Partial Payment)** និងបោះពុម្ពវិក្កយបត្រ 80mm thermal receipt។
- គ្រប់គ្រង **វេនបេឡាធិការ (`cashier_shifts`)** — បើកវេន បិទវេន ផ្ទៀងផ្ទាត់សាច់ប្រាក់ក្នុងកេះ និងភ្ជាប់ផ្ទាល់ (`cashier_shift_id`) ទៅកាន់ `orders`, `order_payments`, និង `order_returns`។
- គ្រប់គ្រង **ការសងទំនិញ និងសងប្រាក់វិញ (`order_returns`)** ដោយបែងចែកទំនិញដែលអាចដាក់ចូលស្តុកវិញបាន (`restock_quantity`) និងទំនិញខូច។
- **🔔 ការជូនដំណឹងផ្ទាល់ (Real-time Notifications):** ពេលបេឡាធិការលក់ទំនិញ ប្រព័ន្ធនឹងផ្ញើការជូនដំណឹងទៅ Admin គ្រប់រូប (រូបកណ្ដឹងលើ Topbar + Popup Toast លោតខាងស្ដាំស្វ័យប្រវត្តិ)។

### 4. 👥 អតិថិជន អ្នកផ្គត់ផ្គង់ និងរបាយការណ៍ (CRM, Purchasing & Reports)
- **អតិថិជន (`customers`):** បែងចែកប្រភេទ (*ទូទៅ, VIP, ក្រុមហ៊ុន/អ្នកម៉ៅការ*), តំណភ្ជាប់ Google Maps / Telegram, មើលប្រវត្តិទិញ (Modal), តម្រងស្ថានភាពជំពាក់ និងទាញយក **Excel/CSV**។
- **អ្នកផ្គត់ផ្គង់ និងការទិញចូល (`suppliers`, `purchases`):** កត់ត្រាការនាំចូលទំនិញ និងបូកបន្ថែមស្តុកស្វ័យប្រវត្តិ។
- **ផ្ទាំងគ្រប់គ្រង & របាយការណ៍:** ក្រាហ្វិក **Sales Trend 7 ថ្ងៃ**, ក្រាហ្វិក Donut **សង្ខេបប្រចាំខែ**, របាយការណ៍ស្តុក និងរបាយការណ៍លក់ (បោះពុម្ព & Export CSV)។

### 5. 📱 REST API (សម្រាប់ Mobile App / Postman)
- មាន **49 API Endpoints** គ្របដណ្ដប់គ្រប់ Module ការពារដោយ **Laravel Sanctum Bearer Token** (ផុតកំណត់ក្រោយ 12 ម៉ោង)។
- មានឯកសារ **Postman Collection** រួចជាស្រេច៖ [`docs/furniture-system-api.postman_collection.json`](docs/furniture-system-api.postman_collection.json)។

---

## 🛠️ បច្ចេកវិទ្យា (Tech Stack)

| ផ្នែក | បច្ចេកវិទ្យា |
| :--- | :--- |
| **Backend** | PHP 8.3+, Laravel 13, Laravel Sanctum |
| **Database** | MySQL (InnoDB) / SQLite (សម្រាប់ Automated Testing) |
| **Frontend** | Blade Templates, Bootstrap 5.3, Font Awesome 6, Vite 8, Tailwind CSS 4 |
| **Testing & Style** | PHPUnit 12, Laravel Pint |

---

## 🏗️ ស្ថាបត្យកម្មប្រព័ន្ធ (System Architecture)

ប្រព័ន្ធប្រើស្ថាបត្យកម្ម Laravel បែងចែកផ្លូវ Web និង REST API។ Web ផ្ញើទំព័រ Blade ត្រឡប់ទៅអ្នកប្រើ ខណៈ API ផ្ញើ JSON ហើយប្រើ Laravel Sanctum សម្រាប់ការផ្ទៀងផ្ទាត់ token។ Controller ទទួល និងផ្ទៀងផ្ទាត់សំណើ រួចប្រើ Service សម្រាប់ដំណើរការអាជីវកម្មសំខាន់ៗ ដូចជាការលក់ ការទូទាត់ ការសងទំនិញ និងចលនាស្តុក។ Model ភ្ជាប់ទៅ MySQL ដើម្បីអាន និងរក្សាទុកទិន្នន័យ។

```mermaid
flowchart TB
    User[អ្នកប្រើ: Admin / Cashier]
    Client[Browser: Blade UI]
    App[Laravel Application]
    WebRoutes[Web Routes]
    ApiClient[Mobile App / Postman]
    ApiRoutes[REST API Routes]
    WebMiddleware[Web Middleware: Auth, Role, 2FA, Locale]
    ApiMiddleware[API Middleware: Sanctum, Abilities, Role]
    WebControllers[Web Controllers]
    ApiControllers[API Controllers]
    Services[Business Services: Sales, Payments, Returns, Stock, Purchases]
    Models[Eloquent Models]
    Database[(MySQL Database)]
    Views[Blade Views / HTML]
    Json[JSON Response]

    User --> Client
    Client --> App --> WebRoutes
    WebRoutes --> WebMiddleware --> WebControllers
    WebControllers --> Services
    ApiClient --> App --> ApiRoutes
    ApiRoutes --> ApiMiddleware --> ApiControllers
    ApiControllers --> Services
    Services --> Models --> Database
    Database --> Models
    Models --> WebControllers
    Models --> ApiControllers
    WebControllers --> Views --> Client
    ApiControllers --> Json --> ApiClient
```

## 🗄️ រចនាសម្ព័ន្ធមូលដ្ឋានទិន្នន័យ (Database ERD)

```mermaid
erDiagram
    users ||--o{ cashier_shifts : "opens"
    users ||--o{ orders : "creates"
    users ||--o{ order_payments : "receives"
    users ||--o{ order_returns : "processes"
    users ||--o{ purchases : "receives"
    users ||--o{ stock_movements : "logs"

    cashier_shifts ||--o{ orders : "records_sales"
    cashier_shifts ||--o{ order_payments : "collects_payments"
    cashier_shifts ||--o{ order_returns : "handles_refunds"

    categories ||--o{ products : "has"
    products ||--o{ stock_movements : "tracks"
    products ||--o{ purchase_items : "restocked_by"
    products ||--o{ order_items : "sold_in"

    suppliers ||--o{ purchases : "supplies"
    purchases ||--|{ purchase_items : "contains"

    customers ||--o{ orders : "places"
    orders ||--|{ order_items : "contains"
    orders ||--o{ order_payments : "paid_by"
    orders ||--o{ order_returns : "has"
    order_returns ||--|{ order_return_items : "includes"
    order_items ||--o{ order_return_items : "returned_from"
```

---

## 🚀 របៀបដំឡើង និងដំណើរការ (Installation Guide)

### តម្រូវការជាមុន (Prerequisites)
- PHP `>= 8.3` (ជាមួយ extensions: `pdo_mysql`, `mbstring`, `gd`, `openssl`)
- Composer
- Node.js & npm
- MySQL / MariaDB (ឧ. XAMPP ឬ Laragon)

### ជំហានដំឡើង (Windows PowerShell)

1. **ទាញយកគម្រោង (Clone Repository):**
   ```powershell
   git clone https://github.com/khtisvantin-cloud/Furnituresale.git
   cd Furnituresale
   ```

2. **ដំឡើង Dependencies:**
   ```powershell
   composer install
   npm install
   ```

3. **បង្កើតឯកសារ `.env` និង App Key:**
   ```powershell
   if (!(Test-Path .env)) { Copy-Item .env.example .env }
   php artisan key:generate
   ```
   កែប្រែព័ត៌មាន Database ក្នុង `.env` (ឧទាហរណ៍៖ `DB_DATABASE=furniture_db`, `DB_USERNAME=root`, `DB_PASSWORD=`)។

4. **បង្កើតតារាង Database (Migrations) និងទិន្នន័យសាកល្បង (Optional 50 Products):**
   ```powershell
   php artisan migrate
   php artisan db:seed --class=ProductSeeder
   ```

5. **ភ្ជាប់ Storage Link (សម្រាប់បង្ហាញរូបភាពទំនិញ និង Avatar):**
   ```powershell
   php artisan storage:link
   ```

6. **បង្កើតគណនី Admin ឬ Cashier ដំបូង:**
   ```powershell
   php artisan staff:create-user
   ```

7. **ដំណើរការ Server:**
   ```powershell
   php artisan serve
   ```
   *(សម្រាប់ Development អាចបើក Terminal មួយទៀតរត់ `npm run dev`)*

   ចូលប្រើតាម Browser៖ `http://127.0.0.1:8000`

---

## 🔗 ទំព័រសំខាន់ៗ (Main Web Routes)

| URL | ការពិពណ៌នា | សិទ្ធិ |
| :--- | :--- | :--- |
| `/` | ទំព័រដើមជ្រើសរើសប្រភេទគណនី (Admin / Cashier) | សាធារណៈ |
| `/login?role=admin` ឬ `cashier` | ចូលប្រើប្រាស់ប្រព័ន្ធ | សាធារណៈ |
| `/showroom` | ផ្ទាំងគ្រប់គ្រង Dashboard & បញ្ជីទំនិញ | Admin & Cashier |
| `/sales` & `/sales/create` | បញ្ជីវិក្កយបត្រ និងបង្កើតការលក់ថ្មី (POS) | Admin & Cashier |
| `/customers` | គ្រប់គ្រងអតិថិជន ប្រវត្តិទិញ & Export CSV | Admin & Cashier |
| `/showroom/inventory` | ត្រួតពិនិត្យស្តុកទំនិញ & ស្តុកជិតអស់ | Admin & Cashier |
| `/showroom/stock-movements` | ប្រវត្តិចលនាស្តុកទាំងអស់ | Admin & Cashier |
| `/cashier/shifts` | បើក/បិទវេនបេឡាធិការ និងទូទាត់សាច់ប្រាក់ | Cashier |
| `/showroom/categories` | គ្រប់គ្រងប្រភេទទំនិញ | Admin |
| `/suppliers` & `/purchases` | គ្រប់គ្រងអ្នកផ្គត់ផ្គង់ និងការទិញទំនិញចូលស្តុក | Admin |
| `/staff` | គ្រប់គ្រងគណនីបុគ្គលិក និងការកំណត់ 2FA | Admin |
| `/showroom/reports` & `/reports/sales` | របាយការណ៍ស្តុក និងរបាយការណ៍លក់ | Admin & Cashier |
| `/account` | កែប្រែប្រវត្តិរូប ពាក្យសម្ងាត់ និង Upload Avatar | Admin & Cashier |

---

## 📡 ការសាកល្បង REST API (Postman & PowerShell)

1. បើក **Postman** → **Import** → ជ្រើសរើស [`docs/furniture-system-api.postman_collection.json`](docs/furniture-system-api.postman_collection.json)។
2. ហៅ `POST /api/login` ដើម្បីទទួលបាន **Bearer Token** (Postman នឹងរក្សាទុក `{{token}}` ស្វ័យប្រវត្តិ)។
3. ឬសាកល្បងតាម **PowerShell**:
   ```powershell
   $login = Invoke-RestMethod -Method Post -Uri "http://127.0.0.1:8000/api/login" `
     -ContentType "application/json" -Headers @{ Accept = "application/json" } `
     -Body '{"email":"admin@example.com","password":"your-password","device_name":"powershell"}'

   $headers = @{ Authorization = "Bearer $($login.token)"; Accept = "application/json" }
   Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/products" -Headers $headers
   Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/orders" -Headers $headers
   ```

> **សម្រាប់ Android Emulator:** ដំណើរការ `php artisan serve --host=0.0.0.0 --port=8000` រួចប្រើ Base URL `http://10.0.2.2:8000/api/`។

---

## 🧪 ការដំណើរការ Automated Tests

```powershell
# រត់ Tests ទាំងអស់
php artisan test --compact

# ពិនិត្យស្តង់ដារកូដ (Code Style)
php vendor/laravel/pint/builds/pint --test
```

---

## 📄 អាជ្ញាប័ណ្ណ (License)
គម្រោងនេះត្រូវបានបង្កើតឡើងសម្រាប់ការសិក្សា និងប្រើប្រាស់គ្រប់គ្រងអាជីវកម្មហាងលក់គ្រឿងសង្ហារិម។
