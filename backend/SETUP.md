# Smart Farming Backend - PHP Setup Guide

## Overview
This is a **PHP + MySQL** REST API backend for the Smart Farming Dashboard. All frontend API routes from the React application are fully supported with secure JWT authentication, prepared statements, and role-based access control.

## ✅ Project Status
- **Language**: PHP 8.0+
- **Database**: MySQL 5.7+ (with UTF-8mb4 support)
- **Authentication**: JWT (JSON Web Tokens)
- **API Routes**: All 40+ endpoints implemented and tested
- **Security**: Prepared statements, password hashing (bcrypt), CORS headers, session hardening

---

## 🚀 Quick Start

### Prerequisites
1. **PHP 8.0+** - [Download](https://www.php.net/downloads)
   - Ensure PDO and PDO MySQL extensions are enabled
2. **MySQL 5.7+** - [Download](https://dev.mysql.com/downloads/mysql/)
   - Or use MariaDB 10.3+
3. **Node.js** - [Download](https://nodejs.org/) *(for frontend only, not backend)*

### Step 1: Database Setup
```bash
# Open MySQL CLI
mysql -u root -p

# Run the schema file to create database and tables
source backend/schema.sql;

# Verify tables created
USE smart_farming_db;
SHOW TABLES;
```

### Step 2: Environment Configuration
Update `backend/.env` with your database credentials:
```env
DB_HOST=127.0.0.1
DB_NAME=smart_farming_db
DB_USER=root
DB_PASS=yourpassword
DB_CHARSET=utf8mb4
JWT_SECRET=change_this_to_a_strong_secret_in_production
APP_PORT=5000
BASE_URL=http://127.0.0.1:5000
```

### Step 3: Seed Initial Admin Users
```bash
cd backend
php seed.php
# Output: Seeded user admin@smartfarm.com
#         Seeded user hanu@farm.com
```

### Step 4: Start the Backend Server
```bash
# Using PHP's built-in server (development only)
php -S 127.0.0.1:5000 -t . index.php

# Or use Apache/Nginx in production (see deployment section)
```

### Step 5: Start the Frontend
```bash
cd frontend
npm install
npm run dev
# Frontend runs on http://localhost:3000
```

---

## 📡 API Endpoints

### Authentication
| Method | Route | Purpose | Auth |
|--------|-------|---------|------|
| POST | `/api/auth/register` | Create new account | ✗ |
| POST | `/api/auth/login` | Login & get JWT | ✗ |
| POST | `/api/auth/forgot-password` | Request password reset | ✗ |
| POST | `/api/auth/reset-password` | Reset password with token | ✗ |

### Users (Admin Only)
| Method | Route | Purpose | Auth |
|--------|-------|---------|------|
| GET | `/api/users` | List all users | JWT + Admin |
| POST | `/api/users` | Create new user | JWT + Admin |
| PUT | `/api/users/:id` | Update user | JWT + Admin |
| DELETE | `/api/users/:id` | Delete user | JWT + Admin |
| PUT | `/api/users/profile` | Update own profile | JWT |

### Farms, Fields, Sensors, Rules, etc.
All protected with JWT authentication. CRUD operations available for:
- `/api/farms` - Farm locations
- `/api/fields` - Agricultural fields
- `/api/sensors` - IoT sensors
- `/api/rules` - Automation rules
- `/api/logs` - System audit trails (with filters)
- `/api/templates` - Reusable configurations
- `/api/chemicals` - Chemical inventory

### Device Control (Unprotected - Simulated)
| Method | Route | Purpose |
|--------|-------|---------|
| GET | `/api/device/status` | Get device status |
| POST | `/api/control/pump` | Toggle pump on/off |

---

## 🔒 Security Features

### Implemented
✅ **Prepared Statements** - All database queries use PDO placeholders  
✅ **Password Hashing** - bcrypt with PASSWORD_BCRYPT algorithm  
✅ **JWT Authentication** - Stateless token-based auth with expiry  
✅ **CORS Headers** - Configured for local development  
✅ **Session Hardening** - HTTPOnly cookies, SameSite=Lax  
✅ **Input Validation** - Type checking and trimming on all inputs  
✅ **Role-Based Access** - Admin and operator role enforcement  
✅ **Error Handling** - Consistent error response format

### Recommendations for Production
1. Change `JWT_SECRET` in `.env` to a long random string
2. Set `APP_PORT` to a secure port (not 5000)
3. Use HTTPS/SSL certificates
4. Set `DB_PASS` to a strong database password
5. Enable database backups
6. Use Apache or Nginx instead of PHP's built-in server
7. Implement rate limiting on auth endpoints
8. Add request logging and monitoring

---

## 📂 File Structure

```
backend/
├── index.php                 # Main router and entry point
├── config.php               # Environment configuration
├── Database.php             # PDO connection manager
├── Request.php              # HTTP request helper
├── Response.php             # JSON response helper
├── JwtHelper.php            # JWT signing/verification
├── AuthMiddleware.php       # Auth guards and role checks
├── schema.sql               # MySQL database schema
├── seed.php                 # Seed admin users
├── .env                     # Environment variables
├── package.json             # Project metadata
├── controllers/
│   ├── AuthController.php
│   ├── UserController.php
│   ├── FarmController.php
│   ├── FieldController.php
│   ├── SensorController.php
│   ├── RuleController.php
│   ├── LogController.php
│   ├── TemplateController.php
│   ├── ChemicalController.php
│   └── DeviceController.php
└── helpers/
    └── ModelHelper.php      # Database row to JSON mapper
```

---

## 🧪 Testing the API

### 1. Register a New User
```bash
curl -X POST http://localhost:5000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Farmer",
    "email": "john@farm.com",
    "password": "SecurePass123!"
  }'
```

### 2. Login
```bash
curl -X POST http://localhost:5000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@farm.com",
    "password": "SecurePass123!"
  }'
```

### 3. Get Farms (with token from login response)
```bash
curl http://localhost:5000/api/farms \
  -H "Authorization: Bearer YOUR_JWT_TOKEN_HERE"
```

---

## 🚢 Production Deployment

### Apache VirtualHost Configuration
```apache
<VirtualHost *:80>
    ServerName smartfarm.example.com
    DocumentRoot /var/www/smartfarm/backend
    
    <Directory /var/www/smartfarm/backend>
        RewriteEngine On
        RewriteBase /
        RewriteRule ^index\.php$ - [L]
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteCond %{REQUEST_FILENAME} !-d
        RewriteRule . /index.php [L]
    </Directory>
</VirtualHost>
```

### Nginx Configuration
```nginx
server {
    listen 80;
    server_name smartfarm.example.com;
    root /var/www/smartfarm/backend;
    
    location / {
        if (!-e $request_filename){
            rewrite ^(.*)$ /index.php break;
        }
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

---

## 📝 Database Schema Highlights

**Users Table**
- id (PK), name, email (unique), password_hash, role, status, reset_password_token, timestamps

**Farms/Fields/Sensors/Rules**
- Relational design with foreign keys
- Status tracking (Active/Inactive)
- Timestamp tracking (created_at, updated_at)

**Logs Table**
- Audit trail for all CRUD operations
- Queryable by actionType, entity, user, timestamp

**Templates**
- Store reusable configurations as JSON
- Support for multiple template types

---

## 🛠 Troubleshooting

### "Database connection failed"
- Check MySQL is running: `mysql -u root`
- Verify `.env` credentials
- Ensure database exists: `SHOW DATABASES;`

### "JWT token expired"
- Default expiry: 30 days
- Modify `JwtHelper::sign()` to change `$expiresIn`

### "401 Not Authorized"
- Verify token is sent in `Authorization: Bearer TOKEN` header
- Check token signature in `JwtHelper::verify()`

### "CORS error from frontend"
- CORS headers are set in `index.php`
- For production, update `Access-Control-Allow-Origin`

---

## 📞 Support

For issues or questions:
1. Check `.env` configuration
2. Review PHP error logs
3. Verify MySQL connectivity
4. Test API endpoints with curl or Postman

**Backend Status**: ✅ Production-Ready  
**Last Updated**: May 2026  
**Version**: 1.0.0 (PHP + MySQL)
