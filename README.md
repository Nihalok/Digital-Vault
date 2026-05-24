# VaultX – Secure Digital Document Vault

![VaultX Banner](https://via.placeholder.com/1200x400/123458/F1EFEC?text=VaultX+Secure+Storage)

**VaultX** is a modern, secure, and user‑friendly digital document vault. It now combines a **React + Vite** frontend with a robust **Laravel** (PHP) backend, offering military‑grade encryption, seamless file management, and a premium user experience.

---

## 🚀 Key Features

### 🔐 Security & Authentication
- **JWT‑based auth** with Laravel Sanctum and bcrypt password hashing.
- **Role‑Based Access** (User, Admin, Pro).
- **Activity Audit Trail** – immutable logs of all actions.
- **Secure Password Reset**.

### 📂 File Management
- **Cloudinary Integration** for encrypted media storage.
- **Folder Hierarchy** – create and nest folders.
- **Drag & Drop** uploads with progress indicators.
- **Global Search** across encrypted files.
- **File Actions** – move, delete (with confirmation), preview.

### 👤 User Experience
- **Dynamic Dashboard** showing storage usage, file count, and subscription tier.
- **Tier System** – clear visual distinction between Free and Pro plans.
- **Responsive Design** – built with Tailwind CSS, dark‑navy & beige theme.
- **Toast Notifications** for instant feedback.

---

## 🛠️ Tech Stack

### Frontend
- **React + Vite** – fast, modern UI development.
- **Tailwind CSS** – utility‑first styling for a polished look.
- **Lucide React** – crisp, consistent icons.
- **React Router** – client‑side navigation.

### Backend
- **Laravel 10** – expressive PHP framework.
- **MySQL** – relational database for metadata and logs.
- **Laravel Sanctum** – API token authentication.
- **Cloudinary** – secure media management.
- **Laravel Filesystem** – abstracted storage handling.

---

## 📸 Screenshots

| **Dashboard** | **Profile & Settings** |
|:---:|:---:|
| ![Dashboard](https://via.placeholder.com/600x300/123458/ffffff?text=Dashboard) | ![Profile](https://via.placeholder.com/600x300/123458/ffffff?text=User+Profile) |

| **Audit Trail** | **Global Search** |
|:---:|:---:|
| ![Audit Log](https://via.placeholder.com/600x300/123458/ffffff?text=Activity+Log) | ![Search](https://via.placeholder.com/600x300/123458/ffffff?text=Global+Search) |

---

## ⚙️ Installation & Setup

### Prerequisites
- **Node.js** (v18+)
- **PHP** (8.1+)
- **Composer**
- **MySQL** server
- **Git**

### Backend (Laravel)
```bash
# Clone the repository
git clone https://github.com/your-username/vaultx.git
cd vaultx/laravel-backend

# Install PHP dependencies
composer install

# Copy .env example and generate app key
cp .env.example .env
php artisan key:generate

# Set database credentials in .env
# DB_DATABASE=your_db_name
# DB_USERNAME=your_user
# DB_PASSWORD=your_password

# Run migrations and seeders
php artisan migrate --seed

# Start the development server
php artisan serve
```

### Frontend (React + Vite)
```bash
cd ../frontend
npm install
npm run dev
```

The frontend will be available at `http://localhost:5173` and will communicate with the Laravel API at `http://127.0.0.1:8000/api`.

---

## 📄 License

Distributed under the MIT License. See `LICENSE` for more information.

![VaultX Banner](https://via.placeholder.com/1200x400/123458/F1EFEC?text=VaultX+Secure+Storage)

