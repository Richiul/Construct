<template>
  <div class="max-w-2xl mx-auto p-6">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Profile Settings</h1>
    
    <div class="bg-white rounded-lg shadow-sm p-6">
      <div class="space-y-6">
        <!-- Profile Information -->
        <div>
          <h2 class="text-lg font-medium text-gray-900 mb-4">Profile Information</h2>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Name
              </label>
              <input
                v-model="form.name"
                type="text"
                class="input-field"
                required
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Email
              </label>
              <input
                v-model="form.email"
                type="email"
                class="input-field"
                required
              />
            </div>
          </div>
        </div>
        
        <!-- Role Display -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            Role
          </label>
          <div class="inline-flex items-center px-3 py-2 rounded-lg bg-gray-100 text-gray-800">
            {{ authStore.user?.role?.toUpperCase() }}
          </div>
        </div>
        
        <!-- Change Password -->
        <div>
          <h2 class="text-lg font-medium text-gray-900 mb-4">Change Password</h2>
          
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Current Password
              </label>
              <input
                v-model="passwordForm.current_password"
                type="password"
                class="input-field"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                New Password
              </label>
              <input
                v-model="passwordForm.new_password"
                type="password"
                class="input-field"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Confirm New Password
              </label>
              <input
                v-model="passwordForm.confirm_password"
                type="password"
                class="input-field"
              />
            </div>
          </div>
        </div>
        
        <!-- Actions -->
        <div class="flex justify-end space-x-3 pt-6 border-t">
          <button
            @click="updatePassword"
            :disabled="!canUpdatePassword"
            class="btn-secondary"
          >
            Update Password
          </button>
          <button
            @click="updateProfile"
            :disabled="!form.name || !form.email"
            class="btn-primary"
          >
            Save Profile
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'

const authStore = useAuthStore()

const form = ref({
  name: '',
  email: ''
})

const passwordForm = ref({
  current_password: '',
  new_password: '',
  confirm_password: ''
})

const canUpdatePassword = computed(() => {
  return passwordForm.value.current_password &&
         passwordForm.value.new_password &&
         passwordForm.value.confirm_password &&
         passwordForm.value.new_password === passwordForm.value.confirm_password
})

const updateProfile = async () => {
  try {
    const response = await api.put('/api/user/profile', form.value)
    authStore.user = response.data
    alert('Profile updated successfully!')
  } catch (error) {
    console.error('Error updating profile:', error)
    alert('Error updating profile')
  }
}

const updatePassword = async () => {
  try {
    await api.put('/api/user/password', passwordForm.value)
    passwordForm.value = {
      current_password: '',
      new_password: '',
      confirm_password: ''
    }
    alert('Password updated successfully!')
  } catch (error) {
    console.error('Error updating password:', error)
    alert('Error updating password')
  }
}

onMounted(() => {
  if (authStore.user) {
    form.value.name = authStore.user.name
    form.value.email = authStore.user.email
  }
})
</script>