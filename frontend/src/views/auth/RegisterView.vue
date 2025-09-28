<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const form = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'client',
  phone: '',
  company_name: ''
})

const errors = ref({})
const loading = ref(false)

const handleSubmit = async () => {
  loading.value = true
  errors.value = {}
  
  const result = await authStore.register(form.value)
  
  if (result.success) {
    router.push('/')
  } else {
    errors.value = result.errors || { general: result.message }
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
        Create your account
      </h2>
      <p class="mt-2 text-center text-sm text-gray-600">
        Or
        <router-link to="/login" class="font-medium text-primary-600 hover:text-primary-500">
          sign in to your existing account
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
          <label for="name" class="form-label">Full Name</label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            required
            class="form-input"
            :class="{ 'border-red-300': errors.name }"
            placeholder="Enter your full name"
          />
          <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name[0] }}</p>
        </div>

        <div>
          <label for="email" class="form-label">Email address</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            required
            class="form-input"
            :class="{ 'border-red-300': errors.email }"
            placeholder="Enter your email"
          />
          <p v-if="errors.email" class="mt-1 text-sm text-red-600">{{ errors.email[0] }}</p>
        </div>

        <div>
          <label for="role" class="form-label">Role</label>
          <select
            id="role"
            v-model="form.role"
            class="form-input"
            :class="{ 'border-red-300': errors.role }"
          >
            <option value="client">Client</option>
            <option value="manager">Project Manager</option>
            <option value="worker">Worker</option>
          </select>
          <p v-if="errors.role" class="mt-1 text-sm text-red-600">{{ errors.role[0] }}</p>
        </div>

        <div>
          <label for="phone" class="form-label">Phone (optional)</label>
          <input
            id="phone"
            v-model="form.phone"
            type="tel"
            class="form-input"
            :class="{ 'border-red-300': errors.phone }"
            placeholder="Enter your phone number"
          />
          <p v-if="errors.phone" class="mt-1 text-sm text-red-600">{{ errors.phone[0] }}</p>
        </div>

        <div>
          <label for="company_name" class="form-label">Company Name (optional)</label>
          <input
            id="company_name"
            v-model="form.company_name"
            type="text"
            class="form-input"
            :class="{ 'border-red-300': errors.company_name }"
            placeholder="Enter your company name"
          />
          <p v-if="errors.company_name" class="mt-1 text-sm text-red-600">{{ errors.company_name[0] }}</p>
        </div>

        <div>
          <label for="password" class="form-label">Password</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            required
            class="form-input"
            :class="{ 'border-red-300': errors.password }"
            placeholder="Enter your password"
          />
          <p v-if="errors.password" class="mt-1 text-sm text-red-600">{{ errors.password[0] }}</p>
        </div>

        <div>
          <label for="password_confirmation" class="form-label">Confirm Password</label>
          <input
            id="password_confirmation"
            v-model="form.password_confirmation"
            type="password"
            required
            class="form-input"
            placeholder="Confirm your password"
          />
        </div>
      </div>

      <div>
        <button
          type="submit"
          :disabled="loading"
          class="btn-primary w-full"
        >
          <span v-if="loading">Creating account...</span>
          <span v-else>Create account</span>
        </button>
      </div>
    </form>
  </div>
</template>