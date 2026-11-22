import { render, screen } from '@testing-library/react';
import React from 'react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { beforeEach, expect, test } from 'vitest';

import App, { RequireCustomer } from './App';

beforeEach(() => {
  localStorage.clear();
});

test('renders without crashing', () => {
  const { baseElement } = render(<App />);
  expect(baseElement).toBeDefined();
});

test('redirects customers with a required password change before catalog access', () => {
  localStorage.setItem('token', 'customer-token');
  localStorage.setItem('user', JSON.stringify({ role: 'pelanggan', must_change_password: true }));

  render(
    <MemoryRouter initialEntries={['/home']}>
      <Routes>
        <Route
          path="/home"
          element={
            <RequireCustomer>
              <p>Katalog pelanggan</p>
            </RequireCustomer>
          }
        />
        <Route path="/ganti-password" element={<p>Ganti password</p>} />
      </Routes>
    </MemoryRouter>,
  );

  expect(screen.getByText('Ganti password')).toBeInTheDocument();
  expect(screen.queryByText('Katalog pelanggan')).not.toBeInTheDocument();
});

test('redirects a signed-out user away from the password page', () => {
  localStorage.clear();

  render(
    <MemoryRouter initialEntries={['/ganti-password']}>
      <Routes>
        <Route
          path="/ganti-password"
          element={
            <RequireCustomer allowPasswordChange>
              <p>Ganti password</p>
            </RequireCustomer>
          }
        />
        <Route path="/auth" element={<p>Login pelanggan</p>} />
      </Routes>
    </MemoryRouter>,
  );

  expect(screen.getByText('Login pelanggan')).toBeInTheDocument();
  expect(screen.queryByText('Ganti password')).not.toBeInTheDocument();
});
