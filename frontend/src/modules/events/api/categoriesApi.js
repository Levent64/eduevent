import { apiRequest } from './client.js';

export const listCategories = () => apiRequest('GET', '/api/categories');
export const createCategory = (name) => apiRequest('POST', '/api/categories', { name });
export const renameCategory = (id, name) => apiRequest('PUT', `/api/categories/${id}`, { name });
export const deleteCategory = (id) => apiRequest('DELETE', `/api/categories/${id}`);
