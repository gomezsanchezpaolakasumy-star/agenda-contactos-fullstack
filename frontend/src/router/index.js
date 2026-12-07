import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import LoginView from '../views/LoginView.vue'
import RegistroView from '../views/RegistroView.vue'
import ContactosListView from '../views/ContactosListView.vue'
import ContactoDetalleView from '../views/ContactoDetalleView.vue'
import ContactoFormView from '../views/ContactoFormView.vue'
import PerfilView from '../views/PerfilView.vue'

const routes = [
  { path: '/', redirect: '/contactos' },
  { path: '/login', name: 'login', component: LoginView, meta: { guestOnly: true } },
  { path: '/registro', name: 'registro', component: RegistroView, meta: { guestOnly: true } },
  { path: '/contactos', name: 'contactos', component: ContactosListView, meta: { requiresAuth: true } },
  { path: '/contactos/nuevo', name: 'contacto-nuevo', component: ContactoFormView, meta: { requiresAuth: true } },
  { path: '/contactos/:id', name: 'contacto-detalle', component: ContactoDetalleView, meta: { requiresAuth: true } },
  { path: '/contactos/:id/editar', name: 'contacto-editar', component: ContactoFormView, meta: { requiresAuth: true } },
  { path: '/perfil', name: 'perfil', component: PerfilView, meta: { requiresAuth: true } }
]

const router = createRouter({
  history: createWebHashHistory(),
  routes
})

router.beforeEach((to) => {
  const authStore = useAuthStore()

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.meta.guestOnly && authStore.isAuthenticated) {
    return { name: 'contactos' }
  }
})

export default router