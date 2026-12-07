<p align="center">
  <img src="assets/logo.svg" alt="Furniture Sales System Logo" width="110" height="110" />
</p>

<h1 align="center">🛋️ ប្រព័ន្ធគ្រប់គ្រងការលក់គ្រឿងសង្ហារិម (Furniture Sales & POS System)</h1>

<p align="center">
  <strong>ប្រព័ន្ធគ្រប់គ្រងហាងលក់គ្រឿងសង្ហារិមពេញលេញ — គេហទំព័រ Laravel & REST API រួមជាមួយកម្មវិធី Android POS</strong>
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

## 📑 មាតិកា

1. [សេចក្ដីណែនាំអំពីគម្រោង](#-សេចក្ដីណែនាំអំពីគម្រោង)
2. [ការបែងចែក Module ក្នុង Repository](#-ការបែងចែក-module-ក្នុង-repository)
3. [រចនាសម្ព័ន្ធឯកសារ (Repository Structure)](#-រចនាសម្ព័ន្ធឯកសារ-repository-structure)
4. [មុខងារសំខាន់ៗរបស់ប្រព័ន្ធ](#-មុខងារសំខាន់ៗរបស់ប្រព័ន្ធ)
5. [សិទ្ធិអ្នកប្រើប្រាស់ (Roles & Permissions)](#-សិទ្ធិអ្នកប្រើប្រាស់-roles--permissions)
6. [របៀបដំឡើង និងដំណើរការប្រព័ន្ធ](#-របៀបដំឡើង-និងដំណើរការប្រព័ន្ធ)
7. [ការតភ្ជាប់ API សំខាន់ៗ](#-ការតភ្ជាប់-api-សំខាន់ៗ)
8. [ដំណោះស្រាយបញ្ហាទូទៅ (Troubleshooting)](#-ដំណោះស្រាយបញ្ហាទូទៅ-troubleshooting)

---

## 📖 សេចក្ដីណែនាំអំពីគម្រោង

**Furniture Sales & POS System** គឺជាប្រព័ន្ធគ្រប់គ្រងអាជីវកម្មលក់គ្រឿងសង្ហារិមបែប Full-Stack ដែលភ្ជាប់គ្នារវាង **គេហទំព័រគ្រប់គ្រង (Website & REST API)** និង **កម្មវិធីលក់លើទូរស័ព្ទ (Android POS App)**។ ប្រព័ន្ធនេះជួយសម្រួលដល់ការលក់ប្រចាំថ្ងៃ ការគ្រប់គ្រងស្តុកទំនិញ ការបើក/បិទវេនបេឡាករ ការបញ្ជាទិញចូលស្តុក ការតាមដានបំណុលអតិថិជន ការសងទំនិញ និងរបាយការណ៍ចំណូល។

---

## 📦 ការបែងចែក Module ក្នុង Repository

Repository នេះត្រូវបានបែងចែកជា **២ ផ្នែកដាច់ដោយឡែកពីគ្នា** ដើម្បីងាយស្រួលគ្រប់គ្រង និងអភិវឌ្ឍ៖

| Icon | Folder | ការពិពណ៌នា | បច្ចេកវិទ្យា |
| :---: | :--- | :--- | :--- |
| <img src="assets/android-icon.svg" width="44" /> | [`android-app/`](./android-app) | 📱 **កម្មវិធី Android POS** — ផ្ទាំងលក់ទំនិញ, ស្វែងរក Barcode/SKU, មើលរូបភាពផលិតផលពេញអេក្រង់, គ្រប់គ្រងស្តុក, វេនបេឡាករ, វិក្កយបត្រ និងគណនី ([មើល README លម្អិត](./android-app/README.md)) | Kotlin, Jetpack Compose, Material 3, Java, Retrofit, Room, Coil |
| <img src="assets/website-icon.svg" width="44" /> | [`website/`](./website) | 🌐 **គេហទំព័រ Laravel & REST API** — ផ្ទាំងគ្រប់គ្រង Admin Dashboard, Showroom, ការលក់, ការទិញចូល, របាយការណ៍, ភាសាខ្មែរ/អង់គ្លេស (KM/EN) និង Sanctum API | Laravel, PHP, Blade, MySQL, Laravel Sanctum, Vite |

---

## 🗂️ រចនាសម្ព័ន្ធឯកសារ (Repository Structure)

```text
Furnituresale/
├── assets/                     # 🎨 Brand Logo និង Icons (SVG)
│   ├── logo.svg                # Logo ប្រព័ន្ធលក់គ្រឿងសង្ហារិម
│   ├── android-icon.svg        # Icon កម្មវិធី Android POS
│   └── website-icon.svg        # Icon គេហទំព័រ Website
├── android-app/                # 📱 គម្រោង Android Studio (Kotlin Compose + Java)
│   ├── app/                    # កូដកម្មវិធី Android, Resources & Adaptive Icons
│   ├── gradle/                 # Gradle Wrapper & Version Catalog
│   ├── build.gradle
│   └── README.md               # ឯកសារណែនាំលម្អិតសម្រាប់ Android App
├── website/                    # 🌐 គម្រោង Laravel Website & REST API
│   ├── app/                    # Controllers, Models, Services, Middleware
│   ├── database/               # Migrations & Seeders
│   ├── lang/                   # ឯកសារភាសា (ខ្មែរ km / អង់គ្លេស en)
│   ├── public/                 # Favicon, រូបភាព និង Assets
│   ├── resources/              # Blade Views, CSS, JS
│   ├── routes/                 # web.php & api.php
│   └── composer.json
├── .gitignore
└── README.md                   # ឯកសារណែនាំគម្រោងទាំងមូល (ឯកសារនេះ)
```

---

## ✨ មុខងារសំខាន់ៗរបស់ប្រព័ន្ធ

- 🛒 **ការលក់ទំនិញ (Point of Sale — POS)** — បង្ហាញផលិតផលតាមប្រភេទ, ស្វែងរករហ័ស, **ស្វែងរកតាម Barcode ឬ SKU** (ឧ. `FS-SOF-027`), គ្រប់គ្រងកន្ត្រកទំនិញ និងទូទាត់ពេញ ឬមួយផ្នែក (`CASH`, `CARD`, `BANK TRANSFER`)។
- 🖼️ **បង្ហាញផលិតផល និងរូបភាពពេញអេក្រង់** — រូបភាពគ្រឿងសង្ហារិមពិតគ្រប់ផលិតផល រួមជាមួយ **Full-Screen Viewer** ដែលអាច **Pinch-to-Zoom / Double-Tap Zoom** បាន។
- 📦 **ការគ្រប់គ្រងស្តុក និងផលិតផល (Inventory)** — តាមដានចំនួនស្តុកជាក់ស្តែង, ដាស់តឿនទំនិញជិតអស់ស្តុក (**Low Stock**), គ្រប់គ្រងប្រភេទទំនិញ, អ្នកផ្គត់ផ្គង់, ការទិញចូល (**Purchases**) និងប្រវត្តិចលនាស្តុក (**Stock Movements**)។
- 🧾 **វិក្កយបត្រ, ការទូទាត់បន្ថែម និងការសងទំនិញ** — គ្រប់គ្រងវិក្កយបត្រលក់, បង់ប្រាក់បន្ថែមសម្រាប់អតិថិជនជំពាក់ និងដំណើរការ **Order Returns**។
- 💼 **វេនការងារបេឡាករ និងរបាយការណ៍ (Shifts & Reports)** — បើក/បិទវេនបេឡាករ, ផ្ទៀងផ្ទាត់សាច់ប្រាក់ប្រចាំវេន, មើលចំណូលសរុប និងផលិតផលលក់ដាច់បំផុត។
- 👤 **គណនី, ប្រវត្តិរូប និងបុគ្គលិក (Accounts & Profile)** — កែឈ្មោះ/អ៊ីមែល, បង្ហោះរូបភាព **Profile Avatar**, ប្តូរពាក្យសម្ងាត់ និងមុខងារ **CRUD គណនីបុគ្គលិក** សម្រាប់ Admin។
- 🌐 **គេហទំព័រគាំទ្រ ២ ភាសា** — អាចប្តូរភាសា **ខ្មែរ (KM)** និង **អង់គ្លេស (EN)** លើគេហទំព័រ។

---

## 👥 សិទ្ធិអ្នកប្រើប្រាស់ (Roles & Permissions)

| តួនាទី | សិទ្ធិប្រើប្រាស់សំខាន់ៗ |
| :--- | :--- |
| **Admin (អ្នកគ្រប់គ្រង)** | គ្រប់គ្រងទាំងស្រុង៖ ផលិតផល, ប្រភេទទំនិញ, ស្តុក, ការទិញចូល, អ្នកផ្គត់ផ្គង់, ការលក់, វេនការងារ, របាយការណ៍ និងបង្កើត/កែ/លុបគណនីបុគ្គលិក។ |
| **Cashier (បេឡាករ)** | បើក/បិទវេនការងារ, លក់ទំនិញ POS, ស្កេន Barcode/SKU, គ្រប់គ្រងអតិថិជន, ទទួលការទូទាត់, សងទំនិញ និងកែប្រវត្តិរូបផ្ទាល់ខ្លួន។ |

---

## 🚀 របៀបដំឡើង និងដំណើរការប្រព័ន្ធ

### ១. 🌐 ដំឡើង និងដំណើរការ Website & API (`website/`)

**តម្រូវការ:** PHP 8.2+, Composer, Node.js, MySQL

```bash
# ចូលទៅកាន់ folder website
cd website

# ដំឡើង PHP dependencies
composer install

# ចម្លងឯកសារកំណត់រចនាសម្ព័ន្ធ .env
cp .env.example .env

# បង្កើត APP_KEY
php artisan key:generate
```

បន្ទាប់មកកែព័ត៌មាន Database ក្នុង `website/.env` (ឧ. `DB_DATABASE=furniture_db`) រួចរត់៖
```bash
# បង្កើតតារាង Database និងបញ្ចូលទិន្នន័យគំរូ
php artisan migrate --seed

# ភ្ជាប់ storage link សម្រាប់រូបភាពផលិតផល និង Avatar
php artisan storage:link

# បើក Laravel Server (ឲ្យ Emulator និងទូរស័ព្ទភ្ជាប់បាន)
php artisan serve --host=0.0.0.0 --port=8000
```
- បើកគេហទំព័រនៅ៖ `http://127.0.0.1:8000`
- អាសយដ្ឋាន API៖ `http://127.0.0.1:8000/api/`

---

### ២. 📱 ដំឡើង និងដំណើរការកម្មវិធី Android App (`android-app/`)

**តម្រូវការ:** Android Studio (JDK 11+ / JBR), Android SDK 36, minSdk 27+

1. បើក folder **`android-app/`** នៅក្នុង **Android Studio**។
2. ពិនិត្យ `BASE_URL` ក្នុង `android-app/app/build.gradle`៖
   - **Android Emulator:** `http://10.0.2.2:8000/api/` (កំណត់ស្រាប់)
   - **ទូរស័ព្ទ Android ពិត (ភ្ជាប់ Wi-Fi ដូច PC):** `http://<IP_កុំព្យូទ័រ_របស់អ្នក>:8000/api/`
3. រង់ចាំ Gradle Sync រួចរាល់ ហើយចុច **Run (▶)** ដើម្បីដំណើរការលើ Emulator ឬទូរស័ព្ទ។

---

## 🔗 ការតភ្ជាប់ API សំខាន់ៗ

| ផ្នែក | Endpoints |
| :--- | :--- |
| **Auth & Profile** | `POST /api/login`, `POST /api/logout`, `GET /api/me`, `POST /api/me`, `PUT /api/me/password` |
| **Staff (Admin)** | `GET /api/users`, `POST /api/users`, `PUT /api/users/{id}`, `DELETE /api/users/{id}` |
| **Catalog** | `GET /api/categories`, `POST /api/categories`, `GET /api/products`, `POST /api/products`, `PUT /api/products/{id}` |
| **Sales & Orders** | `GET /api/orders`, `POST /api/orders`, `POST /api/orders/{id}/payments`, `POST /api/orders/{id}/returns` |
| **Shifts & Reports** | `GET /api/shifts/current`, `POST /api/shifts/open`, `POST /api/shifts/{id}/close`, `GET /api/reports/sales` |

---

## 🔧 ដំណោះស្រាយបញ្ហាទូទៅ (Troubleshooting)

- **កម្មវិធី Android មិនអាចភ្ជាប់ទៅ API (`Network error`)**
  - ត្រូវប្រាកដថា Laravel កំពុងរត់ជាមួយ `php artisan serve --host=0.0.0.0 --port=8000` ហើយ MySQL កំពុងដំណើរការ។
- **រូបភាពផលិតផល ឬរូប Profile មិនបង្ហាញ**
  - រត់ `php artisan storage:link` ក្នុង folder `website/`។
- **ចង់វាយពី PC Keyboard លើ Emulator ដោយមិនឲ្យ Gboard បាំងប្រអប់បញ្ចូល**
  - រត់ `adb shell settings put secure show_ime_with_hard_keyboard 0`។
- **ស្វែងរក Barcode/SKU ក្នុង POS**
  - អាចវាយ ឬស្កេនទាំង **Barcode** និង **SKU** (ឧ. `FS-SOF-027`) រួចចុច `Enter`។
