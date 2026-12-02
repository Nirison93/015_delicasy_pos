<template>
  <Head title="Category Wise Sales" />
  <Banner />
  <div class="min-h-screen bg-slate-50">
    <Header />

    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-10 py-6 space-y-6 relative" :aria-busy="isLoading">
      <div v-if="isLoading" class="absolute inset-0 z-30 flex items-start justify-center bg-slate-50/75 pt-32 backdrop-blur-[1px]" role="status" aria-live="polite">
        <div class="inline-flex items-center gap-3 rounded-xl bg-white px-5 py-3 font-semibold text-slate-700 shadow-lg ring-1 ring-slate-200">
          <i class="ri-loader-4-line animate-spin text-xl text-indigo-600"></i>
          Loading report...
        </div>
      </div>

      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
          <Link href="/" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white ring-1 ring-slate-200 text-slate-600 hover:bg-slate-100 transition">
            <i class="ri-arrow-left-s-line text-xl"></i>
          </Link>
          <div>
            <h1 class="text-3xl font-bold text-slate-800 tracking-wide uppercase">Category Wise Sales</h1>
            <p class="text-base text-slate-400 font-medium mt-0.5">{{ dateRangeLabel }}</p>
          </div>
        </div>

        <!-- Date filters -->
        <div class="flex flex-wrap items-center gap-2">
          <!-- Quick filter -->
          <div class="relative">
            <button @click="showQuickFilter = !showQuickFilter" :disabled="isLoading"
                    class="h-11 px-5 inline-flex items-center gap-2 text-xl font-semibold text-indigo-700 bg-indigo-50 ring-1 ring-indigo-200 rounded-xl hover:bg-indigo-100 transition select-none">
              <i class="ri-calendar-2-line"></i> Quick Filter
              <i :class="showQuickFilter ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'"></i>
            </button>
            <div v-if="showQuickFilter" class="fixed inset-0 z-40" @click="showQuickFilter = false"></div>
            <ul v-if="showQuickFilter" class="absolute left-0 top-full mt-2 z-50 w-44 bg-white rounded-xl ring-1 ring-slate-200 shadow-xl overflow-hidden py-1">
              <li v-for="qf in quickFilters" :key="qf.key">
                <button @click="applyQuick(qf.key)" :disabled="isLoading" class="w-full text-left px-4 py-2.5 text-base font-semibold text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition disabled:opacity-60">{{ qf.label }}</button>
              </li>
            </ul>
          </div>
          <input v-model="startDate" type="date" :disabled="isLoading" class="h-11 px-4 text-xl font-medium text-slate-700 bg-white ring-1 ring-slate-200 border-0 rounded-xl focus:ring-2 focus:ring-blue-400 transition disabled:opacity-60" />
          <span class="text-xl font-semibold text-slate-400">to</span>
          <input v-model="endDate" type="date" :disabled="isLoading" class="h-11 px-4 text-xl font-medium text-slate-700 bg-white ring-1 ring-slate-200 border-0 rounded-xl focus:ring-2 focus:ring-blue-400 transition disabled:opacity-60" />
          <button @click="filterData" :disabled="isLoading" class="h-11 px-5 text-xl font-semibold text-white bg-slate-800 rounded-xl hover:bg-slate-700 active:scale-95 transition disabled:cursor-wait disabled:opacity-60">
            <i :class="isLoading ? 'ri-loader-4-line animate-spin' : 'ri-filter-3-line'" class="mr-1"></i> {{ isLoading ? 'Loading' : 'Filter' }}
          </button>
          <button @click="resetFilters" :disabled="isLoading" class="h-11 px-5 flex items-center text-xl font-semibold text-slate-600 bg-white ring-1 ring-slate-200 rounded-xl hover:bg-slate-100 transition disabled:cursor-wait disabled:opacity-60">
            <i class="ri-refresh-line mr-1"></i> Reset
          </button>
        </div>
      </div>

      <!-- KPI Pills -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-gradient-to-br from-purple-500 to-violet-700 p-4 flex flex-col gap-1 shadow-md">
          <p class="text-base font-semibold text-white/70 uppercase tracking-wider">Categories</p>
          <p class="text-3xl font-bold text-white">{{ summary.category_count.toLocaleString() }}</p>
        </div>
        <div class="rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 p-4 flex flex-col gap-1 shadow-md">
          <p class="text-base font-semibold text-white/70 uppercase tracking-wider">Total Revenue (LKR)</p>
          <p class="text-3xl font-bold text-white">{{ fmt(summary.total_revenue) }}</p>
        </div>
        <div class="rounded-2xl bg-gradient-to-br from-sky-500 to-blue-700 p-4 flex flex-col gap-1 shadow-md">
          <p class="text-base font-semibold text-white/70 uppercase tracking-wider">Total Qty</p>
          <p class="text-3xl font-bold text-white">{{ formatCount(summary.total_qty) }}</p>
        </div>
        <div class="rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 p-4 flex flex-col gap-1 shadow-md">
          <p class="text-base font-semibold text-white/70 uppercase tracking-wider">Transactions</p>
          <p class="text-3xl font-bold text-white">{{ formatCount(summary.total_transactions) }}</p>
        </div>
      </div>

      <!-- Chart + Table grid -->
      <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

        <!-- Doughnut Chart -->
        <div class="lg:col-span-2 bg-white rounded-2xl ring-1 ring-slate-200 shadow-sm p-5 flex flex-col">
          <h2 class="text-2xl font-bold text-slate-800 mb-4 flex items-center gap-2">
            <i class="ri-pie-chart-2-line text-purple-500"></i> Revenue by Category
          </h2>
          <div class="flex-1 flex items-center justify-center" style="min-height:280px">
            <Doughnut v-if="chartRows.length" :data="chartData" :options="chartOptions" />
            <p v-else class="text-sm font-medium text-slate-400">No category sales for this period.</p>
          </div>
        </div>

        <!-- Table -->
        <div class="lg:col-span-3 bg-white rounded-2xl ring-1 ring-slate-200 shadow-sm p-5 flex flex-col">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
              <i class="ri-table-2 text-purple-500"></i> Category Breakdown
              <span class="text-sm font-normal text-slate-500">({{ paginationInfo }})</span>
            </h2>
            <div class="flex items-center gap-2">
              <button @click="downloadPDF" :disabled="isLoading" class="h-9 px-3 inline-flex items-center gap-1.5 text-base font-semibold text-white bg-rose-600 rounded-xl hover:bg-rose-700 active:scale-95 transition disabled:opacity-60">
                <i class="ri-file-pdf-line"></i> PDF
              </button>
              <button @click="downloadExcel" :disabled="isLoading" class="h-9 px-3 inline-flex items-center gap-1.5 text-base font-semibold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 active:scale-95 transition disabled:opacity-60">
                <i class="ri-file-excel-2-line"></i> Excel
              </button>
            </div>
          </div>

          <div class="overflow-x-auto rounded-xl ring-1 ring-slate-200">
            <table class="w-full text-base text-slate-700 bg-white">
              <thead>
                <tr class="bg-slate-800 text-white text-l">
                  <th class="p-3 text-left font-semibold">#</th>
                  <th class="p-3 text-left font-semibold">Category</th>
                  <th class="p-3 text-right font-semibold">Qty</th>
                  <th class="p-3 text-right font-semibold">Revenue (LKR)</th>
                  <th class="p-3 text-right font-semibold">Transactions</th>
                  <th class="p-3 text-right font-semibold">Share %</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="(r, i) in rowsData" :key="r.category_id ?? r.category" class="hover:bg-slate-50 transition">
                  <td class="p-3 text-slate-400 text-center">{{ ((rows.current_page || 1) - 1) * perPage + i + 1 }}</td>
                  <td class="p-3 font-semibold">{{ r.category }}</td>
                  <td class="p-3 text-right">{{ formatCount(r.qty) }}</td>
                  <td class="p-3 text-right font-semibold">{{ fmt(r.total) }}</td>
                  <td class="p-3 text-right">{{ formatCount(r.transactions) }}</td>
                  <td class="p-3 text-right">
                    <span class="inline-flex items-center gap-1">
                      <span class="w-16 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                        <span class="block h-1.5 bg-purple-500 rounded-full" :style="{ width: share(r.total) + '%' }"></span>
                      </span>
                      {{ share(r.total).toFixed(1) }}%
                    </span>
                  </td>
                </tr>
                <tr v-if="!rowsData.length">
                  <td colspan="6" class="p-8 text-center text-slate-400 font-medium">No category sales data for the selected period.</td>
                </tr>
              </tbody>
              <tfoot class="bg-slate-50 font-bold text-base border-t-2 border-slate-200">
                <tr>
                  <td class="p-3 text-right" colspan="2">Totals</td>
                  <td class="p-3 text-right">{{ formatCount(summary.total_qty) }}</td>
                  <td class="p-3 text-right">{{ fmt(summary.total_revenue) }}</td>
                  <td class="p-3 text-right">{{ formatCount(summary.total_transactions) }}</td>
                  <td class="p-3 text-right">{{ summary.total_revenue > 0 ? '100%' : '0%' }}</td>
                </tr>
              </tfoot>
            </table>
          </div>

          <!-- Pagination -->
          <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-2">
              <label class="text-sm font-semibold text-slate-600">Rows per page:</label>
              <select v-model.number="perPage" @change="changePerPage" :disabled="isLoading"
                class="h-9 px-3 text-sm font-medium text-slate-700 bg-white ring-1 ring-slate-200 border-0 rounded-lg focus:ring-2 focus:ring-blue-400 transition">
                <option :value="10">10</option>
                <option :value="25">25</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
              </select>
            </div>
            <div class="flex items-center gap-2 flex-wrap justify-center sm:justify-end">
              <button @click="prevPage" :disabled="isLoading || !rows.prev_page_url"
                class="h-9 px-3 inline-flex items-center gap-1 text-sm font-semibold text-white bg-slate-700 rounded-lg hover:bg-slate-600 disabled:opacity-50 disabled:cursor-not-allowed transition">
                <i class="ri-arrow-left-s-line"></i> Previous
              </button>
              <div class="flex items-center gap-1">
                <span v-if="rows.current_page" class="text-sm font-semibold text-slate-600">
                  Page {{ rows.current_page }} of {{ rows.last_page }}
                </span>
              </div>
              <button @click="nextPage" :disabled="isLoading || !rows.next_page_url"
                class="h-9 px-3 inline-flex items-center gap-1 text-sm font-semibold text-white bg-slate-700 rounded-lg hover:bg-slate-600 disabled:opacity-50 disabled:cursor-not-allowed transition">
                Next <i class="ri-arrow-right-s-line"></i>
              </button>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
  <Footer />
