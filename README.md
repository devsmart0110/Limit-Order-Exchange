# Limit-Order Exchange Mini Engine

A full-stack limit-order exchange system built with Laravel (backend) and Vue.js (frontend), featuring real-time order matching, commission calculation, and atomic balance management.

## 🛠 Technology Stack

- **Backend**: Laravel 10
- **Frontend**: Vue.js 3 (Composition API)
- **Database**: MySQL/PostgreSQL
- **Real-time**: Pusher via Laravel Broadcasting
- **Styling**: Tailwind CSS

## 📋 Features

- ✅ User authentication (Register/Login)
- ✅ USD balance management
- ✅ Asset balance management (BTC, ETH)
- ✅ Limit order placement (Buy/Sell)
- ✅ Real-time order matching engine
- ✅ Commission calculation (1.5%)
- ✅ Order cancellation
- ✅ Real-time updates via Pusher
- ✅ Orderbook display
- ✅ Wallet overview

## 🚀 Setup Instructions

### Prerequisites

- PHP 8.1 or higher
- Composer
- Node.js 18+ and npm
- MySQL or PostgreSQL
- Pusher account (free tier works)

### Backend Setup

1. **Navigate to backend directory:**
   ```bash
   cd backend
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Copy environment file:**
   ```bash
   cp .env.example .env
   ```

4. **Generate application key:**
   ```bash
   php artisan key:generate
   ```

5. **Configure database in `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=limit_order_exchange
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

6. **Configure Pusher in `.env`:**
   ```env
   BROADCAST_DRIVER=pusher
   PUSHER_APP_ID=your-app-id
   PUSHER_APP_KEY=your-app-key
   PUSHER_APP_SECRET=your-app-secret
   PUSHER_APP_CLUSTER=mt1
   ```

7. **Run migrations:**
   ```bash
   php artisan migrate
   ```

8. **Start the server:**
   ```bash
   php artisan serve
   ```

   The API will be available at `http://localhost:8000`

### Frontend Setup

1. **Navigate to frontend directory:**
   ```bash
   cd frontend
   ```

2. **Install dependencies:**
   ```bash
   npm install
   ```

3. **Copy environment file:**
   ```bash
   cp .env.example .env
   ```

4. **Configure environment variables in `.env`:**
   ```env
   VITE_API_URL=http://localhost:8000/api
   VITE_PUSHER_APP_KEY=your-app-key
   VITE_PUSHER_APP_CLUSTER=mt1
   ```

5. **Start the development server:**
   ```bash
   npm run dev
   ```

   The frontend will be available at `http://localhost:5173`

## 📡 API Endpoints

### Authentication
- `POST /api/register` - Register a new user
- `POST /api/login` - Login user
- `POST /api/logout` - Logout user (requires auth)

### Profile
- `GET /api/profile` - Get user balance and assets (requires auth)

### Orders
- `GET /api/orders?symbol=BTC` - Get all open orders for orderbook (requires auth)
- `POST /api/orders` - Create a limit order (requires auth)
- `POST /api/orders/{id}/cancel` - Cancel an open order (requires auth)
- `GET /api/user/orders` - Get user's orders (requires auth)

## 🔐 Authentication

All API endpoints (except register/login) require authentication via Laravel Sanctum. Include the token in the Authorization header:

```
Authorization: Bearer {token}
```

## 💼 Business Logic

### Buy Order
1. Checks if user has sufficient USD balance (`balance >= amount * price`)
2. Locks USD by deducting from balance
3. Creates order with status `open`
4. Attempts to match with existing sell orders

### Sell Order
1. Checks if user has sufficient asset amount
2. Locks asset by moving amount to `locked_amount`
3. Creates order with status `open`
4. Attempts to match with existing buy orders

### Matching Rules
- **Full match only** (no partial matches required)
- New BUY → matches with first SELL where `sell.price <= buy.price`
- New SELL → matches with first BUY where `buy.price >= sell.price`
- Uses sell order price as match price (maker price)

### Commission
- Commission rate: **1.5%** of matched USD value
- Deducted from buyer's USD balance
- Example: 0.01 BTC @ $95,000 = $950 volume → $14.25 commission

### Order Cancellation
- Only open orders can be cancelled
- Buy orders: Refunds locked USD to balance
- Sell orders: Releases locked assets back to available amount

## 🔄 Real-Time Updates

The system uses Pusher for real-time updates:

- **Event**: `order.matched`
- **Channels**: `private-user.{userId}` (private channels for each user)
- **Payload**: Trade details, order status updates

When an order is matched, both parties receive a real-time notification and their UI updates automatically.

## 🗄️ Database Schema

### users
- `id`, `name`, `email`, `password`, `balance` (USD), `timestamps`

### assets
- `id`, `user_id`, `symbol`, `amount`, `locked_amount`, `timestamps`
- Unique constraint on `(user_id, symbol)`

### orders
- `id`, `user_id`, `symbol`, `side` (buy/sell), `price`, `amount`, `status` (1=open, 2=filled, 3=cancelled), `timestamps`
- Indexes on `(symbol, side, status, price)`

### trades
- `id`, `buy_order_id`, `sell_order_id`, `symbol`, `price`, `amount`, `commission`, `timestamps`

## 🔒 Concurrency Safety

- All critical operations use database transactions
- Row-level locking (`lockForUpdate()`) prevents race conditions
- Atomic balance updates ensure data integrity
- Order matching is fully transactional

## 🧪 Testing

1. Register two users
2. User 1: Place a sell order (e.g., 0.01 BTC @ $95,000)
3. User 2: Place a buy order (e.g., 0.01 BTC @ $95,000 or higher)
4. Orders should match automatically
5. Check balances and order status updates in real-time

## 📝 Notes

- Starting balance for new users: $100,000 USD (for testing)
- Supported symbols: BTC, ETH
- All amounts use 8 decimal precision
- Commission is always deducted from the buyer

## 🐛 Troubleshooting

### Pusher Connection Issues
- Verify Pusher credentials in `.env`
- Check that private channel authentication is working
- Ensure CORS is properly configured

### Database Issues
- Make sure migrations have run successfully
- Check database connection settings
- Verify user has proper permissions

### Frontend Not Connecting
- Verify `VITE_API_URL` matches backend URL
- Check browser console for CORS errors
- Ensure backend is running on port 8000

## 📄 License

MIT

## 👤 Author

Technical Assessment - Limit Order Exchange Mini Engine

