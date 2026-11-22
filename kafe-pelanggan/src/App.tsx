import { IonApp, IonRouterOutlet, setupIonicReact } from '@ionic/react';
import { IonReactRouter } from '@ionic/react-router';
import React from 'react';
import { Navigate, Route, Routes } from 'react-router-dom';

import AuthPage from './pages/AuthPage';
import GantiPasswordPage from './pages/GantiPasswordPage';
import Home from './pages/Home';

import '@ionic/react/css/core.css';
import '@ionic/react/css/normalize.css';
import '@ionic/react/css/structure.css';
import '@ionic/react/css/typography.css';
import '@ionic/react/css/padding.css';
import '@ionic/react/css/float-elements.css';
import '@ionic/react/css/text-alignment.css';
import '@ionic/react/css/text-transformation.css';
import '@ionic/react/css/flex-utils.css';
import '@ionic/react/css/display.css';

setupIonicReact();

interface StoredUser {
  role?: string;
  must_change_password?: boolean;
}

function readStoredUser(): StoredUser | null {
  const serializedUser = localStorage.getItem('user');

  if (!serializedUser) {
    return null;
  }

  try {
    const user: unknown = JSON.parse(serializedUser);

    if (typeof user !== 'object' || user === null) {
      return null;
    }

    return {
      role: 'role' in user && typeof user.role === 'string' ? user.role : undefined,
      must_change_password: 'must_change_password' in user && user.must_change_password === true,
    };
  } catch {
    return null;
  }
}

export const RequireCustomer: React.FC<{
  children: React.ReactNode;
  allowPasswordChange?: boolean;
}> = ({ children, allowPasswordChange = false }): React.JSX.Element => {
  const user = readStoredUser();

  if (!localStorage.getItem('token') || user?.role !== 'pelanggan') {
    return <Navigate to="/auth" replace />;
  }

  if (user.must_change_password && !allowPasswordChange) {
    return <Navigate to="/ganti-password" replace />;
  }

  return <>{children}</>;
};

function getInitialPath(): string {
  if (!localStorage.getItem('token')) {
    return '/auth';
  }

  const user = readStoredUser();

  if (user?.role !== 'pelanggan') {
    return '/auth';
  }

  return user.must_change_password ? '/ganti-password' : '/home';
}

const App: React.FC = (): React.JSX.Element => (
  <IonApp>
    <IonReactRouter>
      <IonRouterOutlet>
        <Routes>
          <Route path="/auth" element={<AuthPage />} />
          <Route
            path="/home"
            element={
              <RequireCustomer>
                <Home />
              </RequireCustomer>
            }
          />
          <Route
            path="/ganti-password"
            element={
              <RequireCustomer allowPasswordChange>
                <GantiPasswordPage />
              </RequireCustomer>
            }
          />
          <Route path="/" element={<Navigate to={getInitialPath()} replace />} />
        </Routes>
      </IonRouterOutlet>
    </IonReactRouter>
  </IonApp>
);

export default App;