</template>

<script setup>
import { ref, computed, watch } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { Doughnut } from "vue-chartjs";
import { Chart as ChartJS, Title, Tooltip, Legend, ArcElement } from "chart.js";
import Header from "@/Components/custom/Header.vue";
import Footer from "@/Components/custom/Footer.vue";
import Banner from "@/Components/Banner.vue";
import jsPDF from "jspdf";
import autoTable from "jspdf-autotable";
import * as XLSX from "xlsx";

ChartJS.register(Title, Tooltip, Legend, ArcElement);

const props = defineProps({
  rows:        { type: [Array, Object],  default: () => [] },
  chartRows:   { type: Array, default: () => [] },
  summary:     { type: Object, default: () => ({}) },
  startDate:   { type: String, default: "" },
  endDate:     { type: String, default: "" },
  companyInfo: { type: Object, default: () => ({}) },
});

const startDate = ref(props.startDate);
const endDate   = ref(props.endDate);
const showQuickFilter = ref(false);
const perPage = ref(Number(props.rows?.per_page || 25));
const isLoading = ref(false);

const fmt = (n) => Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatCount = (n) => Number(n || 0).toLocaleString();
const safe = (s) => String(s || "all").replace(/[^\dA-Za-z-]/g, "_");

const rowsData = computed(() => (props.rows && props.rows.data) ? props.rows.data : (Array.isArray(props.rows) ? props.rows : []));
const chartRows = computed(() => props.chartRows.length ? props.chartRows : rowsData.value);
const summary = computed(() => ({
  category_count: Number(props.summary?.category_count || 0),
  total_qty: Number(props.summary?.total_qty || 0),
  total_revenue: Number(props.summary?.total_revenue || 0),
  total_transactions: Number(props.summary?.total_transactions || 0),
}));
const share = (total) => summary.value.total_revenue
  ? (Number(total || 0) / summary.value.total_revenue) * 100
  : 0;

