export const API_BASE_URL = 'http://127.0.0.1:8000/api';

export async function apiRequest<T = any>(
  endpoint: string,
  options: RequestInit = {},
): Promise<T> {
  const token = localStorage.getItem('token');

  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    ...(options.headers as Record<string, string>),
  };

  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const response = await fetch(`${API_BASE_URL}${endpoint}`, {
    ...options,
    headers,
  });

  const data = await response.json();

  if (!response.ok) {
    if (data.errors) {
      const messages = Object.values(data.errors).flat().join('\n');
      throw new Error(messages);
    }
    throw new Error(data.message || 'Terjadi kesalahan pada server.');
  }

  return data as T;
}