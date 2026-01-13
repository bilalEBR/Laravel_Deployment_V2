# User Credentials and Permissions Guide

## 📋 Table of Contents
- [Test User Credentials](#test-user-credentials)
- [Role Hierarchy](#role-hierarchy)
- [Detailed Role Permissions](#detailed-role-permissions)
- [Permission Matrix](#permission-matrix)
- [Hotel Scoping Rules](#hotel-scoping-rules)

---

## 🔐 Test User Credentials

All test users use the same password: **`password`**

| Role | Email | Username | Role ID | Hotel ID |
|------|-------|----------|---------|----------|
| **Super Admin** | superadmin@test.com | Super Admin | 1 | 1 |
| **Hotel Admin** | hoteladmin@test.com | Hotel Admin | 2 | 1 |
| **Manager** | manager@test.com | Manager | 3 | 1 |
| **Waiter** | waiter@test.com | Waiter | 4 | 1 |
| **Kitchen Staff** | kitchen@test.com | Kitchen Staff | 5 | 1 |
| **Cashier** | cashier@test.com | Cashier | 6 | 1 |

---

## 👥 Role Hierarchy

The system uses a hierarchical role structure where lower numbers indicate higher authority:

```
Level 1: Super Admin (System-wide access)
    ↓
Level 2: Hotel Admin (Hotel owner/administrator)
    ↓
Level 3: Manager (Hotel operations manager)
    ↓
Level 4: Staff (Waiter, Kitchen Staff, Cashier)
    ↓
Level 5: Guest Customer (Public users)
```

### Role Levels
- **Level 1** - Super Admin: Highest authority, manages entire system
- **Level 2** - Hotel Admin: Manages their hotel and staff
- **Level 3** - Manager: Supervises hotel operations and staff
- **Level 4** - Staff: Operational roles (Waiter, Kitchen, Cashier)
- **Level 5** - Guest: Customers with limited access

---

## 🎭 Detailed Role Permissions

### 1️⃣ Super Admin (Role ID: 1)
**Scope:** System-wide access across all hotels

**Primary Responsibilities:**
- Manage all hotels in the system
- Create and manage Hotel Admins
- Monitor system health and performance
- View system-wide reports and analytics
- Access all system logs

**Key Permissions:**
- ✅ Create, edit, delete hotels
- ✅ View all hotels and their data
- ✅ Create Hotel Admin accounts
- ✅ View all users across all hotels
- ✅ System monitoring and health checks
- ✅ System-wide reports
- ❌ Cannot manage hotel operations (menus, items, orders)
- ❌ Cannot access hotel-specific dashboards

**Dashboard:** `/super-admin/dashboard`

---

### 2️⃣ Hotel Admin (Role ID: 2)
**Scope:** Full access to their own hotel only

**Primary Responsibilities:**
- Manage hotel information and settings
- Manage all hotel staff (Manager, Waiter, Kitchen, Cashier)
- Oversee all hotel operations
- Handle customer feedback
- View hotel reports and analytics

**Key Permissions:**
- ✅ Edit their hotel information
- ✅ Create, edit, delete staff users
- ✅ Manage menu categories and items
- ✅ View and manage all orders
- ✅ Handle payments and refunds
- ✅ View and respond to feedback
- ✅ View hotel reports
- ✅ Manage promotions
- ✅ Upload images and attachments
- ❌ Cannot create Hotel Admin accounts
- ❌ Cannot access other hotels' data
- ❌ Cannot access system monitoring

**Dashboard:** `/hotel-admin/dashboard`

---

### 3️⃣ Manager (Role ID: 3)
**Scope:** Hotel operations management

**Primary Responsibilities:**
- Supervise daily hotel operations
- Manage staff (Waiter, Kitchen, Cashier)
- Manage menus and items
- Monitor orders and service
- View operational reports

**Key Permissions:**
- ✅ Create, edit staff users (Waiter, Kitchen, Cashier)
- ✅ Manage menu categories and items
- ✅ View and manage orders
- ✅ Cancel orders
- ✅ View and respond to feedback
- ✅ View hotel reports
- ✅ Manage promotions
- ✅ Upload images
- ❌ Cannot edit hotel information
- ❌ Cannot delete users
- ❌ Cannot handle payments directly
- ❌ Cannot access other hotels

**Dashboard:** `/manager/dashboard`

---

### 4️⃣ Waiter (Role ID: 4)
**Scope:** Order taking and service

**Primary Responsibilities:**
- Take customer orders
- Serve completed orders
- View menu items
- Monitor order status

**Key Permissions:**
- ✅ Create new orders
- ✅ View orders
- ✅ Edit orders (before processing)
- ✅ Cancel orders
- ✅ Mark orders as served
- ✅ View menu categories and items
- ✅ View notifications
- ❌ Cannot manage menus or items
- ❌ Cannot process payments
- ❌ Cannot manage users
- ❌ Cannot view reports

**Dashboard:** `/waiter/dashboard`

---

### 5️⃣ Kitchen Staff (Role ID: 5)
**Scope:** Order preparation and cooking

**Primary Responsibilities:**
- View incoming orders
- Process and prepare orders
- Mark orders as complete
- View menu items

**Key Permissions:**
- ✅ View orders
- ✅ Process orders (mark as cooking)
- ✅ Complete orders (mark as ready)
- ✅ View menu items
- ✅ View notifications
- ❌ Cannot create orders
- ❌ Cannot cancel orders
- ❌ Cannot manage menus
- ❌ Cannot handle payments
- ❌ Cannot manage users

**Dashboard:** `/kitchen/dashboard`

---

### 6️⃣ Cashier (Role ID: 6)
**Scope:** Payment processing

**Primary Responsibilities:**
- Process payments
- Handle refunds
- View payment reports
- Monitor order payments

**Key Permissions:**
- ✅ View orders
- ✅ Process payments
- ✅ Handle refunds
- ✅ View payment reports
- ✅ View menu items
- ✅ View notifications
- ❌ Cannot create orders
- ❌ Cannot manage menus
- ❌ Cannot manage users
- ❌ Cannot cancel orders

**Dashboard:** `/dashboard` (Cashier view)

---

### 7️⃣ Guest Customer (Role ID: 7)
**Scope:** Public customer access

**Primary Responsibilities:**
- Browse menu items
- Place orders
- Provide feedback
- View order history

**Key Permissions:**
- ✅ View menu categories and items
- ✅ Create orders
- ✅ Create feedback
- ✅ View own orders
- ✅ View own profile
- ❌ Cannot access admin features
- ❌ Cannot view other customers' data
- ❌ Cannot manage anything

---

## 📊 Permission Matrix

### Hotel Management
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| View all hotels | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Create hotel | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Edit hotel | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Delete hotel | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| View own hotel | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ |

### User Management
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| View all users | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| View hotel staff | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Create Hotel Admin | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Create staff | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Edit users | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Delete users | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |

### Menu Management
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| View menus | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Create menus | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Edit menus | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Delete menus | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |

### Menu Items
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| View items | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Create items | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Edit items | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Delete items | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |

### Order Management
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| View orders | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅* |
| Create orders | ❌ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ |
| Edit orders | ❌ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| Process orders | ❌ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Complete orders | ❌ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Serve orders | ❌ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| Cancel orders | ❌ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |

*Guest can only view their own orders

### Payment Management
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| View payments | ❌ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ |
| Process payments | ❌ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ |
| Handle refunds | ❌ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ |

### Feedback Management
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| View feedback | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Create feedback | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| Respond to feedback | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |

### Reports & Analytics
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| System reports | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Hotel reports | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Sales reports | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Payment reports | ❌ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ |

### System Monitoring
| Permission | Super Admin | Hotel Admin | Manager | Waiter | Kitchen | Cashier | Guest |
|------------|-------------|-------------|---------|--------|---------|---------|-------|
| System health | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| System stats | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| System logs | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |

---

## 🏨 Hotel Scoping Rules

### Super Admin
- **Scope:** All hotels in the system
- **Access:** Can view and manage all hotels
- **Restriction:** Cannot access hotel-specific operational features (menus, orders, etc.)

### Hotel Admin, Manager, and Staff
- **Scope:** Single hotel only (their assigned hotel)
- **Access:** Can only view and manage data from their own hotel
- **Restriction:** Cannot access data from other hotels
- **Enforcement:** Automatic filtering by `hotel_id` in all queries

### Guest Customer
- **Scope:** Public data only
- **Access:** Can view menu items from any hotel
- **Restriction:** Can only manage their own orders and profile

---

## 🔒 Security Features

### Authentication
- Token-based authentication using Laravel Sanctum
- Secure password hashing with bcrypt
- Session management with configurable lifetime

### Authorization
- Role-based access control (RBAC)
- Permission-based feature access
- Hotel-scoped data isolation
- Middleware protection on all routes

### Data Isolation
- Automatic hotel scoping for non-Super Admin users
- Foreign key constraints for data integrity
- Cascade deletion for related records

---

## 📝 Notes

1. **Password Policy:** All test accounts use `password` for development. In production, enforce strong password requirements.

2. **Hotel Assignment:** All staff roles (Hotel Admin through Cashier) must be assigned to a hotel. Super Admin can be assigned to any hotel but has system-wide access.

3. **Role Hierarchy:** Users can only manage users with lower authority levels within their hotel scope.

4. **Permission Inheritance:** Higher roles inherit permissions from lower roles within their scope.

5. **API Endpoints:** All API endpoints are protected by authentication and permission middleware.

---

## 🚀 Quick Start

### Login as Super Admin
```bash
Email: superadmin@test.com
Password: password
```

### Login as Hotel Admin
```bash
Email: hoteladmin@test.com
Password: password
```

### Login as Manager
```bash
Email: manager@test.com
Password: password
```

### Login as Staff (Waiter/Kitchen/Cashier)
```bash
# Waiter
Email: waiter@test.com
Password: password

# Kitchen
Email: kitchen@test.com
Password: password

# Cashier
Email: cashier@test.com
Password: password
```

---

## 📞 Support

For questions or issues related to user permissions and access control, please refer to:
- Backend: `app/Services/PermissionService.php`
- Frontend: `lib/rbac.ts`
- Middleware: `app/Http/Middleware/PermissionMiddleware.php`

---

**Last Updated:** December 6, 2024
**Version:** 1.0
