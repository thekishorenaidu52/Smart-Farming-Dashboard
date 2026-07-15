# Premium Smart Farming Dashboard 🌾

A futuristic, full-stack IoT application for real-time monitoring and smart farm management. Built with **React + Vite** (frontend) and **PHP + MySQL** (backend) with real-time IoT simulation.

## 🚀 Key Features

### 1. 📊 Premium Real-time Dashboard
-   **Hero Cards**: Gradient-styled animated cards for Soil Moisture, Temperature, Humidity, and Light.
-   **Live Status**: Pulse indicators for system connectivity and sensor health.
-   **Quick Actions**: Instant toggle for critical equipment (Irrigation Pump).

### 2. 🎮 Smart Command Center
-   **Interactive Controls**: Large, pulsing buttons for manual and AI-driven modes.
-   **Session Logging**: Real-time activity log tracking every user action.
-   **Mock Scheduling**: UI for setting automated operation timers.

### 3. 📈 Advanced Analytics
-   **Data Visualization**: Beautiful Area Charts for environmental trends using `Recharts`.
-   **Statistical Summary**: Auto-calculated averages and peak values.
-   **Export**: Download historical sensor data as CSV.

### 4. 🚨 System Alerts Center
-   **Management**: Filter alerts by severity (Critical, Warning, Info).
-   **Search**: Real-time keyword search for specific events.
-   **Visuals**: Color-coded cards for immediate risk assessment.

### 5. 🛠 Advanced Settings
-   **Personalization**: Toggle Measurement Units (Metric/Imperial) and Notifications.
-   **System**: Dark/Light mode preferences and Danger Zone controls.

---

## 🛠 Tech Stack

-   **Frontend**: React (Vite), Tailwind CSS, Framer Motion, Recharts, React Icons, React Toastify.
-   **Backend**: PHP 8.0+, MySQL 5.7+, JWT Authentication, PDO.
-   **IoT**: Custom Node.js Simulator (Virtual Device) or ESP32 C++ Firmware.
-   **Security**: Prepared statements, bcrypt password hashing, CORS, session hardening.

---

## 🏁 Getting Started

Follow these steps to run the full system locally.

### 1. Backend Setup (PHP + MySQL)
```bash
# 1. Create MySQL database and tables
mysql -u root -p < backend/schema.sql

# 2. Update backend/.env with your MySQL credentials
DB_HOST=127.0.0.1
DB_NAME=smart_farming_db
DB_USER=root
DB_PASS=yourpassword
JWT_SECRET=your_jwt_secret_key

# 3. Seed initial admin users
cd backend
php seed.php

# 4. Start PHP server
php -S 127.0.0.1:5000 -t . index.php
```
*Server runs on `http://localhost:5000`*

See [backend/SETUP.md](backend/SETUP.md) for detailed setup instructions.

### 2. Frontend Setup (React + Vite)
```bash
cd frontend
npm install
npm run dev
```
*App runs on `http://localhost:3000`*

### 3. IoT Simulator (Optional - Virtual Device)
```bash
# In the root directory
node iot/virtual_device.js
```
*This script sends random sensor data every 5 seconds and listens for pump commands.*

---

## 📱 Usage Guide

1.  **Register/Login**: Create an account to access the dashboard.
   - Demo Admin: `admin@smartfarm.com` / `password123`
   - Demo Admin: `hanu@farm.com` / `hanu8888`
2.  **Monitor**: Watch the **Dashboard** for live updates.
3.  **Control**: Go to the **Control Page** and click "Start Pump" to test device control.
4.  **Analyze**: Visit **Analytics** to see data trends.
5.  **Manage**: Use **Admin Pages** (Users, Farms, Fields, Sensors, etc.) for system configuration.

---

## 📂 Project Structure
```
fullstack_Project/
├── backend/              # PHP + MySQL REST API
│   ├── index.php        # Main router
│   ├── config.php       # Configuration
│   ├── schema.sql       # Database schema
│   ├── SETUP.md         # Backend setup guide
│   ├── controllers/     # API controllers (CRUD operations)
│   └── helpers/         # Utility helpers
├── frontend/            # React + Vite UI
│   ├── src/
│   │   ├── pages/       # Dashboard, Fields, Sensors, Rules, etc.
│   │   ├── components/  # Reusable UI components
│   │   └── context/     # Auth context & state
│   └── vite.config.js
└── iot/                 # IoT simulator & ESP32 firmware
    └── virtual_device.js
```

---

## 🔒 Security

- ✅ **JWT Authentication**: Stateless token-based authorization
- ✅ **Prepared Statements**: All database queries use PDO placeholders
- ✅ **Password Hashing**: bcrypt algorithm with salt
- ✅ **CORS**: Configured for development (update for production)
- ✅ **Session Hardening**: HTTPOnly cookies, SameSite protection
- ✅ **Role-Based Access**: Admin and operator roles enforced
- ✅ **Input Validation**: All inputs validated and sanitized

---

## 🚢 Production Deployment

For Apache or Nginx deployment:
1. Update `.env` with production database and JWT secret
2. Use SSL/HTTPS
3. Configure Apache VirtualHost or Nginx server block (see [backend/SETUP.md](backend/SETUP.md))
4. Enable database backups
5. Implement rate limiting on auth endpoints

---

## 📝 API Documentation

All API endpoints are JWT-protected (except auth/register and auth/login).

**Base URL**: `http://localhost:5000/api`

### Core Endpoints
- **Auth**: `/auth/login`, `/auth/register`, `/auth/forgot-password`, `/auth/reset-password`
- **Users**: `/users` (CRUD) - Admin only
- **Farms**: `/farms` (CRUD)
- **Fields**: `/fields` (CRUD)
- **Sensors**: `/sensors` (CRUD)
- **Rules**: `/rules` (CRUD)
- **Logs**: `/logs` (GET with filters)
- **Templates**: `/templates` (CRUD)
- **Chemicals**: `/chemicals` (CRUD)
- **Device**: `/device/status` (GET), `/control/pump` (POST)

See detailed API docs in [backend/SETUP.md](backend/SETUP.md).

---

## ✨ Conversion Notes

**Backend Conversion**: This project was originally built with Node.js/Express/MongoDB. It has been **completely converted to PHP + MySQL** while maintaining:
- ✅ All frontend API contracts (same routes, same response shapes)
- ✅ 100% backward compatibility with React frontend (no UI changes needed)
- ✅ All security best practices
- ✅ Complete CRUD functionality for all resources
- ✅ JWT authentication with same token format
- ✅ Audit logging system

**Result**: Pure PHP backend, pure React frontend, same functionality.

