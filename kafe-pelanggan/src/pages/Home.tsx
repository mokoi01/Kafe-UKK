import {
  IonAlert,
  IonBadge,
  IonButton,
  IonButtons,
  IonCard,
  IonCardContent,
  IonCardHeader,
  IonCardSubtitle,
  IonCardTitle,
  IonContent,
  IonHeader,
  IonItem,
  IonLabel,
  IonPage,
  IonRefresher,
  IonRefresherContent,
  IonSegment,
  IonSegmentButton,
  IonSelect,
  IonSelectOption,
  IonTitle,
  IonToolbar,
} from '@ionic/react';
import React, { useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { ApiError, apiRequest } from '../services/api';

interface MenuItem {
  id: number;
  nama_menu: string;
  kategori: string;
  harga_jual: number;
  status_ketersediaan: string;
}

const Home: React.FC = (): React.JSX.Element => {
  const navigate = useNavigate();
  const [tab, setTab] = useState<'menu' | 'riwayat'>('menu');
  const [menus, setMenus] = useState<MenuItem[]>([]);
  const [cart, setCart] = useState<Record<number, number>>({});
  const [nomorMeja, setNomorMeja] = useState<number>(1);
  const [metodeBayar, setMetodeBayar] = useState<'Tunai' | 'QRIS'>('Tunai');
  const [riwayat, setRiwayat] = useState<any[]>([]);
  const [alertMsg, setAlertMsg] = useState<{
    header: string;
    message: string;
  } | null>(null);
  const [loading, setLoading] = useState(false);

  const user = JSON.parse(localStorage.getItem('user') || '{}');

  const handleAccessError = useCallback(
    (err: unknown): boolean => {
      if (!(err instanceof ApiError)) {
        return false;
      }

      if (err.status === 401) {
        localStorage.clear();
        navigate('/auth', { replace: true });

        return true;
      }

      if (err.code === 'password_change_required') {
        navigate('/ganti-password', { replace: true });

        return true;
      }

      return false;
    },
    [navigate],
  );

  const refreshData = async (): Promise<void> => {
    try {
      const [menuRes, pesananRes] = await Promise.all([
        apiRequest('/menu'),
        apiRequest('/pesanan'),
      ]);
      setMenus(menuRes.data);
      setRiwayat(pesananRes.data);
    } catch (err: unknown) {
      handleAccessError(err);
    }
  };

  useEffect(() => {
    if (!localStorage.getItem('token') || user.role !== 'pelanggan') {
      navigate('/auth', { replace: true });
      return;
    }

    if (user.must_change_password) {
      navigate('/ganti-password', { replace: true });
      return;
    }

    let isMounted = true;

    const initFetch = async (): Promise<void> => {
      try {
        const [menuRes, pesananRes] = await Promise.all([
          apiRequest('/menu'),
          apiRequest('/pesanan'),
        ]);
        if (isMounted) {
          setMenus(menuRes.data);
          setRiwayat(pesananRes.data);
        }
      } catch (err: unknown) {
        if (isMounted) {
          handleAccessError(err);
        }
      }
    };

    void initFetch();

    return (): void => {
      isMounted = false;
    };
  }, [handleAccessError, navigate, user.must_change_password, user.role]);

  const updateQty = (menuId: number, delta: number): void => {
    setCart((prev) => {
      const next = (prev[menuId] || 0) + delta;
      if (next <= 0) {
        const copy = { ...prev };
        delete copy[menuId];
        return copy;
      }
      return { ...prev, [menuId]: next };
    });
  };

  const subtotal = Object.entries(cart).reduce((sum, [id, qty]) => {
    const m = menus.find((item) => item.id === Number(id));
    return sum + (m ? m.harga_jual * qty : 0);
  }, 0);
  const roundMoney = (value: number): number =>
    Math.round((value + Number.EPSILON) * 100) / 100;
  const serviceCharge = roundMoney(subtotal * 0.05);
  const pajak = roundMoney((subtotal + serviceCharge) * 0.1);
  const totalAkhir = subtotal + serviceCharge + pajak;

  const kirimPesanan = async (): Promise<void> => {
    const items = Object.entries(cart).map(([menu_id, jumlah]) => ({
      menu_id: Number(menu_id),
      jumlah,
    }));

    if (items.length === 0) return;

    setLoading(true);
    try {
      const res = await apiRequest('/pesanan', {
        method: 'POST',
        body: JSON.stringify({
          nomor_meja: nomorMeja,
          metode_bayar: metodeBayar,
          items,
        }),
      });

      setCart({});
      await refreshData();
      setTab('riwayat');
      setAlertMsg({
        header: 'Pesanan Berhasil!',
        message: `Nomor Pesanan: ${res.data.nomor_pesanan}\nSilakan lakukan pembayaran di kasir.`,
      });
    } catch (err: unknown) {
      setAlertMsg({
        header: 'Pesanan Ditolak',
        message:
          err instanceof Error ? err.message : 'Gagal mengirim pesanan.',
      });
    } finally {
      setLoading(false);
    }
  };

  const handleLogout = async (): Promise<void> => {
    try {
      await apiRequest('/logout', { method: 'POST' });
    } catch {
      // abaikan error token expired saat logout
    }
    localStorage.clear();
    navigate('/auth', { replace: true });
  };

  const formatRp = (val: number): string =>
    'Rp ' + Number(val).toLocaleString('id-ID');

  const statusColor = (status: string): string => {
    if (status === 'Baru') return 'warning';
    if (status === 'Diproses') return 'primary';
    if (status === 'Selesai') return 'success';
    return 'danger';
  };

  return (
    <IonPage>
      <IonHeader>
        <IonToolbar color="warning">
          <IonTitle>Kedai Kopi Senja</IonTitle>
          <IonButtons slot="end">
            <IonButton onClick={(): void => navigate('/ganti-password')}>
              Password
            </IonButton>
            <IonButton onClick={handleLogout}>Keluar</IonButton>
          </IonButtons>
        </IonToolbar>
        <IonToolbar>
          <IonSegment
            value={tab}
            onIonChange={(e): void =>
              setTab(e.detail.value as 'menu' | 'riwayat')
            }
          >
            <IonSegmentButton value="menu">
              <IonLabel>Pesan Menu</IonLabel>
            </IonSegmentButton>
            <IonSegmentButton value="riwayat">
              <IonLabel>Status & Struk ({riwayat.length})</IonLabel>
            </IonSegmentButton>
          </IonSegment>
        </IonToolbar>
      </IonHeader>

      <IonContent className="ion-padding">
        <IonRefresher
          slot="fixed"
          onIonRefresh={async (e): Promise<void> => {
            await refreshData();
            e.detail.complete();
          }}
        >
          <IonRefresherContent />
        </IonRefresher>

        <p style={{ marginTop: 0, color: '#555' }}>
          Halo, <strong>{user.nama || 'Pelanggan'}</strong>
        </p>

        {tab === 'menu' ? (
          <>
            {menus.map((menu) => {
              const isHabis = menu.status_ketersediaan !== 'Tersedia';
              const qty = cart[menu.id] || 0;

              return (
                <IonCard key={menu.id} style={{ opacity: isHabis ? 0.6 : 1 }}>
                  <IonCardHeader>
                    <div
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                      }}
                    >
                      <div>
                        <IonCardSubtitle>{menu.kategori}</IonCardSubtitle>
                        <IonCardTitle style={{ fontSize: 17 }}>
                          {menu.nama_menu}
                        </IonCardTitle>
                      </div>
                      <IonBadge color={isHabis ? 'danger' : 'success'}>
                        {menu.status_ketersediaan}
                      </IonBadge>
                    </div>
                  </IonCardHeader>
                  <IonCardContent
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                    }}
                  >
                    <strong style={{ fontSize: 16 }}>
                      {formatRp(menu.harga_jual)}
                    </strong>
                    {!isHabis && (
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 10,
                        }}
                      >
                        {qty > 0 && (
                          <>
                            <IonButton
                              size="small"
                              fill="outline"
                              onClick={(): void => updateQty(menu.id, -1)}
                            >
                              -
                            </IonButton>
                            <strong>{qty}</strong>
                          </>
                        )}
                        <IonButton
                          size="small"
                          color="warning"
                          onClick={(): void => updateQty(menu.id, 1)}
                        >
                          +
                        </IonButton>
                      </div>
                    )}
                  </IonCardContent>
                </IonCard>
              );
            })}

            {subtotal > 0 && (
              <IonCard style={{ border: '2px solid #f59e0b', marginTop: 20 }}>
                <IonCardHeader>
                  <IonCardTitle>Ringkasan Pesanan</IonCardTitle>
                </IonCardHeader>
                <IonCardContent>
                  <IonItem>
                    <IonSelect
                      label="Nomor Meja"
                      value={nomorMeja}
                      onIonChange={(e): void => setNomorMeja(e.detail.value)}
                    >
                      {[1, 2, 3, 4, 5, 6, 7, 8, 9, 10].map((n) => (
                        <IonSelectOption key={n} value={n}>
                          Meja {n}
                        </IonSelectOption>
                      ))}
                    </IonSelect>
                  </IonItem>

                  <IonItem>
                    <IonSelect
                      label="Metode Bayar"
                      value={metodeBayar}
                      onIonChange={(e): void => setMetodeBayar(e.detail.value)}
                    >
                      <IonSelectOption value="Tunai">Tunai</IonSelectOption>
                      <IonSelectOption value="QRIS">QRIS</IonSelectOption>
                    </IonSelect>
                  </IonItem>

                  <div style={{ marginTop: 14, fontSize: 14 }}>
                    <div
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                      }}
                    >
                      <span>Subtotal</span>
                      <span>{formatRp(subtotal)}</span>
                    </div>
                    <div
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                      }}
                    >
                      <span>Service Charge (5%)</span>
                      <span>{formatRp(serviceCharge)}</span>
                    </div>
                    <div
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                      }}
                    >
                      <span>Pajak (10%)</span>
                      <span>{formatRp(pajak)}</span>
                    </div>
                    <hr />
                    <div
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                        fontSize: 16,
                        fontWeight: 'bold',
                      }}
                    >
                      <span>Total Akhir</span>
                      <span>{formatRp(totalAkhir)}</span>
                    </div>
                  </div>

                  <IonButton
                    expand="block"
                    color="warning"
                    style={{ marginTop: 16 }}
                    onClick={kirimPesanan}
                    disabled={loading}
                  >
                    {loading ? 'Mengirim...' : 'Kirim Pesanan'}
                  </IonButton>
                </IonCardContent>
              </IonCard>
            )}
          </>
        ) : (
          <>
            {riwayat.length === 0 && <p>Belum ada riwayat pesanan.</p>}
            {riwayat.map((p) => (
              <IonCard key={p.id}>
                <IonCardHeader>
                  <div
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                    }}
                  >
                    <IonCardTitle style={{ fontSize: 15 }}>
                      {p.nomor_pesanan}
                    </IonCardTitle>
                    <IonBadge color={statusColor(p.status)}>
                      {p.status}
                    </IonBadge>
                  </div>
                  <IonCardSubtitle>
                    Meja {p.nomor_meja} • {p.metode_bayar}
                  </IonCardSubtitle>
                </IonCardHeader>
                <IonCardContent>
                  {p.detail?.map((d: any) => (
                    <div
                      key={d.id}
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                        fontSize: 14,
                      }}
                    >
                      <span>
                        {d.menu?.nama_menu} x{d.jumlah}
                      </span>
                      <span>{formatRp(d.subtotal_item)}</span>
                    </div>
                  ))}
                  <hr />
                  <div style={{ fontSize: 13, color: '#555' }}>
                    <div
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                      }}
                    >
                      <span>Subtotal</span>
                      <span>{formatRp(p.subtotal)}</span>
                    </div>
                    <div
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                      }}
                    >
                      <span>Service (5%)</span>
                      <span>{formatRp(p.service_charge)}</span>
                    </div>
                    <div
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                      }}
                    >
                      <span>Pajak (10%)</span>
                      <span>{formatRp(p.pajak)}</span>
                    </div>
                  </div>
                  <div
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      fontWeight: 'bold',
                      marginTop: 6,
                    }}
                  >
                    <span>Total Bayar</span>
                    <span>{formatRp(p.total_akhir)}</span>
                  </div>
                </IonCardContent>
              </IonCard>
            ))}
          </>
        )}

        <IonAlert
          isOpen={!!alertMsg}
          onDidDismiss={(): void => setAlertMsg(null)}
          header={alertMsg?.header}
          message={alertMsg?.message}
          buttons={['OK']}
        />
      </IonContent>
    </IonPage>
  );
};

export default Home;
