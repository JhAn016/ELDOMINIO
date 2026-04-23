<template>
  <div>
    <div class="dashboard-greeting">
      <h3>{{ saludo }}, {{ auth.user.nombre.split(' ')[0] }} 👋</h3>
      <p>Aquí tienes el resumen de hoy en <strong>{{ config.nombre || 'FARIO' }}</strong></p>
    </div>

    <div style="display:flex;justify-content:flex-end;margin-bottom:1rem">
      <button class="btn-ghost" @click="descargarPDF">📄 Descargar resumen PDF</button>
    </div>

    <!-- KPIs generales -->
    <div class="kpi-grid">
      <div class="kpi-card" style="--accent:#f59e0b">
        <div class="kpi-icon">💰</div>
        <div class="kpi-body">
          <span class="kpi-label">Ventas hoy</span>
          <span class="kpi-value">{{ fmt(datos.ventasHoy) }}</span>
          <span class="kpi-sub">{{ datos.ventasHoyN }} transacciones</span>
        </div>
      </div>
      <div class="kpi-card" style="--accent:#10b981">
        <div class="kpi-icon">📦</div>
        <div class="kpi-body">
          <span class="kpi-label">Ventas del mes</span>
          <span class="kpi-value">{{ fmt(datos.ventasMes) }}</span>
          <span class="kpi-sub">mes actual</span>
        </div>
      </div>
      <div class="kpi-card" style="--accent:#3b82f6">
        <div class="kpi-icon">🔧</div>
        <div class="kpi-body">
          <span class="kpi-label">Alquileres activos</span>
          <span class="kpi-value">{{ datos.alqActivos }}</span>
          <span class="kpi-sub">en curso</span>
        </div>
      </div>
      <div class="kpi-card" style="--accent:#ef4444">
        <div class="kpi-icon">⚠️</div>
        <div class="kpi-body">
          <span class="kpi-label">Stock bajo / agotado</span>
          <span class="kpi-value">{{ datos.stockBajo + datos.agotado }}</span>
          <span class="kpi-sub">{{ datos.agotado }} agotados</span>
        </div>
      </div>
    </div>

    <!-- ── Gráfico de ventas con filtros ── -->
    <div class="card" style="margin-bottom:1.25rem">
      <div class="card-header" style="flex-wrap:wrap;gap:.75rem">
        <h4>📈 Ventas del período</h4>

        <!-- Tabs de período -->
        <div class="filter-tabs" style="margin:0">
          <button class="tab-btn" :class="{ active: filtroTipo === 'dia' }"    @click="setTipo('dia')">Día</button>
          <button class="tab-btn" :class="{ active: filtroTipo === 'semana' }" @click="setTipo('semana')">Semana</button>
          <button class="tab-btn" :class="{ active: filtroTipo === 'mes' }"    @click="setTipo('mes')">Mes</button>
        </div>

        <!-- Selector de fecha -->
        <div style="display:flex;align-items:center;gap:.5rem">
          <input v-if="filtroTipo === 'dia'"
            type="date" v-model="filtroDia"
            @change="recargarGraficos"
            style="background:var(--bg2);border:1px solid var(--border);color:var(--text1);border-radius:6px;padding:.3rem .6rem;font-size:.85rem" />

          <input v-if="filtroTipo === 'mes'"
            type="month" v-model="filtroMes"
            @change="recargarGraficos"
            style="background:var(--bg2);border:1px solid var(--border);color:var(--text1);border-radius:6px;padding:.3rem .6rem;font-size:.85rem" />

          <span v-if="filtroTipo === 'semana'" style="font-size:.82rem;color:var(--text3)">
            últimos 7 días
          </span>

          <button v-if="cargandoGraf" class="btn-ghost" style="padding:.25rem .6rem;font-size:.8rem" disabled>
            ⏳
          </button>
        </div>
      </div>

      <!-- KPIs del período -->
      <div style="display:flex;gap:1.5rem;padding:.25rem 0 .75rem;flex-wrap:wrap">
        <div style="display:flex;flex-direction:column">
          <span style="font-size:.75rem;color:var(--text3)">Total período</span>
          <span style="font-size:1.15rem;font-weight:700;color:var(--accent)">{{ fmt(graficos.periodoTotal) }}</span>
        </div>
        <div style="display:flex;flex-direction:column">
          <span style="font-size:.75rem;color:var(--text3)"># Ventas</span>
          <span style="font-size:1.15rem;font-weight:700;color:var(--text1)">{{ graficos.periodoN }}</span>
        </div>
        <div style="display:flex;flex-direction:column">
          <span style="font-size:.75rem;color:var(--text3)">Ticket promedio</span>
          <span style="font-size:1.15rem;font-weight:700;color:var(--text1)">{{ fmt(graficos.periodoTicket) }}</span>
        </div>
      </div>

      <div style="height:230px;padding:.25rem 0">
        <canvas ref="canvasPeriodo"></canvas>
      </div>
    </div>

    <!-- Fila: Ventas vs Compras + Donuts -->
    <div class="dash-charts-row" style="margin-bottom:1.25rem">
      <div class="card" style="flex:2">
        <div class="card-header">
          <h4>📊 Ventas vs Compras (6 meses)</h4>
        </div>
        <div style="height:220px;padding:.5rem 0">
          <canvas ref="canvasMeses"></canvas>
        </div>
      </div>

      <div class="card" style="flex:1;min-width:200px">
        <div class="card-header"><h4>📦 Inventario</h4></div>
        <div style="height:170px;padding:.5rem 0;display:flex;align-items:center;justify-content:center">
          <canvas ref="canvasStock"></canvas>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:.4rem;justify-content:center;padding-bottom:.5rem">
          <span class="lm-tag" style="background:rgba(16,185,129,.2);color:#10b981">OK: {{ graficos.stock?.ok ?? 0 }}</span>
          <span class="lm-tag" style="background:rgba(245,158,11,.2);color:#f59e0b">Bajo: {{ graficos.stock?.bajo ?? 0 }}</span>
          <span class="lm-tag red">Agotado: {{ graficos.stock?.agotado ?? 0 }}</span>
        </div>
      </div>

      <div class="card" style="flex:1;min-width:200px">
        <div class="card-header"><h4>🔧 Alquileres</h4></div>
        <div style="height:170px;padding:.5rem 0;display:flex;align-items:center;justify-content:center">
          <canvas ref="canvasAlq"></canvas>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:.4rem;justify-content:center;padding-bottom:.5rem">
          <span v-for="e in graficos.alquileresPorEstado" :key="e.estado"
            class="lm-tag" :style="badgeEstilo(e.estado)">
            {{ e.estado }}: {{ e.cant }}
          </span>
        </div>
      </div>
    </div>

    <!-- Fila: Top productos + Últimas ventas + Stock crítico -->
    <div class="dash-charts-row" style="margin-bottom:1.25rem">
      <div class="card" style="flex:1.5">
        <div class="card-header">
          <h4>🏆 Top 5 productos
            <span style="font-size:.75rem;color:var(--text3);font-weight:400;margin-left:.4rem">{{ labelPeriodo }}</span>
          </h4>
        </div>
        <div style="height:220px;padding:.5rem 0">
          <canvas ref="canvasTop"></canvas>
        </div>
      </div>

      <div class="card" style="flex:1">
        <div class="card-header">
          <h4>Últimas ventas</h4>
          <router-link to="/ventas" class="btn-sm">Ver todas →</router-link>
        </div>
        <div class="list-mini">
          <div v-if="!ultimasVentas.length" class="muted" style="padding:.5rem">Sin ventas registradas</div>
          <div v-for="v in ultimasVentas" :key="v.id_venta" class="list-mini-item">
            <span class="lm-name">
              {{ v.cliNom || 'Consumidor Final' }}
              <span style="color:var(--text3);font-size:.75rem">#{{ v.id_venta }}</span>
            </span>
            <span class="lm-val">{{ fmt(v.total) }}</span>
          </div>
        </div>
      </div>

      <div class="card" style="flex:1">
        <div class="card-header">
          <h4>⚠️ Stock crítico</h4>
          <router-link to="/inventario" class="btn-sm">Ver →</router-link>
        </div>
        <div class="list-mini">
          <div v-if="!stockCritico.length" class="muted" style="padding:.5rem">✓ Todo el inventario OK</div>
          <div v-for="p in stockCritico" :key="p.id" class="list-mini-item">
            <span class="lm-name">{{ p.nombre }}</span>
            <span class="lm-tag" :class="p.stock <= 0 ? 'red' : 'orange'">
              {{ p.stock <= 0 ? 'AGOTADO' : 'Stock: ' + p.stock }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Chart, registerables } from 'chart.js'
