 # 🛒 E-commerce Store (PHP + MySQL)

A complete **PHP-based e-commerce store** built with HTML, CSS, and MySQL.  
This project includes a **product catalog, shopping cart, user authentication, checkout system, and an admin panel** to manage products and orders.  

---

## 🚀 Features
- **User Authentication**: Registration, login, and profile management  
- **Product Catalog**: Browse products with category filters  
- **Shopping Cart**: Add/remove items and manage quantities  
- **Checkout Process**: Place orders and view order history  
- **Admin Panel**: Manage products, orders, and view analytics  
- **Responsive Design**: Works on desktop and mobile  

---

## 🛠️ Technologies Used
- PHP 7.4+  
- MySQL 5.7+  
- HTML5, CSS3, JavaScript  
- XAMPP Local Server  

---

## 📂 Project Structure
/ecommerce-store/
│
├── /admin/               # Admin dashboard
│   ├── index.php          # Admin homepage / dashboard
│   ├── products.php       # Manage products
│   └── orders.php         # Manage orders
│
├── /includes/             # Config & helper files
│   ├── config.php         # Database configuration
│   ├── database.php       # Database connection
│   ├── auth.php           # Authentication functions
│   └── header.php         # Common header file
│
├── /uploads/              # Product images storage
│
├── index.php              # Homepage
├── products.php           # Product listing
├── product-detail.php     # Single product page
├── cart.php               # Shopping cart page
├── checkout.php           # Checkout process
├── login.php              # User login
├── register.php           # User registration
├── profile.php            # User profile page
├── logout.php             # Logout script
├── style.css              # Main stylesheet
├── .htaccess              # Optional URL rewriting
└── README.md              # 📘 Documentation file

---

## 🗄️ Database Setup
1. **Create Database**
   ```sql
   CREATE DATABASE ecommerce_store;
   USE ecommerce_store;
⚙️ Installation
Prerequisites

**XAMPP**
 installed and running

Apache & MySQL services started

**Setup Steps**

 1.Copy the project to:
 C:\xampp\htdocs\ecommerce-store\
2.Open phpMyAdmin → create a database ecommerce_store → import SQL file.

3.Configure /includes/config.php:
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce_store');
define('DB_USER', 'root');
define('DB_PASS', '');
4.Create /uploads/ folder for product images and ensure it has write permissions.

5.Run the app at:http://localhost/ecommerce-store/

   
