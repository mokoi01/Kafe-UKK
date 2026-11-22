import {
  IonBackButton,
  IonButton,
  IonButtons,
  IonContent,
  IonHeader,
  IonInput,
  IonItem,
  IonPage,
  IonTitle,
  IonToolbar,
} from '@ionic/react';
import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { apiRequest } from '../services/api';

const GantiPasswordPage: React.FC = (): React.JSX.Element => {
  const navigate = useNavigate();
  const [passwordBaru, setPasswordBaru] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [error, setError] = useState('');

  const handleSimpan = async (e: React.FormEvent): Promise<void> => {
    e.preventDefault();
    setError('');
    try {
      await apiRequest('/ganti-password', {
        method: 'POST',
        body: JSON.stringify({
          password_baru: passwordBaru,
          password_baru_confirmation: konfirmasi,
        }),
      });
      const user = JSON.parse(localStorage.getItem('user') || '{}');
      user.must_change_password = false;
      localStorage.setItem('user', JSON.stringify(user));
      alert('Password berhasil diperbarui!');
      navigate('/home', { replace: true });
    } catch (err: unknown) {
      setError(
        err instanceof Error ? err.message : 'Gagal mengganti password.',
      );
    }
  };

  return (
    <IonPage>
      <IonHeader>
        <IonToolbar color="warning">
          <IonButtons slot="start">
            <IonBackButton defaultHref="/home" />
          </IonButtons>
          <IonTitle>Ganti Password</IonTitle>
        </IonToolbar>
      </IonHeader>
      <IonContent className="ion-padding">
        {error && <p style={{ color: 'red' }}>{error}</p>}
        <form onSubmit={handleSimpan}>
          <IonItem>
            <IonInput
              label="Password Baru (min. 8 karakter)"
              labelPlacement="stacked"
              type="password"
              value={passwordBaru}
              onIonInput={(e): void => setPasswordBaru(e.detail.value ?? '')}
              required
            />
          </IonItem>
          <IonItem>
            <IonInput
              label="Konfirmasi Password Baru"
              labelPlacement="stacked"
              type="password"
              value={konfirmasi}
              onIonInput={(e): void => setKonfirmasi(e.detail.value ?? '')}
              required
            />
          </IonItem>
          <IonButton
            expand="block"
            type="submit"
            color="warning"
            style={{ marginTop: 20 }}
          >
            Simpan Password
          </IonButton>
        </form>
      </IonContent>
    </IonPage>
  );
};

export default GantiPasswordPage;