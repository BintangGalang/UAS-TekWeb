# TiketLoka - Laravel Backend API

## Struktur Folder

```
tiketloka-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   ├── EventController.php
│   │   │   ├── TicketTypeController.php
│   │   │   ├── CartController.php
│   │   │   ├── OrderController.php
│   │   │   └── ScannerController.php
│   │   ├── Middleware/
│   │   │   └── AdminMiddleware.php
│   │   └── Resources/
│   │       ├── EventResource.php
│   │       ├── TicketTypeResource.php
│   │       ├── OrderResource.php
│   │       └── OrderDetailResource.php
│   └── Models/
│       ├── User.php
│       ├── Event.php
│       ├── TicketType.php
│       ├── Order.php
│       └── OrderDetail.php
├── database/
│   ├── migrations/
│   └── seeders/
├── routes/
│   └── api.php
└── .env
```

## Setup Instructions

### 1. Create Laravel Project
```bash
composer create-project laravel/laravel tiketloka-api
cd tiketloka-api
```

### 2. Install Dependencies
```bash
composer require laravel/sanctum
composer require simplesoftwareio/simple-qrcode
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

### 3. Configure .env
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tiketloka
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost:5173
SESSION_DOMAIN=localhost
```

### 4. Run Migrations & Seeders
```bash
php artisan migrate
php artisan db:seed
```

### 5. Start Server
```bash
php artisan serve
```

## API Endpoints

### Authentication
- `POST /api/register` - Register user
- `POST /api/login` - Login user
- `POST /api/logout` - Logout user
- `GET /api/user` - Get current user

### Events
- `GET /api/events` - List all events
- `GET /api/events/{slug}` - Get event by slug
- `POST /api/admin/events` - Create event (Admin)
- `PUT /api/admin/events/{id}` - Update event (Admin)
- `DELETE /api/admin/events/{id}` - Delete event (Admin)

### Ticket Types
- `GET /api/events/{eventId}/ticket-types` - List ticket types
- `GET /api/events/{eventId}/ticket-types?date={date}` - Filter by date
- `POST /api/admin/ticket-types` - Create ticket type (Admin)
- `PUT /api/admin/ticket-types/{id}` - Update ticket type (Admin)
- `DELETE /api/admin/ticket-types/{id}` - Delete ticket type (Admin)

### Orders
- `POST /api/checkout` - Create order
- `GET /api/my-orders` - Get user orders
- `GET /api/my-tickets` - Get user tickets
- `GET /api/tickets/{code}/qr` - Get QR code image

### Scanner (Admin)
- `POST /api/admin/scan` - Scan ticket
- `GET /api/admin/validate/{code}` - Validate ticket
