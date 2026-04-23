<template>
  <div>
    <div class="reportes-toolbar">
      <div class="form-group-inline">
        <label>Período</label>
        <select v-model="tipo">
          <option value="dia">Día</option>
          <option value="mes">Mes</option>
          <option value="anio">Año</option>
        </select>
      </div>
      <div class="form-group-inline">
        <label>Fecha</label>
        <input v-model="fecha" type="month" />
      </div>
      <button class="btn-primary" @click="cargar">Generar reporte</button>
      <button class="btn-ghost" @click="descargarPDF" v-if="reporte.cantidad > 0">📄 Descargar PDF</button>
    </div>

    <div class="reportes-kpis">
      <div class="rep-kpi">
        <span class="rep-kpi-label">Total vendido</span>
        <span class="rep-kpi-val">{{ fmt(reporte.total) }}</span>
      </div>
      <div class="rep-kpi">
        <span class="rep-kpi-label">Nº de ventas</span>
        <span class="rep-kpi-val">{{ reporte.cantidad }}</span>
      </div>
      <div class="rep-kpi">
        <span class="rep-kpi-label">Ticket promedio</span>
        <span class="rep-kpi-val">{{ reporte.cantidad ? fmt(reporte.total / reporte.cantidad) : fmt(0) }}</span>
      </div>
    </div>

    <div class="card mt-2">
      <div class="card-header"><h4>Top 5 productos más vendidos</h4></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Producto</th><th>Unidades</th><th>Total ($)</th></tr></thead>
          <tbody>
            <tr v-if="!reporte.top?.length">
              <td colspan="3" style="text-align:center;color:var(--text3)">Sin datos</td>
            </tr>
            <tr v-for="p in reporte.top" :key="p.nombre">
              <td>{{ p.nombre }}</td>
              <td class="mono">{{ p.total_cant }}</td>
              <td class="mono">{{ fmt(p.total_val) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card mt-2">
      <div class="card-header"><h4>Detalle de ventas</h4></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Método</th><th>Total</th></tr></thead>
          <tbody>
            <tr v-if="!reporte.ventas?.length">
              <td colspan="5" style="text-align:center;color:var(--text3)">Sin ventas en el período</td>
            </tr>
            <tr v-for="v in reporte.ventas" :key="v.id_venta">
              <td class="mono">#{{ v.id_venta }}</td>
              <td>{{ fmtD(v.fecha) }}</td>
              <td>{{ v.cliente || '—' }}</td>
              <td>{{ v.metodo_pago || '—' }}</td>
              <td class="mono">{{ fmt(v.total) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { api } from '../services/api'
import { generarPDFReporte } from '../services/pdf'

const tipo    = ref('mes')
const fecha   = ref(new Date().toISOString().slice(0, 7))
const reporte = ref({ total: 0, cantidad: 0, top: [], ventas: [] })
const config  = ref({})

const fmt  = n => new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',maximumFractionDigits:0}).format(n||0)
const fmtD = d => d ? new Date(d).toLocaleString('es-CO') : '—'

async function cargar() {
  const [r, cfg] = await Promise.all([
    api.getReporteVentas(tipo.value, fecha.value),
    api.getConfig(),
  ])
  reporte.value = r.data.data || {}
  config.value  = cfg.data.data || {}
}

function descargarPDF() {
  const periodo = tipo.value === 'dia' ? fecha.value : tipo.value === 'mes' ? fecha.value : fecha.value.slice(0,4)
  generarPDFReporte(reporte.value, periodo, config.value)
}

onMounted(cargar)
</script>