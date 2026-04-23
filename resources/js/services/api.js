import axios from 'axios'

const http = axios.create({
    baseURL: '/api',
    headers: { 'Content-Type': 'application/json' }
})

export const api = {
    // Auth
    login:        (u, p)    => http.post('/login', { usuario: u, password: p }),
    cambiarPass:  (d)       => http.post('/cambiar-password', d),

    // Ping
    ping: () => http.get('/ping'),

    // Productos
    getProductos:       ()      => http.get('/productos'),
    crearProducto:      (d)     => http.post('/productos', d),
    actualizarProducto: (id, d) => http.put(`/productos/${id}`, d),
    eliminarProducto:   (id)    => http.delete(`/productos/${id}`),
    stockCritico:       ()      => http.get('/productos/stock-critico'),

    // Clientes
    getClientes:        ()      => http.get('/clientes'),
    crearCliente:       (d)     => http.post('/clientes', d),
    actualizarCliente:  (id, d) => http.put(`/clientes/${id}`, d),
    eliminarCliente:    (id)    => http.delete(`/clientes/${id}`),

    // Proveedores
    getProveedores:       ()      => http.get('/proveedores'),
    crearProveedor:       (d)     => http.post('/proveedores', d),
    actualizarProveedor:  (id, d) => http.put(`/proveedores/${id}`, d),
    eliminarProveedor:    (id)    => http.delete(`/proveedores/${id}`),

    // Ventas
    getVentas:    ()      => http.get('/ventas'),
    crearVenta:   (d)     => http.post('/ventas', d),
    anularVenta:  (id)    => http.patch(`/ventas/${id}/anular`),

    // Alquileres
    getAlquileres:     ()      => http.get('/alquileres'),
    crearAlquiler:     (d)     => http.post('/alquileres', d),
    devolverAlquiler:  (id)    => http.patch(`/alquileres/${id}/devolver`),
    prorrogarAlquiler: (id, d) => http.patch(`/alquileres/${id}/prorroga`, d),
    cambiarEstadoAlquiler: (id, d) => http.patch(`/alquileres/${id}/estado`, d),

    // Cotizaciones
    getCotizaciones:    ()      => http.get('/cotizaciones'),
    crearCotizacion:    (d)     => http.post('/cotizaciones', d),
    eliminarCotizacion: (id)    => http.delete(`/cotizaciones/${id}`),

    // Caja
    getCaja:          ()  => http.get('/caja'),
    operarCaja:       (d) => http.post('/caja', d),
    getMovimientos:   ()  => http.get('/movimientos-caja'),
    crearMovimiento:  (d) => http.post('/movimientos-caja', d),
    getDescuadre:     ()  => http.get('/caja/descuadre'),

    // Reportes
    getDashboard:     ()           => http.get('/reportes/dashboard'),
    getReporteVentas: (tipo, fecha)=> http.get(`/reportes/ventas?tipo=${tipo}&fecha=${fecha}`),
    getGraficos:      (tipo, fecha) => http.get(`/reportes/graficos?tipo=${tipo}&fecha=${fecha}`),

    // Config
    getConfig:    ()  => http.get('/config'),
    guardarConfig:(d) => http.post('/config', d),

    // Usuarios
  getUsuarios:       ()      => http.get('/usuarios'),
  crearUsuario:      (d)     => http.post('/usuarios', d),
  actualizarUsuario: (id, d) => http.put(`/usuarios/${id}`, d),
  eliminarUsuario:   (id)    => http.delete(`/usuarios/${id}`),
  // Compras
  getCompras:   ()  => http.get('/compras'),
  crearCompra:  (d) => http.post('/compras', d),

  // Devoluciones
  getDevoluciones:   ()  => http.get('/devoluciones'),
  crearDevolucion:   (d) => http.post('/devoluciones', d),
}