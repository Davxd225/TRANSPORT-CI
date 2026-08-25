import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { BarChart3, BusFront, CalendarDays, ChevronRight, CircleHelp, LayoutDashboard, LogOut, MapPin, Menu, Users, X } from 'lucide-react';

type View = 'dashboard' | 'trips' | 'stations' | 'buses' | 'agents';
type Company = { name: string; rating: number; reviews_count: number; membership_role: string };
type Trip = { id: number; departure_date: string; departure_time: string; arrival_time: string; price: string; available_seats: number; status: string; departure_station: string; arrival_station: string; bus_label?: string; };
type Agent = { id: number; first_name: string; last_name: string; email: string; is_active: number; role: string };
type Station = { id: number; city: string; name: string; is_active: number };
type Bus = { id: number; label?: string; registration_number: string; bus_type: string; total_seats: number; is_active: number };
type BusFormData = { registration_number: string; label: string; bus_type: string; total_seats: string };
const BUS_TYPES = ['Classique', 'Climatisé', 'VIP'] as const;

const API = 'http://localhost/TransportCI/public/index.php?url=';
const AUTH_API = 'http://localhost/TransportCI/api_mobile/login.php';
const fallbackCompany: Company = { name: 'Votre compagnie', rating: 4.8, reviews_count: 1248, membership_role: 'owner' };
const fallbackTrips: Trip[] = [
  { id: 1, departure_date: '2026-08-24', departure_time: '08:00', arrival_time: '12:30', price: '6500', available_seats: 18, status: 'publie', departure_station: 'Gare Adjamé', arrival_station: 'Gare UTB', bus_label: 'Car 01' },
  { id: 2, departure_date: '2026-08-24', departure_time: '14:00', arrival_time: '18:20', price: '7000', available_seats: 7, status: 'publie', departure_station: 'Gare Yopougon', arrival_station: 'Gare centrale', bus_label: 'Car VIP 02' },
  { id: 3, departure_date: '2026-08-25', departure_time: '06:30', arrival_time: '10:40', price: '6000', available_seats: 32, status: 'brouillon', departure_station: 'Gare Adjamé', arrival_station: 'Gare STIF', bus_label: 'Car 03' },
];
const fallbackAgents: Agent[] = [
  { id: 1, first_name: 'Koffi', last_name: 'Yao', email: 'koffi@transportci.ci', is_active: 1, role: 'owner' },
  { id: 2, first_name: 'Awa', last_name: 'Koné', email: 'awa@transportci.ci', is_active: 1, role: 'agent' },
];

async function fetchApi<T>(path: string, token: string | null): Promise<T> {
  const response = await fetch(`${API}${path}`, { headers: token ? { Authorization: `Bearer ${token}` } : {} });
  if (!response.ok) throw new Error(`API ${response.status}`);
  return response.json() as Promise<T>;
}

type LoginResponse = {
  success: boolean;
  token?: string;
  user?: { role: 'client' | 'agent' | 'admin'; nom: string };
  message?: string;
};
type AuthMode = 'login' | 'register';
let googleIdentityInitialized = false;

type GoogleCredentialResponse = { credential: string };
type GoogleAccounts = { id: { initialize: (options: { client_id: string; callback: (response: GoogleCredentialResponse) => void }) => void; renderButton: (element: HTMLElement, options: { theme: string; size: string; width: number }) => void } };

declare global {
  interface Window { google?: { accounts: GoogleAccounts } }
}

