<template>
  <div class="bg-white shadow rounded-lg p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Orderbook - {{ symbol }}</h2>
    
    <div v-if="orders.length > 0" class="grid grid-cols-2 gap-4">
      <!-- Sell Orders -->
      <div>
        <h3 class="text-sm font-medium text-red-700 mb-2">Sell Orders</h3>
        <div class="space-y-1 max-h-96 overflow-y-auto">
          <div
            v-for="order in sellOrders"
            :key="order.id"
            class="flex justify-between items-center p-2 bg-red-50 rounded text-sm"
          >
            <span class="text-red-900">${{ parseFloat(order.price).toFixed(2) }}</span>
            <span class="text-gray-700">{{ parseFloat(order.amount).toFixed(8) }}</span>
          </div>
          <div v-if="sellOrders.length === 0" class="text-sm text-gray-500 p-2">No sell orders</div>
        </div>
      </div>

      <!-- Buy Orders -->
      <div>
        <h3 class="text-sm font-medium text-green-700 mb-2">Buy Orders</h3>
        <div class="space-y-1 max-h-96 overflow-y-auto">
          <div
            v-for="order in buyOrders"
            :key="order.id"
            class="flex justify-between items-center p-2 bg-green-50 rounded text-sm"
          >
            <span class="text-green-900">${{ parseFloat(order.price).toFixed(2) }}</span>
            <span class="text-gray-700">{{ parseFloat(order.amount).toFixed(8) }}</span>
          </div>
          <div v-if="buyOrders.length === 0" class="text-sm text-gray-500 p-2">No buy orders</div>
        </div>
      </div>
    </div>
    <div v-else class="text-sm text-gray-500">No orders in orderbook</div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  symbol: {
    type: String,
    default: 'BTC',
  },
  orders: {
    type: Array,
    default: () => [],
  },
})

const sellOrders = computed(() => {
  return props.orders
    .filter(order => order.side === 'sell')
    .sort((a, b) => parseFloat(a.price) - parseFloat(b.price))
})

const buyOrders = computed(() => {
  return props.orders
    .filter(order => order.side === 'buy')
    .sort((a, b) => parseFloat(b.price) - parseFloat(a.price))
})
</script>

