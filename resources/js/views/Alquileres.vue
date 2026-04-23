<template>
  <div>
    <div class="view-toolbar">
      <button class="btn-primary" @click="abrirModal">+ Nuevo alquiler</button>
      <div class="filter-tabs">
        <button class="tab-btn" :class="{ active: filtro === 'todos' }"    @click="filtro = 'todos'">Todos</button>
        <button class="tab-btn" :class="{ active: filtro === 'En curso' }" @click="filtro = 'En curso'">En curso</button>
        <button class="tab-btn" :class="{ active: filtro === 'En mora' }"  @click="filtro = 'En mora'">En mora</button>
        <button class="tab-btn" :class="{ active: filtro === 'Vencido' }"  @click="filtro = 'Vencido'">Vencidos</button>
        <button class="tab-btn" :class="{ active: filtro === 'Devuelto' }" @click="filtro = 'Devuelto'">Devueltos</button>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>#</th><th>Cliente</th><th>Cédula</th><th>Inicio</th><th>Fin</th><th>Total</th><th>Estado</th><th>Acciones</th></tr>
        </thead>
        <tbody>
          <tr v-if="!filtrados.length">
            <td colspan="8" style="text-align:center;color:var(--text3);padding:2rem">Sin alquileres</td>
          </tr>
          <tr v-for="a in filtrados" :key="a.id_alquiler">
            <td class="mono">#{{ a.id_alquiler }}</td>
            <td>{{ a.cliente || '—' }}</td>
            <td class="mono">{{ a.cedula || '—' }}</td>
            <td>{{ fmtD(a.ini) }}</td>
            <td>{{ fmtD(a.fin) }}</td>
            <td class="mono">{{ fmt(a.total) }}</td>
            <td>
              <span class="badge" :class="badgeAlq(a.estado)">{{ a.estado }}</span>
            </td>
            <td class="actions">
              <button class="btn-icon view" @click="verDetalle(a)" title="Ver detalle">🧾</button>
              <button class="btn-icon" @click="descargarPDF(a)" title="Descargar PDF" style="color:var(--red)">📄</button>
              <button class="btn-icon del" v-if="a.estado === 'En curso'" @click="devolver(a.id_alquiler)" title="Devolver">↩️</button>
              <button class="btn-icon" v-if="a.estado === 'En curso' || a.estado === 'En mora'" @click="abrirProrroga(a)" title="Prorrogar" style="color:var(--accent)">📅</button>
              <button class="btn-icon edit" @click="editarEstado(a)" title="Cambiar estado">🔄</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal nuevo alquiler -->
    <div class="modal-overlay" :class="{ open: modalAbierto }" @click.self="modalAbierto = false">
      <div class="modal-box" style="max-width:680px">
        <button class="modal-close" @click="modalAbierto = false">✕</button>
        <h3 class="modal-title">Nuevo Alquiler</h3>
        <div class="modal-body">

          <div class="form-row">
            <div class="form-group">
              <label>Nombre cliente</label>
              <input v-model="form.cliente" placeholder="Nombre completo" />
            </div>
            <div class="form-group">
              <label>Cédula</label>
              <input v-model="form.cedula" placeholder="Número de cédula" />
            </div>
            <div class="form-group">
              <label>Teléfono</label>
              <input v-model="form.tel" placeholder="Teléfono" />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Fecha inicio</label>
              <input v-model="form.ini" type="date" />
            </div>
            <div class="form-group">
              <label>Fecha fin</label>
              <input v-model="form.fin" type="date" />
            </div>
            <div class="form-group">
              <label>Días</label>
              <input :value="diasCalculados" readonly style="background:var(--bg2);cursor:default" />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Herramienta</label>
              <select v-model="prodSel">
                <option value="">— Seleccionar —</option>
                <option v-for="p in productos" :key="p.id" :value="p">
                  {{ p.nombre }} (stock: {{ p.stock }})
                </option>
              </select>
            </div>
            <div class="form-group">
              <label>Cantidad</label>
              <input v-model.number="cantSel" type="number" min="1" />
            </div>
            <div class="form-group">
              <label>Precio / día</label>
              <input v-model.number="precioDiaSel" type="number" min="0" />
            </div>
          </div>

          <button class="btn-primary" style="width:100%;margin-bottom:1rem" @click="agregarItem">
            + Agregar herramienta
          </button>

          <div v-if="cart.length">
            <table class="data-table">
              <thead>
                <tr><th>Herramienta</th><th>Cant.</th><th>$/día</th><th>Subtotal</th><th></th></tr>
              </thead>
              <tbody>
                <tr v-for="(it, idx) in cart" :key="idx">
                  <td>{{ it.nombre }}</td>
                  <td class="mono">{{ it.cant }}</td>
                  <td class="mono">{{ fmt(it.pd) }}</td>
                  <td class="mono">{{ fmt(it.cant * it.pd * diasCalculados) }}</td>
                  <td><button class="btn-icon del" @click="cart.splice(idx, 1)">✕</button></td>
                </tr>
              </tbody>
            </table>
            <div style="text-align:right;font-weight:800;color:var(--accent);margin-top:.5rem">
              Total: {{ fmt(totalCart) }}
            </div>
          </div>
          <p v-else class="muted" style="text-align:center;padding:.5rem">Sin herramientas agregadas</p>

          <div class="form-group" style="margin-top:1rem">
            <label>Observaciones</label>
            <input v-model="form.notas" placeholder="Opcional" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-ghost" @click="modalAbierto = false">Cancelar</button>
          <button class="btn-primary" @click="guardar" :disabled="guardando">
            {{ guardando ? 'Guardando...' : 'Registrar alquiler' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal detalle -->
    <div class="modal-overlay" :class="{ open: detalleAbierto }" @click.self="detalleAbierto = false">
      <div class="modal-box" v-if="alqDetalle">
        <button class="modal-close" @click="detalleAbierto = false">✕</button>
        <h3 class="modal-title">Alquiler #{{ alqDetalle.id_alquiler }}</h3>
        <div class="modal-body">
          <div class="form-row" style="margin-bottom:.75rem;gap:1.5rem">
            <div><span style="color:var(--text2)">Cliente: </span><strong>{{ alqDetalle.cliente }}</strong></div>
            <div><span style="color:var(--text2)">Cédula: </span><strong>{{ alqDetalle.cedula || '—' }}</strong></div>
            <div><span style="color:var(--text2)">Teléfono: </span><strong>{{ alqDetalle.tel || '—' }}</strong></div>
          </div>
          <div class="form-row" style="margin-bottom:.75rem;gap:1.5rem">
            <div><span style="color:var(--text2)">Inicio: </span><strong>{{ fmtD(alqDetalle.ini) }}</strong></div>
            <div><span style="color:var(--text2)">Fin: </span><strong>{{ fmtD(alqDetalle.fin) }}</strong></div>
            <div>
              <span style="color:var(--text2)">Estado: </span>
              <span class="badge" :class="badgeAlq(alqDetalle.estado)">{{ alqDetalle.estado }}</span>
            </div>
          </div>
          <table class="data-table">
            <thead><tr><th>Herramienta</th><th>Cant.</th><th>$/día</th><th>Subtotal</th></tr></thead>
            <tbody>
              <tr v-for="(it, idx) in alqDetalle.items" :key="idx">
                <td>{{ it.prodNom }}</td>
                <td class="mono">{{ it.cant }}</td>
                <td class="mono">{{ fmt(it.pd) }}</td>
                <td class="mono">{{ fmt(it.cant * it.pd) }}</td>
              </tr>
            </tbody>
          </table>
          <div style="text-align:right;font-size:1.1rem;font-weight:800;color:var(--accent);margin-top:.5rem">
            Total: {{ fmt(alqDetalle.total) }}
          </div>
          <p v-if="alqDetalle.notas" style="margin-top:.5rem;color:var(--text2)">
            Observaciones: {{ alqDetalle.notas }}
          </p>
        </div>
        <div class="modal-footer">
          <button class="btn-ghost" @click="detalleAbierto = false">Cerrar</button>
          <button class="btn-primary" @click="descargarPDF(alqDetalle)">📄 Descargar PDF</button>
        </div>
      </div>
    </div>

    <!-- Modal prórroga -->
    <div class="modal-overlay" :class="{ open: prorrogaModal }" @click.self="prorrogaModal = false">
      <div class="modal-box" style="max-width:380px" v-if="alqProrroga">
        <button class="modal-close" @click="prorrogaModal = false">✕</button>
        <h3 class="modal-title">Prorrogar alquiler</h3>
        <div class="modal-body">
          <p style="margin-bottom:1rem;color:var(--text2)">
            Alquiler #{{ alqProrroga.id_alquiler }} —
            Fin actual: <strong>{{ fmtD(alqProrroga.fin) }}</strong>
          </p>
          <div class="form-group">
            <label>Nueva fecha de fin</label>
            <input v-model="nuevaFecha" type="date" :min="alqProrroga.fin" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-ghost" @click="prorrogaModal = false">Cancelar</button>
          <button class="btn-primary" @click="confirmarProrroga">Guardar</button>
        </div>
      </div>
    </div>

    <!-- Modal cambiar estado -->
    <div class="modal-overlay" :class="{ open: estadoModal }" @click.self="estadoModal = false">
      <div class="modal-box" style="max-width:380px" v-if="alqEstado">
        <button class="modal-close" @click="estadoModal = false">✕</button>
        <h3 class="modal-title">Cambiar estado</h3>
        <div class="modal-body">
          <p style="margin-bottom:1rem;color:var(--text2)">
            Alquiler #{{ alqEstado.id_alquiler }} —
            Estado actual: <strong>{{ alqEstado.estado }}</strong>
          </p>
          <div class="form-group">
            <label>Nuevo estado</label>
            <select v-model="nuevoEstado">
              <option value="En curso">En curso</option>
              <option value="En mora">En mora</option>
              <option value="Devuelto">Devuelto</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-ghost" @click="estadoModal = false">Cancelar</button>
          <button class="btn-primary" @click="confirmarEstado">Guardar</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import { api } from '../services/api'
import { generarPDFAlquiler } from '../services/pdf'

const auth           = useAuthStore()
const alquileres     = ref([])
const productos      = ref([])
const config         = ref({})
const filtro         = ref('todos')
const modalAbierto   = ref(false)
const detalleAbierto = ref(false)
const estadoModal    = ref(false)
const prorrogaModal  = ref(false)
const alqDetalle     = ref(null)
const alqEstado      = ref(null)
const alqProrroga    = ref(null)
const nuevoEstado    = ref('En curso')
const nuevaFecha     = ref('')
const guardando      = ref(false)
const cart           = ref([])
const prodSel        = ref('')
const cantSel        = ref(1)
const precioDiaSel   = ref(0)
const form           = ref({ cliente: '', cedula: '', tel: '', ini: '', fin: '', notas: '' })

const fmt  = n => new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(n || 0)
const fmtD = d => d ? new Date(d).toLocaleDateString('es-CO') : '—'

const diasCalculados = computed(() => {
  if (!form.value.ini || !form.value.fin) return 1
  const dias = Math.ceil((new Date(form.value.fin) - new Date(form.value.ini)) / 86400000)
  return dias > 0 ? dias : 1
})

const totalCart = computed(() =>
  cart.value.reduce((s, i) => s + i.cant * i.pd * diasCalculados.value, 0)
)

const badgeAlq = e => ({
  'En curso': 'badge-green',
  'Devuelto': 'badge-gray',
  'En mora':  'badge-red',
  'Vencido':  'badge-orange',
}[e] || 'badge-gray')

const filtrados = computed(() => {
  const lista = alquileres.value || []
  return filtro.value === 'todos' ? lista : lista.filter(a => a.estado === filtro.value)
})

watch(prodSel, (p) => {
  if (p) precioDiaSel.value = p.palq || 0
})

function abrirModal() {
  cart.value         = []
  form.value         = { cliente: '', cedula: '', tel: '', ini: '', fin: '', notas: '' }
  prodSel.value      = ''
  cantSel.value      = 1
  precioDiaSel.value = 0
  modalAbierto.value = true
}

function verDetalle(a) {
  alqDetalle.value     = a
  detalleAbierto.value = true
}

function descargarPDF(a) {
  generarPDFAlquiler(a, config.value)
}

async function devolver(id) {
  if (!confirm('¿Confirmar devolución de herramientas?')) return
  await api.devolverAlquiler(id)
  await cargar()
}

function abrirProrroga(a) {
  alqProrroga.value  = a
  nuevaFecha.value   = a.fin || ''
  prorrogaModal.value = true
}

async function confirmarProrroga() {
  if (!nuevaFecha.value) return alert('Selecciona una fecha')
  try {
    await api.prorrogarAlquiler(alqProrroga.value.id_alquiler, { nuevaFecha: nuevaFecha.value })
    prorrogaModal.value = false
    await cargar()
  } catch (e) {
    alert('Error al prorrogar el alquiler')
  }
}

function editarEstado(a) {
  alqEstado.value   = a
  nuevoEstado.value = a.estado === 'Devuelto' ? 'Devuelto' : 'En curso'
  estadoModal.value = true
}

async function confirmarEstado() {
  try {
    await api.cambiarEstadoAlquiler(alqEstado.value.id_alquiler, { estado: nuevoEstado.value })
    estadoModal.value = false
    await cargar()
  } catch (e) {
    alert('Error al cambiar estado')
  }
}

function agregarItem() {
  if (!prodSel.value) return alert('Selecciona una herramienta')
  const cant = cantSel.value || 1
  const pd   = precioDiaSel.value || prodSel.value.palq || 0
  cart.value.push({ prodId: prodSel.value.id, nombre: prodSel.value.nombre, cant, pd })
  prodSel.value      = ''
  cantSel.value      = 1
  precioDiaSel.value = 0
}

async function guardar() {
  if (!form.value.cliente) return alert('Ingresa el nombre del cliente')
  if (!form.value.ini || !form.value.fin) return alert('Selecciona las fechas de inicio y fin')
  if (!cart.value.length) return alert('Agrega al menos una herramienta')
  guardando.value = true
  try {
    await api.crearAlquiler({
      cliente:   form.value.cliente,
      cedula:    form.value.cedula,
      tel:       form.value.tel,
      ini:       form.value.ini,
      fin:       form.value.fin,
      notas:     form.value.notas,
      total:     totalCart.value,
      usuarioId: auth.user?.id_usuario ?? 1,
      items:     cart.value.map(i => ({ prodId: i.prodId, cant: i.cant, pd: i.pd })),
    })
    modalAbierto.value = false
    await cargar()
  } catch (e) {
    alert(e.response?.data?.msg || 'Error al guardar el alquiler')
  } finally {
    guardando.value = false
  }
}

async function cargar() {
  const [a, p, cfg] = await Promise.all([
    api.getAlquileres(),
    api.getProductos(),
    api.getConfig(),
  ])
  alquileres.value = a.data.data || []
  productos.value  = p.data.data || []
  config.value     = cfg.data.data || {}
}

onMounted(cargar)
</script>
