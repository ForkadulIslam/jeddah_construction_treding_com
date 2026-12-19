<script setup>
import { ref, watch } from 'vue'
import { X, CheckCircle2, XCircle, PackageCheck, UserCheck, Building2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { usePurchaseOrderStore } from '@/stores/purchaseOrders'
import PoStatusBadge from '@/components/erp/PoStatusBadge.vue'

const props = defineProps({
  order: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close', 'updated'])

const authStore = useAuthStore()
const localeStore = useLocaleStore()
const poStore = usePurchaseOrderStore()

const adminRemarks = ref('')
const actionError = ref('')

watch(
  () => props.order,
  (po) => {
    adminRemarks.value = po?.admin_remarks || ''
    actionError.value = ''
  },
)

async function handleReview(status) {
  actionError.value = ''

  if (status === 'cancelled' && adminRemarks.value.trim().length < 3) {
    actionError.value = localeStore.isRtl
      ? 'ملاحظات الإدارة مطلوبة عند رفض أو إلغاء أمر الشراء.'
      : 'Admin remarks explaining the rejection are required when cancelling a Purchase Order.'
    return
  }

  try {
    const res = await poStore.reviewOrder(props.order.id, {
      status,
      admin_remarks: adminRemarks.value.trim() || null,
    })
    emit('updated', res.message)
    emit('close')
  } catch (err) {
    actionError.value = poStore.error || err.response?.data?.message || 'Unable to update Purchase Order.'
  }
}

async function handleReceive() {
  actionError.value = ''
  try {
    const res = await poStore.receiveOrder(props.order.id)
    emit('updated', res.message)
    emit('close')
  } catch (err) {
    actionError.value = poStore.error || err.response?.data?.message || 'Unable to process GRN.'
  }
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="order"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4 backdrop-blur-xs"
      @click.self="emit('close')"
    >
      <div class="relative max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 bg-[#0F172A] px-6 py-4 text-white">
          <div>
            <div class="flex items-center gap-2.5">
              <span class="font-mono text-sm font-bold text-[#D4A14B]">{{ order.po_number }}</span>
              <PoStatusBadge :status="order.status" />
            </div>
            <h2 class="mt-1 font-display text-lg font-bold">{{ order.supplier_name }}</h2>
          </div>
          <button
            type="button"
            @click="emit('close')"
            class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <div class="space-y-5 p-6">
          <!-- Meta Grid -->
          <div class="grid gap-3 rounded-xl bg-[#F8F6F2] p-4 text-xs sm:grid-cols-3">
            <div>
              <div class="text-slate-500">{{ localeStore.isRtl ? 'القسم الطالب' : 'Requesting Section' }}</div>
              <div class="mt-1 font-bold uppercase text-slate-900">{{ order.section }}</div>
            </div>
            <div>
              <div class="text-slate-500">{{ localeStore.isRtl ? 'المرجع / المشروع' : 'Project / Reference' }}</div>
              <div class="mt-1 font-semibold text-slate-900">
                <span v-if="order.project" class="inline-flex items-center gap-1">
                  <Building2 class="h-3.5 w-3.5 text-[#C28E3B]" />
                  {{ localeStore.pick(order.project, 'name') }}
                </span>
                <span v-else>{{ order.job_reference || '—' }}</span>
              </div>
            </div>
            <div>
              <div class="text-slate-500">{{ localeStore.isRtl ? 'منشئ الطلب' : 'Requested By' }}</div>
              <div class="mt-1 font-semibold text-slate-900">{{ order.creator?.name }}</div>
            </div>
          </div>

          <div v-if="order.notes" class="rounded-xl border border-slate-200 p-3.5 text-xs text-slate-700">
            <span class="font-bold text-slate-900">{{ localeStore.isRtl ? 'ملاحظات القسم:' : 'Section Notes:' }}</span>
            {{ order.notes }}
          </div>

          <!-- Items Table -->
          <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
              <thead class="bg-slate-50 text-slate-500">
                <tr>
                  <th class="px-4 py-2.5 text-start font-semibold">SKU / Item</th>
                  <th class="px-4 py-2.5 text-end font-semibold">Qty</th>
                  <th class="px-4 py-2.5 text-end font-semibold">Unit Price (SAR)</th>
                  <th class="px-4 py-2.5 text-end font-semibold">Line Total (SAR)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 bg-white">
                <tr v-for="item in order.items" :key="item.id">
                  <td class="px-4 py-3">
                    <div class="font-semibold text-slate-900">{{ localeStore.pick(item.product, 'name') }}</div>
                    <div class="font-mono text-[11px] text-slate-500">{{ item.product?.sku }}</div>
                  </td>
                  <td class="px-4 py-3 text-end font-semibold text-slate-800">
                    {{ Number(item.quantity) }} {{ item.product?.unit }}
                  </td>
                  <td class="px-4 py-3 text-end text-slate-600">
                    {{ localeStore.formatSar(item.unit_price) }}
                  </td>
                  <td class="px-4 py-3 text-end font-bold text-slate-900">
                    {{ localeStore.formatSar(item.total_price) }}
                  </td>
                </tr>
              </tbody>
              <tfoot class="bg-[#F8F6F2]">
                <tr>
                  <td colspan="3" class="px-4 py-3 text-end font-bold text-slate-700">
                    {{ localeStore.isRtl ? 'الإجمالي الكلي' : 'Total Amount' }}
                  </td>
                  <td class="px-4 py-3 text-end font-display text-base font-bold text-slate-900">
                    {{ localeStore.formatSar(order.total_amount) }} SAR
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>

          <!-- Existing Review Info -->
          <div
            v-if="order.reviewer || order.admin_remarks"
            class="rounded-xl border p-4 text-xs"
            :class="order.status === 'cancelled' ? 'border-red-200 bg-red-50/70' : 'border-emerald-200 bg-emerald-50/60'"
          >
            <div class="flex items-center gap-1.5 font-bold text-slate-900">
              <UserCheck class="h-4 w-4 text-[#C28E3B]" />
              <span>{{ localeStore.isRtl ? 'مراجعة الإدارة:' : 'Admin Review:' }}</span>
              <span v-if="order.reviewer">{{ order.reviewer.name }}</span>
            </div>
            <p v-if="order.admin_remarks" class="mt-1.5 text-slate-700">{{ order.admin_remarks }}</p>
          </div>

          <!-- Admin Actions -->
          <div v-if="authStore.section === 'admin_office' && (order.status === 'pending_approval' || order.status === 'approved')" class="border-t border-slate-200 pt-4 space-y-4">
            <div v-if="actionError" class="rounded-xl bg-red-50 p-3 text-xs font-semibold text-red-700 ring-1 ring-red-200">
              {{ actionError }}
            </div>

            <div v-if="order.status === 'pending_approval'" class="space-y-3">
              <label class="block text-xs font-semibold text-slate-700">
                {{
                  localeStore.isRtl
                    ? 'ملاحظات الإدارة (مطلوبة عند الرفض/الإلغاء)'
                    : 'Admin Remarks (Required if Cancelling / Rejecting)'
                }}
              </label>
              <textarea
                v-model="adminRemarks"
                rows="2"
                placeholder="Add approval instructions or reason for rejection..."
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#C28E3B] focus:outline-none"
              ></textarea>

              <div class="flex flex-wrap items-center justify-end gap-3">
                <button
                  type="button"
                  :disabled="poStore.submitting"
                  @click="handleReview('cancelled')"
                  class="inline-flex items-center gap-1.5 rounded-xl border border-red-300 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-700 transition hover:bg-red-600 hover:text-white disabled:opacity-50"
                >
                  <XCircle class="h-4 w-4" />
                  <span>{{ localeStore.isRtl ? 'رفض / إلغاء الطلب' : 'Cancel / Reject PO' }}</span>
                </button>
                <button
                  type="button"
                  :disabled="poStore.submitting"
                  @click="handleReview('approved')"
                  class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-50"
                >
                  <CheckCircle2 class="h-4 w-4" />
                  <span>{{ localeStore.isRtl ? 'اعتماد أمر الشراء' : 'Approve PO' }}</span>
                </button>
              </div>
            </div>

            <div v-else-if="order.status === 'approved'" class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-sky-50 p-4 ring-1 ring-sky-200">
              <div class="text-xs text-sky-900">
                <div class="font-bold">{{ localeStore.isRtl ? 'جاهز لاستلام البضائع (GRN)' : 'Ready for Goods Received Note (GRN)' }}</div>
                <div class="mt-0.5 text-sky-700">
                  {{
                    localeStore.isRtl
                      ? 'عند تأكيد الاستلام، سيتم زيادة مخزون القسم وتسجيل حركة المخزون تلقائياً.'
                      : 'Confirming delivery will increment inventory stock for this section and record stock movements.'
                  }}
                </div>
              </div>
              <button
                type="button"
                :disabled="poStore.submitting"
                @click="handleReceive"
                class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#C28E3B] disabled:opacity-50"
              >
                <PackageCheck class="h-4 w-4" />
                <span>{{ localeStore.isRtl ? 'تأكيد استلام البضاعة (GRN)' : 'Mark as Received (GRN)' }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
