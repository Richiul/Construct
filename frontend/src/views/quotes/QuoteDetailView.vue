<template>
  <div class="max-w-4xl mx-auto p-6">
    <div v-if="loading" class="flex justify-center items-center h-64">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>
    
    <div v-else-if="quote" class="space-y-6">
      <!-- Header -->
      <div class="bg-white rounded-lg shadow-sm p-6">
        <div class="flex justify-between items-start">
          <div>
            <h1 class="text-3xl font-bold text-gray-900">{{ quote.title }}</h1>
            <p class="text-gray-600 mt-2">{{ quote.description }}</p>
            <div class="flex items-center space-x-4 mt-4">
              <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                    :class="statusClasses[quote.status]">
                {{ quote.status.replace('_', ' ').toUpperCase() }}
              </span>
              <span class="text-sm text-gray-500">
                Created {{ formatDate(quote.created_at) }}
              </span>
              <span v-if="quote.expires_at" class="text-sm text-gray-500">
                Expires {{ formatDate(quote.expires_at) }}
              </span>
            </div>
          </div>
          <div class="text-right">
            <div class="text-3xl font-bold text-gray-900">
              ${{ formatCurrency(quote.total_price) }}
            </div>
            <div class="text-sm text-gray-500">Total Price</div>
          </div>
        </div>
        
        <div class="mt-6 pt-6 border-t border-gray-200">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500">Project</h3>
              <p class="mt-1 text-sm text-gray-900">{{ quote.project.name }}</p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500">Client</h3>
              <p class="mt-1 text-sm text-gray-900">{{ quote.project.client?.name }}</p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500">Quote ID</h3>
              <p class="mt-1 text-sm text-gray-900">#{{ quote.id }}</p>
            </div>
          </div>
        </div>
        
        <!-- Actions -->
        <div class="mt-6 pt-6 border-t border-gray-200 flex space-x-3">
          <router-link
            v-if="quote.status === 'draft'"
            :to="`/quotes/${quote.id}/edit`"
            class="btn-primary"
          >
            Edit Quote
          </router-link>
          
          <button
            v-if="quote.status === 'pending' && authStore.user?.role === 'client'"
            @click="approveQuote"
            class="btn-success"
          >
            Approve Quote
          </button>
          
          <button
            v-if="quote.status === 'pending' && authStore.user?.role === 'client'"
            @click="rejectQuote"
            class="btn-danger"
          >
            Reject Quote
          </button>
          
          <button
            @click="downloadPDF"
            class="btn-secondary"
          >
            Download PDF
          </button>
        </div>
      </div>

      <!-- Quote Items -->
      <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
          <h2 class="text-lg font-medium text-gray-900">Quote Items</h2>
        </div>
        
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Item
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Quantity
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Unit Price
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Total
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="item in quote.quote_items" :key="item.id">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div>
                    <div class="text-sm font-medium text-gray-900">{{ item.description }}</div>
                    <div v-if="item.notes" class="text-sm text-gray-500">{{ item.notes }}</div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ item.quantity }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  ${{ formatCurrency(item.unit_price) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                  ${{ formatCurrency(item.total_price) }}
                </td>
              </tr>
            </tbody>
            <tfoot class="bg-gray-50">
              <tr>
                <td colspan="3" class="px-6 py-4 text-right text-sm font-medium text-gray-900">
                  Subtotal
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                  ${{ formatCurrency(subtotal) }}
                </td>
              </tr>
              <tr v-if="quote.tax_rate">
                <td colspan="3" class="px-6 py-4 text-right text-sm font-medium text-gray-900">
                  Tax ({{ quote.tax_rate }}%)
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                  ${{ formatCurrency(taxAmount) }}
                </td>
              </tr>
              <tr>
                <td colspan="3" class="px-6 py-4 text-right text-lg font-bold text-gray-900">
                  Total
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-lg font-bold text-gray-900">
                  ${{ formatCurrency(quote.total_price) }}
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- Quote Notes -->
      <div v-if="quote.notes" class="bg-white rounded-lg shadow-sm p-6">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Notes</h2>
        <div class="text-gray-700 whitespace-pre-wrap">{{ quote.notes }}</div>
      </div>

      <!-- Terms and Conditions -->
      <div v-if="quote.terms" class="bg-white rounded-lg shadow-sm p-6">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Terms and Conditions</h2>
        <div class="text-gray-700 whitespace-pre-wrap">{{ quote.terms }}</div>
      </div>
    </div>
    
    <div v-else class="text-center py-8 text-gray-500">
      Quote not found.
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const loading = ref(true)
const quote = ref(null)

const statusClasses = {
  draft: 'bg-gray-100 text-gray-800',
  pending: 'bg-yellow-100 text-yellow-800',
  approved: 'bg-green-100 text-green-800',
  rejected: 'bg-red-100 text-red-800'
}

const subtotal = computed(() => {
  if (!quote.value?.quote_items) return 0
  return quote.value.quote_items.reduce((total, item) => total + parseFloat(item.total_price), 0)
})

const taxAmount = computed(() => {
  if (!quote.value?.tax_rate) return 0
  return subtotal.value * (parseFloat(quote.value.tax_rate) / 100)
})

const formatCurrency = (amount) => {
  if (!amount) return '0.00'
  return parseFloat(amount).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const fetchQuote = async () => {
  try {
    const response = await api.get(`/api/quotes/${route.params.id}`)
    quote.value = response.data
  } catch (error) {
    console.error('Error fetching quote:', error)
  } finally {
    loading.value = false
  }
}

const approveQuote = async () => {
  try {
    await api.put(`/api/quotes/${quote.value.id}`, { status: 'approved' })
    quote.value.status = 'approved'
  } catch (error) {
    console.error('Error approving quote:', error)
  }
}

const rejectQuote = async () => {
  try {
    await api.put(`/api/quotes/${quote.value.id}`, { status: 'rejected' })
    quote.value.status = 'rejected'
  } catch (error) {
    console.error('Error rejecting quote:', error)
  }
}

const downloadPDF = async () => {
  try {
    const response = await api.get(`/api/quotes/${quote.value.id}/pdf`, {
      responseType: 'blob'
    })
    
    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', `quote-${quote.value.id}.pdf`)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    window.URL.revokeObjectURL(url)
  } catch (error) {
    console.error('Error downloading PDF:', error)
  }
}

onMounted(() => {
  fetchQuote()
})
</script>