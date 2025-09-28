<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const form = ref({
  email: '',
  password: ''
})

const errors = ref({})
const loading = ref(false)

const handleSubmit = async () => {
  loading.value = true
  errors.value = {}
  
  const result = await authStore.login(form.value)
  
  if (result.success) {
    router.push('/')
  } else {
    errors.value = { general: result.message }
  }
  
  loading.value = false
}
</script>

<template>
  <div class="max-w-md w-full space-y-8">
    <div>
      <div class="mx-auto h-12 w-12 flex items-center justify-center bg-primary-600 rounded-lg">
        <span class="text-white font-bold text-xl">C</span>
      </div>
      <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
        Sign in to your account
      </h2>
      <p class="mt-2 text-center text-sm text-gray-600">
        Or
        <router-link to="/register" class="font-medium text-primary-600 hover:text-primary-500">
          create a new account
        </router-link>
      </p>
    </div>

    <form class="mt-8 space-y-6" @submit.prevent="handleSubmit">
      <div v-if="errors.general" class="rounded-md bg-red-50 p-4">
        <div class="text-sm text-red-800">
          {{ errors.general }}
        </div>
      </div>

      <div class="space-y-4">
        <div>
          <label for="email" class="form-label">Email address</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            required
            class="form-input"
            placeholder="Enter your email"
          />
        </div>

        <div>
          <label for="password" class="form-label">Password</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            required
            class="form-input"
            placeholder="Enter your password"
          />
        </div>
      </div>

      <div>
        <button
          type="submit"
          :disabled="loading"
          class="btn-primary w-full"
        >
          <span v-if="loading">Signing in...</span>
          <span v-else>Sign in</span>
        </button>
      </div>
    </form>

    <!-- Test credentials -->
    <div class="mt-8 p-4 bg-blue-50 rounded-md">
      <h3 class="text-sm font-medium text-blue-800 mb-2">Test Credentials:</h3>
      <div class="text-xs text-blue-700 space-y-1">
        <p><strong>Manager:</strong> manager@construct.pm / password123</p>
        <p><strong>Client:</strong> client@test.com / password123</p>
        <p><strong>Worker:</strong> worker@test.com / password123</p>
      </div>
    </div>
  </div>
</template>