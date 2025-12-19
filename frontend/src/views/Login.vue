<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
      <div>
        <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
          Limit Order Exchange
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
          Sign in to your account
        </p>
      </div>
      <form class="mt-8 space-y-6" @submit.prevent="handleSubmit">
        <div class="rounded-md shadow-sm -space-y-px">
          <div>
            <label for="email" class="sr-only">Email address</label>
            <input
              id="email"
              v-model="form.email"
              name="email"
              type="email"
              autocomplete="email"
              required
              class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 focus:z-10 sm:text-sm"
              placeholder="Email address"
            />
          </div>
          <div>
            <label for="password" class="sr-only">Password</label>
            <input
              id="password"
              v-model="form.password"
              name="password"
              type="password"
              autocomplete="current-password"
              required
              class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 focus:z-10 sm:text-sm"
              placeholder="Password"
            />
          </div>
        </div>

        <div v-if="error" class="text-red-600 text-sm text-center">
          {{ error }}
        </div>

        <div>
          <button
            type="submit"
            :disabled="loading"
            class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
          >
            {{ loading ? 'Signing in...' : 'Sign in' }}
          </button>
        </div>

        <div class="text-center">
          <button
            type="button"
            @click="showRegister = true"
            class="text-sm text-indigo-600 hover:text-indigo-500"
          >
            Don't have an account? Register
          </button>
        </div>
      </form>

      <!-- Register Form -->
      <div v-if="showRegister" class="mt-8 space-y-6">
        <h3 class="text-center text-xl font-bold text-gray-900">Register</h3>
        <form @submit.prevent="handleRegister">
          <div class="space-y-4">
            <div>
              <label for="reg-name" class="block text-sm font-medium text-gray-700">Name</label>
              <input
                id="reg-name"
                v-model="registerForm.name"
                type="text"
                required
                class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                placeholder="Your name"
              />
            </div>
            <div>
              <label for="reg-email" class="block text-sm font-medium text-gray-700">Email</label>
              <input
                id="reg-email"
                v-model="registerForm.email"
                type="email"
                required
                class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                placeholder="Email address"
              />
            </div>
            <div>
              <label for="reg-password" class="block text-sm font-medium text-gray-700">Password</label>
              <input
                id="reg-password"
                v-model="registerForm.password"
                type="password"
                required
                class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                placeholder="Password"
              />
            </div>
            <div>
              <label for="reg-password-confirm" class="block text-sm font-medium text-gray-700">Confirm Password</label>
              <input
                id="reg-password-confirm"
                v-model="registerForm.password_confirmation"
                type="password"
                required
                class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                placeholder="Confirm password"
              />
            </div>
          </div>
          <div v-if="registerError" class="mt-4 text-red-600 text-sm text-center">
            {{ registerError }}
          </div>
          <div class="mt-6 flex gap-4">
            <button
              type="submit"
              :disabled="registerLoading"
              class="flex-1 py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
            >
              {{ registerLoading ? 'Registering...' : 'Register' }}
            </button>
            <button
              type="button"
              @click="showRegister = false"
              class="flex-1 py-2 px-4 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
            >
              Cancel
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'

const router = useRouter()
const authStore = useAuthStore()

const form = ref({
  email: '',
  password: '',
})

const registerForm = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

const loading = ref(false)
const registerLoading = ref(false)
const error = ref('')
const registerError = ref('')
const showRegister = ref(false)

const handleSubmit = async () => {
  loading.value = true
  error.value = ''

  try {
    const response = await api.post('/login', form.value)
    authStore.setAuth(response.data.token, response.data.user)
    router.push('/')
  } catch (err) {
    error.value = err.response?.data?.message || 'Login failed'
  } finally {
    loading.value = false
  }
}

const handleRegister = async () => {
  registerLoading.value = true
  registerError.value = ''

  try {
    const response = await api.post('/register', registerForm.value)
    authStore.setAuth(response.data.token, response.data.user)
    router.push('/')
  } catch (err) {
    registerError.value = err.response?.data?.message || 'Registration failed'
  } finally {
    registerLoading.value = false
  }
}
</script>