import { useAuthStore } from '../stores/auth'
import { api } from '../services/api'
import { generarPDFDashboard } from '../services/pdf'

Chart.register(...registerables)

const auth = useAuthStore()

const datos         = ref({ ventasHoy:0, ventasHoyN:0, ventasMes:0, alqActivos:0, stockBajo:0, agotado:0 })
const ultimasVentas = ref([])
const stockCritico  = ref([])
const config        = ref({})
const graficos      = ref({
  ventasPeriodo: [], periodoTotal: 0, periodoN: 0, periodoTicket: 0,
  topProductos: [], alquileresPorEstado: [],
  stock: { ok:0, bajo:0, agotado:0 }, meses: []
})

// Filtros
const filtroTipo   = ref('semana')
const filtroDia    = ref(hoy())
const filtroMes    = ref(hoyMes())
const cargandoGraf = ref(false)

// Canvas
const canvasPeriodo = ref(null)
const canvasMeses   = ref(null)
const canvasStock   = ref(null)
const canvasAlq     = ref(null)
const canvasTop     = ref(null)
let charts = {}

// ── Helpers ──────────────────────────────────────────────────
function hoy()    { return new Date().toISOString().slice(0, 10) }
function hoyMes() { return new Date().toISOString().slice(0, 7) }

const fmt  = n => new Intl.NumberFormat('es-CO', { style:'currency', currency:'COP', maximumFractionDigits:0 }).format(n || 0)
const fmtK = n => n >= 1000000 ? (n/1000000).toFixed(1)+'M' : n >= 1000 ? (n/1000).toFixed(0)+'K' : String(n)

