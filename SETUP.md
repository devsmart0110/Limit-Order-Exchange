# Quick Setup Guide

## Prerequisites
- PHP 8.1+
- Composer
- Node.js 18+
- MySQL/PostgreSQL
- Pusher account (get free credentials at https://pusher.com)

## Step-by-Step Setup

### 1. Backend Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` and configure:
- Database credentials
- Pusher credentials (from your Pusher dashboard)

```bash
php artisan migrate
php artisan serve
```

Backend runs on `http://localhost:8000`

### 2. Frontend Setup

```bash
cd frontend
npm install
cp .env.example .env
```

Edit `.env` and set:
- `VITE_API_URL=http://localhost:8000/api`
- `VITE_PUSHER_APP_KEY=your-pusher-key`
- `VITE_PUSHER_APP_CLUSTER=your-pusher-cluster`

```bash
npm run dev
```

Frontend runs on `http://localhost:5173`

### 3. Testing

1. Open `http://localhost:5173` in browser
2. Register two accounts
3. User 1: Place a sell order (e.g., 0.01 BTC @ $95,000)
4. User 2: Place a buy order (e.g., 0.01 BTC @ $95,000)
5. Orders should match automatically
6. Check real-time updates in both browsers

## Pusher Setup

1. Go to https://pusher.com and create a free account
2. Create a new app
3. Copy App ID, Key, Secret, and Cluster
4. Add to backend `.env`:
   ```
   PUSHER_APP_ID=your-app-id
   PUSHER_APP_KEY=your-app-key
   PUSHER_APP_SECRET=your-app-secret
   PUSHER_APP_CLUSTER=mt1
   ```
5. Add to frontend `.env`:
   ```
   VITE_PUSHER_APP_KEY=your-app-key
   VITE_PUSHER_APP_CLUSTER=mt1
   ```

## Troubleshooting

**CORS errors**: Make sure backend CORS config allows `http://localhost:5173`

**Pusher auth fails**: Check that `routes/channels.php` is properly configured and user is authenticated

**Database errors**: Run `php artisan migrate:fresh` to reset database

**Frontend not loading**: Check that Vite dev server is running and ports are not in use

