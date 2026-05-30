# Digi Shop — Setup Guide

A full e-commerce platform with a PHP/MySQL website AND a React Native mobile app (Expo Go v50).

---

## 📁 Project Structure

```
digishop/          ← PHP Website (goes in htdocs)
├── index.php      ← Storefront
├── login.php      ← Login (+ social auth)
├── register.php   ← Registration
├── product.php    ← Product detail
├── cart.php       ← Shopping cart
├── checkout.php   ← Checkout + payment
├── orders.php     ← Order tracking
├── logout.php
├── social_auth.php
├── oauth_config.php
├── digishop_db.sql  ← Database setup
├── uploads/         ← Product images
├── admin/
│   ├── index.php    ← Admin dashboard
│   └── products.php ← Product management
└── api/             ← Mobile app REST API
    ├── auth.php
    ├── products.php
    ├── cart.php
    ├── orders.php
    ├── categories.php
    ├── reviews.php
    └── wishlist.php

digishop-app/      ← React Native App (Expo Go v50)
├── App.js
├── app.json
├── package.json
└── src/
    ├── theme.js
    ├── api/config.js
    ├── context/
    │   ├── AuthContext.js
    │   └── CartContext.js
    ├── navigation/AppNavigator.js
    └── screens/
        ├── LoginScreen.js
        ├── RegisterScreen.js
        ├── HomeScreen.js
        ├── ProductScreen.js
        ├── CartScreen.js
        ├── CheckoutScreen.js
        ├── OrdersScreen.js
        ├── ProfileScreen.js
        └── SearchScreen.js
```

---

## 🌐 WEBSITE SETUP (XAMPP)

### Step 1 — Copy files
Copy the `digishop` folder to:
```
C:\xampp\htdocs\digishop\
```

### Step 2 — Create the database
1. Start XAMPP → Start **Apache** and **MySQL**
2. Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
3. Click **Import** → choose `digishop_db.sql` → click **Go**

### Step 3 — Open the site
```
http://localhost/digishop/
```

### Step 4 — Admin login
```
Email:    admin@digishop.com
Password: password
Admin:    http://localhost/digishop/admin/
```

---

## 📱 MOBILE APP SETUP (Expo Go v50)

### Prerequisites
- Node.js 18+ installed
- Expo Go app installed on your phone
  - Android: Play Store → search "Expo Go"
  - iPhone: App Store → search "Expo Go"
- Your phone and computer must be on the **same WiFi network**

### Step 1 — Find your computer's IP address
**Windows:**
```
ipconfig
```
Look for: `IPv4 Address . . . : 192.168.x.x`

**Mac:**
```
ifconfig | grep "inet "
```
Look for: `inet 192.168.x.x`

### Step 2 — Update the API URL
Open `digishop-app/src/api/config.js` and change:
```js
export const BASE_URL = 'http://192.168.1.100/digishop';
//                              ↑ Change this to YOUR IP
```

For example, if your IP is `192.168.0.15`:
```js
export const BASE_URL = 'http://192.168.0.15/digishop';
```

### Step 3 — Install dependencies
```bash
cd digishop-app
npm install
```

### Step 4 — Start the app
```bash
npx expo start
```

### Step 5 — Open on your phone
- A QR code will appear in the terminal
- Open **Expo Go** on your phone
- **Android**: Tap "Scan QR Code" in Expo Go
- **iPhone**: Use the Camera app to scan the QR code

The app will load on your phone! 🎉

---

## 🔑 Demo Credentials

| Role     | Email                   | Password |
|----------|-------------------------|----------|
| Admin    | admin@digishop.com      | password |
| Customer | kwame@example.com       | password |
| Vendor   | kofi@example.com        | password |

---

## 💳 Payment Methods (App & Website)

| Method           | How to enable                                      |
|------------------|----------------------------------------------------|
| MTN MoMo         | Integrate Paystack: paystack.com/docs              |
| Vodafone Cash    | Integrate Paystack (supports all GH networks)      |
| AirtelTigo Money | Integrate Paystack                                 |
| Card (Visa/MC)   | Integrate Paystack                                 |
| Cash on Delivery | Works out of the box (mock payment)                |

For a school project, **Cash on Delivery** (mock) works perfectly.

---

## 🔐 Social Login (Optional)

Edit `oauth_config.php` with your credentials:

| Provider | Where to get credentials              |
|----------|---------------------------------------|
| Google   | console.cloud.google.com              |
| Facebook | developers.facebook.com               |
| GitHub   | github.com/settings/developers        |
| Apple    | developer.apple.com (requires $99/yr) |

---

## 📱 App Features Summary

| Screen     | Features                                          |
|------------|---------------------------------------------------|
| Login      | Apple, Google, Facebook, GitHub + email/password  |
| Register   | Social sign-up + email, password strength bar     |
| Home       | Hero banner, category chips, product grid, search |
| Product    | Images, reviews, qty selector, Add to Cart, Buy Now |
| Cart       | Live qty update, remove items, order summary      |
| Checkout   | Address form, 5 payment options, success modal    |
| Orders     | Visual tracking bar, order history, detail sheet  |
| Search     | Instant search, popular tags                      |
| Profile    | Account info, orders link, logout                 |

---

## 🔧 Troubleshooting

**App can't connect to server:**
- Make sure XAMPP Apache is running
- Verify your IP in `src/api/config.js`
- Check your phone and computer are on the same WiFi
- Try turning off Windows Firewall temporarily

**"Network error" in app:**
- Open `http://YOUR_IP/digishop/api/products.php` in your phone's browser
- If it loads, the connection works
- If not, recheck the IP address

**Expo Go says "Something went wrong":**
- Run `npx expo start --clear` to clear the cache
- Make sure you're using Expo Go version that matches SDK 50