const saludo = computed(() => {
  const h = new Date().getHours()
  return h < 12 ? 'Buenos días' : h < 18 ? 'Buenas tardes' : 'Buenas noches'
})

const labelPeriodo = computed(() => {
  if (filtroTipo.value === 'dia')    return `· ${filtroDia.value}`
  if (filtroTipo.value === 'semana') return '· últimos 7 días'
  if (filtroTipo.value === 'mes')    return `· ${filtroMes.value}`
  return ''
})

function fechaParam() {
  if (filtroTipo.value === 'dia')    return filtroDia.value
  if (filtroTipo.value === 'mes')    return filtroMes.value
  return hoy() // semana: usa la fecha actual como ancla
}

function badgeEstilo(estado) {
  const map = {
    'Activo':   'background:rgba(16,185,129,.2);color:#10b981',
    'En curso': 'background:rgba(16,185,129,.2);color:#10b981',
    'En mora':  'background:rgba(239,68,68,.2);color:#ef4444',
    'Vencido':  'background:rgba(245,158,11,.2);color:#f59e0b',
    'Devuelto': 'background:rgba(107,114,128,.2);color:#9ca3af',
  }
  return map[estado] || 'background:rgba(107,114,128,.2);color:#9ca3af'
}

// ── Colores ──────────────────────────────────────────────────
const GRID   = 'rgba(255,255,255,0.07)'
const TEXT   = '#9ca3af'
const ORANGE = '#f59e0b'
const GREEN  = '#10b981'
const BLUE   = '#3b82f6'
const RED    = '#ef4444'
const PURPLE = '#8b5cf6'
const TEAL   = '#06b6d4'

// ── Gráficos ─────────────────────────────────────────────────
function destroyAll() {
  Object.values(charts).forEach(c => c?.destroy())
  charts = {}
}

function destroyChart(key) {
  charts[key]?.destroy()
  delete charts[key]
}

function buildPeriodo() {
  destroyChart('periodo')
  destroyChart('top')
  const g = graficos.value

  // Gráfico de línea del período
  if (canvasPeriodo.value && g.ventasPeriodo.length) {
    const esBarras = filtroTipo.value === 'mes'
    charts.periodo = new Chart(canvasPeriodo.value, {
      type: esBarras ? 'bar' : 'line',
      data: {
        labels: g.ventasPeriodo.map(d => d.label),
        datasets: [{
          label: 'Ventas',
          data: g.ventasPeriodo.map(d => d.total),
          borderColor: ORANGE,
          backgroundColor: esBarras ? 'rgba(245,158,11,0.7)' : 'rgba(245,158,11,0.12)',
          borderWidth: esBarras ? 0 : 2.5,
          borderRadius: esBarras ? 4 : 0,
          pointBackgroundColor: ORANGE,
          pointRadius: esBarras ? 0 : 4,
          fill: !esBarras,
          tension: 0.4,
        }]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { color: GRID }, ticks: { color: TEXT, maxTicksLimit: filtroTipo.value === 'mes' ? 15 : 24 } },
          y: { grid: { color: GRID }, ticks: { color: TEXT, callback: v => '$' + fmtK(v) }, beginAtZero: true },
        }
      }
    })
  }

  // Top 5 productos del período
  if (canvasTop.value && g.topProductos.length) {
    const colores = [ORANGE, GREEN, BLUE, PURPLE, TEAL]
    charts.top = new Chart(canvasTop.value, {
      type: 'bar',
      data: {
        labels: g.topProductos.map(p => p.nombre.length > 22 ? p.nombre.slice(0,22)+'…' : p.nombre),
        datasets: [{
          label: 'Unidades',
          data: g.topProductos.map(p => Number(p.cant)),
          backgroundColor: colores.map(c => c + 'cc'),
          borderRadius: 4,
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { color: GRID }, ticks: { color: TEXT }, beginAtZero: true },
          y: { grid: { color: 'transparent' }, ticks: { color: TEXT } },
        }
      }
    })
  }
}

