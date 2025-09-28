<script setup>
import { useAuthStore } from '@/stores/auth'
import {
  HomeIcon,
  FolderIcon,
  DocumentTextIcon,
  ClipboardDocumentListIcon,
  CurrencyDollarIcon,
  ArrowPathIcon,
  UsersIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()

const navigation = [
  { name: 'Dashboard', href: '/', icon: HomeIcon, roles: ['manager', 'client', 'worker'] },
  { name: 'Projects', href: '/projects', icon: FolderIcon, roles: ['manager', 'client'] },
  { name: 'Quotes', href: '/quotes', icon: DocumentTextIcon, roles: ['manager', 'client'] },
  { name: 'Tasks', href: '/tasks', icon: ClipboardDocumentListIcon, roles: ['manager', 'client', 'worker'] },
  { name: 'Expenses', href: '/expenses', icon: CurrencyDollarIcon, roles: ['manager', 'client'] },
  { name: 'Change Orders', href: '/change-orders', icon: ArrowPathIcon, roles: ['manager', 'client'] },
  { name: 'Workers', href: '/workers', icon: UsersIcon, roles: ['manager'] },
]

const filteredNavigation = navigation.filter(item => 
  item.roles.includes(authStore.user?.role)
)
</script>

<template>
  <div class="w-64 bg-white shadow-sm h-screen flex-shrink-0">
    <div class="flex flex-col h-full">
      <div class="p-6">
        <div class="flex items-center space-x-3">
          <div class="flex-shrink-0">
            <div class="w-10 h-10 bg-primary-600 rounded-lg flex items-center justify-center">
              <span class="text-white font-bold text-lg">C</span>
            </div>
          </div>
          <div>
            <h2 class="text-lg font-semibold text-gray-900">ConstructPM</h2>
            <p class="text-sm text-gray-500">Project Manager</p>
          </div>
        </div>
      </div>

      <nav class="flex-1 px-6 pb-6">
        <ul class="space-y-1">
          <li v-for="item in filteredNavigation" :key="item.name">
            <router-link
              :to="item.href"
              class="group flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors"
              :class="{
                'bg-primary-50 border-r-2 border-primary-600 text-primary-700': $route.path === item.href,
                'text-gray-700 hover:bg-gray-50 hover:text-gray-900': $route.path !== item.href
              }"
            >
              <component
                :is="item.icon"
                class="flex-shrink-0 -ml-1 mr-3 h-5 w-5"
                :class="{
                  'text-primary-500': $route.path === item.href,
                  'text-gray-400 group-hover:text-gray-500': $route.path !== item.href
                }"
              />
              {{ item.name }}
            </router-link>
          </li>
        </ul>
      </nav>

      <!-- User info at bottom -->
      <div class="p-6 border-t border-gray-200">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="w-8 h-8 bg-gray-300 rounded-full flex items-center justify-center">
              <span class="text-xs font-medium text-gray-700">
                {{ authStore.user?.name?.charAt(0).toUpperCase() }}
              </span>
            </div>
          </div>
          <div class="ml-3">
            <p class="text-sm font-medium text-gray-900">
              {{ authStore.user?.name }}
            </p>
            <p class="text-xs text-gray-500 capitalize">
              {{ authStore.user?.role }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>