function App() {
  const [view, setView] = useState<View>('dashboard');
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [company, setCompany] = useState<Company>(fallbackCompany);
  const [trips, setTrips] = useState<Trip[]>(fallbackTrips);
  const [agents, setAgents] = useState<Agent[]>(fallbackAgents);
  const [stations, setStations] = useState<Station[]>([]);
  const [buses, setBuses] = useState<Bus[]>([]);
  const [showTripForm, setShowTripForm] = useState(false);
  const [token, setToken] = useState<string | null>(() => localStorage.getItem('transportci_company_token'));

  const logout = () => {
    localStorage.removeItem('transportci_company_token');
    setToken(null);
  };

  useEffect(() => {
    if (!token) return;

    Promise.all([
      fetchApi<Company>('api/company/me', token),
      fetchApi<Trip[]>('api/company/trips', token),
      fetchApi<Agent[]>('api/company/agents', token),
      fetchApi<Station[]>('api/company/stations', token),
      fetchApi<Bus[]>('api/company/buses', token),
    ]).then(([companyData, tripData, agentData, stationData, busData]) => {
      setCompany(companyData);
      setTrips(tripData);
      setAgents(agentData);
      setStations(stationData);
      setBuses(busData);
    }).catch(() => undefined);
  }, [token]);

  if (!token) {
    return <LoginScreen onLogin={setToken} />;
  }

  const navItems: { id: View; label: string; icon: typeof LayoutDashboard }[] = [
    { id: 'dashboard', label: 'Vue d’ensemble', icon: LayoutDashboard },
    { id: 'trips', label: 'Trajets', icon: CalendarDays },
    { id: 'stations', label: 'Gares', icon: MapPin },
    { id: 'buses', label: 'Cars & sièges', icon: BusFront },
    { id: 'agents', label: 'Équipe', icon: Users },
  ];

  const title = navItems.find((item) => item.id === view)?.label ?? 'Vue d’ensemble';
  const publishedTrips = trips.filter((trip) => trip.status === 'publie').length;
  const totalSeats = trips.reduce((sum, trip) => sum + trip.available_seats, 0);

  return (
    <div className="app-shell">
      <aside className={`sidebar ${sidebarOpen ? 'sidebar-open' : ''}`}>
        <div className="brand"><div className="brand-mark">TC</div><div><strong>TransportCI</strong><span>Portail compagnie</span></div><button className="icon-button mobile-close" onClick={() => setSidebarOpen(false)} aria-label="Fermer"><X size={18} /></button></div>
        <div className="company-switcher"><span className="mini-label">COMPAGNIE ACTIVE</span><strong>{company.name}</strong><span className="role">{company.membership_role === 'owner' ? 'Administrateur' : 'Agent'}</span></div>
        <nav>{navItems.map(({ id, label, icon: Icon }) => <button key={id} className={view === id ? 'nav-item active' : 'nav-item'} onClick={() => { setView(id); setSidebarOpen(false); }}><Icon size={18} /><span>{label}</span>{view === id && <ChevronRight size={15} />}</button>)}</nav>
        <div className="sidebar-bottom"><button className="nav-item"><CircleHelp size={18} /><span>Centre d’aide</span></button><button className="nav-item logout" onClick={logout}><LogOut size={18} /><span>Déconnexion</span></button></div>
      </aside>
      {sidebarOpen && <button className="sidebar-overlay" onClick={() => setSidebarOpen(false)} aria-label="Fermer le menu" />}
      <main className="main-content">
        <header className="topbar"><button className="icon-button mobile-menu" onClick={() => setSidebarOpen(true)} aria-label="Ouvrir le menu"><Menu size={20} /></button><div><span className="breadcrumb">ESPACE COMPAGNIE /</span><h1>{title}</h1></div><div className="topbar-actions"><button className="help-button"><CircleHelp size={17} /> Aide</button><div className="avatar">{company.name.slice(0, 2).toUpperCase()}</div></div></header>
        {view === 'dashboard' && <Dashboard company={company} trips={trips} publishedTrips={publishedTrips} totalSeats={totalSeats} onCreateTrip={() => setShowTripForm(true)} />}
        {view === 'trips' && <DataTable title="Trajets programmés" subtitle="Planifiez et suivez les départs de votre compagnie." rows={trips.map((trip) => ({ primary: `${trip.departure_station} → ${trip.arrival_station}`, secondary: `${trip.departure_date} · ${trip.departure_time}`, meta: trip.bus_label ?? 'Car non affecté', status: trip.status, value: `${Number(trip.price).toLocaleString()} FCFA` }))} action="Nouveau trajet" onAction={() => setShowTripForm(true)} />}
        {view === 'agents' && <DataTable title="Équipe opérationnelle" subtitle="Gérez les accès des agents affectés à votre compagnie." rows={agents.map((agent) => ({ primary: `${agent.first_name} ${agent.last_name}`, secondary: agent.email, meta: agent.role === 'owner' ? 'Administrateur' : 'Agent de validation', status: agent.is_active ? 'actif' : 'inactif', value: '' }))} action="Inviter un agent" />}
        {view === 'stations' && <StationTable token={token} stations={stations} onCreated={() => window.location.reload()} />}
        {view === 'buses' && <BusTable token={token} buses={buses} onUpdated={reloadBuses} />}
      </main>
      {showTripForm && <TripForm token={token} stations={stations} buses={buses} onClose={() => setShowTripForm(false)} onCreated={() => window.location.reload()} />}
    </div>
  );
}

