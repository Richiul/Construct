<script setup>
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import { BellIcon, UserCircleIcon } from '@heroicons/vue/24/outline'
import { Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/vue'

const authStore = useAuthStore()
const router = useRouter()

const handleLogout = async () => {
  await authStore.logout()
  router.push('/login')
}
</script>

<template>
  <nav class="bg-white shadow-sm border-b border-gray-200">
    <div class="px-6">
      <div class="flex justify-between h-16">
        <div class="flex items-center">
          <h1 class="text-xl font-semibold text-gray-900">
            ConstructPM
          </h1>
        </div>

        <div class="flex items-center space-x-4">
          <!-- Notifications -->
          <button class="p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100">
            <BellIcon class="h-6 w-6" />
          </button>

          <!-- User menu -->
          <Menu as="div" class="relative">
            <MenuButton class="flex items-center space-x-3 p-2 rounded-md hover:bg-gray-100">
              <UserCircleIcon class="h-8 w-8 text-gray-400" />
              <div class="text-left">
                <div class="text-sm font-medium text-gray-900">
                  {{ authStore.user?.name }}
                </div>
                <div class="text-xs text-gray-500 capitalize">
                  {{ authStore.user?.role }}
                </div>
              </div>
            </MenuButton>

            <MenuItems class="absolute right-0 mt-2 w-48 rounded-md bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none">
              <MenuItem v-slot="{ active }">
                <router-link
                  to="/profile"
                  :class="[
                    active ? 'bg-gray-100' : '',
                    'block px-4 py-2 text-sm text-gray-700'
                  ]"
                >
                  Your Profile
                </router-link>
              </MenuItem>
              <MenuItem v-slot="{ active }">
                <button
                  @click="handleLogout"
                  :class="[
                    active ? 'bg-gray-100' : '',
                    'block w-full text-left px-4 py-2 text-sm text-gray-700'
                  ]"
                >
                  Sign out
                </button>
              </MenuItem>
            </MenuItems>
          </Menu>
        </div>
      </div>
    </div>
  </nav>
</template>