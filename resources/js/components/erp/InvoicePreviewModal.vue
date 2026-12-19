<script setup>
import { computed } from 'vue'
import { X, Printer, QrCode, ShieldCheck, CheckCircle2 } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'

const props = defineProps({
  invoice: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close'])
const localeStore = useLocaleStore()
const company = window.__COMPANY_CONFIG__ || {}

const decodedQr = computed(() => {
  if (!props.invoice?.zatca_qr_payload) return null
  try {
    return JSON.parse(atob(props.invoice.zatca_qr_payload))
  } catch {
    return null
  }
})

function printInvoice() {
  window.print()
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="invoice"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4 backdrop-blur-xs print:bg-white print:p-0"
      @click.self="emit('close')"
    >
      <div class="relative max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl print:max-h-none print:shadow-none">
        <!-- Modal Header -->
        <div class="flex items-center justify-between border-b border-slate-100 bg-[#0F172A] px-6 py-4 text-white print:hidden">
          <div class="flex items-center gap-2.5">
            <ShieldCheck class="h-5 w-5 text-emerald-400" />
            <div>
              <div class="text-[11px] font-bold uppercase tracking-wider text-[#D4A14B]">
                {{ invoice.invoice_type === 'standard_b2b' ? 'Standard B2B Tax Invoice' : 'Simplified B2C Tax Invoice' }}
              </div>
              <h2 class="font-display text-lg font-bold">{{ invoice.invoice_number }}</h2>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              @click="printInvoice"
              class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/20"
            >
              <Printer class="h-4 w-4" />
              <span>{{ localeStore.isRtl ? 'طباعة' : 'Print' }}</span>
            </button>
            <button
              type="button"
              @click="emit('close')"
              class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white"
            >
              <X class="h-5 w-5" />
            </button>
          </div>
        </div>

        <!-- Printable Invoice Sheet -->
        <div class="space-y-6 p-6 sm:p-8">
          <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
              <div class="font-display text-2xl font-bold text-slate-900">
                {{ localeStore.isRtl ? company.name_ar || 'شركة DEMO للمقاولات والتجارة' : company.name_en || 'DEMO Construction & Trading Co.' }}
              </div>
              <div class="mt-1 text-xs text-slate-500">
                {{ localeStore.isRtl ? company.address_ar : company.address_en }}
              </div>
              <div class="mt-1.5 flex flex-wrap gap-3 text-xs font-mono text-slate-600">
                <span>VAT: {{ company.vat_number || '310123456700003' }}</span>
                <span>CR: {{ company.cr_number || '4030482910' }}</span>
              </div>
            </div>

            <div class="text-end">
              <span
                class="inline-flex rounded-full px-3 py-1 text-xs font-bold"
                :class="
                  invoice.invoice_type === 'standard_b2b'
                    ? 'bg-sky-50 text-sky-800 ring-1 ring-sky-200'
                    : 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200'
                "
              >
                {{
                  invoice.invoice_type === 'standard_b2b'
                    ? localeStore.isRtl ? 'فاتورة ضريبية (B2B)' : 'Standard Tax Invoice (B2B)'
                    : localeStore.isRtl ? 'فاتورة ضريبية مبسطة (B2C)' : 'Simplified Tax Invoice (B2C)'
                }}
              </span>
              <div class="mt-2 font-mono text-sm font-bold text-slate-900">{{ invoice.invoice_number }}</div>
              <div class="text-xs text-slate-500">{{ new Date(invoice.created_at).toLocaleString() }}</div>
            </div>
          </div>

          <!-- Customer Info -->
          <div class="grid gap-4 rounded-xl bg-[#F8F6F2] p-4 text-xs sm:grid-cols-3">
            <div>
              <div class="text-slate-500">{{ localeStore.isRtl ? 'العميل' : 'Customer' }}</div>
              <div class="mt-1 font-bold text-slate-900">{{ invoice.customer_name }}</div>
            </div>
            <div>
              <div class="text-slate-500">{{ localeStore.isRtl ? 'الرقم الضريبي للعميل' : 'Customer VAT #' }}</div>
              <div class="mt-1 font-mono font-semibold text-slate-900">
                {{ invoice.customer_vat_number || 'N/A (Walk-in B2C)' }}
              </div>
            </div>
            <div>
              <div class="text-slate-500">{{ localeStore.isRtl ? 'فئة الضريبة' : 'Tax Category' }}</div>
              <div class="mt-1 font-semibold text-slate-900">{{ invoice.tax_category || 'S' }} (Standard 15% VAT)</div>
            </div>
          </div>

          <!-- Items Table -->
          <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
              <thead class="bg-slate-50 text-slate-500">
                <tr>
                  <th class="px-4 py-2.5 text-start font-semibold">Item</th>
                  <th class="px-4 py-2.5 text-end font-semibold">Qty</th>
                  <th class="px-4 py-2.5 text-end font-semibold">Unit Price</th>
                  <th class="px-4 py-2.5 text-end font-semibold">VAT (15%)</th>
                  <th class="px-4 py-2.5 text-end font-semibold">Line Total (SAR)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="item in invoice.items" :key="item.id">
                  <td class="px-4 py-3">
                    <div class="font-semibold text-slate-900">{{ localeStore.pick(item.product, 'name') }}</div>
                    <div class="font-mono text-[11px] text-slate-500">{{ item.product?.sku }}</div>
                  </td>
                  <td class="px-4 py-3 text-end font-semibold text-slate-800">
                    {{ Number(item.quantity) }} {{ item.product?.unit }}
                  </td>
                  <td class="px-4 py-3 text-end text-slate-600">{{ localeStore.formatSar(item.unit_price) }}</td>
                  <td class="px-4 py-3 text-end text-slate-600">{{ localeStore.formatSar(item.vat_amount) }}</td>
                  <td class="px-4 py-3 text-end font-bold text-slate-900">{{ localeStore.formatSar(item.line_total) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Totals + ZATCA Metadata -->
          <div class="grid gap-6 sm:grid-cols-12">
            <!-- ZATCA Verification Box -->
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 sm:col-span-7">
              <div class="flex items-center gap-2 text-xs font-bold text-emerald-800">
                <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                <span>ZATCA Phase 1 & 2 Integration Hook</span>
                <span class="rounded-full bg-emerald-600 px-2 py-0.5 font-mono text-[10px] text-white">
                  {{ invoice.zatca_status }}
                </span>
              </div>

              <div class="mt-3 flex items-start gap-3">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl border border-emerald-200 bg-white text-slate-800">
                  <QrCode class="h-11 w-11" />
                </div>
                <div class="min-w-0 space-y-1 text-[11px] text-slate-600">
                  <div class="truncate">
                    <span class="font-semibold text-slate-800">UUID:</span>
                    <span class="font-mono">{{ invoice.zatca_uuid || '—' }}</span>
                  </div>
                  <div class="truncate">
                    <span class="font-semibold text-slate-800">Hash:</span>
                    <span class="font-mono">{{ invoice.zatca_hash || '—' }}</span>
                  </div>
                  <div v-if="decodedQr" class="text-[10px] text-emerald-800">
                    QR Timestamp: {{ decodedQr.timestamp }}
                  </div>
                </div>
              </div>
            </div>

            <!-- Totals Box -->
            <div class="rounded-2xl border border-slate-200 bg-[#F8F6F2] p-4 space-y-2 text-sm sm:col-span-5">
              <div class="flex justify-between text-slate-600">
                <span>{{ localeStore.isRtl ? 'المجموع الفرعي' : 'Subtotal (Excl. VAT)' }}</span>
                <span class="font-semibold">{{ localeStore.formatSar(invoice.subtotal) }} SAR</span>
              </div>
              <div class="flex justify-between text-slate-600">
                <span>{{ localeStore.isRtl ? 'ضريبة القيمة المضافة 15%' : 'VAT (15%)' }}</span>
                <span class="font-semibold">{{ localeStore.formatSar(invoice.vat_amount) }} SAR</span>
              </div>
              <div class="flex justify-between border-t border-slate-300 pt-2 font-display text-lg font-bold text-slate-900">
                <span>{{ localeStore.isRtl ? 'الإجمالي المستحق' : 'Grand Total' }}</span>
                <span class="text-[#A5752A]">{{ localeStore.formatSar(invoice.total_amount) }} SAR</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
