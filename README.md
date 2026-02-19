# E-Commerce Platform

A modern, full-stack e-commerce platform built with PHP, MySQL, and Vanilla JavaScript featuring a beautiful dark-themed UI, comprehensive product management, shopping cart, order processing, and admin dashboard.

## 🚀 Features

### Frontend Features
- ✅ **Modern Dark UI** - Beautiful, responsive design with smooth animations
- ✅ **Product Browsing** - Grid/list views, filtering, sorting, and search
- ✅ **Shopping Cart** - Add, update, remove items with real-time updates
- ✅ **User Authentication** - Register, login, password reset
- ✅ **Order Management** - Place orders, track status, view history
- ✅ **Responsive Design** - Mobile-first approach, works on all devices

### Backend Features
- ✅ **RESTful API** - Clean, well-documented API endpoints
- ✅ **JWT Authentication** - Secure token-based authentication
- ✅ **Role-Based Access** - User, Admin, Vendor roles
- ✅ **Product Management** - CRUD operations with categories and brands
- ✅ **Order Processing** - Complete checkout flow with stock management
- ✅ **Admin Dashboard** - Statistics, order management, user management

## 📋 Prerequisites

- **MAMP** (or XAMPP/WAMP) with:
  - PHP 8.0 or higher
  - MySQL 5.7 or higher
  - Apache server

## 🛠️ Installation

### 1. Clone/Download the Project

The project is already in your MAMP htdocs directory:
```
/Applications/MAMP/htdocs/E-commerce1/
```

### 2. Database Setup

1. Start MAMP and ensure MySQL is running

2. Access phpMyAdmin:
   ```
   http://localhost:8888/phpMyAdmin/
   ```

3. Create the database and import schema:
   - Click "New" to create a database
   - Name it: `ecommerce_db`
   - Click on the database
   - Go to "Import" tab
   - Choose file: `database/schema.sql`
   - Click "Go"

   **OR** run via command line:
   ```bash
   /Applications/MAMP/Library/bin/mysql -u root -p < database/schema.sql
   # Default password is 'root'
   ```

### 3. Configure Database Connection

Edit `backend/config/database.php` if your MySQL credentials are different:

```php
private $host = 'localhost';
private $db_name = 'ecommerce_db';
private $username = 'root';
private $password = 'root'; // Change if different
```

### 4. Update API URL

Edit `frontend/assets/js/main.js` and update the API_URL if needed:

```javascript
const API_URL = 'http://localhost:8888/E-commerce1/backend';
```

### 5. Start the Application

1. Ensure MAMP servers are running
2. Open your browser and navigate to:
   ```
   http://localhost:8888/E-commerce1/frontend/
   ```

## 👤 Default Admin Account

After importing the database, you can login with:

- **Email:** admin@ecommerce.com
- **Password:** admin123

⚠️ **Important:** Change this password immediately in production!

## 📁 Project Structure

```
E-commerce1/
├── backend/
│   ├── config/
│   │   ├── database.php       # Database connection
│   │   └── app.php            # App configuration
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── ProductController.php
│   │   ├── CartController.php
│   │   ├── OrderController.php
│   │   └── AdminController.php
│   ├── models/
│   │   ├── User.php
│   │   ├── Product.php
│   │   ├── Category.php
│   │   ├── Cart.php
│   │   └── Order.php
│   ├── middleware/
│   │   ├── AuthMiddleware.php
│   │   └── CorsMiddleware.php
│   ├── utils/
│   │   ├── Response.php
│   │   ├── Validator.php
│   │   └── JWT.php
│   ├── index.php              # API entry point
│   └── API_DOCUMENTATION.md
├── frontend/
│   ├── assets/
│   │   ├── css/
│   │   │   ├── main.css       # Design system
│   │   │   ├── components.css # UI components
│   │   │   └── layout.css     # Layout styles
│   │   └── js/
│   │       ├── main.js        # Core functionality
│   │       └── home.js        # Homepage logic
│   ├── index.html             # Homepage
│   └── [other pages...]
├── database/
│   └── schema.sql             # Database schema
└── uploads/                   # File uploads (auto-created)
```

## 🔌 API Endpoints

