<template>
  <div class="bg-white shadow rounded-lg p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Place Limit Order</h2>
    <form @submit.prevent="handleSubmit" class="space-y-4">
      <div>
        <label for="symbol" class="block text-sm font-medium text-gray-700">Symbol</label>
        <select
          id="symbol"
          v-model="form.symbol"
          required
          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
        >
          <option value="BTC">BTC</option>
          <option value="ETH">ETH</option>
        </select>
      </div>

      <div>
        <label for="side" class="block text-sm font-medium text-gray-700">Side</label>
        <select
          id="side"
          v-model="form.side"
          required
          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
        >
          <option value="buy">Buy</option>
          <option value="sell">Sell</option>
        </select>
      </div>

      <div>
        <label for="price" class="block text-sm font-medium text-gray-700">Price (USD)</label>
        <input
          id="price"
          v-model.number="form.price"
          type="number"
          step="0.00000001"
          min="0.00000001"
          required
          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
          placeholder="0.00"
        />
      </div>

      <div>
        <label for="amount" class="block text-sm font-medium text-gray-700">Amount</label>
        <input
          id="amount"
          v-model.number="form.amount"
          type="number"
          step="0.00000001"
          min="0.00000001"
          required
          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
          placeholder="0.00"
        />
      </div>

      <div v-if="form.price && form.amount" class="text-sm text-gray-600">
        Total: ${{ (form.price * form.amount).toFixed(2) }}
      </div>

      <div v-if="error" class="text-red-600 text-sm">
        {{ error }}
      </div>

      <button
        type="submit"
        :disabled="loading"
        class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
      >
        {{ loading ? 'Placing Order...' : 'Place Order' }}
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import api from '../services/api'

const emit = defineEmits(['order-placed'])

const form = ref({
  symbol: 'BTC',
  side: 'buy',
  price: '',
  amount: '',
})

const loading = ref(false)
const error = ref('')

const handleSubmit = async () => {
  loading.value = true
  error.value = ''

  try {
    await api.post('/orders', form.value)
    emit('order-placed')
    form.value = {
      symbol: 'BTC',
      side: 'buy',
      price: '',
      amount: '',
    }
  } catch (err) {
    error.value = err.response?.data?.message || 'Failed to place order'
  } finally {
    loading.value = false
  }
}
</script>