function LoginScreen({ onLogin }: { onLogin: (token: string) => void }) {
  const [mode, setMode] = useState<AuthMode>('login');
  const [firstName, setFirstName] = useState('');
  const [lastName, setLastName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [companyName, setCompanyName] = useState('');
  const [googleReady, setGoogleReady] = useState(false);
  const companyNameRef = useRef('');
  const googleButton = useRef<HTMLDivElement>(null);

  useEffect(() => {
    companyNameRef.current = companyName;
  }, [companyName]);

  useEffect(() => {
    if (mode !== 'login') return;
    const clientId = import.meta.env.VITE_GOOGLE_CLIENT_ID as string | undefined;
    if (!clientId) return;

    const existingScript = document.getElementById('google-identity-script');
    const initialize = () => {
      if (!window.google || !googleButton.current) return;
      googleButton.current.replaceChildren();
      if (!googleIdentityInitialized) {
        window.google.accounts.id.initialize({ client_id: clientId, callback: handleGoogleCredential });
        googleIdentityInitialized = true;
      }
      window.google.accounts.id.renderButton(googleButton.current, { theme: 'outline', size: 'large', width: 390 });
      setGoogleReady(true);
    };

    if (existingScript) {
      existingScript.addEventListener('load', initialize);
      initialize();
      return () => existingScript.removeEventListener('load', initialize);
    }

    const script = document.createElement('script');
    script.id = 'google-identity-script';
    script.src = 'https://accounts.google.com/gsi/client';
    script.async = true;
    script.defer = true;
    script.onload = initialize;
    document.head.appendChild(script);
  }, [mode]);

  const handleGoogleCredential = async (response: GoogleCredentialResponse) => {
    setError('');
    setLoading(true);
    try {
      const result = await fetch('http://localhost/TransportCI/api_mobile/google_auth.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ id_token: response.credential, company_name: companyNameRef.current.trim() }),
      });
      const data = await result.json() as LoginResponse;
      if (!result.ok || !data.success || !data.token) throw new Error(data.message || 'Connexion Google impossible.');
      localStorage.setItem('transportci_company_token', data.token);
      onLogin(data.token);
    } catch (googleError) {
      setError(googleError instanceof Error ? googleError.message : 'Connexion Google impossible.');
    } finally {
      setLoading(false);
    }
  };

  const submit = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError('');
    setLoading(true);

    try {
      const response = await fetch(mode === 'register' ? 'http://localhost/TransportCI/api_mobile/company_register.php' : AUTH_API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ first_name: firstName.trim(), last_name: lastName.trim(), company_name: companyName.trim(), email: email.trim(), password }),
      });
      const data = await response.json() as LoginResponse;

      if (mode === 'register' && response.ok && data.success) {
        setMode('login');
        setError('Compte créé. Connectez-vous avec votre email et votre mot de passe.');
        return;
      }

      if (!response.ok || !data.success || !data.token || !data.user) {
        throw new Error(data.message || 'Identifiants invalides.');
      }

      if (data.user.role !== 'agent' && data.user.role !== 'admin') {
        throw new Error('Ce compte n’a pas accès à l’espace compagnie.');
      }

      localStorage.setItem('transportci_company_token', data.token);
      onLogin(data.token);
    } catch (loginError) {
      setError(loginError instanceof Error ? loginError.message : 'Connexion impossible.');
    } finally {
      setLoading(false);
    }
  };

  return <main className="login-screen"><div className="login-panel"><div className="brand login-brand"><div className="brand-mark">TC</div><div><strong>TransportCI</strong><span>Portail compagnie</span></div></div><div className="auth-tabs"><button type="button" className={mode === 'login' ? 'auth-tab active' : 'auth-tab'} onClick={() => { setMode('login'); setError(''); }}>Connexion</button><button type="button" className={mode === 'register' ? 'auth-tab active' : 'auth-tab'} onClick={() => { setMode('register'); setError(''); }}>Créer un compte</button></div><p className="eyebrow">ESPACE PROFESSIONNEL</p><h1>{mode === 'login' ? 'Gérez votre réseau avec précision.' : 'Créez l’espace de votre compagnie.'}</h1><p className="login-intro">{mode === 'login' ? 'Connectez-vous pour piloter vos trajets, vos équipes et vos ressources.' : 'Créez d’abord votre compte propriétaire, puis connectez-vous avec email ou Google.'}</p><form onSubmit={submit}>{mode === 'register' && <><label>Prénom<input value={firstName} onChange={(event) => setFirstName(event.target.value)} placeholder="Votre prénom" required /></label><label>Nom<input value={lastName} onChange={(event) => setLastName(event.target.value)} placeholder="Votre nom" required /></label></>}<label>Nom de la compagnie<input value={companyName} onChange={(event) => setCompanyName(event.target.value)} placeholder="TransportCI Express" required={mode === 'register'} /></label><label>Email professionnel<input type="email" value={email} onChange={(event) => setEmail(event.target.value)} placeholder="vous@compagnie.ci" required /></label><label>Mot de passe<input type="password" minLength={8} value={password} onChange={(event) => setPassword(event.target.value)} placeholder="8 caractères minimum" required /></label>{error && <p className={error.startsWith('Compte créé') ? 'login-success' : 'login-error'}>{error}</p>}<button className="primary-button login-button" disabled={loading}>{loading ? 'Traitement...' : mode === 'login' ? 'Se connecter avec email' : 'Créer mon compte compagnie'}</button></form>{mode === 'login' && <><div className="login-divider"><span>ou</span></div><div ref={googleButton} className="google-button" />{!googleReady && <button type="button" className="google-fallback" disabled>Google non configuré</button>}<p className="google-hint">Le compte Google doit utiliser le même email que le compte compagnie.</p></>}</div><div className="login-aside"><span className="aside-kicker">TRANSPORTCI / COMPAGNIES</span><h2>Chaque départ mérite une organisation sereine.</h2><p>Une vue claire sur vos opérations quotidiennes, de la publication d’un trajet à la validation des billets.</p><div className="aside-line" /></div></main>;
}

