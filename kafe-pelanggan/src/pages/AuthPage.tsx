import {
  IonButton,
  IonCard,
  IonCardContent,
  IonCardHeader,
  IonCardTitle,
  IonContent,
  IonInput,
  IonItem,
  IonLabel,
  IonPage,
  IonSegment,
  IonSegmentButton,
  IonText,
} from '@ionic/react';
import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { apiRequest } from '../services/api';

const AuthPage: React.FC = (): React.JSX.Element => {
  const navigate = useNavigate();
  const [mode, setMode] = useState<'login' | 'register'>('login');
  const [nama, setNama] = useState('');
  const [nomorHp, setNomorHp] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e: React.FormEvent): Promise<void> => {
    e.preventDefault();
    setError('');
    setLoading(true);

    try {
      const endpoint = mode === 'login' ? '/login' : '/register';
      const body =
        mode === 'login'
          ? { nomor_hp: nomorHp, password }
          : {
              nama,
              nomor_hp: nomorHp,
              password,
              password_confirmation: passwordConfirmation,
            };

      const res = await apiRequest(endpoint, {
        method: 'POST',
        body: JSON.stringify(body),
      });

      localStorage.setItem('token', res.token);
      localStorage.setItem('user', JSON.stringify(res.user));

      if (res.user.must_change_password) {
        navigate('/ganti-password', { replace: true });
      } else {
        navigate('/home', { replace: true });
      }
    } catch (err: unknown) {
      setError(err instanceof Error ? err.message : 'Gagal memproses.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <IonPage>
      <IonContent className="ion-padding">
        <div style={{ maxWidth: 420, margin: '30px auto' }}>
          <div style={{ textAlign: 'center', marginBottom: 20 }}>
            <h1 style={{ color: '#92400e', fontWeight: 'bold', marginBottom: 4 }}>
              Kedai Kopi Senja
            </h1>
            <p style={{ color: '#78350f', marginTop: 0 }}>
              Pesan langsung dari meja Anda
            </p>
          </div>

          <IonSegment
            value={mode}
            onIonChange={(e): void => {
              setMode(e.detail.value as 'login' | 'register');
              setError('');
            }}
          >
            <IonSegmentButton value="login">
              <IonLabel>Login</IonLabel>
            </IonSegmentButton>
            <IonSegmentButton value="register">
              <IonLabel>Daftar Akun</IonLabel>
            </IonSegmentButton>
          </IonSegment>

          <IonCard style={{ marginTop: 16 }}>
            <IonCardHeader>
              <IonCardTitle>
                {mode === 'login' ? 'Masuk Pelanggan' : 'Registrasi Baru'}
              </IonCardTitle>
            </IonCardHeader>
            <IonCardContent>
              {error && (
                <div
                  style={{
                    background: '#fee2e2',
                    color: '#b91c1c',
                    padding: 10,
                    borderRadius: 8,
                    marginBottom: 12,
                    whiteSpace: 'pre-line',
                  }}
                >
                  {error}
                </div>
              )}

              <form onSubmit={handleSubmit}>
                {mode === 'register' && (
                  <IonItem>
                    <IonInput
                      label="Nama Lengkap"
                      labelPlacement="stacked"
                      value={nama}
                      onIonInput={(e): void => setNama(e.detail.value ?? '')}
                      required
                      placeholder="Contoh: Kendra"
                    />
                  </IonItem>
                )}

                <IonItem>
                  <IonInput
                    label="Nomor HP"
                    labelPlacement="stacked"
                    type="tel"
                    value={nomorHp}
                    onIonInput={(e): void => setNomorHp(e.detail.value ?? '')}
                    required
                    placeholder="0812xxxxxxxx"
                  />
                </IonItem>

                <IonItem>
                  <IonInput
                    label="Password (min. 8 karakter)"
                    labelPlacement="stacked"
                    type="password"
                    value={password}
                    onIonInput={(e): void => setPassword(e.detail.value ?? '')}
                    required
                  />
                </IonItem>

                {mode === 'register' && (
                  <IonItem>
                    <IonInput
                      label="Konfirmasi Password"
                      labelPlacement="stacked"
                      type="password"
                      value={passwordConfirmation}
                      onIonInput={(e): void =>
                        setPasswordConfirmation(e.detail.value ?? '')
                      }
                      required
                    />
                  </IonItem>
                )}

                <IonButton
                  expand="block"
                  type="submit"
                  color="warning"
                  style={{ marginTop: 20 }}
                  disabled={loading}
                >
                  {loading
                    ? 'Memproses...'
                    : mode === 'login'
                      ? 'Masuk'
                      : 'Daftar Sekarang'}
                </IonButton>
              </form>

              {mode === 'login' && (
                <IonText color="medium">
                  <p style={{ fontSize: 12, textAlign: 'center', marginTop: 14 }}>
                    Lupa password? Hubungi kasir untuk melakukan reset password.
                  </p>
                </IonText>
              )}
            </IonCardContent>
          </IonCard>
        </div>
      </IonContent>
    </IonPage>
  );
};

export default AuthPage;