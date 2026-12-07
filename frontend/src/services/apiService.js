import { getApiUrl } from '../config/api'
import { useAuthStore } from '../stores/auth'

async function request(endpoint, { method = 'GET', body = null, isFormData = false } = {}) {
  const baseUrl = await getApiUrl()
  const authStore = useAuthStore()

  const headers = {}
  if (authStore.token) {
    headers['Authorization'] = `Bearer ${authStore.token}`
  }

  const options = {
    method,
    headers
  }

  if (body !== null) {
    if (isFormData) {
      options.body = body
    } else {
      headers['Content-Type'] = 'application/json'
      options.body = JSON.stringify(body)
    }
  }

  const response = await fetch(`${baseUrl}${endpoint}`, options)
  const rawText = await response.text()

  let data
  try {
    data = rawText ? JSON.parse(rawText) : {}
  } catch (_) {
    data = {
      success: false,
      message: `Respuesta inválida del servidor (HTTP ${response.status}).`
    }
  }

  if (response.status === 401) {
    authStore.clearSession()
  }

  return data
}

export const apiService = {
  login(payload) {
    return request('/auth/login.php', { method: 'POST', body: payload })
  },
  registrar(formData) {
    return request('/auth/registrar.php', { method: 'POST', body: formData, isFormData: true })
  },
  perfil() {
    return request('/auth/perfil.php', { method: 'GET' })
  },
  editarPerfil(formData) {
    return request('/auth/editar.php', { method: 'POST', body: formData, isFormData: true })
  },
  logout() {
    return request('/auth/logout.php', { method: 'POST' })
  },
  listarContactos() {
    return request('/contactos/listar.php', { method: 'GET' })
  },
  detalleContacto(id) {
    return request(`/contactos/detalle.php?id=${encodeURIComponent(id)}`, { method: 'GET' })
  },
  crearContacto(formData) {
    return request('/contactos/crear.php', { method: 'POST', body: formData, isFormData: true })
  },
  actualizarContacto(formData) {
    return request('/contactos/actualizar.php', { method: 'POST', body: formData, isFormData: true })
  },
  eliminarContacto(id) {
    return request('/contactos/eliminar.php', { method: 'POST', body: { id } })
  }
}
