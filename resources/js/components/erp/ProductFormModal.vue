<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { X, PackagePlus, Save, Plus, Trash2 } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { useProductStore } from '@/stores/products'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  product: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close', 'saved'])

const localeStore = useLocaleStore()
const productStore = useProductStore()
const localError = ref('')

const isEdit = computed(() => Boolean(props.product?.id))

const form = reactive({
  sku: '',
  barcode: '',
  name_en: '',
  name_ar: '',
  category: '',
  brand: '',
  item_type: 'trading_item',
  unit: 'piece',
  purchase_price: 0,
  selling_price: '',
  tax_rate: 15,
  tax_category: 'S',
  is_purchasable: true,
  is_sellable: true,
  allowed_sections: ['construction', 'sales'],
  reorder_level: 10,
  image_url: '/images/materials-showroom.jpg',
  specRows: [],
  initial_stock: {
    construction_site: 0,
    workshop: 0,
    sales_store: 0,
    main_warehouse: 0,
  },
})

function resetForm(item = null) {
  localError.value = ''
  if (item) {
    form.sku = item.sku || ''
    form.barcode = item.barcode || ''
    form.name_en = item.name_en || ''
    form.name_ar = item.name_ar || ''
    form.category = item.category || ''
    form.brand = item.brand || ''
    form.item_type = item.item_type || 'trading_item'
    form.unit = item.unit || 'piece'
    form.purchase_price = Number(item.purchase_price || 0)
    form.selling_price = item.selling_price !== null ? Number(item.selling_price) : ''
    form.tax_rate = Number(item.tax_rate ?? 15)
    form.tax_category = item.tax_category || 'S'
    form.is_purchasable = Boolean(item.is_purchasable)
    form.is_sellable = Boolean(item.is_sellable)
    form.allowed_sections = [...(item.allowed_sections || [])]
    form.reorder_level = Number(item.reorder_level ?? 0)
    form.image_url = item.image_url || '/images/materials-showroom.jpg'
    form.specRows = Object.entries(item.specifications || {}).map(([k, v]) => ({
      key: k,
      value: String(v),
    }))
  } else {
    form.sku = ''
    form.barcode = ''
    form.name_en = ''
    form.name_ar = ''
    form.category = 'Cement & Concrete'
    form.brand = ''
    form.item_type = 'trading_item'
    form.unit = 'piece'
    form.purchase_price = 0
    form.selling_price = ''
    form.tax_rate = 15
    form.tax_category = 'S'
    form.is_purchasable = true
    form.is_sellable = true
    form.allowed_sections = ['construction', 'sales']
    form.reorder_level = 10
    form.image_url = '/images/materials-showroom.jpg'
    form.specRows = []
    form.initial_stock = {
      construction_site: 0,
      workshop: 0,
      sales_store: 0,
      main_warehouse: 0,
    }
  }
}

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      resetForm(props.product)
    }
  },
)

function addSpecRow() {
  form.specRows.push({ key: '', value: '' })
}

function removeSpecRow(idx) {
  form.specRows.splice(idx, 1)
}

function toggleSection(sec) {
  const idx = form.allowed_sections.indexOf(sec)
  if (idx >= 0) {
    form.allowed_sections.splice(idx, 1)
  } else {
    form.allowed_sections.push(sec)
  }
}

