<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { X, ArrowDownRight } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  preselectedProductId: {
    type: Number,
    default: null,
  },
})

const emit = defineEmits(['close', 'completed'])

const authStore = useAuthStore()
const localeStore = useLocaleStore()
const invStore = useInventoryStore()

const localError = ref('')

const form = reactive({
  product_id: '',
  quantity: 1,
  project_id: '',
  job_order: '',
  notes: '',
})

const availableItems = computed(() => invStore.items.filter((i) => Number(i.quantity) > 0))
const selectedStock = computed(() => availableItems.value.find((i) => i.product_id === Number(form.product_id)))

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      localError.value = ''
      const fallbackId = availableItems.value[0]?.product_id || ''
      form.product_id = props.preselectedProductId || fallbackId
      form.quantity = 1
      form.project_id = authStore.section === 'construction' && invStore.projects[0] ? invStore.projects[0].id : ''
      form.job_order = ''
      form.notes = ''
    }
  },
)

async function handleSubmit() {
  localError.value = ''
  try {
    const res = await invStore.consumeMaterial({
      product_id: Number(form.product_id),
      quantity: Number(form.quantity),
      project_id: authStore.section === 'construction' ? Number(form.project_id) : null,
      job_order: authStore.section === 'workshop' ? form.job_order.trim() : null,
      notes: form.notes.trim() || null,
    })
    emit('completed', res.message)
    emit('close')
  } catch (err) {
    localError.value = invStore.error || err.response?.data?.message || 'Unable to log material consumption.'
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
      <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-[#0F172A] px-6 py-4 text-white">
          <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#C28E3B] text-white">
              <ArrowDownRight class="h-5 w-5" />
            </div>
            <div>
              <div class="text-[11px] font-bold uppercase tracking-wider text-[#D4A14B]">
                {{ authStore.section }} • Material Issue
              </div>
              <h2 class="font-display text-lg font-bold">
                {{ localeStore.isRtl ? 'تسجيل صرف / استهلاك مواد' : 'Log Material Issued / Consumed' }}
              </h2>
            </div>
          </div>
          <button type="button" @click="emit('close')" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white">
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-4 p-6">
          <div v-if="localError" class="rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700 ring-1 ring-red-200">
            {{ localError }}
          </div>

          <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-700">
              {{ localeStore.isRtl ? 'الصنف المصروف *' : 'Select Material *' }}
            </label>
            <select
              v-model="form.product_id"
              required
              class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm"
            >
              <option v-for="row in availableItems" :key="row.product_id" :value="row.product_id">
                {{ row.product.sku }} — {{ localeStore.pick(row.product, 'name') }} ({{ row.quantity }} {{ row.product.unit }})
              </option>
            </select>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'الكمية المصروفة *' : 'Quantity Consumed *' }}
              </label>
              <input
                v-model.number="form.quantity"
                type="number"
                step="0.01"
                min="0.01"
                :max="selectedStock ? selectedStock.quantity : undefined"
                required
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
              />
              <div v-if="selectedStock" class="mt-1 text-[11px] text-slate-500">
                Available: <strong>{{ selectedStock.quantity }}</strong> {{ selectedStock.product.unit }}
              </div>
            </div>

            <div v-if="authStore.section === 'construction'">
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'المشروع *' : 'Construction Project *' }}
              </label>
              <select
                v-model="form.project_id"
                required
                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm"
              >
                <option v-for="proj in invStore.projects" :key="proj.id" :value="proj.id">
                  {{ localeStore.pick(proj, 'name') }}
                </option>
              </select>
            </div>

            <div v-else>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'أمر التصنيع (Job Order) *' : 'Workshop Job Order *' }}
              </label>
              <input
                v-model="form.job_order"
                type="text"
                required
                placeholder="JOB-2026-014"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
              />
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-700">
              {{ localeStore.isRtl ? 'ملاحظات الصرف' : 'Usage Notes (Optional)' }}
            </label>
            <textarea
              v-model="form.notes"
              rows="2"
              placeholder="e.g. Ground floor column pour or gate frame welding..."
              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"
            ></textarea>
          </div>

          <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
            <button
              type="button"
              @click="emit('close')"
              class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
              {{ localeStore.isRtl ? 'إلغاء' : 'Cancel' }}
            </button>
            <button
              type="submit"
              :disabled="invStore.submitting || !availableItems.length"
              class="rounded-xl bg-[#C28E3B] px-5 py-2 text-sm font-bold text-white shadow-sm hover:bg-[#A5752A] disabled:opacity-50"
            >
              {{ invStore.submitting ? 'Logging...' : localeStore.isRtl ? 'تأكيد الصرف' : 'Issue Material' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
