<script setup>
import { RouterView } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { onMounted } from 'vue'
import Navbar from '@/components/layout/Navbar.vue'
import Sidebar from '@/components/layout/Sidebar.vue'

const authStore = useAuthStore()

onMounted(async () => {
  await authStore.initializeAuth()
})
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <template v-if="authStore.isAuthenticated">
      <!-- Main authenticated layout -->
      <div class="flex">
        <!-- Sidebar -->
        <Sidebar />
        
        <!-- Main content -->
        <div class="flex-1 flex flex-col">
          <!-- Top navbar -->
          <Navbar />
          
          <!-- Page content -->
          <main class="flex-1 p-6">
            <RouterView />
          </main>
        </div>
      </div>
    </template>
    
    <template v-else>
      <!-- Guest layout (login/register) -->
      <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
        <RouterView />
      </div>
    </template>
  </div>
</template>

<style scoped></style>
