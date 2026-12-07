import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

function parseStoredUser() {
  const raw = localStorage.getItem('usuario')
  if (!raw) return null

  try {
    return JSON.parse(raw)
  } catch (_) {
    localStorage.removeItem('usuario')
    return null
  }
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('token') || '')
  const usuario = ref(parseStoredUser())

  const isAuthenticated = computed(() => Boolean(token.value))

  function setSession(newToken, newUsuario) {
    token.value = newToken
    usuario.value = newUsuario
    localStorage.setItem('token', newToken)
    localStorage.setItem('usuario', JSON.stringify(newUsuario))
  }

  function updateUsuario(newUsuario) {
    usuario.value = { ...usuario.value, ...newUsuario }
    localStorage.setItem('usuario', JSON.stringify(usuario.value))
  }

  function clearSession() {
    token.value = ''
    usuario.value = null
    localStorage.removeItem('token')
    localStorage.removeItem('usuario')
  }

  return {
    token,
    usuario,
    isAuthenticated,
    setSession,
    updateUsuario,
    clearSession
  }
})
