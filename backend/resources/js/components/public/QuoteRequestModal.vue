<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { X, CheckCircle2, Package, Calculator } from 'lucide-vue-next'
import { usePublicCatalogStore } from '@/stores/publicCatalog'
import { useLocaleStore } from '@/stores/locale'

const catalogStore = usePublicCatalogStore()
const localeStore = useLocaleStore()

const submitting = ref(false)
const submittedData = ref(null)
const errorMessage = ref('')

const form = reactive({
  inquiry_type: 'quote',
  full_name: '',
  company_name: '',
  phone: '',
  email: '',
  quantity: 10,
  service_interest: 'Building Materials Supply',
  message: '',
})

watch(
  () => catalogStore.quoteModalOpen,
  (isOpen) => {
    if (isOpen) {
      submittedData.value = null
      errorMessage.value = ''
      if (catalogStore.selectedProduct) {
        form.inquiry_type = 'quote'
        form.quantity = 10
        form.service_interest = catalogStore.selectedProduct.category
        form.message = `Requesting a quotation for ${catalogStore.selectedProduct.name_en} (${catalogStore.selectedProduct.sku}).`
      } else {
        form.service_interest = 'Turnkey Construction'
        form.message = ''
      }
    }
  },
)

const lineEstimate = computed(() => {
  const p = catalogStore.selectedProduct
  if (!p) return null
  const qty = Math.max(1, Number(form.quantity || 1))
  const subtotal = qty * Number(p.selling_price || 0)
  const vat = subtotal * (Number(p.tax_rate || 15) / 100)
  return {
    subtotal,
    vat,
    total: subtotal + vat,
  }
})

