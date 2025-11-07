# **UDM Marketplace**

## **1\. Overview**

**UDM Marketplace** is a full-featured, local-first e-commerce platform designed for the students and faculty of Universidad de Manila (UDM). It provides a secure, internal marketplace for users to buy and sell items, manage their inventory, and communicate with each other.

The application is built using vanilla PHP, MySQL, and JavaScript, with a focus on procedural programming and direct database interaction. It includes a complete user authentication system, a separate admin panel for site management, a multi-step order process with seller confirmation, and a real-time messaging system.

## **2\. Key Features**

* **User & Admin Roles:** Separate privileges for regular users (students, faculty) and administrators.  
* **Secure Authentication:** User registration, login, and logout system. Registration is restricted to @udm.edu.ph email addresses.  
* **Admin Dashboard:** A separate panel (/admin) for managing users, items, and transactions, viewing reports, and configuring site categories.  
* **Product Management:** Users can post new items (with image uploads), edit existing items, and manage their inventory.  
* **Shopping Cart:** A persistent shopping cart (/cart) to add, remove, and update item quantities.  
* **Robust Order Workflow:**  
  1. A buyer can "Buy Now" or "Checkout" from the cart.  
  2. This creates a **pending** transaction and **reserves** the item's stock (without fully deducting it).  
  3. The seller is notified and must go to their "My Sales" dashboard to **Confirm** or **Void** the order.  
  4. **Confirming** completes the sale, updates the stock, and marks the transaction as 'completed'.  
  5. **Voiding** cancels the sale and releases the reserved stock back into circulation.  
* **User Dashboards:**  
  * **Buyer:** View purchase history (/marketplace/my\_purchases.php).  
  * **Seller:** View items for sale (/user/my\_items.php) and manage pending/completed sales (/user/my\_sales.php).  
* **Direct Messaging:** A complete inbox and chat thread system (/messages) for users to communicate about items, including image sharing.  
* **Profile Management:** Users can update their personal information, password, and profile picture.

## **3\. Technology Stack**

* **Backend:** PHP (vanilla, non-framework)  
* **Database:** MySQL  
* **Frontend:** HTML, CSS, JavaScript (for mobile nav, confirmation modals, and image previews)  
* **Server Environment:** Designed for an Apache server (XAMPP, MAMP, WAMP)

## **4\. Setup and Installation**

Follow these steps to run the project on your local machine.

### **Prerequisites**

