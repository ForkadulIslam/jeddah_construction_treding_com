<script setup>
import { computed, onMounted, ref } from 'vue'
import {
  Search,
  ShoppingCart,
  Plus,
  Trash2,
  Receipt,
  CheckCircle2,
  ShieldCheck,
  Building,
  User,
} from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { useSalesStore } from '@/stores/sales'
import InvoicePreviewModal from '@/components/erp/InvoicePreviewModal.vue'

const localeStore = useLocaleStore()
const salesStore = useSalesStore()

const searchTerm = ref('')
const categoryFilter = ref('all')
const issuedInvoice = ref(null)
const bannerMessage = ref('')
const localError = ref('')

onMounted(() => {
  salesStore.fetchCatalog()
})

const categories = computed(() => {
  const set = new Set(salesStore.catalog.map((p) => p.category))
  return ['all', ...Array.from(set)]
})

const filteredProducts = computed(() => {
  const q = searchTerm.value.trim().toLowerCase()
  return salesStore.catalog.filter((p) => {
    const matchCat = categoryFilter.value === 'all' || p.category === categoryFilter.value
    if (!matchCat) return false
    if (!q) return true
    return (
      p.sku.toLowerCase().includes(q) ||
      (p.barcode || '').toLowerCase().includes(q) ||
      p.name_en.toLowerCase().includes(q) ||
      p.name_ar.toLowerCase().includes(q) ||
      (p.brand || '').toLowerCase().includes(q)
    )
  })
})

