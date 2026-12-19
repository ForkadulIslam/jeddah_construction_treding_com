<script setup>
import { computed, onMounted, ref } from 'vue'
import {
  BarChart3,
  TrendingUp,
  TrendingDown,
  Boxes,
  AlertTriangle,
  Building2,
  ClipboardList,
  RefreshCw,
  Printer,
  ArrowUpRight,
} from 'lucide-vue-next'
import api from '@/services/api'
import { useLocaleStore } from '@/stores/locale'

const localeStore = useLocaleStore()
const loading = ref(true)
const report = ref(null)
const error = ref('')

async function loadReports() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/reports/admin')
    if (data.success) {
      report.value = data.data
    }
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to load executive reports.'
  } finally {
    loading.value = false
  }
}

onMounted(loadReports)

const salesVsPoMax = computed(() => {
  if (!report.value) return 1
  const s = report.value.sales_vs_purchasing
  return Math.max(1, s.sales_revenue_incl_vat_sar, s.approved_po_spend_sar, s.pending_po_exposure_sar)
})

function barWidth(value, maxVal) {
  const pct = Math.min(100, Math.round((Number(value || 0) / Math.max(1, maxVal)) * 100))
  return `${Math.max(pct, value > 0 ? 4 : 0)}%`
}

function printReport() {
  window.print()
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-sky-100 px-3 py-1 text-xs font-bold text-sky-800">
          <BarChart3 class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'التقارير التنفيذية والمالية' : 'Executive Operations & Financial Analytics' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'لوحة تقارير الإدارة المركزية' : 'Admin Reports Dashboard' }}
        </h1>
      </div>

      <div class="flex items-center gap-2.5 print:hidden">
        <button
          type="button"
          @click="loadReports"
          :disabled="loading"
          class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
        >
          <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': loading }" />
          <span>{{ localeStore.isRtl ? 'تحديث' : 'Refresh' }}</span>
        </button>
        <button
          type="button"
          @click="printReport"
          class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-[#C28E3B]"
        >
          <Printer class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'طباعة التقرير' : 'Print Report' }}</span>
        </button>
      </div>
    </div>

    <div v-if="error" class="rounded-xl bg-red-50 p-4 text-xs font-semibold text-red-700 ring-1 ring-red-200">
      {{ error }}
    </div>

    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div v-for="n in 4" :key="n" class="h-28 animate-pulse rounded-2xl bg-slate-200"></div>
    </div>

    <template v-else-if="report">
      <!-- Top Executive KPIs -->
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
          <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>{{ localeStore.isRtl ? 'إجمالي المبيعات (شامل الضريبة)' : 'Total Sales Revenue' }}</span>
            <TrendingUp class="h-4 w-4 text-emerald-600" />
          </div>
          <div class="mt-2 font-display text-2xl font-bold text-emerald-700">
            {{ localeStore.formatSar(report.sales_vs_purchasing.sales_revenue_incl_vat_sar) }}
            <span class="text-xs font-semibold text-slate-500">SAR</span>
          </div>
          <div class="mt-1 text-[11px] text-slate-500">
            15% VAT Collected: {{ localeStore.formatSar(report.sales_vs_purchasing.sales_vat_collected_sar) }} SAR
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
          <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>{{ localeStore.isRtl ? 'إنفاق المشتريات المعتمدة' : 'Approved PO Spend' }}</span>
            <TrendingDown class="h-4 w-4 text-[#C28E3B]" />
          </div>
          <div class="mt-2 font-display text-2xl font-bold text-slate-900">
            {{ localeStore.formatSar(report.sales_vs_purchasing.approved_po_spend_sar) }}
            <span class="text-xs font-semibold text-slate-500">SAR</span>
          </div>
          <div class="mt-1 text-[11px] text-amber-700">
            Pending Exposure: {{ localeStore.formatSar(report.sales_vs_purchasing.pending_po_exposure_sar) }} SAR
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
          <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>{{ localeStore.isRtl ? 'قيمة المخزون الحالية' : 'Inventory Cost Valuation' }}</span>
            <Boxes class="h-4 w-4 text-sky-600" />
          </div>
          <div class="mt-2 font-display text-2xl font-bold text-slate-900">
            {{ localeStore.formatSar(report.inventory_valuation.total_valuation_sar) }}
            <span class="text-xs font-semibold text-slate-500">SAR</span>
          </div>
          <div class="mt-1 text-[11px] text-slate-500">
            {{ Number(report.inventory_valuation.total_units).toLocaleString() }} total units across 4 warehouses
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
          <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>{{ localeStore.isRtl ? 'تنبيهات انخفاض المخزون' : 'Low-Stock Alerts' }}</span>
            <AlertTriangle class="h-4 w-4 text-red-500" />
          </div>
          <div
            class="mt-2 font-display text-3xl font-bold"
            :class="report.inventory_valuation.low_stock_count > 0 ? 'text-red-600' : 'text-emerald-700'"
          >
            {{ report.inventory_valuation.low_stock_count }}
          </div>
          <div class="mt-1 text-[11px] text-slate-500">Items at or below reorder threshold</div>
        </div>
      </div>

      <!-- Sales vs Purchasing + B2C/B2B Summary -->
      <div class="grid gap-6 lg:grid-cols-12">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-7">
          <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-slate-900">
              {{ localeStore.isRtl ? 'ملخص المبيعات مقابل المشتريات' : 'Sales vs. Purchasing Summary' }}
            </h2>
            <span
              class="rounded-full px-3 py-1 text-xs font-bold"
              :class="
                report.sales_vs_purchasing.net_position_sar >= 0
                  ? 'bg-emerald-50 text-emerald-700'
                  : 'bg-amber-50 text-amber-800'
              "
            >
              Net Delta: {{ localeStore.formatSar(report.sales_vs_purchasing.net_position_sar) }} SAR
            </span>
          </div>

          <div class="mt-6 space-y-5">
            <div>
              <div class="flex justify-between text-xs font-semibold mb-1.5">
                <span class="text-slate-700">Sales Revenue (Incl. 15% VAT) — {{ report.sales_vs_purchasing.invoice_count }} Invoices</span>
                <span class="font-bold text-emerald-700">{{ localeStore.formatSar(report.sales_vs_purchasing.sales_revenue_incl_vat_sar) }} SAR</span>
              </div>
              <div class="h-3.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div
                  class="h-full rounded-full bg-emerald-600 transition-all duration-500"
                  :style="{ width: barWidth(report.sales_vs_purchasing.sales_revenue_incl_vat_sar, salesVsPoMax) }"
                ></div>
              </div>
            </div>

            <div>
              <div class="flex justify-between text-xs font-semibold mb-1.5">
                <span class="text-slate-700">Approved & Received PO Spend</span>
                <span class="font-bold text-slate-900">{{ localeStore.formatSar(report.sales_vs_purchasing.approved_po_spend_sar) }} SAR</span>
              </div>
              <div class="h-3.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div
                  class="h-full rounded-full bg-[#0F172A] transition-all duration-500"
                  :style="{ width: barWidth(report.sales_vs_purchasing.approved_po_spend_sar, salesVsPoMax) }"
                ></div>
              </div>
            </div>

            <div>
              <div class="flex justify-between text-xs font-semibold mb-1.5">
                <span class="text-slate-700">Pending PO Approval Pipeline</span>
                <span class="font-bold text-[#A5752A]">{{ localeStore.formatSar(report.sales_vs_purchasing.pending_po_exposure_sar) }} SAR</span>
              </div>
              <div class="h-3.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div
                  class="h-full rounded-full bg-[#C28E3B] transition-all duration-500"
                  :style="{ width: barWidth(report.sales_vs_purchasing.pending_po_exposure_sar, salesVsPoMax) }"
                ></div>
              </div>
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-5 flex flex-col justify-between">
          <div>
            <h2 class="font-display text-lg font-bold text-slate-900">
              {{ localeStore.isRtl ? 'تفصيل الفواتير الضريبية' : 'Sales Channel Breakdown' }}
            </h2>
            <p class="mt-1 text-xs text-slate-500">Simplified B2C Walk-In vs. Standard B2B VAT Customers</p>

            <div class="mt-5 grid grid-cols-2 gap-3">
              <div class="rounded-xl border border-slate-200 bg-[#F8F6F2] p-4">
                <div class="text-xs font-semibold text-slate-500">Simplified B2C</div>
                <div class="mt-1 font-display text-xl font-bold text-slate-900">
                  {{ localeStore.formatSar(report.sales_vs_purchasing.b2c.total_sar) }}
                </div>
                <div class="mt-0.5 text-[11px] text-slate-500">{{ report.sales_vs_purchasing.b2c.count }} invoices • SAR</div>
              </div>
              <div class="rounded-xl border border-slate-200 bg-[#F8F6F2] p-4">
                <div class="text-xs font-semibold text-slate-500">Standard B2B</div>
                <div class="mt-1 font-display text-xl font-bold text-slate-900">
                  {{ localeStore.formatSar(report.sales_vs_purchasing.b2b.total_sar) }}
                </div>
                <div class="mt-0.5 text-[11px] text-slate-500">{{ report.sales_vs_purchasing.b2b.count }} invoices • SAR</div>
              </div>
            </div>
          </div>

          <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
            <span class="text-slate-600">
              Net Sales (Excl. VAT): <strong>{{ localeStore.formatSar(report.sales_vs_purchasing.sales_net_excl_vat_sar) }} SAR</strong>
            </span>
            <RouterLink to="/erp/admin/invoices" class="inline-flex items-center gap-1 font-bold text-[#A5752A] hover:underline">
              <span>Invoices</span>
              <ArrowUpRight class="h-3.5 w-3.5" />
            </RouterLink>
          </div>
        </div>
      </div>

      <!-- PO Analytics Grouped by Section -->
      <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-2xs">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
          <div class="flex items-center gap-2">
            <ClipboardList class="h-5 w-5 text-[#C28E3B]" />
            <h2 class="font-display text-lg font-bold text-slate-900">
              {{ localeStore.isRtl ? 'تحليلات أوامر الشراء حسب القسم' : 'Purchase Order Analytics by Section' }}
            </h2>
          </div>
          <RouterLink to="/erp/admin/purchase-orders" class="text-xs font-bold text-[#A5752A] hover:underline print:hidden">
            Open Review Queue →
          </RouterLink>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-[#F8F6F2] uppercase text-slate-500">
              <tr>
                <th class="px-5 py-3 text-start font-semibold">Section</th>
                <th class="px-5 py-3 text-end font-semibold">Pending Approval</th>
                <th class="px-5 py-3 text-end font-semibold">Approved</th>
                <th class="px-5 py-3 text-end font-semibold">Received (GRN)</th>
                <th class="px-5 py-3 text-end font-semibold">Cancelled</th>
                <th class="px-5 py-3 text-end font-semibold">Total Volume (SAR)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="sec in report.po_analytics.by_section" :key="sec.section" class="hover:bg-slate-50/70">
                <td class="px-5 py-3.5 font-mono font-bold uppercase text-slate-900">{{ sec.section }}</td>
                <td class="px-5 py-3.5 text-end">
                  <div class="font-bold text-amber-700">{{ sec.statuses.pending_approval.count }} POs</div>
                  <div class="text-slate-500">{{ localeStore.formatSar(sec.statuses.pending_approval.total_sar) }} SAR</div>
                </td>
                <td class="px-5 py-3.5 text-end">
                  <div class="font-bold text-sky-700">{{ sec.statuses.approved.count }} POs</div>
                  <div class="text-slate-500">{{ localeStore.formatSar(sec.statuses.approved.total_sar) }} SAR</div>
                </td>
                <td class="px-5 py-3.5 text-end">
                  <div class="font-bold text-emerald-700">{{ sec.statuses.received.count }} POs</div>
                  <div class="text-slate-500">{{ localeStore.formatSar(sec.statuses.received.total_sar) }} SAR</div>
                </td>
                <td class="px-5 py-3.5 text-end">
                  <div class="font-bold text-red-600">{{ sec.statuses.cancelled.count }} POs</div>
                  <div class="text-slate-500">{{ localeStore.formatSar(sec.statuses.cancelled.total_sar) }} SAR</div>
                </td>
                <td class="px-5 py-3.5 text-end font-display text-sm font-bold text-slate-900">
                  {{ localeStore.formatSar(sec.total_sar) }}
                  <div class="text-[11px] font-normal text-slate-500">{{ sec.total_count }} total</div>
                </td>
              </tr>
            </tbody>
            <tfoot class="bg-slate-900 text-white font-semibold">
              <tr>
                <td class="px-5 py-3 uppercase">All Sections</td>
                <td class="px-5 py-3 text-end">
                  {{ report.po_analytics.overall.statuses.pending_approval.count }} ({{ localeStore.formatSar(report.po_analytics.overall.statuses.pending_approval.total_sar) }})
                </td>
                <td class="px-5 py-3 text-end">
                  {{ report.po_analytics.overall.statuses.approved.count }} ({{ localeStore.formatSar(report.po_analytics.overall.statuses.approved.total_sar) }})
                </td>
                <td class="px-5 py-3 text-end">
                  {{ report.po_analytics.overall.statuses.received.count }} ({{ localeStore.formatSar(report.po_analytics.overall.statuses.received.total_sar) }})
                </td>
                <td class="px-5 py-3 text-end">
                  {{ report.po_analytics.overall.statuses.cancelled.count }} ({{ localeStore.formatSar(report.po_analytics.overall.statuses.cancelled.total_sar) }})
                </td>
                <td class="px-5 py-3 text-end font-display text-sm text-[#D4A14B]">
                  {{ localeStore.formatSar(report.po_analytics.overall.total_sar) }} SAR
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- Project Material Cost Table -->
      <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-2xs">
        <div class="flex items-center gap-2 border-b border-slate-200 px-6 py-4">
          <Building2 class="h-5 w-5 text-[#C28E3B]" />
          <h2 class="font-display text-lg font-bold text-slate-900">
            {{ localeStore.isRtl ? 'تكلفة المواد المعتمدة حسب المشروع الإنشائي' : 'Project Material Cost (Approved PO Spend by Project)' }}
          </h2>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-[#F8F6F2] uppercase text-slate-500">
              <tr>
                <th class="px-5 py-3 text-start font-semibold">Project</th>
                <th class="px-5 py-3 text-start font-semibold">Status</th>
                <th class="px-5 py-3 text-end font-semibold">Budget (SAR)</th>
                <th class="px-5 py-3 text-end font-semibold">Approved PO Spend</th>
                <th class="px-5 py-3 text-end font-semibold">Pending POs</th>
                <th class="px-5 py-3 text-end font-semibold">Site Consumed Cost</th>
                <th class="px-5 py-3 text-end font-semibold">Budget %</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="proj in report.project_material_costs" :key="proj.project_id" class="hover:bg-slate-50/70">
                <td class="px-5 py-3.5">
                  <div class="font-semibold text-slate-900">{{ localeStore.pick(proj, 'name') }}</div>
                  <div class="text-[11px] text-slate-500">{{ proj.district }}</div>
                </td>
                <td class="px-5 py-3.5">
                  <span
                    class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase"
                    :class="proj.status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'"
                  >
                    {{ proj.status }}
                  </span>
                </td>
                <td class="px-5 py-3.5 text-end text-slate-700">{{ localeStore.formatSar(proj.budget_sar) }}</td>
                <td class="px-5 py-3.5 text-end font-bold text-slate-900">
                  {{ localeStore.formatSar(proj.approved_po_spend_sar) }}
                  <span class="block text-[10px] font-normal text-slate-500">{{ proj.approved_po_count }} PO(s)</span>
                </td>
                <td class="px-5 py-3.5 text-end text-amber-700 font-semibold">
                  {{ localeStore.formatSar(proj.pending_po_spend_sar) }}
                </td>
                <td class="px-5 py-3.5 text-end text-slate-700">{{ localeStore.formatSar(proj.consumed_material_cost_sar) }}</td>
                <td class="px-5 py-3.5 text-end font-mono font-bold text-slate-800">
                  {{ proj.budget_utilization_pct }}%
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Inventory Valuation + Low Stock Alerts -->
      <div class="grid gap-6 lg:grid-cols-12">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-6">
          <div class="flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-slate-900">
              {{ localeStore.isRtl ? 'تقييم المخزون حسب المستودع' : 'Inventory Valuation by Warehouse' }}
            </h2>
            <RouterLink to="/erp/admin/inventory" class="text-xs font-bold text-[#A5752A] hover:underline print:hidden">
              Manage Stock →
            </RouterLink>
          </div>

          <div class="mt-4 divide-y divide-slate-100">
            <div
              v-for="wh in report.inventory_valuation.by_section"
              :key="wh.section"
              class="flex items-center justify-between py-3.5 text-xs"
            >
              <div>
                <div class="font-mono font-bold text-slate-900">{{ wh.section }}</div>
                <div class="text-slate-500">{{ wh.sku_count }} SKUs • {{ Number(wh.total_units).toLocaleString() }} units</div>
              </div>
              <div class="text-end">
                <div class="font-display text-sm font-bold text-slate-900">{{ localeStore.formatSar(wh.cost_valuation_sar) }} SAR</div>
                <div class="text-[11px]" :class="wh.low_stock_count > 0 ? 'text-red-600 font-semibold' : 'text-emerald-700'">
                  {{ wh.low_stock_count }} low-stock alerts
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-6">
          <div class="flex items-center gap-2">
            <AlertTriangle class="h-5 w-5 text-red-500" />
            <h2 class="font-display text-lg font-bold text-slate-900">
              {{ localeStore.isRtl ? 'تنبيهات الأصناف المنخفضة' : 'Active Low-Stock Alerts' }}
            </h2>
          </div>

          <div v-if="!report.inventory_valuation.low_stock_alerts.length" class="mt-6 rounded-xl bg-emerald-50 p-4 text-xs font-semibold text-emerald-800">
            All stocked items are currently above their reorder levels.
          </div>

          <div v-else class="mt-4 divide-y divide-slate-100">
            <div
              v-for="alert in report.inventory_valuation.low_stock_alerts"
              :key="`${alert.section}-${alert.product_id}`"
              class="flex items-center justify-between py-3 text-xs"
            >
              <div>
                <div class="font-semibold text-slate-900">{{ localeStore.pick(alert, 'name') }}</div>
                <div class="font-mono text-[11px] text-slate-500">{{ alert.sku }} • {{ alert.section }}</div>
              </div>
              <div class="text-end">
                <span class="rounded-full bg-red-100 px-2.5 py-0.5 font-bold text-red-700">
                  {{ alert.current_qty }} / {{ alert.reorder_level }} {{ alert.unit }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