async function submitForm() {
  submitting.value = true
  errorMessage.value = ''
  try {
    const payload = {
      inquiry_type: form.inquiry_type,
      full_name: form.full_name,
      company_name: form.company_name || null,
      phone: form.phone,
      email: form.email || null,
      product_id: catalogStore.selectedProduct?.id || null,
      quantity: catalogStore.selectedProduct ? Number(form.quantity || 1) : null,
      service_interest: form.service_interest || null,
      message: form.message,
    }
    const res = await catalogStore.submitInquiry(payload)
    submittedData.value = res.data
    form.full_name = ''
    form.company_name = ''
    form.phone = ''
    form.email = ''
    form.message = ''
  } catch (err) {
    const errors = err.response?.data?.errors
    if (errors) {
      errorMessage.value = Object.values(errors).flat().join(' ')
    } else {
      errorMessage.value = err.response?.data?.message || 'Unable to submit request. Please check your inputs.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="catalogStore.quoteModalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-xs"
      @click.self="catalogStore.closeQuoteModal"
    >
      <div class="relative max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
        <div class="flex items-center justify-between border-b border-slate-100 bg-[#0F172A] px-6 py-4 text-white">
          <div>
            <div class="text-xs font-semibold uppercase tracking-wider text-[#D4A14B]">
              {{ localeStore.isRtl ? 'مكتب المبيعات وعروض الأسعار • جدة' : 'Jeddah Sales & Estimating Desk' }}
            </div>
            <h2 class="font-display text-lg font-bold">
              {{
                catalogStore.selectedProduct
                  ? localeStore.isRtl
                    ? 'طلب تسعيرة منتج'
                    : 'Request Product Quotation'
                  : localeStore.isRtl
                    ? 'طلب عرض سعر مشروع أو توريد'
                    : 'Request a Project or Supply Quote'
              }}
            </h2>
          </div>
          <button
            type="button"
            @click="catalogStore.closeQuoteModal"
            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white"
            aria-label="Close"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <div class="p-6">
          <div v-if="submittedData" class="py-6 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
              <CheckCircle2 class="h-8 w-8" />
            </div>
            <h3 class="mt-4 font-display text-xl font-bold text-slate-900">
              {{ localeStore.isRtl ? 'تم استلام طلبك بنجاح' : 'Inquiry Received Successfully' }}
            </h3>
            <p class="mt-2 text-sm text-slate-600">
              {{
                localeStore.isRtl
                  ? `رقم المرجع #${submittedData.id} — سيتواصل معك فريق المبيعات في جدة خلال يوم عمل واحد.`
                  : `Reference #${submittedData.id} — Our Jeddah estimating team will follow up with a formal SAR quotation within one business day.`
              }}
            </p>
            <button
              type="button"
              @click="catalogStore.closeQuoteModal"
              class="mt-6 rounded-lg bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white hover:bg-slate-800"
            >
              {{ localeStore.isRtl ? 'إغلاق' : 'Done' }}
            </button>
          </div>

          <form v-else @submit.prevent="submitForm" class="space-y-4">
            <div
              v-if="catalogStore.selectedProduct"
              class="rounded-xl border border-[#C28E3B]/30 bg-[#F8F6F2] p-4"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                  <div class="rounded-lg bg-[#C28E3B]/15 p-2 text-[#A5752A]">
                    <Package class="h-5 w-5" />
                  </div>
                  <div>
                    <div class="text-xs font-mono text-slate-500">{{ catalogStore.selectedProduct.sku }}</div>
                    <div class="font-semibold text-slate-900">
                      {{ localeStore.pick(catalogStore.selectedProduct, 'name') }}
                    </div>
                    <div class="mt-0.5 text-xs text-slate-600">
                      {{ localeStore.formatSar(catalogStore.selectedProduct.selling_price) }} SAR /
                      {{ catalogStore.selectedProduct.unit }} ({{ localeStore.t.catalogPage.exclVat }})
                    </div>
                  </div>
                </div>
              </div>

              <div v-if="lineEstimate" class="mt-3 grid grid-cols-3 gap-2 border-t border-slate-200/80 pt-3 text-xs">
                <div>
                  <div class="text-slate-500">{{ localeStore.isRtl ? 'المجموع الفرعي' : 'Subtotal' }}</div>
                  <div class="font-semibold text-slate-800">{{ localeStore.formatSar(lineEstimate.subtotal) }} SAR</div>
                </div>
                <div>
                  <div class="text-slate-500">{{ localeStore.isRtl ? 'ضريبة 15%' : '15% VAT' }}</div>
                  <div class="font-semibold text-slate-800">{{ localeStore.formatSar(lineEstimate.vat) }} SAR</div>
                </div>
                <div>
                  <div class="flex items-center gap-1 text-slate-500">
                    <Calculator class="h-3 w-3 text-[#C28E3B]" />
                    <span>{{ localeStore.isRtl ? 'الإجمالي التقديري' : 'Est. Total' }}</span>
                  </div>
                  <div class="font-bold text-[#A5752A]">{{ localeStore.formatSar(lineEstimate.total) }} SAR</div>
                </div>
              </div>
            </div>

            <div v-if="errorMessage" class="rounded-lg bg-red-50 p-3 text-xs font-medium text-red-700 ring-1 ring-red-200">
              {{ errorMessage }}
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">
                  {{ localeStore.isRtl ? 'الاسم الكامل *' : 'Full Name *' }}
                </label>
                <input
                  v-model="form.full_name"
                  type="text"
                  required
                  placeholder="Abdullah Al-Qahtani"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">
                  {{ localeStore.isRtl ? 'رقم الجوال *' : 'Mobile / WhatsApp *' }}
                </label>
                <input
                  v-model="form.phone"
                  type="tel"
                  required
                  dir="ltr"
                  placeholder="+966 5X XXX XXXX"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                />
              </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">
                  {{ localeStore.isRtl ? 'اسم الشركة (اختياري)' : 'Company / Project Name' }}
                </label>
                <input
                  v-model="form.company_name"
                  type="text"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                />
              </div>

              <div v-if="catalogStore.selectedProduct">
                <label class="mb-1 block text-xs font-semibold text-slate-700">
                  {{ localeStore.isRtl ? `الكمية (${catalogStore.selectedProduct.unit}) *` : `Quantity (${catalogStore.selectedProduct.unit}) *` }}
                </label>
                <input
                  v-model.number="form.quantity"
                  type="number"
                  min="1"
                  required
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                />
              </div>

              <div v-else>
                <label class="mb-1 block text-xs font-semibold text-slate-700">
                  {{ localeStore.isRtl ? 'الخدمة المطلوبة' : 'Service Division' }}
                </label>
                <select
                  v-model="form.service_interest"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                >
                  <option value="Turnkey Construction">Turnkey Building Construction</option>
                  <option value="Renovation & Fit-Out">Renovation & Commercial Fit-Out</option>
                  <option value="Custom Workshop Fabrication">Custom Steel & Aluminum Fabrication</option>
                  <option value="Building Materials Supply">Building Materials Supply (B2B/Retail)</option>
                </select>
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'البريد الإلكتروني (اختياري)' : 'Email Address (Optional)' }}
              </label>
              <input
                v-model="form.email"
                type="email"
                placeholder="name@company.sa"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
              />
            </div>

            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'تفاصيل الطلب أو الموقع في جدة *' : 'Project Details / Delivery Notes *' }}
              </label>
              <textarea
                v-model="form.message"
                rows="3"
                required
                placeholder="Share site district in Jeddah, required delivery date, or fabrication dimensions..."
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
              ></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
              <button
                type="button"
                @click="catalogStore.closeQuoteModal"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
              >
                {{ localeStore.isRtl ? 'إلغاء' : 'Cancel' }}
              </button>
              <button
                type="submit"
                :disabled="submitting"
                class="rounded-lg bg-[#C28E3B] px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#A5752A] disabled:opacity-60"
              >
                {{ submitting ? localeStore.t.contactPage.sending : localeStore.t.contactPage.submitBtn }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </Teleport>
</template>
