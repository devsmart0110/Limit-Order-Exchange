<template>
  <div class="bg-white shadow rounded-lg p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">My Orders</h2>
    
    <div v-if="orders.length > 0" class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Symbol</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Side</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="order in orders" :key="order.id">
            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">#{{ order.id }}</td>
            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ order.symbol }}</td>
            <td class="px-4 py-3 whitespace-nowrap">
              <span
                :class="[
                  'px-2 py-1 text-xs font-semibold rounded-full',
                  order.side === 'buy' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                ]"
              >
                {{ order.side.toUpperCase() }}
              </span>
            </td>
            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">${{ parseFloat(order.price).toFixed(2) }}</td>
            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ parseFloat(order.amount).toFixed(8) }}</td>
            <td class="px-4 py-3 whitespace-nowrap">
              <span
                :class="[
                  'px-2 py-1 text-xs font-semibold rounded-full',
                  order.status === 1 ? 'bg-yellow-100 text-yellow-800' :
                  order.status === 2 ? 'bg-green-100 text-green-800' :
                  'bg-gray-100 text-gray-800'
                ]"
              >
                {{ getStatusText(order.status) }}
              </span>
            </td>
            <td class="px-4 py-3 whitespace-nowrap text-sm">
              <button
                v-if="order.status === 1"
                @click="$emit('cancel-order', order.id)"
                class="text-red-600 hover:text-red-900"
              >
                Cancel
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else class="text-sm text-gray-500">No orders yet</div>
  </div>
</template>

<script setup>
defineProps({
  orders: {
    type: Array,
    default: () => [],
  },
})

defineEmits(['cancel-order'])

const getStatusText = (status) => {
  const statusMap = {
    1: 'Open',
    2: 'Filled',
    3: 'Cancelled',
  }
  return statusMap[status] || 'Unknown'
}
</script>

