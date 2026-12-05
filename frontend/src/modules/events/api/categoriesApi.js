import { apiRequest } from './client.js';

export const listCategories = () => apiRequest('GET', '/categories');
export const createCategory = (name) => apiRequest('POST', '/categories', { name });
export const renameCategory = (id, name) => apiRequest('PUT', `/categories/${id}`, { name });
export const deleteCategory = (id) => apiRequest('DELETE', `/categories/${id}`);