function StationTable({ token, stations, onCreated }: { token: string; stations: Station[]; onCreated: () => void }) {
  const [showForm, setShowForm] = useState(false);

  return <>
    <DataTable
      title="Gares"
      subtitle="Gérez les points de départ et d’arrivée de votre compagnie."
      rows={stations.map((station) => ({
        primary: station.name,
        secondary: station.city,
        meta: station.is_active ? 'active' : 'inactive',
        status: station.is_active ? 'actif' : 'inactif',
        value: '',
      }))}
      action="Ajouter une gare"
      onAction={() => setShowForm(true)}
    />
    {showForm && <StationForm token={token} onClose={() => setShowForm(false)} onCreated={onCreated} />}
  </>;
}

function StationForm({ token, onClose, onCreated }: { token: string; onClose: () => void; onCreated: () => void }) {
  const [form, setForm] = useState({ city: '', name: '', address: '' });
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);

  const submit = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setSaving(true);
    setError('');

    try {
      const response = await fetch(`${API}api/company/stations`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
        body: JSON.stringify(form),
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Création impossible.');
      onCreated();
    } catch (formError) {
      setError(formError instanceof Error ? formError.message : 'Création impossible.');
    } finally {
      setSaving(false);
    }
  };

  return <div className="modal-backdrop"><form className="modal-card small-modal" onSubmit={submit}>
    <div className="modal-heading"><div><span className="panel-kicker">NOUVELLE GARE</span><h2>Ajouter un point d’arrêt</h2></div><button type="button" className="icon-button" onClick={onClose} aria-label="Fermer"><X size={19} /></button></div>
    <div className="form-grid single-column">
      <label>Ville<input value={form.city} onChange={(event) => setForm({ ...form, city: event.target.value })} required /></label>
      <label>Nom de la gare<input value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} required /></label>
      <label>Adresse <span className="optional">(facultatif)</span><input value={form.address} onChange={(event) => setForm({ ...form, address: event.target.value })} /></label>
    </div>
    {error && <p className="login-error">{error}</p>}
    <div className="modal-actions"><button type="button" className="secondary-button" onClick={onClose}>Annuler</button><button className="primary-button" disabled={saving}>{saving ? 'Enregistrement...' : 'Ajouter la gare'}</button></div>
  </form></div>;
}

