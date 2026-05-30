// ─────────────────────────────────────────────
//  Digi Shop — API Config
//  UPDATE BASE_URL to your computer's local IP
//  e.g. http://192.168.1.100/digishop
// ─────────────────────────────────────────────
import AsyncStorage from '@react-native-async-storage/async-storage';

// ⚠️  Change this to your computer's WiFi IP address
// Your phone and computer must be on the same WiFi network
// Find your IP: Windows → ipconfig | Mac → ifconfig | Look for 192.168.x.x
export const BASE_URL = 'http://192.168.1.100/digishop';
export const API_URL  = `${BASE_URL}/api`;

// ── Generic fetch wrapper ─────────────────────
export async function apiRequest(endpoint, method = 'GET', body = null) {
  try {
    const token = await AsyncStorage.getItem('token');
    const headers = { 'Content-Type': 'application/json' };
    if (token) headers['Authorization'] = `Bearer ${token}`;

    const config = { method, headers };
    if (body && method !== 'GET') config.body = JSON.stringify(body);

    const res  = await fetch(`${API_URL}${endpoint}`, config);
    const data = await res.json();
    return { ok: res.ok, status: res.status, data };
  } catch (err) {
    return { ok: false, status: 0, data: { error: 'Network error. Check your connection.' } };
  }
}

// ── Auth ──────────────────────────────────────
export const authAPI = {
  login:    (email, password) => apiRequest('/auth.php', 'POST', { action: 'login', email, password }),
  register: (name, email, password) => apiRequest('/auth.php', 'POST', { action: 'register', name, email, password }),
  me:       () => apiRequest('/auth.php?action=me'),
  changePassword: (current_password, new_password, confirm_password) =>
    apiRequest('/auth.php', 'POST', { action: 'change_password', current_password, new_password, confirm_password }),
};

export const adminSettingsAPI = {
  get:    () => apiRequest('/admin_settings.php'),
  update: (settings) => apiRequest('/admin_settings.php', 'POST', settings),
};

export const adminOrdersAPI = {
  list: (params = {}) => {
    const q = new URLSearchParams(params).toString();
    return apiRequest(`/admin_orders.php${q ? '?' + q : ''}`);
  },
  updateStatus: (order_id, status) => apiRequest('/admin_orders.php', 'POST', { action: 'update_status', order_id, status }),
};

export const adminUsersAPI = {
  list: (params = {}) => {
    const q = new URLSearchParams(params).toString();
    return apiRequest(`/admin_users.php${q ? '?' + q : ''}`);
  },
  ban: (user_id) => apiRequest('/admin_users.php', 'POST', { action: 'ban', user_id }),
  activate: (user_id) => apiRequest('/admin_users.php', 'POST', { action: 'activate', user_id }),
};

export const adminAnalyticsAPI = {
  get: () => apiRequest('/admin_analytics.php'),
};

export const adminCategoriesAPI = {
  list: () => apiRequest('/admin_categories.php'),
  add: (name, slug) => apiRequest('/admin_categories.php', 'POST', { action: 'add', name, slug }),
  remove: (category_id) => apiRequest('/admin_categories.php', 'POST', { action: 'delete', category_id }),
};

// ── Products ──────────────────────────────────
export const productsAPI = {
  list:    (params = {}) => {
    const q = new URLSearchParams(params).toString();
    return apiRequest(`/products.php${q ? '?' + q : ''}`);
  },
  detail:  (id) => apiRequest(`/products.php?id=${id}`),
  reviews: (id) => apiRequest(`/reviews.php?product_id=${id}`),
  addReview: (productId, rating, comment) =>
    apiRequest('/reviews.php', 'POST', { product_id: productId, rating, comment }),
};

// ── Cart ──────────────────────────────────────
export const cartAPI = {
  get:    () => apiRequest('/cart.php'),
  add:    (productId, qty = 1) => apiRequest('/cart.php', 'POST', { action: 'add', product_id: productId, qty }),
  update: (productId, qty)     => apiRequest('/cart.php', 'POST', { action: 'update', product_id: productId, qty }),
  remove: (productId)          => apiRequest('/cart.php', 'POST', { action: 'remove', product_id: productId }),
  clear:  ()                   => apiRequest('/cart.php', 'POST', { action: 'clear' }),
};

// ── Orders ────────────────────────────────────
export const ordersAPI = {
  list:   () => apiRequest('/orders.php'),
  detail: (id) => apiRequest(`/orders.php?id=${id}`),
  place:  (orderData) => apiRequest('/orders.php', 'POST', orderData),
};

// ── Categories ────────────────────────────────
export const categoriesAPI = {
  list: () => apiRequest('/categories.php'),
};

// ── Wishlist ──────────────────────────────────
export const wishlistAPI = {
  get:    () => apiRequest('/wishlist.php'),
  toggle: (productId) => apiRequest('/wishlist.php', 'POST', { product_id: productId }),
};
