<template>
  <div>
    <div class="view-toolbar">
      <button class="btn-primary" @click="abrirModal()">+ Nueva venta</button>
      <input class="search-input" v-model="busqueda" placeholder="Buscar venta…" />
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th><th>Fecha</th><th>Cliente</th>
            <th>Total</th><th>Pago</th><th>Estado</th><th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!ventasFiltradas.length">
            <td colspan="7" style="text-align:center;color:var(--text3);padding:2rem">Sin ventas</td>
          </tr>
          <tr v-for="v in ventasFiltradas" :key="v.id_venta">
            <td class="mono">#{{ v.id_venta }}</td>
            <td>{{ fmtD(v.fecha) }}</td>
            <td>{{ v.cliNom || 'Consumidor Final' }}</td>
            <td class="mono">{{ fmt(v.total) }}</td>
            <td>{{ v.pago }}</td>
            <td>
              <span class="badge" :class="v.estado === 'anulada' ? 'badge-red' : 'badge-green'">
                {{ v.estado || 'activa' }}
              </span>
            </td>
            <td class="actions">
              <button class="btn-icon view" @click="verDetalle(v)" title="Ver detalle">🧾</button>
              <button class="btn-icon" @click="generarPDFVenta(v, config)" title="Descargar PDF" style="color:var(--red)">📄</button>
              <button class="btn-icon del" v-if="v.estado !== 'anulada'" @click="anular(v.id_venta)" title="Anular">✕</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal nueva venta -->
    <div class="modal-overlay" :class="{ open: modalAbierto }" @click.self="modalAbierto = false">
      <div class="modal-box">
        <button class="modal-close" @click="modalAbierto = false">✕</button>
        <h3 class="modal-title">Nueva Venta</h3>
        <div class="modal-body">
          <div class="form-row">
            <div class="form-group">
              <label>Cliente</label>
              <select v-model="form.cliId">
                <option value="1">Consumidor Final</option>
                <option v-for="c in clientes" :key="c.id_cliente" :value="c.id_cliente">
                  {{ c.nombre }}
                </option>
              </select>
            </div>
            <div class="form-group">
              <label>Método de pago</label>
              <select v-model="form.pago">
                <option>Efectivo</option>
                <option>Transferencia</option>
                <option>Nequi</option>
                <option>Daviplata</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Producto</label>
              <select v-model="prodSel" @change="seleccionarProd">
                <option value="">— Seleccionar —</option>
                <option v-for="p in productos" :key="p.id" :value="p">
                  {{ p.nombre }} (Stock: {{ p.stock }})
                </option>
              </select>
            </div>
            <div class="form-group">
              <label>Tabla precio</label>
              <select v-model="tablaPrec" @change="seleccionarProd">
                <option value="p1">P1 — Público</option>
                <option value="p2">P2 — Mayorista</option>
                <option value="p3">P3 — Especial</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Cantidad</label>
              <input v-model.number="cantSel" type="number" min="1" />
            </div>
            <div class="form-group">
              <label>Precio unitario</label>
              <input v-model.number="precioSel" type="number" min="0" />
            </div>
          </div>

          <button class="btn-primary" style="width:100%;margin-bottom:1rem" @click="agregarItem">
            + Agregar producto
          </button>

          <div v-if="cart.length">
            <table class="data-table">
              <thead>
                <tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Sub.</th><th></th></tr>
              </thead>
              <tbody>
                <tr v-for="(it, idx) in cart" :key="idx">
                  <td>{{ it.nombre }}</td>
                  <td class="mono">{{ it.cant }}</td>
                  <td class="mono">{{ fmt(it.precio) }}</td>
                  <td class="mono">{{ fmt(it.sub) }}</td>
                  <td><button class="btn-icon del" @click="cart.splice(idx, 1)">✕</button></td>
                </tr>
              </tbody>
            </table>
            <div style="text-align:right;font-weight:800;color:var(--accent);margin-top:.5rem">
              Total: {{ fmt(totalCart) }}
            </div>
          </div>
          <p v-else class="muted" style="text-align:center;padding:.5rem">Carrito vacío</p>
        </div>
        <div class="modal-footer">
          <button class="btn-ghost" @click="modalAbierto = false">Cancelar</button>
          <button class="btn-primary" @click="guardar" :disabled="guardando">
            {{ guardando ? 'Guardando...' : 'Registrar venta' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal detalle -->
    <div class="modal-overlay" :class="{ open: detalleAbierto }" @click.self="detalleAbierto = false">
      <div class="modal-box" v-if="ventaDetalle">
        <button class="modal-close" @click="detalleAbierto = false">✕</button>
        <h3 class="modal-title">Venta #{{ ventaDetalle.id_venta }}</h3>
        <div class="modal-body">
          <p style="margin-bottom:.75rem;color:var(--text2)">
            Cliente: <strong>{{ ventaDetalle.cliNom || 'Consumidor Final' }}</strong> |
            Pago: <strong>{{ ventaDetalle.pago }}</strong>
          </p>
          <table class="data-table">
            <thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Sub.</th></tr></thead>
            <tbody>
              <tr v-for="(it, idx) in ventaDetalle.items" :key="idx">
                <td>{{ it.nombre }}</td>
                <td class="mono">{{ it.cant }}</td>
                <td class="mono">{{ fmt(it.precio) }}</td>
                <td class="mono">{{ fmt(it.sub) }}</td>
              </tr>
            </tbody>
          </table>
          <div style="text-align:right;font-size:1.1rem;font-weight:800;color:var(--accent);margin-top:.5rem">
            Total: {{ fmt(ventaDetalle.total) }}
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-ghost" @click="detalleAbierto = false">Cerrar</button>
          <button class="btn-primary" @click="generarPDFVenta(ventaDetalle, config)">📄 Descargar PDF</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import { api } from '../services/api'
import { generarPDFVenta } from '../services/pdf'

const auth      = useAuthStore()
const ventas    = ref([])
const clientes  = ref([])
const productos = ref([])
const busqueda  = ref('')
const config    = ref({})

const modalAbierto   = ref(false)
const detalleAbierto = ref(false)
const ventaDetalle   = ref(null)
const guardando      = ref(false)

const form      = ref({ cliId: 1, pago: 'Efectivo' })
const cart      = ref([])
const prodSel   = ref('')
const tablaPrec = ref('p1')
const cantSel   = ref(1)
const precioSel = ref(0)

const fmt  = n => new Intl.NumberFormat('es-CO', { style:'currency', currency:'COP', maximumFractionDigits:0 }).format(n || 0)
const fmtD = d => d ? new Date(d).toLocaleString('es-CO', { day:'2-digit', month:'2-digit', year:'2-digit', hour:'2-digit', minute:'2-digit' }) : '—'

const totalCart = computed(() => cart.value.reduce((s, i) => s + i.sub, 0))

const ventasFiltradas = computed(() => {
  const s = busqueda.value.toLowerCase()
  return (ventas.value || []).filter(v =>
    String(v.id_venta).includes(s) ||
    (v.cliNom || '').toLowerCase().includes(s)
  )
})

function seleccionarProd() {
  if (!prodSel.value) return
  precioSel.value = prodSel.value[tablaPrec.value] || 0
}

function agregarItem() {
  if (!prodSel.value) return alert('Selecciona un producto')
  if (!precioSel.value) return alert('El precio debe ser mayor a 0')
  const cant = cantSel.value || 1
  cart.value.push({
    id:     prodSel.value.id,
    nombre: prodSel.value.nombre,
    cant,
    precio: precioSel.value,
    sub:    cant * precioSel.value,
  })
  prodSel.value   = ''
  cantSel.value   = 1
  precioSel.value = 0
}

function abrirModal() {
  cart.value = []
  form.value = { cliId: 1, pago: 'Efectivo' }
  modalAbierto.value = true
}

function verDetalle(v) {
  ventaDetalle.value  = v
  detalleAbierto.value = true
}

async function guardar() {
  if (!cart.value.length) return alert('Agrega al menos un producto')
  guardando.value = true
  try {
    await api.crearVenta({
      cliId:     form.value.cliId,
      pago:      form.value.pago,
      items:     cart.value,
      usuarioId: auth.user.id_usuario,
    })
    modalAbierto.value = false
    await cargar()
  } catch(e) {
    alert(e.response?.data?.msg || 'Error al guardar')
  } finally {
    guardando.value = false
  }
}

async function anular(id) {
  if (!confirm(`¿Anular venta #${id}?`)) return
  await api.anularVenta(id)
  await cargar()
}

async function cargar() {
  const [v, c, p, cfg] = await Promise.all([
    api.getVentas(),
    api.getClientes(),
    api.getProductos(),
    api.getConfig(),
  ])
  ventas.value    = v.data.data || []
  clientes.value  = c.data.data || []
  productos.value = (p.data.data || []).filter(p => p.stock > 0)
  config.value    = cfg.data.data || {}
}

onMounted(cargar)
</script>