### Authentication
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - User login
- `GET /api/auth/me` - Get current user
- `PUT /api/auth/profile` - Update profile
- `POST /api/auth/change-password` - Change password
- `POST /api/auth/forgot-password` - Request password reset
- `POST /api/auth/reset-password` - Reset password

### Products
- `GET /api/products` - Get all products (with filters)
- `GET /api/products/{id}` - Get product by ID
- `GET /api/products/search?q=query` - Search products
- `GET /api/products/featured` - Get featured products
- `POST /api/products` - Create product (Admin)
- `PUT /api/products/{id}` - Update product (Admin)
- `DELETE /api/products/{id}` - Delete product (Admin)

### Cart
- `GET /api/cart` - Get user's cart
- `POST /api/cart` - Add item to cart
- `PUT /api/cart/update` - Update cart item
- `DELETE /api/cart/remove` - Remove cart item
- `DELETE /api/cart/clear` - Clear cart

### Orders
- `POST /api/orders` - Create order
- `GET /api/orders` - Get user's orders
- `GET /api/orders/{id}` - Get order details

### Admin
- `GET /api/admin/dashboard` - Dashboard statistics
- `GET /api/admin/orders` - All orders
- `GET /api/admin/users` - All users

See `backend/API_DOCUMENTATION.md` for complete API documentation.

## 🎨 Design System

The frontend uses a modern design system with:

- **Dark Theme** - Easy on the eyes with vibrant accents
- **Color Palette** - Primary (Purple), Secondary (Pink), Accent (Teal)
- **Typography** - Inter for body, Outfit for headings
- **Components** - Buttons, cards, inputs, modals, alerts
- **Animations** - Smooth transitions and micro-interactions
- **Responsive** - Mobile-first, works on all screen sizes

## 🧪 Testing

### Test the API

1. **Health Check:**
   ```
   http://localhost:8888/E-commerce1/backend/api/health
   ```

2. **Register a User:**
   ```bash
   curl -X POST http://localhost:8888/E-commerce1/backend/api/auth/register \
     -H "Content-Type: application/json" \
     -d '{
       "name": "Test User",
       "email": "test@example.com",
       "password": "password123",
       "password_confirmation": "password123"
     }'
   ```

3. **Login:**
   ```bash
   curl -X POST http://localhost:8888/E-commerce1/backend/api/auth/login \
     -H "Content-Type: application/json" \
     -d '{
       "email": "test@example.com",
       "password": "password123"
     }'
   ```

## 📝 Adding Sample Products

You can add products via the admin panel or directly through the API:

```bash
curl -X POST http://localhost:8888/E-commerce1/backend/api/products \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -d '{
    "name": "Sample Product",
    "description": "This is a sample product",
    "price": 999.99,
    "category_id": 1,
    "stock_quantity": 50
  }'
```

## 🔒 Security Notes

1. **Change JWT Secret** - Update `JWT_SECRET` in `backend/config/app.php`
2. **Change Admin Password** - Login and change the default admin password
3. **Enable HTTPS** - Use HTTPS in production
4. **Update CORS** - Configure allowed origins in `backend/config/app.php`
5. **Disable Debug Mode** - Set `APP_DEBUG` to `false` in production

## 🚧 Upcoming Features

- [ ] Payment gateway integration (Stripe, eSewa, Khalti)
- [ ] Product reviews and ratings
- [ ] Wishlist functionality
- [ ] Email notifications
- [ ] Coupon system
- [ ] Advanced search filters
- [ ] Product variants (size, color)
- [ ] Image upload functionality
- [ ] Admin analytics dashboard
- [ ] Order tracking
- [ ] Invoice generation

## 🐛 Troubleshooting

### Database Connection Error
- Verify MAMP MySQL is running
- Check database credentials in `backend/config/database.php`
- Ensure `ecommerce_db` database exists

### API Returns 404
- Check that Apache is running in MAMP
- Verify the API_URL in `frontend/assets/js/main.js`
- Ensure `.htaccess` is enabled (if using)

### CORS Errors
- Update `ALLOWED_ORIGINS` in `backend/config/app.php`
- Clear browser cache

### Products Not Loading
- Check browser console for errors
- Verify API endpoint is accessible
- Ensure database has sample data

## 📄 License

This project is open source and available for educational purposes.

## 👨‍💻 Developer

Built with ❤️ using PHP, MySQL, and Vanilla JavaScript

---

**Happy Coding! 🚀**
