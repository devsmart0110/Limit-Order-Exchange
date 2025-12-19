<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex justify-between items-center">
        <h1 class="text-2xl font-bold text-gray-900">Limit Order Exchange</h1>
        <div class="flex items-center gap-4">
          <span class="text-sm text-gray-600">{{ authStore.user?.name }}</span>
          <button
            @click="handleLogout"
            class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700"
          >
            Logout
          </button>
        </div>
      </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Order Form & Wallet -->
        <div class="lg:col-span-1 space-y-6">
          <!-- Limit Order Form -->
          <OrderForm @order-placed="handleOrderPlaced" />

          <!-- Wallet Overview -->
          <WalletOverview :profile="profile" />
        </div>

        <!-- Right Column: Orders & Orderbook -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Orders List -->
          <OrdersList :orders="userOrders" @cancel-order="handleCancelOrder" />

          <!-- Orderbook -->
          <Orderbook :symbol="selectedSymbol" :orders="orderbook" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'
import { initializePusher, subscribeToChannel, disconnectPusher } from '../services/pusher'
import OrderForm from '../components/OrderForm.vue'
import WalletOverview from '../components/WalletOverview.vue'
import OrdersList from '../components/OrdersList.vue'
import Orderbook from '../components/Orderbook.vue'

const router = useRouter()
const authStore = useAuthStore()

const profile = ref(null)
const userOrders = ref([])
const orderbook = ref([])
const selectedSymbol = ref('BTC')

const loadProfile = async () => {
  try {
    const response = await api.get('/profile')
    profile.value = response.data
  } catch (error) {
    console.error('Failed to load profile:', error)
  }
}

const loadUserOrders = async () => {
  try {
    const response = await api.get('/user/orders')
    userOrders.value = response.data
  } catch (error) {
    console.error('Failed to load user orders:', error)
  }
}

const loadOrderbook = async () => {
  try {
    const response = await api.get(`/orders?symbol=${selectedSymbol.value}`)
    orderbook.value = response.data
  } catch (error) {
    console.error('Failed to load orderbook:', error)
  }
}

const handleOrderPlaced = () => {
  loadProfile()
  loadUserOrders()
  loadOrderbook()
}

const handleCancelOrder = async (orderId) => {
  try {
    await api.post(`/orders/${orderId}/cancel`)
    loadProfile()
    loadUserOrders()
    loadOrderbook()
  } catch (error) {
    console.error('Failed to cancel order:', error)
    alert(error.response?.data?.message || 'Failed to cancel order')
  }
}

const handleLogout = () => {
  authStore.clearAuth()
  disconnectPusher()
  router.push('/login')
}

const setupPusher = () => {
  if (!authStore.token || !authStore.user) return

  const userId = authStore.user.id
  if (!userId) {
    // Try to get from API response structure
    console.warn('User ID not found in auth store')
    return
  }

  const channel = initializePusher(userId, authStore.token)
  
  subscribeToChannel(userId, 'order.matched', (data) => {
    // Update profile
    loadProfile()
    
    // Update orders
    loadUserOrders()
    loadOrderbook()
    
    // Show notification
    const currentUserId = userId
    const order = data.buy_order.user_id === currentUserId 
      ? data.buy_order 
      : data.sell_order
    alert(`Order #${order.id} matched! Price: ${data.trade.price}, Amount: ${data.trade.amount}`)
  })
}

onMounted(async () => {
  if (!authStore.isAuthenticated) {
    router.push('/login')
    return
  }

  await loadProfile()
  await loadUserOrders()
  await loadOrderbook()
  setupPusher()

  // Refresh orderbook every 5 seconds
  const interval = setInterval(loadOrderbook, 5000)
  onUnmounted(() => clearInterval(interval))
})

onUnmounted(() => {
  disconnectPusher()
})
</script>

