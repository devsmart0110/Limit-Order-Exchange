<template>
  <div class="bg-white shadow rounded-lg p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Wallet</h2>
    
    <div v-if="profile" class="space-y-4">
      <div class="border-b pb-4">
        <div class="text-sm text-gray-600">USD Balance</div>
        <div class="text-2xl font-bold text-gray-900">${{ parseFloat(profile.balance).toFixed(2) }}</div>
      </div>

      <div>
        <div class="text-sm font-medium text-gray-700 mb-2">Assets</div>
        <div v-if="profile.assets && profile.assets.length > 0" class="space-y-2">
          <div
            v-for="asset in profile.assets"
            :key="asset.symbol"
            class="flex justify-between items-center p-2 bg-gray-50 rounded"
          >
            <span class="font-medium">{{ asset.symbol }}</span>
            <div class="text-right">
              <div class="text-sm text-gray-900">{{ parseFloat(asset.amount).toFixed(8) }}</div>
              <div v-if="parseFloat(asset.locked_amount) > 0" class="text-xs text-gray-500">
                Locked: {{ parseFloat(asset.locked_amount).toFixed(8) }}
              </div>
            </div>
          </div>
        </div>
        <div v-else class="text-sm text-gray-500">No assets</div>
      </div>
    </div>
    <div v-else class="text-sm text-gray-500">Loading...</div>
  </div>
</template>

<script setup>
defineProps({
  profile: {
    type: Object,
    default: null,
  },
})
</script>