function BusTable({ token, buses, onUpdated }: { token: string; buses: Bus[]; onUpdated: () => void }) {
  const [showForm, setShowForm] = useState(false);
  const [editingBus, setEditingBus] = useState<Bus | null>(null);

  const openCreate = () => {
    setEditingBus(null);
    setShowForm(true);
  };

  const openEdit = (bus: Bus) => {
    setEditingBus(bus);
    setShowForm(true);
  };

  const closeForm = () => {
    setShowForm(false);
    setEditingBus(null);
  };

  const deactivate = async (bus: Bus) => {
    if (!window.confirm(`Désactiver le car ${bus.registration_number} ?`)) return;

    try {
      const response = await fetch(`${API}api/company/buses/${bus.id}`, {
        method: 'DELETE',
        headers: { Authorization: `Bearer ${token}` },
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Désactivation impossible.');
      onUpdated();
    } catch (deactivateError) {
      window.alert(deactivateError instanceof Error ? deactivateError.message : 'Désactivation impossible.');
    }
  };

  return <>
    <div className="page">
      <div className="page-heading">
        <div>
          <h2>Cars & sièges</h2>
          <p className="muted">Gérez la flotte de votre compagnie et la capacité de chaque car.</p>
        </div>
        <button className="primary-button" onClick={openCreate}>Ajouter un car</button>
      </div>
      <div className="panel table-panel">
        <div className="table-toolbar">
          <input placeholder="Rechercher..." />
          <button className="filter-button">Filtrer</button>
        </div>
        <div className="table-head bus-table-head">
          <span>Car</span>
          <span>Type</span>
          <span>Statut</span>
          <span>Actions</span>
        </div>
        {buses.length === 0 ? (
          <div className="table-empty">Aucun car enregistré pour le moment.</div>
        ) : buses.map((bus) => (
          <div className="table-row bus-table-row" key={bus.id}>
            <div>
              <strong>{bus.label || bus.registration_number}</strong>
              <small>{bus.label ? bus.registration_number : `${bus.total_seats} places`}</small>
            </div>
            <span>{bus.bus_type}</span>
            <span className={`status status-${bus.is_active ? 'actif' : 'inactif'}`}>{bus.is_active ? 'actif' : 'inactif'}</span>
            <div className="row-actions">
              <button type="button" className="secondary-button row-action" onClick={() => openEdit(bus)}>Éditer</button>
              {bus.is_active ? (
                <button type="button" className="secondary-button row-action danger" onClick={() => deactivate(bus)}>Désactiver</button>
              ) : null}
            </div>
          </div>
        ))}
      </div>
    </div>
    {showForm && <BusForm token={token} bus={editingBus} onClose={closeForm} onSaved={() => { closeForm(); onUpdated(); }} />}
  </>;
}

function BusForm({ token, bus, onClose, onSaved }: { token: string; bus: Bus | null; onClose: () => void; onSaved: () => void }) {
  const [form, setForm] = useState<BusFormData>({
    registration_number: bus?.registration_number ?? '',
    label: bus?.label ?? '',
    bus_type: bus?.bus_type ?? 'Classique',
    total_seats: bus ? String(bus.total_seats) : '',
  });
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);
  const isEdit = Boolean(bus);

  const submit = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setSaving(true);
    setError('');

    try {
      const response = await fetch(`${API}api/company/buses${isEdit ? `/${bus!.id}` : ''}`, {
        method: isEdit ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
        body: JSON.stringify({
          registration_number: form.registration_number.trim(),
          label: form.label.trim(),
          bus_type: form.bus_type,
          total_seats: Number(form.total_seats),
        }),
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Enregistrement impossible.');
      onSaved();
    } catch (formError) {
      setError(formError instanceof Error ? formError.message : 'Enregistrement impossible.');
    } finally {
      setSaving(false);
    }
  };

  return <div className="modal-backdrop"><form className="modal-card small-modal" onSubmit={submit}>
    <div className="modal-heading"><div><span className="panel-kicker">{isEdit ? 'MODIFIER LE CAR' : 'NOUVEAU CAR'}</span><h2>{isEdit ? 'Mettre à jour le car' : 'Ajouter un car'}</h2></div><button type="button" className="icon-button" onClick={onClose} aria-label="Fermer"><X size={19} /></button></div>
    <div className="form-grid single-column">
      <label>Immatriculation<input value={form.registration_number} onChange={(event) => setForm({ ...form, registration_number: event.target.value })} placeholder="AB-123-CD" required /></label>
      <label>Label <span className="optional">(facultatif)</span><input value={form.label} onChange={(event) => setForm({ ...form, label: event.target.value })} placeholder="Car VIP 01" /></label>
      <label>Type<select value={form.bus_type} onChange={(event) => setForm({ ...form, bus_type: event.target.value })} required>{BUS_TYPES.map((type) => <option key={type} value={type}>{type}</option>)}</select></label>
      <label>Nombre de sièges<input type="number" min="1" value={form.total_seats} onChange={(event) => setForm({ ...form, total_seats: event.target.value })} required /></label>
    </div>
    {error && <p className="login-error">{error}</p>}
    <div className="modal-actions"><button type="button" className="secondary-button" onClick={onClose}>Annuler</button><button className="primary-button" disabled={saving}>{saving ? 'Enregistrement...' : isEdit ? 'Enregistrer' : 'Ajouter le car'}</button></div>
  </form></div>;
}

function Dashboard({ company, trips, publishedTrips, totalSeats, onCreateTrip }: { company: Company; trips: Trip[]; publishedTrips: number; totalSeats: number; onCreateTrip: () => void }) {
  return <div className="page"><div className="welcome-row"><div><p className="eyebrow">JEUDI 21 AOÛT 2026</p><h2>Bonjour, équipe {company.name}</h2><p className="muted">Voici la situation opérationnelle de votre réseau aujourd’hui.</p></div><button className="primary-button" onClick={onCreateTrip}><CalendarDays size={17} /> Créer un trajet</button></div><section className="metric-grid"><Metric label="Trajets publiés" value={String(publishedTrips)} note="sur les 30 prochains jours" icon={<CalendarDays />} tone="orange" /><Metric label="Réservations du jour" value="48" note="+12% par rapport à hier" icon={<BarChart3 />} tone="green" /><Metric label="Places disponibles" value={String(totalSeats)} note="sur vos trajets à venir" icon={<BusFront />} tone="blue" /><Metric label="Note moyenne" value={company.rating.toFixed(1)} note={`${company.reviews_count.toLocaleString()} avis clients`} icon={<span className="star">★</span>} tone="yellow" /></section><section className="dashboard-grid"><div className="panel large-panel"><div className="panel-heading"><div><span className="panel-kicker">PLANNING</span><h3>Prochains départs</h3></div><button className="text-button">Voir tous les trajets <ChevronRight size={15} /></button></div><div className="departure-list">{trips.slice(0, 3).map((trip) => <div className="departure" key={trip.id}><div className="date-tile"><strong>{new Date(trip.departure_date).toLocaleDateString('fr-FR', { day: '2-digit' })}</strong><span>{new Date(trip.departure_date).toLocaleDateString('fr-FR', { month: 'short' })}</span></div><div className="departure-route"><strong>{trip.departure_station} <span>→</span> {trip.arrival_station}</strong><span>{trip.departure_time} · {trip.bus_label ?? 'Car à affecter'}</span></div><div className={`status status-${trip.status}`}>{trip.status}</div><strong className="seats-count">{trip.available_seats} places</strong></div>)}</div></div><div className="panel occupancy-panel"><div className="panel-heading"><div><span className="panel-kicker">REMPLISSAGE</span><h3>Performance réseau</h3></div></div><div className="donut"><div><strong>68%</strong><span>rempli</span></div></div><div className="legend-row"><span><i className="dot orange-dot" /> Réservées</span><span><i className="dot pale-dot" /> Disponibles</span></div><p className="panel-footnote">Objectif mensuel <strong>75%</strong></p></div></section></div>;
}

function Metric({ label, value, note, icon, tone }: { label: string; value: string; note: string; icon: ReactNode; tone: string }) { return <div className="metric-card"><div className={`metric-icon ${tone}`}>{icon}</div><span className="metric-label">{label}</span><strong className="metric-value">{value}</strong><span className="metric-note">{note}</span></div>; }
function DataTable({ title, subtitle, action, rows, onAction }: { title: string; subtitle: string; action: string; rows: { primary: string; secondary: string; meta: string; status: string; value: string }[]; onAction?: () => void }) { return <div className="page"><div className="page-heading"><div><h2>{title}</h2><p className="muted">{subtitle}</p></div><button className="primary-button" onClick={onAction}>{action}</button></div><div className="panel table-panel"><div className="table-toolbar"><input placeholder="Rechercher..." /><button className="filter-button">Filtrer</button></div><div className="table-head"><span>Élément</span><span>Détail</span><span>Statut</span><span>Montant</span></div>{rows.map((row) => <div className="table-row" key={row.primary}><div><strong>{row.primary}</strong><small>{row.secondary}</small></div><span>{row.meta}</span><span className={`status status-${row.status}`}>{row.status}</span><strong>{row.value}</strong></div>)}</div></div>; }

function TripForm({ token, stations, buses, onClose, onCreated }: { token: string; stations: Station[]; buses: Bus[]; onClose: () => void; onCreated: () => void }) {
  const [form, setForm] = useState({ departure_station_id: '', arrival_station_id: '', departure_date: '', departure_time: '', arrival_date: '', arrival_time: '', price: '', available_seats: '', bus_id: '', status: 'brouillon' });
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);
  const update = (field: keyof typeof form, value: string) => setForm((current) => ({ ...current, [field]: value }));
  const submit = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault(); setSaving(true); setError('');
    try {
      const response = await fetch(`${API}api/company/trips`, { method: 'POST', headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` }, body: JSON.stringify({ ...form, departure_station_id: Number(form.departure_station_id), arrival_station_id: Number(form.arrival_station_id), bus_id: form.bus_id ? Number(form.bus_id) : null, price: Number(form.price), available_seats: Number(form.available_seats) }) });
      const data = await response.json(); if (!response.ok) throw new Error(data.message || 'Création impossible.'); onCreated();
    } catch (formError) { setError(formError instanceof Error ? formError.message : 'Création impossible.'); } finally { setSaving(false); }
  };
  return <div className="modal-backdrop"><form className="modal-card" onSubmit={submit}><div className="modal-heading"><div><span className="panel-kicker">NOUVEAU TRAJET</span><h2>Programmer un départ</h2></div><button type="button" className="icon-button" onClick={onClose} aria-label="Fermer"><X size={19} /></button></div><div className="form-grid"><label>Gare de départ<select value={form.departure_station_id} onChange={(event) => update('departure_station_id', event.target.value)} required><option value="">Choisir</option>{stations.map((station) => <option key={station.id} value={station.id}>{station.city} · {station.name}</option>)}</select></label><label>Gare d’arrivée<select value={form.arrival_station_id} onChange={(event) => update('arrival_station_id', event.target.value)} required><option value="">Choisir</option>{stations.map((station) => <option key={station.id} value={station.id}>{station.city} · {station.name}</option>)}</select></label><label>Date départ<input type="date" value={form.departure_date} onChange={(event) => update('departure_date', event.target.value)} required /></label><label>Heure départ<input type="time" value={form.departure_time} onChange={(event) => update('departure_time', event.target.value)} required /></label><label>Date arrivée<input type="date" value={form.arrival_date} onChange={(event) => update('arrival_date', event.target.value)} required /></label><label>Heure arrivée<input type="time" value={form.arrival_time} onChange={(event) => update('arrival_time', event.target.value)} required /></label><label>Prix (FCFA)<input type="number" min="0" value={form.price} onChange={(event) => update('price', event.target.value)} required /></label><label>Places disponibles<input type="number" min="1" value={form.available_seats} onChange={(event) => update('available_seats', event.target.value)} required /></label><label>Car<select value={form.bus_id} onChange={(event) => update('bus_id', event.target.value)}><option value="">Affecter plus tard</option>{buses.map((bus) => <option key={bus.id} value={bus.id}>{bus.label || bus.registration_number} · {bus.total_seats} places</option>)}</select></label><label>Statut<select value={form.status} onChange={(event) => update('status', event.target.value)}><option value="brouillon">Brouillon</option><option value="publie">Publier</option></select></label></div>{error && <p className="login-error">{error}</p>}<div className="modal-actions"><button type="button" className="secondary-button" onClick={onClose}>Annuler</button><button className="primary-button" disabled={saving}>{saving ? 'Enregistrement...' : 'Créer le trajet'}</button></div></form></div>;
}

export default App;