async function handleCheckout() {
  localError.value = ''
  bannerMessage.value = ''

  if (!salesStore.cart.length) {
    localError.value = localeStore.isRtl ? 'أضف منتجاً واحداً على الأقل للفاتورة.' : 'Add at least one item to the invoice.'
    return
  }

  if (salesStore.invoiceType === 'standard_b2b' && salesStore.customerVatNumber.trim().length < 10) {
    localError.value = localeStore.isRtl
      ? 'الرقم الضريبي للعميل مطلوب لفواتير الشركات (B2B).'
      : 'Customer VAT Number is required for Standard B2B invoices.'
    return
  }

  try {
    const res = await salesStore.submitInvoice()
    bannerMessage.value = res.message
    issuedInvoice.value = res.data
  } catch (err) {
    localError.value = salesStore.error || err.response?.data?.message || 'Unable to issue invoice.'
  }
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
          <Receipt class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'نقطة البيع • ضريبة 15% + ZATCA' : 'Sales POS • 15% VAT & ZATCA Ready' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'إصدار فاتورة مبيعات جديدة' : 'POS & Tax Invoice Builder' }}
        </h1>
      </div>

      <RouterLink
        to="/erp/sales/invoices"
        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-800 transition hover:bg-slate-50"
      >
        {{ localeStore.isRtl ? 'سجل الفواتير الصادرة' : 'View Issued Invoices →' }}
      </RouterLink>
    </div>

    <div
      v-if="bannerMessage"
      class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200"
    >
      <div class="flex items-center gap-2">
        <CheckCircle2 class="h-4 w-4" />
        <span>{{ bannerMessage }}</span>
      </div>
      <button type="button" @click="bannerMessage = ''" class="text-emerald-700 hover:underline">Dismiss</button>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
      <!-- Left: Sellable Catalog Picker -->
      <div class="space-y-4 lg:col-span-7">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-3">
          <div class="relative">
            <Search class="pointer-events-none absolute top-1/2 start-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input
              v-model="searchTerm"
              type="search"
              :placeholder="localeStore.isRtl ? 'ابحث بالاسم أو رمز المنتج...' : 'Search sellable items by name, SKU, or brand...'"
              class="w-full rounded-xl border border-slate-300 bg-[#F8F6F2] py-2.5 ps-10 pe-4 text-sm focus:border-[#C28E3B] focus:bg-white focus:outline-none"
            />
          </div>

          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="cat in categories"
              :key="cat"
              type="button"
              @click="categoryFilter = cat"
              class="rounded-lg px-3 py-1 text-xs font-semibold transition"
              :class="categoryFilter === cat ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
            >
              {{ cat === 'all' ? (localeStore.isRtl ? 'الكل' : 'All Categories') : cat }}
            </button>
          </div>
        </div>

        <div v-if="salesStore.loadingCatalog" class="grid gap-3 sm:grid-cols-2">
          <div v-for="n in 4" :key="n" class="h-36 animate-pulse rounded-2xl bg-slate-200"></div>
        </div>

        <div v-else class="grid gap-3 sm:grid-cols-2">
          <div
            v-for="prod in filteredProducts"
            :key="prod.id"
            class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs transition hover:border-[#C28E3B]/60"
          >
            <div>
              <div class="flex items-center justify-between gap-2">
                <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600">
                  {{ prod.sku }}
                </span>
                <span
                  class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                  :class="prod.available_qty > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'"
                >
                  {{ prod.available_qty }} {{ prod.unit }}
                </span>
              </div>
              <h3 class="mt-2.5 font-display text-sm font-bold text-slate-900">
                {{ localeStore.pick(prod, 'name') }}
              </h3>
              <div class="mt-0.5 text-[11px] text-slate-500">{{ prod.category }}</div>
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
              <div>
                <div class="font-display text-lg font-bold text-slate-900">
                  {{ localeStore.formatSar(prod.selling_price) }}
                  <span class="text-[11px] font-normal text-slate-500">SAR</span>
                </div>
                <div class="text-[10px] text-slate-400">+ 15% VAT</div>
              </div>
              <button
                type="button"
                :disabled="prod.available_qty <= 0"
                @click="salesStore.addToCart(prod)"
                class="inline-flex items-center gap-1 rounded-xl bg-[#C28E3B] px-3 py-2 text-xs font-bold text-white transition hover:bg-[#A5752A] disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400"
              >
                <Plus class="h-3.5 w-3.5" />
                <span>{{ localeStore.isRtl ? 'إضافة' : 'Add' }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Active Invoice Cart & Customer Checkout -->
      <div class="lg:col-span-5">
        <div class="sticky top-20 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-5">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2 font-display text-base font-bold text-slate-900">
              <ShoppingCart class="h-5 w-5 text-[#C28E3B]" />
              <span>{{ localeStore.isRtl ? 'تفاصيل الفاتورة' : 'Current Invoice' }}</span>
            </div>
            <button
              v-if="salesStore.cart.length"
              type="button"
              @click="salesStore.clearCart()"
              class="text-xs font-semibold text-red-600 hover:underline"
            >
              {{ localeStore.isRtl ? 'تفريغ' : 'Clear' }}
            </button>
          </div>

          <!-- B2C / B2B Selector -->
          <div class="grid grid-cols-2 gap-2 rounded-xl bg-[#F8F6F2] p-1">
            <button
              type="button"
              @click="salesStore.setInvoiceType('simplified_b2c')"
              class="inline-flex items-center justify-center gap-1.5 rounded-lg py-2 text-xs font-bold transition"
              :class="
                salesStore.invoiceType === 'simplified_b2c'
                  ? 'bg-slate-900 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900'
              "
            >
              <User class="h-3.5 w-3.5" />
              <span>{{ localeStore.isRtl ? 'أفراد (B2C)' : 'Walk-in B2C' }}</span>
            </button>
            <button
              type="button"
              @click="salesStore.setInvoiceType('standard_b2b')"
              class="inline-flex items-center justify-center gap-1.5 rounded-lg py-2 text-xs font-bold transition"
              :class="
                salesStore.invoiceType === 'standard_b2b'
                  ? 'bg-slate-900 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900'
              "
            >
              <Building class="h-3.5 w-3.5" />
              <span>{{ localeStore.isRtl ? 'شركات (B2B)' : 'Company B2B' }}</span>
            </button>
          </div>

          <!-- Customer Details -->
          <div class="space-y-3">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'اسم العميل *' : 'Customer Name *' }}
              </label>
              <input
                v-model="salesStore.customerName"
                type="text"
                required
                placeholder="Walk-in Customer or Company LLC"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#C28E3B] focus:outline-none"
              />
            </div>

            <div v-if="salesStore.invoiceType === 'standard_b2b'">
              <label class="mb-1 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'الرقم الضريبي للعميل (15 رقماً) *' : 'Customer VAT Number (15 digits) *' }}
              </label>
              <input
                v-model="salesStore.customerVatNumber"
                type="text"
                dir="ltr"
                required
                placeholder="310XXXXXXXXXXX3"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 font-mono text-sm focus:border-[#C28E3B] focus:outline-none"
              />
            </div>
          </div>

          <!-- Cart Items -->
          <div v-if="!salesStore.cart.length" class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-xs text-slate-400">
            {{ localeStore.isRtl ? 'اختر أصنافاً من الكتالوج لإضافتها للفاتورة.' : 'Select sellable items from the catalog to build an invoice.' }}
          </div>

          <div v-else class="max-h-64 space-y-2.5 overflow-y-auto pe-1">
            <div
              v-for="line in salesStore.cart"
              :key="line.product_id"
              class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-[#F8F6F2] p-3"
            >
              <div class="min-w-0 flex-1">
                <div class="truncate text-xs font-bold text-slate-900">{{ localeStore.pick(line, 'name') }}</div>
                <div class="text-[11px] text-slate-500">
                  {{ localeStore.formatSar(line.selling_price) }} SAR / {{ line.unit }} (Max: {{ line.available_qty }})
                </div>
              </div>
              <div class="flex items-center gap-2">
                <input
                  :value="line.quantity"
                  @input="salesStore.updateCartQty(line.product_id, $event.target.value)"
                  type="number"
                  step="0.01"
                  min="0.01"
                  :max="line.available_qty"
                  class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-xs font-bold"
                />
                <button
                  type="button"
                  @click="salesStore.removeFromCart(line.product_id)"
                  class="rounded-lg p-1 text-slate-400 hover:bg-red-50 hover:text-red-600"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </div>
            </div>
          </div>

          <div v-if="localError" class="rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700 ring-1 ring-red-200">
            {{ localError }}
          </div>

          <!-- Totals -->
          <div class="space-y-2 border-t border-slate-200 pt-4 text-sm">
            <div class="flex justify-between text-slate-600">
              <span>{{ localeStore.isRtl ? 'المجموع الفرعي' : 'Subtotal' }}</span>
              <span class="font-semibold">{{ localeStore.formatSar(salesStore.cartSubtotal) }} SAR</span>
            </div>
            <div class="flex justify-between text-slate-600">
              <span>{{ localeStore.isRtl ? 'ضريبة القيمة المضافة (15%)' : 'VAT (15%)' }}</span>
              <span class="font-semibold">{{ localeStore.formatSar(salesStore.cartVat) }} SAR</span>
            </div>
            <div class="flex justify-between border-t border-slate-200 pt-2 font-display text-xl font-bold text-slate-900">
              <span>{{ localeStore.isRtl ? 'الإجمالي' : 'Total' }}</span>
              <span class="text-[#A5752A]">{{ localeStore.formatSar(salesStore.cartTotal) }} SAR</span>
            </div>
          </div>

          <button
            type="button"
            :disabled="salesStore.submitting || !salesStore.cart.length"
            @click="handleCheckout"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-50"
          >
            <ShieldCheck class="h-4 w-4" />
            <span>
              {{
                salesStore.submitting
                  ? localeStore.isRtl ? 'جاري الإصدار والربط...' : 'Issuing & Verifying ZATCA...'
                  : localeStore.isRtl ? 'إصدار الفاتورة الضريبية' : 'Issue Tax Invoice (ZATCA)'
              }}
            </span>
          </button>
        </div>
      </div>
    </div>

    <InvoicePreviewModal :invoice="issuedInvoice" @close="issuedInvoice = null" />
  </div>
</template>