function buildEstaticos() {
  const g = graficos.value

  // Barras: ventas vs compras 6 meses
  destroyChart('meses')
  if (canvasMeses.value) {
    charts.meses = new Chart(canvasMeses.value, {
      type: 'bar',
      data: {
        labels: g.meses.map(m => m.mes),
        datasets: [
          { label: 'Ventas',  data: g.meses.map(m => m.ventas),  backgroundColor: 'rgba(16,185,129,0.75)', borderRadius: 4 },
          { label: 'Compras', data: g.meses.map(m => m.compras), backgroundColor: 'rgba(59,130,246,0.75)', borderRadius: 4 },
        ]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { labels: { color: TEXT, boxWidth: 12 } } },
        scales: {
          x: { grid: { color: GRID }, ticks: { color: TEXT } },
          y: { grid: { color: GRID }, ticks: { color: TEXT, callback: v => '$' + fmtK(v) }, beginAtZero: true },
        }
      }
    })
  }

  // Dona: inventario
  destroyChart('stock')
  if (canvasStock.value) {
    const s = g.stock
    charts.stock = new Chart(canvasStock.value, {
      type: 'doughnut',
      data: {
        labels: ['OK', 'Bajo', 'Agotado'],
        datasets: [{ data: [s.ok, s.bajo, s.agotado], backgroundColor: ['rgba(16,185,129,.8)','rgba(245,158,11,.8)','rgba(239,68,68,.8)'], borderWidth: 0, hoverOffset: 6 }]
      },
      options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } }
    })
  }

  // Dona: alquileres
  destroyChart('alq')
  if (canvasAlq.value && g.alquileresPorEstado.length) {
    const cmap = { Activo: GREEN, 'En curso': GREEN, 'En mora': RED, Vencido: ORANGE, Devuelto: '#6b7280' }
    charts.alq = new Chart(canvasAlq.value, {
      type: 'doughnut',
      data: {
        labels: g.alquileresPorEstado.map(e => e.estado),
        datasets: [{ data: g.alquileresPorEstado.map(e => e.cant), backgroundColor: g.alquileresPorEstado.map(e => cmap[e.estado] || '#6b7280'), borderWidth: 0, hoverOffset: 6 }]
      },
      options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } }
    })
  }
}

// ── Carga de datos ────────────────────────────────────────────
async function recargarGraficos() {
  cargandoGraf.value = true
  try {
    const res = await api.getGraficos(filtroTipo.value, fechaParam())
    graficos.value = res.data.data
    await new Promise(r => setTimeout(r, 20))
    buildPeriodo()
    buildEstaticos()
  } catch(e) {
    console.error(e)
  } finally {
    cargandoGraf.value = false
  }
}

function setTipo(t) {
  filtroTipo.value = t
  recargarGraficos()
}

function descargarPDF() {
  generarPDFDashboard(datos.value, ultimasVentas.value, stockCritico.value, config.value)
}

onMounted(async () => {
  try {
    const [dash, ventas, stock, cfg, graf] = await Promise.all([
      api.getDashboard(),
      api.getVentas(),
      api.stockCritico(),
      api.getConfig(),
      api.getGraficos(filtroTipo.value, fechaParam()),
    ])
    datos.value         = dash.data.data || {}
    ultimasVentas.value = (ventas.data.data || []).slice(0, 6)
    stockCritico.value  = (stock.data.data || []).slice(0, 6)
    config.value        = cfg.data.data || {}
    graficos.value      = graf.data.data || graficos.value

    await new Promise(r => setTimeout(r, 50))
    buildPeriodo()
    buildEstaticos()
  } catch(e) {
    console.error(e)
  }
})

onBeforeUnmount(destroyAll)
</script>

<style scoped>
.dash-charts-row {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
}
.dash-charts-row > .card {
  min-width: 220px;
}
</style>