const paginationInfo = computed(() => {
  const total = Number(props.rows?.total || 0);
  if (!total) return "0 categories";
  const page = Number(props.rows.current_page || 1);
  const pageSize = Number(props.rows.per_page || perPage.value);
  const from = (page - 1) * pageSize + 1;
  const to = Math.min(page * pageSize, total);
  return `${from}-${to} of ${total}`;
});

const dateRangeLabel = computed(() => {
  if (props.startDate && props.endDate) return `${props.startDate}  →  ${props.endDate}`;
  if (props.startDate) return `From ${props.startDate}`;
  if (props.endDate) return `Through ${props.endDate}`;
  return "All time";
});

watch(() => props.startDate, (value) => { startDate.value = value || ""; });
watch(() => props.endDate, (value) => { endDate.value = value || ""; });
watch(() => props.rows?.per_page, (value) => {
  if (value) perPage.value = Number(value);
});

// ── Quick Filters ──────────────────────────────────────────────
const quickFilters = [
  { key: "today",      label: "Today" },
  { key: "yesterday",  label: "Yesterday" },
  { key: "this_week",  label: "This Week" },
  { key: "last_week",  label: "Last Week" },
  { key: "this_month", label: "This Month" },
  { key: "last_month", label: "Last Month" },
  { key: "this_year",  label: "This Year" },
  { key: "last_year",  label: "Last Year" },
];

