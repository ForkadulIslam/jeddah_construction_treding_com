<script setup>
import { reactive, ref, watch } from 'vue'
import { X, SlidersHorizontal } from 'lucide-vue-next'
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

const form = reactive({
  product_id: '',
  section: 'main_warehouse',
  type: 'in',
  quantity: 10,
  notes: '',
})

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      localError.value = ''
      form.product_id = invStore.allProducts[0]?.id || ''
      form.section = 'main_warehouse'
      form.type = 'in'
      form.quantity = 10
      form.notes = ''
    }
  },
)

async function handleSubmit() {
  localError.value = ''
  try {
    const res = await invStore.adjustInventory({
      product_id: Number(form.product_id),
      section: form.section,
      type: form.type,
      quantity: Number(form.quantity),
      notes: form.notes.trim(),
    })
    emit('completed', res.message)
    emit('close')
  } catch (err) {
    localError.value = invStore.error || err.response?.data?.message || 'Unable to adjust inventory.'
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
              <SlidersHorizontal class="h-5 w-5" />
            </div>
            <div>
              <div class="text-[11px] font-bold uppercase tracking-wider text-[#D4A14B]">
                Admin Office • Stock Control
              </div>
              <h2 class="font-display text-lg font-bold">
                {{ localeStore.isRtl ? 'تعديل رصيد المخزون' : 'Manual Inventory Adjustment' }}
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
            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Product *</label>
            <select v-model="form.product_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
              <option v-for="prod in invStore.allProducts" :key="prod.id" :value="prod.id">
                {{ prod.sku }} — {{ localeStore.pick(prod, 'name') }} ({{ prod.unit }})
              </option>
            </select>
          </div>

          <div class="grid gap-4 sm:grid-cols-3">
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">Warehouse *</label>
              <select v-model="form.section" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-semibold">
                <option value="main_warehouse">main_warehouse</option>
                <option value="construction_site">construction_site</option>
                <option value="workshop">workshop</option>
                <option value="sales_store">sales_store</option>
              </select>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">Action Type *</label>
              <select v-model="form.type" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-semibold">
                <option value="in">Stock In (+)</option>
                <option value="out">Stock Out (-)</option>
                <option value="adjustment">Set Exact Count</option>
              </select>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">Quantity *</label>
              <input v-model.number="form.quantity" type="number" step="0.01" min="0.01" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-bold" />
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Audit Reason / Remarks *</label>
            <textarea
              v-model="form.notes"
              rows="2"
              required
              placeholder="Physical count reconciliation or warehouse allocation..."
              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"
            ></textarea>
          </div>

          <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
            <button type="button" @click="emit('close')" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
              Cancel
            </button>
            <button type="submit" :disabled="invStore.submitting" class="rounded-xl bg-slate-900 px-5 py-2 text-sm font-bold text-white hover:bg-[#C28E3B] disabled:opacity-50">
              {{ invStore.submitting ? 'Saving...' : 'Apply Adjustment' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
