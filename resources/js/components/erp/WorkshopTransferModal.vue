<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { X, Repeat, Plus, Trash2 } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'completed'])

const localeStore = useLocaleStore()
const invStore = useInventoryStore()
const localError = ref('')

const rawMaterialsInWorkshop = computed(() =>
  invStore.items.filter(
    (i) => i.section === 'workshop' && Number(i.quantity) > 0 && i.product.item_type !== 'finished_good',
  ),
)

const form = reactive({
  finished_product_id: '',
  finished_quantity: 1,
  job_order: '',
  notes: '',
  raw_materials: [],
})

function addRawRow() {
  const firstRaw = rawMaterialsInWorkshop.value[0]
  form.raw_materials.push({
    product_id: firstRaw ? firstRaw.product_id : '',
    quantity: 1,
  })
}

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      localError.value = ''
      form.finished_product_id = invStore.finishedGoods[0]?.id || ''
      form.finished_quantity = 1
      form.job_order = 'JOB-2026-FIN-01'
      form.notes = ''
      form.raw_materials = []
      addRawRow()
    }
  },
)

function removeRawRow(idx) {
  if (form.raw_materials.length > 1) {
    form.raw_materials.splice(idx, 1)
  }
}

async function handleSubmit() {
  localError.value = ''
  try {
    const res = await invStore.transferWorkshopFinishedGoods({
      finished_product_id: Number(form.finished_product_id),
      finished_quantity: Number(form.finished_quantity),
      job_order: form.job_order.trim(),
      notes: form.notes.trim() || null,
      raw_materials: form.raw_materials.map((row) => ({
        product_id: Number(row.product_id),
        quantity: Number(row.quantity),
      })),
    })
    emit('completed', res.message)
    emit('close')
  } catch (err) {
    localError.value = invStore.error || err.response?.data?.message || 'Unable to complete workshop transfer.'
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
      <div class="relative max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-[#0F172A] px-6 py-4 text-white">
          <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#C28E3B] text-white">
              <Repeat class="h-5 w-5" />
            </div>
            <div>
              <div class="text-[11px] font-bold uppercase tracking-wider text-[#D4A14B]">
                Workshop → Sales Store Transfer
              </div>
              <h2 class="font-display text-lg font-bold">
                {{ localeStore.isRtl ? 'تحويل خامات إلى منتج جاهز ونقله للمبيعات' : 'Convert Raw Materials & Transfer to Sales' }}
              </h2>
            </div>
          </div>
          <button type="button" @click="emit('close')" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white">
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-5 p-6">
          <div v-if="localError" class="rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700 ring-1 ring-red-200">
            {{ localError }}
          </div>

          <!-- Finished Product Output -->
          <div class="rounded-xl border border-[#C28E3B]/30 bg-[#F8F6F2] p-4 space-y-3">
            <div class="text-xs font-bold uppercase tracking-wider text-[#A5752A]">
              {{ localeStore.isRtl ? 'المنتج النهائي المنقول لمعرض المبيعات' : 'Finished Product Output (Credited to Sales Store)' }}
            </div>
            <div class="grid gap-3 sm:grid-cols-12">
              <div class="sm:col-span-6">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Finished Product *</label>
                <select v-model="form.finished_product_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
                  <option v-for="fg in invStore.finishedGoods" :key="fg.id" :value="fg.id">
                    {{ fg.sku }} — {{ localeStore.pick(fg, 'name') }}
                  </option>
                </select>
              </div>
              <div class="sm:col-span-3">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Produced Qty *</label>
                <input v-model.number="form.finished_quantity" type="number" min="1" step="1" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold" />
              </div>
              <div class="sm:col-span-3">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Job Order *</label>
                <input v-model="form.job_order" type="text" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs" />
              </div>
            </div>
          </div>

          <!-- Raw Materials Consumed -->
          <div>
            <div class="flex items-center justify-between">
              <label class="text-xs font-bold uppercase tracking-wider text-slate-600">
                {{ localeStore.isRtl ? 'الخامات المستهلكة من مخزون الورشة' : 'Raw Materials Consumed from Workshop Stock' }}
              </label>
              <button
                type="button"
                @click="addRawRow"
                class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-200"
              >
                <Plus class="h-3.5 w-3.5" />
                <span>Add Raw Material</span>
              </button>
            </div>

            <div class="mt-2.5 space-y-2.5">
              <div
                v-for="(row, idx) in form.raw_materials"
                :key="idx"
                class="grid items-center gap-2.5 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-12"
              >
                <div class="sm:col-span-8">
                  <select v-model="row.product_id" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                    <option v-for="raw in rawMaterialsInWorkshop" :key="raw.product_id" :value="raw.product_id">
                      {{ raw.product.sku }} — {{ localeStore.pick(raw.product, 'name') }} (Avail: {{ raw.quantity }} {{ raw.product.unit }})
                    </option>
                  </select>
                </div>
                <div class="sm:col-span-3">
                  <input v-model.number="row.quantity" type="number" step="0.01" min="0.01" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-semibold" />
                </div>
                <div class="sm:col-span-1 flex justify-end">
                  <button
                    type="button"
                    @click="removeRawRow(idx)"
                    :disabled="form.raw_materials.length === 1"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 disabled:opacity-30"
                  >
                    <Trash2 class="h-4 w-4" />
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Production Notes (Optional)</label>
            <input v-model="form.notes" type="text" placeholder="Quality inspected & powder-coated matte black" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm" />
          </div>

          <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
            <button type="button" @click="emit('close')" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
              {{ localeStore.isRtl ? 'إلغاء' : 'Cancel' }}
            </button>
            <button
              type="submit"
              :disabled="invStore.submitting || !rawMaterialsInWorkshop.length"
              class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50"
            >
              {{ invStore.submitting ? 'Transferring...' : localeStore.isRtl ? 'تحويل ونقل للمبيعات' : 'Convert & Transfer to Sales' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
