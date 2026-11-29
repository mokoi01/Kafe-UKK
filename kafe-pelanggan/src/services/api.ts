import { Capacitor } from '@capacitor/core';

const defaultApiBaseUrl =
  Capacitor.isNativePlatform() && Capacitor.getPlatform() === 'android'
    ? 'http://10.189.229.191:8000/api'
    : 'http://127.0.0.1:8000/api';

export const API_BASE_URL =
  import.meta.env.VITE_API_BASE_URL ?? defaultApiBaseUrl;

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly code?: string,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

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
      throw new ApiError(messages, response.status, data.code);
    }
    throw new ApiError(
      data.message || 'Terjadi kesalahan pada server.',
      response.status,
      data.code,
    );
  }

  return data as T;
}
