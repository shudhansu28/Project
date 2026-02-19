# E-Commerce Backend API

## Base URL
```
http://localhost:8888/E-commerce1/backend
```

## Authentication
Most endpoints require JWT authentication. Include the token in the Authorization header:
```
Authorization: Bearer <your-token>
```

---

## Authentication Endpoints

### Register
**POST** `/api/auth/register`

**Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "phone": "+977-9841234567"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Registration successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "user"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
  }
}
```

---

### Login
**POST** `/api/auth/login`

**Body:**
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {...},
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
  }
}
```

---

### Get Current User
**GET** `/api/auth/me`

**Headers:** `Authorization: Bearer <token>`

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "user"
  }
}
```

---

### Update Profile
**PUT** `/api/auth/profile`

**Headers:** `Authorization: Bearer <token>`

**Body:**
```json
{
  "name": "John Updated",
  "phone": "+977-9841234567"
}
```

---

### Change Password
**POST** `/api/auth/change-password`

**Headers:** `Authorization: Bearer <token>`

**Body:**
```json
{
  "current_password": "oldpass123",
  "new_password": "newpass123",
  "new_password_confirmation": "newpass123"
}
```

---

### Forgot Password
**POST** `/api/auth/forgot-password`

**Body:**
```json
{
  "email": "john@example.com"
}
```

---

### Reset Password
**POST** `/api/auth/reset-password`

**Body:**
```json
{
  "token": "reset-token-here",
  "password": "newpass123",
  "password_confirmation": "newpass123"
}
```

---

### Verify Email
**GET** `/api/auth/verify-email?token=verification-token`

---

### Logout
**POST** `/api/auth/logout`

**Headers:** `Authorization: Bearer <token>`

---

## Product Endpoints

### Get All Products
**GET** `/api/products?page=1&limit=12&category=electronics&sort=price_asc`

**Query Parameters:**
- `page` - Page number (default: 1)
- `limit` - Items per page (default: 12)
- `category` - Filter by category slug
- `brand` - Filter by brand slug
- `min_price` - Minimum price
- `max_price` - Maximum price
- `sort` - Sort by: `price_asc`, `price_desc`, `newest`, `popular`

---

### Get Product by ID
**GET** `/api/products/{id}`

---

### Search Products
**GET** `/api/products/search?q=laptop`

---

### Get Featured Products
**GET** `/api/products/featured`

---

### Create Product (Admin)
**POST** `/api/products`

**Headers:** `Authorization: Bearer <admin-token>`

**Body:**
```json
{
  "name": "Product Name",
  "description": "Product description",
  "price": 999.99,
  "category_id": 1,
  "stock_quantity": 50
}
```

---

### Update Product (Admin)
**PUT** `/api/products/{id}`

**Headers:** `Authorization: Bearer <admin-token>`

---

### Delete Product (Admin)
**DELETE** `/api/products/{id}`

**Headers:** `Authorization: Bearer <admin-token>`

---

## Cart Endpoints

### Get Cart
**GET** `/api/cart`

**Headers:** `Authorization: Bearer <token>`

---

### Add to Cart
**POST** `/api/cart`

**Headers:** `Authorization: Bearer <token>`

**Body:**
```json
{
  "product_id": 1,
  "quantity": 2,
  "variant_id": null
}
```

---

### Update Cart Item
**PUT** `/api/cart/update`

**Headers:** `Authorization: Bearer <token>`

**Body:**
```json
{
  "cart_id": 1,
  "quantity": 3
}
```

---

### Remove Cart Item
**DELETE** `/api/cart/remove`

**Headers:** `Authorization: Bearer <token>`

**Body:**
```json
{
  "cart_id": 1
}
```

---

### Clear Cart
**DELETE** `/api/cart/clear`

**Headers:** `Authorization: Bearer <token>`

---

## Order Endpoints

### Create Order
**POST** `/api/orders`

**Headers:** `Authorization: Bearer <token>`

**Body:**
```json
{
  "shipping_address": {
    "full_name": "John Doe",
    "phone": "+977-9841234567",
    "address_line1": "123 Main St",
    "city": "Kathmandu",
    "state": "Bagmati",
    "postal_code": "44600"
  },
  "payment_method": "cod",
  "coupon_code": "SAVE10"
}
```

---

### Get User Orders
**GET** `/api/orders`

**Headers:** `Authorization: Bearer <token>`

---

### Get Order by ID
**GET** `/api/orders/{id}`

**Headers:** `Authorization: Bearer <token>`

---

## Admin Endpoints

### Dashboard Stats
**GET** `/api/admin/dashboard`

**Headers:** `Authorization: Bearer <admin-token>`

---

### Get All Orders
**GET** `/api/admin/orders?page=1&status=pending`

**Headers:** `Authorization: Bearer <admin-token>`

---

### Get All Users
**GET** `/api/admin/users?page=1`

**Headers:** `Authorization: Bearer <admin-token>`

---

## Error Responses

All error responses follow this format:
```json
{
  "success": false,
  "message": "Error message",
  "errors": {
    "field": ["Error detail"]
  }
}
```

**Common HTTP Status Codes:**
- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error
