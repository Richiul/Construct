import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token'))
  const initialized = ref(false)
  const loading = ref(false)

  const isAuthenticated = computed(() => !!token.value && !!user.value)
  
  const isManager = computed(() => user.value?.role === 'manager')
  const isClient = computed(() => user.value?.role === 'client')
  const isWorker = computed(() => user.value?.role === 'worker')

  async function initializeAuth() {
    if (token.value) {
      try {
        loading.value = true
        const response = await api.get('/user')
        user.value = response.data.user
      } catch (error) {
        console.error('Failed to fetch user:', error)
        logout()
      } finally {
        loading.value = false
      }
    }
    initialized.value = true
  }

  async function login(credentials) {
    try {
      loading.value = true
      const response = await api.post('/login', credentials)
      
      token.value = response.data.token
      user.value = response.data.user
      
      localStorage.setItem('token', token.value)
      
      return { success: true }
    } catch (error) {
      console.error('Login failed:', error)
      return { 
        success: false, 
        message: error.response?.data?.message || 'Login failed' 
      }
    } finally {
      loading.value = false
    }
  }

  async function register(userData) {
    try {
      loading.value = true
      const response = await api.post('/register', userData)
      
      token.value = response.data.token
      user.value = response.data.user
      
      localStorage.setItem('token', token.value)
      
      return { success: true }
    } catch (error) {
      console.error('Registration failed:', error)
      return { 
        success: false, 
        message: error.response?.data?.message || 'Registration failed',
        errors: error.response?.data?.errors || {}
      }
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    try {
      if (token.value) {
        await api.post('/logout')
      }
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('token')
    }
  }

  return {
    user,
    token,
    initialized,
    loading,
    isAuthenticated,
    isManager,
    isClient,
    isWorker,
    initializeAuth,
    login,
    register,
    logout
  }
})