* A local server environment like [XAMPP](https://www.apachefriends.org/index.html) (recommended) or MAMP/WAMP.  
* A web browser.  
* A database management tool like phpMyAdmin (included with XAMPP).

### **Step-by-Step Installation**

1. **Start Services:** Open your XAMPP control panel and start both the **Apache** and **MySQL** services.  
2. **Place Project:** Place the entire udm\_marketplace folder inside your web server's root directory.  
   * On XAMPP, this is typically C:/xampp/htdocs/.  
3. **Configure BASE\_URL:**  
   * Open config/constants.php.  
   * Ensure the BASE\_URL constant matches your local setup. The default is likely http://localhost/udm\_marketplace.  
4. **Create Database:**  
   * Open phpMyAdmin in your browser (usually http://localhost/phpmyadmin).  
   * Click on the **"New"** button in the left sidebar.  
   * Enter the database name: udm\_marketplace.  
   * Set the collation to utf8mb4\_unicode\_ci and click **Create**.  
5. **Import Schema (Tables):**  
   * Select the udm\_marketplace database you just created.  
   * Click on the **"Import"** tab.  
   * Click "Choose File" and select database/udm\_marketplace.sql from the project folder.  
   * Click **"Go"** at the bottom of the page. This will create all the necessary tables.  
6. **Import Seed Data (Optional but Recommended):**  
   * While still in the udm\_marketplace database, click **"Import"** again.  
   * Click "Choose File" and select database/seed\_data.sql.  
   * Click **"Go"**. This will add sample categories.  
7. **Check Database Connection:**  
   * The file config/database.php is pre-configured for a default XAMPP setup:  
     $servername \= "localhost";  
     $username \= "root";  
     $password \= "";  
     $dbname \= "udm\_marketplace";

   * If your MySQL password is not empty, you must update the $password variable in this file.  
8. **Run the Test User Creator (CRITICAL):**  
   * This project includes a script to create or update test accounts with a known password.  
   * In your browser, navigate to:  
     http://localhost/udm\_marketplace/config/create\_test\_users.php  
   * This will create/update an admin, student, and faculty account, all with the password: **password123**  
   * **Important:** Delete the config/create\_test\_users.php file after running it for security.  
9. **Run the Application:**  
   * You're all set\! Open your browser and navigate to:  
   * **http://localhost/udm\_marketplace**

## **5\. How to Use (Login & Registration)**

If you ran the create\_test\_users.php script during setup, you can log in immediately with these accounts:

* **Admin:** admin@udm.edu.ph / password123  
* **Student:** juan.delacruz@udm.edu.ph / password123  
* **Faculty:** maria.santos@udm.edu.ph / password123

### **Manual Registration**

You can also register a new user:

1. Navigate to http://localhost/udm\_marketplace/register.php.  
2. Fill out the form. You **must** use an email ending in @udm.edu.ph (e.g., test.user@udm.edu.ph).  
3. Once registered, you will be redirected to the login.php page. Log in with the credentials you just created.

### **How to Become an Admin (Manually)**

If you registered a *new* user manually (instead of using the test script) and want to make them an admin, follow these steps:

1. After registering, go to phpMyAdmin.  
2. Open the udm\_marketplace database and click on the users table.  
3. Find the user you just created.  
4. Click **"Edit"**.  
5. Change the value in the user\_role column from student to admin.  
6. Click **"Go"** to save.

Now, log out and log back in. You will see the "Admin Panel" link in the navigation bar.

## **6\. Project File Structure**

udm\_marketplace/  
├── admin/            \# Admin panel files (dashboard, manage users, etc.)  
│   ├── includes/     \# Admin-specific header, footer, sidebar  
├── api/              \# Optional API endpoints (not primary app flow)  
├── assets/  
│   ├── css/          \# Main stylesheet (style.css) and admin (admin\_style.css)  
│   ├── js/           \# Main (script.js) and admin (admin\_script.js)  
│   └── uploads/      \# User-uploaded images (profiles, items)  
├── cart/             \# Shopping cart logic (add, view, update, checkout)  
├── config/           \# Core configuration  
│   ├── constants.php \# Defines BASE\_URL, SITE\_NAME  
│   ├── database.php  \# Database connection and session\_start()  
│   ├── functions.php \# Helper functions (redirect(), isLoggedIn(), etc.)  
│   └── create\_test\_users.php \# Utility to create test accounts  
├── database/  
│   ├── udm\_marketplace.sql \# The database schema  
│   └── seed\_data.sql       \# Sample data for categories  
├── includes/         \# Global site components  
│   ├── auth\_middleware.php \# Protects admin pages  
│   ├── footer.php  
│   ├── header.php  
│   ├── navbar.php  
│   └── session\_check.php   \# Protects user-only pages  
├── marketplace/      \# Core item and purchasing pages  
│   ├── add\_item.php  
│   ├── browse.php  
│   ├── buy\_now.php  
│   ├── edit\_item.php  
│   ├── my\_purchases.php  
│   └── product.php  
├── messages/         \# User messaging system (inbox, thread, send)  
├── user/             \# User-specific dashboards  
│   ├── dashboard.php  
│   ├── manage\_order.php  \# Seller confirms/voids sales  
│   ├── my\_items.php  
│   ├── my\_sales.php  
│   └── profile.php  
├── index.php         \# Root file, redirects to login or browse  
├── login.php         \# Login page  
├── logout.php        \# Logout script  
├── register.php      \# Registration page  
└── test\_db.php       \# Utility to test database connection  
