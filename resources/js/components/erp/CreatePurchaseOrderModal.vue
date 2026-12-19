<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { X, Plus, Trash2, ClipboardPlus } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { usePurchaseOrderStore } from '@/stores/purchaseOrders'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'created'])

const authStore = useAuthStore()
const localeStore = useLocaleStore()
const poStore = usePurchaseOrderStore()

const localError = ref('')

const form = reactive({
  project_id: '',
  job_order: '',
  supplier_name: '',
  notes: '',
  items: [],
})

function addEmptyRow() {
  const firstProduct = poStore.catalogProducts[0]
  form.items.push({
    product_id: firstProduct ? firstProduct.id : '',
    quantity: 1,
    unit_price: firstProduct ? Number(firstProduct.purchase_price) : 0,
  })
}

watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      localError.value = ''
      await poStore.fetchCatalog()
      form.project_id = authStore.section === 'construction' && poStore.projects[0] ? poStore.projects[0].id : ''
      form.job_order = authStore.section === 'sales' ? 'restock' : ''
      form.supplier_name = ''
      form.notes = ''
      form.items = []
      addEmptyRow()
    }
  },
)

function onProductChange(row) {
  const found = poStore.catalogProducts.find((p) => p.id === Number(row.product_id))
  if (found) {
    row.unit_price = Number(found.purchase_price)
  }
}

function removeRow(index) {
  if (form.items.length > 1) {
    form.items.splice(index, 1)
  }
}

function productFor(productId) {
  return poStore.catalogProducts.find((p) => p.id === Number(productId))
}

const grandTotal = computed(() =>
  form.items.reduce((sum, item) => sum + Number(item.quantity || 0) * Number(item.unit_price || 0), 0),
)