const applyQuick = (period) => {
  if (isLoading.value) return;
  const t = new Date(); t.setHours(0,0,0,0);
  const fmt2 = (d) => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
  let s, e;
  switch (period) {
    case "today":      s = e = fmt2(t); break;
    case "yesterday":  { const y=new Date(t); y.setDate(t.getDate()-1); s=e=fmt2(y); break; }
    case "this_week":  { const d=t.getDay(), diff=d===0?-6:1-d; const m=new Date(t); m.setDate(t.getDate()+diff); const n=new Date(m); n.setDate(m.getDate()+6); s=fmt2(m); e=fmt2(n); break; }
    case "last_week":  { const d=t.getDay(), diff=d===0?-6:1-d; const m=new Date(t); m.setDate(t.getDate()+diff-7); const n=new Date(m); n.setDate(m.getDate()+6); s=fmt2(m); e=fmt2(n); break; }
    case "this_month": s=fmt2(new Date(t.getFullYear(),t.getMonth(),1)); e=fmt2(new Date(t.getFullYear(),t.getMonth()+1,0)); break;
    case "last_month": s=fmt2(new Date(t.getFullYear(),t.getMonth()-1,1)); e=fmt2(new Date(t.getFullYear(),t.getMonth(),0)); break;
    case "this_year":  s=fmt2(new Date(t.getFullYear(),0,1)); e=fmt2(new Date(t.getFullYear(),11,31)); break;
    case "last_year":  s=fmt2(new Date(t.getFullYear()-1,0,1)); e=fmt2(new Date(t.getFullYear()-1,11,31)); break;
  }
  startDate.value = s; endDate.value = e;
  showQuickFilter.value = false;
  filterData();
};

const visitReport = (params) => {
  if (isLoading.value) return;
  isLoading.value = true;
  router.get(route("reports.categoryWiseSales"), params, {
    preserveScroll: true,
    preserveState: true,
    onFinish: () => { isLoading.value = false; },
  });
};

const filterData = () => {
  visitReport({
    start_date: startDate.value || undefined,
    end_date: endDate.value || undefined,
    page: 1,
    per_page: perPage.value,
  });
};

const resetFilters = () => {
  startDate.value = "";
  endDate.value = "";
  perPage.value = 25;
  visitReport({ page: 1, per_page: perPage.value });
};

const nextPage = () => {
  if (props.rows && props.rows.next_page_url) {
    visitReport({
      start_date: startDate.value || undefined,
      end_date: endDate.value || undefined,
      page: Number(props.rows.current_page || 1) + 1,
      per_page: perPage.value,
    });
  }
};

const prevPage = () => {
  if (props.rows && props.rows.prev_page_url) {
    visitReport({
      start_date: startDate.value || undefined,
      end_date: endDate.value || undefined,
      page: Number(props.rows.current_page || 1) - 1,
      per_page: perPage.value,
    });
  }
};

const changePerPage = () => {
  visitReport({
    start_date: startDate.value || undefined,
    end_date: endDate.value || undefined,
    page: 1,
    per_page: perPage.value,
  });
};

