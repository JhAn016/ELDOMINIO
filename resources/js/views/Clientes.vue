<template>
  <div>
    <div class="view-toolbar">
      <button class="btn-primary" @click="abrirModal()">+ Nuevo cliente</button>
      <input class="search-input" v-model="busqueda" placeholder="Buscar cliente…" />
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>#</th><th>Nombre</th><th>Cédula</th><th>Teléfono</th><th>Correo</th><th>Tipo</th><th>Acciones</th></tr>
        </thead>
        <tbody>
          <tr v-if="!filtrados.length">
            <td colspan="7" style="text-align:center;color:var(--text3);padding:2rem">Sin clientes</td>
          </tr>
          <tr v-for="c in filtrados" :key="c.id_cliente">
            <td class="mono">{{ c.id_cliente }}</td>
            <td><strong>{{ c.nombre }}</strong></td>
            <td class="mono">{{ c.documento || '—' }}</td>
            <td>{{ c.telefono || '—' }}</td>
            <td>{{ c.correo || '—' }}</td>
            <td><span class="badge badge-blue">{{ c.tipo || 'Final' }}</span></td>
            <td class="actions">
              <button class="btn-icon edit" @click="abrirModal(c)">✏️</button>
              <button class="btn-icon del" @click="eliminar(c.id_cliente)">🗑</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="modal-overlay" :class="{ open: modalAbierto }" @click.self="modalAbierto = false">
      <div class="modal-box">
        <button class="modal-close" @click="modalAbierto = false">✕</button>
        <h3 class="modal-title">{{ editId ? 'Editar' : 'Nuevo' }} Cliente</h3>
        <div class="modal-body">
          <div class="form-row">
            <div class="form-group"><label>Nombre *</label><input v-model="form.nombre" /></div>
            <div class="form-group">
              <label>Tipo</label>
              <select v-model="form.tipo">
                <option>Final</option><option>Empresa</option><option>Mayorista</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group"><label>Cédula/NIT</label><input v-model="form.cedula" /></div>
            <div class="form-group"><label>Teléfono</label><input v-model="form.telefono" /></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label>Correo</label><input v-model="form.correo" type="email" /></div>
            <div class="form-group"><label>Dirección</label><input v-model="form.direccion" /></div>
          </div>
          <div class="form-group"><label>Notas</label><textarea v-model="form.notas" rows="2"></textarea></div>
        </div>
        <div class="modal-footer">
          <button class="btn-ghost" @click="modalAbierto = false">Cancelar</button>
          <button class="btn-primary" @click="guardar" :disabled="guardando">{{ guardando ? 'Guardando...' : 'Guardar' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { api } from '../services/api'

const clientes = ref([])
const busqueda = ref('')
const modalAbierto = ref(false)
const guardando = ref(false)
const editId = ref(null)
const formVacio = { nombre:'', tipo:'Final', cedula:'', telefono:'', correo:'', direccion:'', notas:'' }
const form = ref({ ...formVacio })

const filtrados = computed(() => {
  const s = busqueda.value.toLowerCase()
  return clientes.value.filter(c =>
    c.nombre.toLowerCase().includes(s) ||
    (c.documento||'').includes(s) ||
    (c.telefono||'').includes(s)
  )
})

async function cargar() {
  const res = await api.getClientes()
  clientes.value = res.data.data
}

function abrirModal(c = null) {
  editId.value = c ? c.id_cliente : null
  form.value = c ? { nombre:c.nombre, tipo:c.tipo||'Final', cedula:c.documento||'', telefono:c.telefono||'', correo:c.correo||'', direccion:c.direccion||'', notas:c.notas||'' } : { ...formVacio }
  modalAbierto.value = true
}

async function guardar() {
  if (!form.value.nombre) return alert('El nombre es obligatorio')
  guardando.value = true
  try {
    if (editId.value) await api.actualizarCliente(editId.value, form.value)
    else await api.crearCliente(form.value)
    modalAbierto.value = false
    await cargar()
  } catch(e) {
    alert(e.response?.data?.msg || 'Error al guardar')
  } finally {
    guardando.value = false
  }
}

async function eliminar(id) {
  if (!confirm('¿Eliminar cliente?')) return
  await api.eliminarCliente(id)
  await cargar()
}

onMounted(cargar)
</script>