async function handleSubmit() {
  localError.value = ''

  if (authStore.section === 'construction' && !form.project_id) {
    localError.value = localeStore.isRtl ? 'يرجى اختيار المشروع.' : 'Please select an active construction project.'
    return
  }

  if (authStore.section === 'workshop' && !form.job_order.trim()) {
    localError.value = localeStore.isRtl ? 'يرجى إدخال مرجع أمر التصنيع.' : 'Please enter a Workshop Job Order reference.'
    return
  }

  try {
    const payload = {
      project_id: authStore.section === 'construction' ? Number(form.project_id) : null,
      job_order: authStore.section === 'construction' ? null : form.job_order.trim() || 'restock',
      supplier_name: form.supplier_name.trim(),
      notes: form.notes.trim() || null,
      items: form.items.map((item) => ({
        product_id: Number(item.product_id),
        quantity: Number(item.quantity),
        unit_price: Number(item.unit_price),
      })),
    }

    const res = await poStore.createOrder(payload)
    emit('created', res)
    emit('close')
  } catch (err) {
    localError.value = poStore.error || err.response?.data?.message || 'Unable to submit Purchase Order.'
  }
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4 backdrop-blur-xs"
      @click.self="emit('close')"
    >
      <div class="relative max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 bg-[#0F172A] px-6 py-4 text-white">
          <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#C28E3B] text-white">
              <ClipboardPlus class="h-5 w-5" />
            </div>
            <div>
              <div class="text-[11px] font-bold uppercase tracking-wider text-[#D4A14B]">
                {{ localeStore.isRtl ? `قسم: ${authStore.section}` : `Section: ${authStore.section}` }}
              </div>
              <h2 class="font-display text-lg font-bold">
                {{ localeStore.isRtl ? 'إنشاء أمر شراء جديد (PO)' : 'Create New Purchase Order (PO)' }}
              </h2>
            </div>
          </div>
          <button
            type="button"
            @click="emit('close')"
            class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-5 p-6">
          <div v-if="localError" class="rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700 ring-1 ring-red-200">
            {{ localError }}
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <!-- Construction Project Selector -->
            <div v-if="authStore.section === 'construction'">
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'المشروع الإنشائي *' : 'Target Construction Project *' }}
              </label>
              <select
                v-model="form.project_id"
                required
                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none"
              >
                <option value="" disabled>{{ localeStore.isRtl ? 'اختر المشروع' : 'Select project...' }}</option>
                <option v-for="proj in poStore.projects" :key="proj.id" :value="proj.id">
                  {{ localeStore.pick(proj, 'name') }} ({{ proj.district }})
                </option>
              </select>
            </div>

            <!-- Workshop Job Order -->
            <div v-else-if="authStore.section === 'workshop'">
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'مرجع أمر العمل (Job Order) *' : 'Workshop Job Order Reference *' }}
              </label>
              <input
                v-model="form.job_order"
                type="text"
                required
                placeholder="JOB-2026-019 (Villa Gates Fabrication)"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none"
              />
            </div>

            <!-- Sales Restock Reference -->
            <div v-else>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'نوع التزويد (Restock)' : 'Replenishment Tag' }}
              </label>
              <input
                v-model="form.job_order"
                type="text"
                placeholder="restock"
                class="w-full rounded-xl border border-slate-300 bg-[#F8F6F2] px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none"
              />
            </div>

            <!-- Supplier -->
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'اسم المورد *' : 'Supplier Name *' }}
              </label>
              <input
                v-model="form.supplier_name"
                type="text"
                required
                placeholder="Red Sea Building Materials Co."
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none"
              />
            </div>
          </div>

          <!-- Line Items -->
          <div>
            <div class="flex items-center justify-between">
              <label class="text-xs font-bold uppercase tracking-wider text-slate-600">
                {{
                  localeStore.isRtl
                    ? `الأصناف المسموحة لقسم (${authStore.section})`
                    : `Order Line Items (Filtered for ${authStore.section})`
                }}
              </label>
              <button
                type="button"
                @click="addEmptyRow"
                class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-200"
              >
                <Plus class="h-3.5 w-3.5" />
                <span>{{ localeStore.isRtl ? 'إضافة صنف' : 'Add Line Item' }}</span>
              </button>
            </div>

            <div class="mt-3 space-y-2.5">
              <div
                v-for="(row, idx) in form.items"
                :key="idx"
                class="grid items-center gap-2.5 rounded-xl border border-slate-200 bg-[#F8F6F2] p-3 sm:grid-cols-12"
              >
                <div class="sm:col-span-5">
                  <select
                    v-model="row.product_id"
                    @change="onProductChange(row)"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-medium text-slate-900"
                  >
                    <option v-for="prod in poStore.catalogProducts" :key="prod.id" :value="prod.id">
                      {{ prod.sku }} — {{ localeStore.pick(prod, 'name') }}
                    </option>
                  </select>
                </div>

                <div class="sm:col-span-2">
                  <div class="relative">
                    <input
                      v-model.number="row.quantity"
                      type="number"
                      step="0.01"
                      min="0.01"
                      required
                      class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold"
                    />
                  </div>
                  <div class="mt-0.5 text-[10px] text-slate-500">
                    {{ productFor(row.product_id)?.unit || 'unit' }}
                  </div>
                </div>

                <div class="sm:col-span-2">
                  <input
                    v-model.number="row.unit_price"
                    type="number"
                    step="0.01"
                    min="0"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold"
                  />
                  <div class="mt-0.5 text-[10px] text-slate-500">SAR / unit</div>
                </div>

                <div class="sm:col-span-2 text-end">
                  <div class="text-xs font-bold text-slate-900">
                    {{ localeStore.formatSar((row.quantity || 0) * (row.unit_price || 0)) }}
                  </div>
                  <div class="text-[10px] text-slate-500">SAR</div>
                </div>

                <div class="sm:col-span-1 flex justify-end">
                  <button
                    type="button"
                    @click="removeRow(idx)"
                    :disabled="form.items.length === 1"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 disabled:opacity-30"
                  >
                    <Trash2 class="h-4 w-4" />
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-700">
              {{ localeStore.isRtl ? 'ملاحظات الطلب' : 'Justification / Delivery Notes' }}
            </label>
            <textarea
              v-model="form.notes"
              rows="2"
              placeholder="Optional site delivery instructions or urgency..."
              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#C28E3B] focus:outline-none"
            ></textarea>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-4">
            <div>
              <div class="text-xs text-slate-500">{{ localeStore.isRtl ? 'الإجمالي الكلي لأمر الشراء' : 'PO Total Amount' }}</div>
              <div class="font-display text-2xl font-bold text-slate-900">
                {{ localeStore.formatSar(grandTotal) }} <span class="text-xs font-semibold text-slate-500">SAR</span>
              </div>
            </div>

            <div class="flex items-center gap-3">
              <button
                type="button"
                @click="emit('close')"
                class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
              >
                {{ localeStore.isRtl ? 'إلغاء' : 'Cancel' }}
              </button>
              <button
                type="submit"
                :disabled="poStore.submitting"
                class="rounded-xl bg-[#C28E3B] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#A5752A] disabled:opacity-60"
              >
                {{
                  poStore.submitting
                    ? localeStore.isRtl ? 'جاري الإرسال...' : 'Submitting...'
                    : localeStore.isRtl ? 'إرسال للاعتماد' : 'Submit for Approval'
                }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