async function handleSubmit() {
  localError.value = ''

  if (!form.allowed_sections.length) {
    localError.value = localeStore.isRtl
      ? 'اختر قسماً واحداً مسموحاً على الأقل.'
      : 'Select at least one allowed section.'
    return
  }

  if (form.is_sellable && (form.selling_price === '' || Number(form.selling_price) < 0)) {
    localError.value = localeStore.isRtl
      ? 'سعر البيع مطلوب عندما يكون الصنف متاحاً للبيع.'
      : 'Selling price is required when "Sellable" is enabled.'
    return
  }

  const specifications = {}
  for (const row of form.specRows) {
    const k = row.key.trim()
    if (k) {
      specifications[k] = row.value.trim()
    }
  }

  const payload = {
    sku: form.sku.trim(),
    barcode: form.barcode.trim() || null,
    name_en: form.name_en.trim(),
    name_ar: form.name_ar.trim(),
    category: form.category.trim(),
    brand: form.brand.trim() || null,
    item_type: form.item_type,
    unit: form.unit.trim(),
    purchase_price: Number(form.purchase_price),
    selling_price: form.is_sellable && form.selling_price !== '' ? Number(form.selling_price) : null,
    tax_rate: Number(form.tax_rate || 15),
    tax_category: form.tax_category.trim() || 'S',
    is_purchasable: Boolean(form.is_purchasable),
    is_sellable: Boolean(form.is_sellable),
    allowed_sections: [...form.allowed_sections],
    reorder_level: Number(form.reorder_level || 0),
    specifications,
    image_url: form.image_url.trim() || null,
  }

  if (!isEdit.value) {
    payload.initial_stock = {
      construction_site: Number(form.initial_stock.construction_site || 0),
      workshop: Number(form.initial_stock.workshop || 0),
      sales_store: Number(form.initial_stock.sales_store || 0),
      main_warehouse: Number(form.initial_stock.main_warehouse || 0),
    }
  }

  try {
    const res = isEdit.value
      ? await productStore.updateProduct(props.product.id, payload)
      : await productStore.createProduct(payload)
    emit('saved', res.message)
    emit('close')
  } catch (err) {
    localError.value = productStore.error || err.response?.data?.message || 'Failed to save inventory item.'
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
        <!-- Header -->
        <div class="flex items-center justify-between border-b border-slate-100 bg-[#0F172A] px-6 py-4 text-white">
          <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#C28E3B] text-white">
              <PackagePlus class="h-5 w-5" />
            </div>
            <div>
              <div class="text-[11px] font-bold uppercase tracking-wider text-[#D4A14B]">
                {{ isEdit ? `Editing ${product?.sku}` : 'New Catalog SKU' }}
              </div>
              <h2 class="font-display text-lg font-bold">
                {{
                  isEdit
                    ? localeStore.isRtl ? 'تعديل بيانات الصنف' : 'Edit Inventory Item'
                    : localeStore.isRtl ? 'إضافة صنف جديد للمخزون' : 'Create Inventory Item'
                }}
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

          <!-- Identification -->
          <div class="grid gap-4 sm:grid-cols-3">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">SKU *</label>
              <input v-model="form.sku" type="text" required placeholder="CON-CEM-002" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm uppercase" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Barcode</label>
              <input v-model="form.barcode" type="text" placeholder="6281001000099" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Unit of Measure *</label>
              <input v-model="form.unit" type="text" required placeholder="bag, piece, ton, sqm" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
          </div>

          <!-- Bilingual Names -->
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Name (English) *</label>
              <input v-model="form.name_en" type="text" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Name (Arabic) *</label>
              <input v-model="form.name_ar" type="text" dir="rtl" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
          </div>

          <!-- Classification -->
          <div class="grid gap-4 sm:grid-cols-3">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Category *</label>
              <input v-model="form.category" type="text" required placeholder="Cement & Concrete" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Brand</label>
              <input v-model="form.brand" type="text" placeholder="Yanbu Cement" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Item Type *</label>
              <select v-model="form.item_type" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="raw_material">raw_material</option>
                <option value="consumable">consumable</option>
                <option value="trading_item">trading_item</option>
                <option value="finished_good">finished_good</option>
              </select>
            </div>
          </div>

          <!-- Pricing, VAT & Reorder -->
          <div class="grid gap-4 sm:grid-cols-4">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Purchase Price (SAR) *</label>
              <input v-model.number="form.purchase_price" type="number" step="0.01" min="0" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Selling Price (SAR)</label>
              <input
                v-model="form.selling_price"
                type="number"
                step="0.01"
                min="0"
                :required="form.is_sellable"
                :disabled="!form.is_sellable"
                placeholder="Excl. VAT"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold disabled:bg-slate-100"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">VAT Rate (%)</label>
              <input v-model.number="form.tax_rate" type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Reorder Level *</label>
              <input v-model.number="form.reorder_level" type="number" min="0" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold" />
            </div>
          </div>

          <!-- Flags & Allowed Sections -->
          <div class="grid gap-4 rounded-xl border border-slate-200 bg-[#F8F6F2] p-4 sm:grid-cols-2">
            <div>
              <div class="text-xs font-bold uppercase tracking-wider text-slate-600">Capabilities</div>
              <div class="mt-2.5 flex flex-wrap gap-4 text-xs font-semibold text-slate-800">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                  <input v-model="form.is_purchasable" type="checkbox" class="rounded border-slate-300 text-[#C28E3B]" />
                  <span>Purchasable (POs)</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                  <input v-model="form.is_sellable" type="checkbox" class="rounded border-slate-300 text-[#C28E3B]" />
                  <span>Sellable (POS & Public Catalog)</span>
                </label>
              </div>
            </div>

            <div>
              <div class="text-xs font-bold uppercase tracking-wider text-slate-600">Allowed Sections *</div>
              <div class="mt-2.5 flex flex-wrap gap-3 text-xs font-semibold text-slate-800">
                <label
                  v-for="sec in ['construction', 'workshop', 'sales']"
                  :key="sec"
                  class="inline-flex items-center gap-1.5 cursor-pointer"
                >
                  <input
                    type="checkbox"
                    :checked="form.allowed_sections.includes(sec)"
                    @change="toggleSection(sec)"
                    class="rounded border-slate-300 text-[#C28E3B]"
                  />
                  <span class="capitalize">{{ sec }}</span>
                </label>
              </div>
            </div>
          </div>

          <!-- Opening Stock (Create Mode Only) -->
          <div v-if="!isEdit" class="rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-600">
              Opening Stock Balances (Optional)
            </div>
            <div class="mt-3 grid gap-3 sm:grid-cols-4">
              <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">construction_site</label>
                <input v-model.number="form.initial_stock.construction_site" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold" />
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">workshop</label>
                <input v-model.number="form.initial_stock.workshop" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold" />
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">sales_store</label>
                <input v-model.number="form.initial_stock.sales_store" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold" />
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">main_warehouse</label>
                <input v-model.number="form.initial_stock.main_warehouse" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold" />
              </div>
            </div>
          </div>

          <!-- Technical Specifications -->
          <div>
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Specifications (Optional)</span>
              <button type="button" @click="addSpecRow" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                <Plus class="h-3.5 w-3.5" />
                <span>Add Spec</span>
              </button>
            </div>
            <div v-if="form.specRows.length" class="mt-2.5 space-y-2">
              <div v-for="(row, idx) in form.specRows" :key="idx" class="grid grid-cols-12 gap-2">
                <input v-model="row.key" type="text" placeholder="e.g. weight_kg" class="col-span-5 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs" />
                <input v-model="row.value" type="text" placeholder="e.g. 50" class="col-span-6 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs" />
                <button type="button" @click="removeSpecRow(idx)" class="col-span-1 flex items-center justify-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600">
                  <Trash2 class="h-4 w-4" />
                </button>
              </div>
            </div>
          </div>

          <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
            <button type="button" @click="emit('close')" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
              {{ localeStore.isRtl ? 'إلغاء' : 'Cancel' }}
            </button>
            <button type="submit" :disabled="productStore.submitting" class="inline-flex items-center gap-2 rounded-xl bg-[#C28E3B] px-5 py-2 text-sm font-bold text-white shadow-sm hover:bg-[#A5752A] disabled:opacity-50">
              <Save class="h-4 w-4" />
              <span>
                {{
                  productStore.submitting
                    ? 'Saving...'
                    : isEdit
                      ? localeStore.isRtl ? 'حفظ التعديلات' : 'Update Item'
                      : localeStore.isRtl ? 'إنشاء الصنف' : 'Create Item'
                }}
              </span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