// ── Chart ──────────────────────────────────────────────────────
const COLORS = ["#8b5cf6","#06b6d4","#10b981","#f59e0b","#ef4444","#3b82f6","#ec4899","#14b8a6","#f97316","#6366f1"];
const chartData = computed(() => ({
  labels: chartRows.value.map(r => r.category),
  datasets: [{ data: chartRows.value.map(r => Number(r.total || 0)), backgroundColor: chartRows.value.map((_, i) => COLORS[i % COLORS.length]), borderWidth: 2, borderColor: "#fff" }],
}));
const chartOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom", labels: { boxWidth: 12, padding: 16 } }, tooltip: { callbacks: { label: (c) => ` LKR ${Number(c.raw).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})}` } } } };

// ── PDF ────────────────────────────────────────────────────────
const downloadPDF = () => {
  const doc = new jsPDF("l", "mm", "a4");
  const pW = doc.internal.pageSize.getWidth();
  const company = props.companyInfo || {};
  doc.setFillColor(88, 28, 135);
  doc.rect(0, 0, pW, 22, "F");
  doc.setTextColor(255,255,255); doc.setFontSize(14); doc.setFont("helvetica","bold");
  doc.text((company.name || "Hotel System").toUpperCase(), 14, 10);
  doc.setFontSize(8); doc.setFont("helvetica","normal");
  doc.text([company.phone, company.address].filter(Boolean).join("  |  "), pW - 14, 10, { align: "right" });
  doc.text("Category Wise Sales Report", 14, 17);
  doc.text(`Generated: ${new Date().toLocaleString()}`, pW - 14, 17, { align: "right" });

  doc.setTextColor(30,30,30); doc.setFontSize(12); doc.setFont("helvetica","bold");
  doc.text("Category Wise Sales", 14, 32);
  doc.setFontSize(9); doc.setFont("helvetica","normal"); doc.setTextColor(100,116,139);
  doc.text(dateRangeLabel.value ? `Period: ${dateRangeLabel.value}` : "Period: All time", 14, 38);
  doc.setDrawColor(226,232,240); doc.setLineWidth(0.4); doc.line(14, 41, pW - 14, 41);

  autoTable(doc, {
    startY: 46,
    margin: { left: 14, right: 14 },
    head: [["#","Category","Qty","Revenue (LKR)","Transactions","Share %"]],
    body: chartRows.value.map((r, i) => [
      i + 1,
      r.category,
      formatCount(r.qty),
      fmt(r.total),
      formatCount(r.transactions),
      `${share(r.total).toFixed(1)}%`,
    ]),
    foot: [[
      "",
      "Totals",
      formatCount(summary.value.total_qty),
      fmt(summary.value.total_revenue),
      formatCount(summary.value.total_transactions),
      summary.value.total_revenue > 0 ? "100%" : "0%",
    ]],
    theme: "grid",
    headStyles: { fillColor: [88,28,135], textColor: 255, fontStyle: "bold", fontSize: 8 },
    footStyles: { fillColor: [30,41,59], textColor: 255, fontStyle: "bold" },
    alternateRowStyles: { fillColor: [248,250,252] },
    styles: { fontSize: 8, cellPadding: 3 },
    columnStyles: { 0:{cellWidth:10,halign:"center"}, 2:{halign:"right"}, 3:{halign:"right"}, 4:{halign:"right"}, 5:{halign:"right"} },
    didDrawPage: (d) => {
      const pg = doc.internal.getCurrentPageInfo().pageNumber;
      const total = doc.internal.getNumberOfPages();
      doc.setFontSize(7); doc.setTextColor(148,163,184);
      doc.text(`Page ${pg} of ${total}`, pW-14, doc.internal.pageSize.getHeight()-6, { align:"right" });
    },
  });
  doc.save(`CategoryWiseSales_${safe(dateRangeLabel.value)}.pdf`);
};

// ── Excel ──────────────────────────────────────────────────────
const downloadExcel = () => {
  const header = ["#","Category","Qty","Revenue (LKR)","Transactions","Share %"];
  const data = chartRows.value.map((r, i) => [
    i + 1,
    r.category,
    Number(r.qty || 0),
    Number(r.total || 0),
    Number(r.transactions || 0),
    `${share(r.total).toFixed(1)}%`,
  ]);
  data.push([
    "",
    "Totals",
    summary.value.total_qty,
    summary.value.total_revenue,
    summary.value.total_transactions,
    summary.value.total_revenue > 0 ? "100%" : "0%",
  ]);
  const ws = XLSX.utils.aoa_to_sheet([header, ...data]);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, "Category Wise Sales");
  XLSX.writeFile(wb, `CategoryWiseSales_${safe(dateRangeLabel.value)}.xlsx`);
};
</script>
