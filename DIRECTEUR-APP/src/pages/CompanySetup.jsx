import React, { useState, useRef } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { Upload, X, Plus, Trash2, CheckCircle2, Building2, AlertCircle, Loader2 } from 'lucide-react';
import { getStoredSession, saveSession, getApiAssetUrl, resolveApiMobileUrl } from '../services/api';

// ─── Constantes ──────────────────────────────────────────────────────────────
const API_BASE = resolveApiMobileUrl('');

const STEPS = [
  { number: 1, label: 'Informations' },
  { number: 2, label: 'Villes' },
  { number: 3, label: 'Gares' },
  { number: 4, label: 'Confirmation' },
];

const CITIES_CI = [
  'Abidjan', 'Bouaké', 'Yamoussoukro', 'Korhogo', 'San-Pédro', 'Daloa',
  'Man', 'Gagnoa', 'Abengourou', 'Divo', 'Bondoukou', 'Sassandra',
  'Ferkessédougou', 'Odienné', 'Touba', 'Bangolo', 'Soubré', 'Agboville',
];

const cityKey = (value) => {
  const key = value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLocaleLowerCase('fr')
    .replace(/[^a-z0-9]/g, '');
  return key === 'yamoussouko' ? 'yamoussoukro' : key;
};

const canonicalCity = (value) => {
  const city = value.trim().replace(/\s+/g, ' ');
  return CITIES_CI.find((knownCity) => cityKey(knownCity) === cityKey(city)) || city;
};

// ─── Barre de progression ─────────────────────────────────────────────────────
function StepBar({ current }) {
  return (
    <div className="flex items-start w-full mb-7">
      {STEPS.map((step, idx) => {
        const isActive = step.number === current;
        const isDone   = step.number < current;
        const isLast   = idx === STEPS.length - 1;
        return (
          <div key={step.number} className={`flex flex-col ${isLast ? 'flex-none' : 'flex-1'}`}>
            <div className={`h-[3px] rounded-full mb-2 ${isActive || isDone ? 'bg-[#2563EB]' : 'bg-slate-200'}`} />
            <span className={`text-[13px] font-${isActive ? 'bold' : 'normal'} ${isActive ? 'text-slate-900' : isDone ? 'text-[#2563EB]' : 'text-slate-400'}`}>
              {step.number}. {step.label}
            </span>
          </div>
        );
      })}
    </div>
  );
}

// ─── Alerte d'erreur inline ───────────────────────────────────────────────────
function InlineError({ message }) {
  if (!message) return null;
  return (
    <div className="flex items-start gap-2.5 bg-rose-50 border border-rose-200 rounded-xl px-3.5 py-3 mb-4 text-rose-700 text-[13px] font-medium">
      <AlertCircle size={15} className="shrink-0 mt-0.5 text-rose-500" />
      {message}
    </div>
  );
}

// ─── Étape 1 : Informations ───────────────────────────────────────────────────
function StepInformations({ data, setData, error }) {
  const fileRef = useRef(null);

  const handleLogoChange = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const url = URL.createObjectURL(file);
    setData({ ...data, logoFile: file, logoPreview: url });
  };

  const handleDrop = (e) => {
    e.preventDefault();
    const file = e.dataTransfer.files[0];
    if (!file) return;
    const url = URL.createObjectURL(file);
    setData({ ...data, logoFile: file, logoPreview: url });
  };

  return (
    <div>
      <h2 className="text-[22px] font-bold text-slate-900 tracking-tight mb-5">Informations</h2>
      <InlineError message={error} />

      {/* Nom de la compagnie */}
      <div className="mb-4">
        <label className="block text-[13px] font-semibold text-slate-700 mb-1.5">
          Nom de la compagnie <span className="text-rose-500">*</span>
        </label>
        <input
          type="text"
          value={data.companyName}
          onChange={(e) => setData({ ...data, companyName: e.target.value })}
          placeholder="TransportCI Express"
          className="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition"
        />
      </div>

      {/* Sigle / Téléphone / Email */}
      <div className="grid grid-cols-3 gap-3 mb-4">
        <div>
          <label className="block text-[13px] font-semibold text-slate-700 mb-1.5">Sigle</label>
          <input
            type="text"
            value={data.sigle}
            onChange={(e) => setData({ ...data, sigle: e.target.value.toUpperCase() })}
            placeholder="TCI"
            maxLength={8}
            className="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition uppercase font-semibold tracking-wide"
          />
        </div>
        <div>
          <label className="block text-[13px] font-semibold text-slate-700 mb-1.5">
            Téléphone <span className="text-rose-500">*</span>
          </label>
          <input
            type="tel"
            value={data.phone}
            onChange={(e) => setData({ ...data, phone: e.target.value })}
            placeholder="07 12 34 56 78"
            className="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition"
          />
        </div>
        <div>
          <label className="block text-[13px] font-semibold text-slate-700 mb-1.5">
            Email <span className="text-rose-500">*</span>
          </label>
          <input
            type="email"
            value={data.email}
            onChange={(e) => setData({ ...data, email: e.target.value })}
            placeholder="direction@compagnie.ci"
            className="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition"
          />
        </div>
      </div>

      {/* Logo upload */}
      <div
        className="border-2 border-dashed border-slate-200 rounded-xl p-7 flex flex-col items-center justify-center cursor-pointer hover:border-blue-300 hover:bg-blue-50/30 transition-all"
        onDrop={handleDrop}
        onDragOver={(e) => e.preventDefault()}
        onClick={() => fileRef.current?.click()}
      >
        {data.logoPreview ? (
          <div className="flex flex-col items-center gap-2">
            <img src={data.logoPreview} alt="Logo" className="h-14 object-contain rounded-lg" />
            <button
              type="button"
              onClick={(e) => { e.stopPropagation(); setData({ ...data, logoFile: null, logoPreview: '' }); }}
              className="text-xs text-rose-500 hover:text-rose-700 font-medium flex items-center gap-1"
            >
              <X size={12} /> Supprimer
            </button>
          </div>
        ) : (
          <div className="flex items-center gap-2 text-slate-400 text-[14px]">
            <Upload size={16} className="text-slate-400" />
            <span>Déposer le logo ou <span className="text-[#2563EB] font-medium">parcourir</span></span>
          </div>
        )}
        <input ref={fileRef} type="file" accept="image/*" className="hidden" onChange={handleLogoChange} />
      </div>
      <p className="text-[11px] text-slate-400 mt-2 text-center">PNG, JPG ou WebP — max 5 Mo (optionnel)</p>
    </div>
  );
}

// ─── Étape 2 : Villes ─────────────────────────────────────────────────────────
function StepVilles({ data, setData, error }) {
  const [newCity, setNewCity] = useState('');

  const addCity = () => {
    const city = canonicalCity(newCity);
    if (!city || data.cities.some((existingCity) => cityKey(existingCity) === cityKey(city))) return;
    setData({ ...data, cities: [...data.cities, city] });
    setNewCity('');
  };

  const removeCity = (city) => setData({ ...data, cities: data.cities.filter((c) => c !== city) });

  const toggleSuggested = (city) => {
    const selectedCity = data.cities.find((existingCity) => cityKey(existingCity) === cityKey(city));
    if (selectedCity) removeCity(selectedCity);
    else setData({ ...data, cities: [...data.cities, canonicalCity(city)] });
  };

  return (
    <div>
      <h2 className="text-[22px] font-bold text-slate-900 tracking-tight mb-1">Villes desservies</h2>
      <p className="text-[14px] text-slate-500 mb-5">Sélectionnez ou ajoutez les villes couverts par votre compagnie.</p>
      <InlineError message={error} />

      {/* Saisie libre */}
      <div className="flex gap-2 mb-5">
        <input
          type="text"
          value={newCity}
          onChange={(e) => setNewCity(e.target.value)}
          onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), addCity())}
          placeholder="Ajouter une ville..."
          className="flex-1 px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition"
        />
        <button
          type="button"
          onClick={addCity}
          className="bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium px-4 py-2.5 rounded-xl transition inline-flex items-center gap-1.5 cursor-pointer"
        >
          <Plus size={16} /> Ajouter
        </button>
      </div>

      {/* Villes suggérées */}
      <div className="mb-5">
        <div className="text-[12px] font-bold text-slate-500 uppercase tracking-wider mb-2.5">Villes principales de Côte d'Ivoire</div>
        <div className="flex flex-wrap gap-2">
          {CITIES_CI.map((city) => {
            const selected = data.cities.includes(city);
            return (
              <button
                key={city}
                type="button"
                onClick={() => toggleSuggested(city)}
                className={`px-3 py-1.5 rounded-lg text-[13px] font-medium border transition cursor-pointer ${selected
                  ? 'bg-[#2563EB] text-white border-[#2563EB]'
                  : 'bg-white text-slate-700 border-slate-200 hover:border-blue-300'}`}
              >
                {city}
              </button>
            );
          })}
        </div>
      </div>

      {/* Villes sélectionnées */}
      {data.cities.length > 0 && (
        <div>
          <div className="text-[12px] font-bold text-slate-500 uppercase tracking-wider mb-2">
            Villes sélectionnées ({data.cities.length})
          </div>
          <div className="flex flex-wrap gap-2">
            {data.cities.map((city) => (
              <span key={city} className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 text-[#2563EB] border border-blue-200 text-[13px] font-medium rounded-lg">
                {city}
                <button type="button" onClick={() => removeCity(city)} className="hover:text-rose-500 transition">
                  <X size={12} />
                </button>
              </span>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}

// ─── Étape 3 : Gares ──────────────────────────────────────────────────────────
function StepGares({ data, setData, error }) {
  const [form, setForm] = useState({ city: canonicalCity(data.cities[0] || ''), name: '', address: '' });

  const addStation = () => {
    if (!form.city || !form.name.trim()) return;
    const station = { id: Date.now(), city: canonicalCity(form.city), name: form.name.trim(), address: form.address.trim() };
    setData({ ...data, stations: [...data.stations, station] });
    setForm({ ...form, name: '', address: '' });
  };

  const removeStation = (id) => setData({ ...data, stations: data.stations.filter((s) => s.id !== id) });

  return (
    <div>
      <h2 className="text-[22px] font-bold text-slate-900 tracking-tight mb-1">Gares & points de départ</h2>
      <p className="text-[14px] text-slate-500 mb-5">Ajoutez les gares où votre compagnie opère dans chaque ville.</p>
      <InlineError message={error} />

      {/* Formulaire d'ajout */}
      <div className="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-5 space-y-3">
        <div className="grid grid-cols-2 gap-3">
          <div>
            <label className="block text-[12px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Ville</label>
            <select
              value={form.city}
              onChange={(e) => setForm({ ...form, city: e.target.value })}
              className="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition"
            >
              {data.cities.length === 0 && <option value="">Aucune ville (retournez à l'étape 2)</option>}
              {data.cities.map((c) => <option key={c} value={c}>{c}</option>)}
            </select>
          </div>
          <div>
            <label className="block text-[12px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Nom de la gare</label>
            <input
              type="text"
              value={form.name}
              onChange={(e) => setForm({ ...form, name: e.target.value })}
              onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), addStation())}
              placeholder="Ex: Gare centrale d'Adjamé"
              className="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition"
            />
          </div>
        </div>
        <div>
          <label className="block text-[12px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Adresse (optionnel)</label>
          <input
            type="text"
            value={form.address}
            onChange={(e) => setForm({ ...form, address: e.target.value })}
            placeholder="Boulevard de la paix, Adjamé..."
            className="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition"
          />
        </div>
        <button
          type="button"
          onClick={addStation}
          disabled={!form.city || !form.name.trim()}
          className="bg-[#2563EB] hover:bg-[#1D4ED8] disabled:opacity-50 text-white text-sm font-medium px-4 py-2 rounded-xl transition inline-flex items-center gap-1.5 cursor-pointer"
        >
          <Plus size={15} /> Ajouter la gare
        </button>
      </div>

      {/* Liste des gares */}
      {data.stations.length === 0 ? (
        <div className="text-center py-8 text-slate-400 text-sm border border-dashed border-slate-200 rounded-xl">
          Aucune gare ajoutée. Vous pouvez en ajouter plus tard depuis votre tableau de bord.
        </div>
      ) : (
        <div className="space-y-2.5">
          {data.stations.map((station) => (
            <div key={station.id} className="flex items-center justify-between bg-white border border-slate-100 rounded-xl px-4 py-3 shadow-sm">
              <div className="flex items-center gap-3">
                <div className="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-600">
                  <Building2 size={15} />
                </div>
                <div>
                  <div className="text-sm font-semibold text-slate-900">{station.name}</div>
                  <div className="text-xs text-slate-500">{station.city}{station.address ? ` · ${station.address}` : ''}</div>
                </div>
              </div>
              <button
                type="button"
                onClick={() => removeStation(station.id)}
                className="text-slate-400 hover:text-rose-500 transition p-1"
              >
                <Trash2 size={15} />
              </button>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}

// ─── Étape 4 : Confirmation ───────────────────────────────────────────────────
function StepConfirmation({ data, error }) {
  return (
    <div>
      <h2 className="text-[22px] font-bold text-slate-900 tracking-tight mb-1">Confirmation</h2>
      <p className="text-[14px] text-slate-500 mb-5">Vérifiez les informations avant de finaliser la création.</p>
      <InlineError message={error} />

      <div className="space-y-4">
        {/* Identité */}
        <div className="bg-slate-50 border border-slate-100 rounded-xl p-4">
          <div className="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-3">Identité de la compagnie</div>
          <div className="grid grid-cols-2 gap-y-2.5 gap-x-6">
            <div>
              <div className="text-xs text-slate-500">Nom</div>
              <div className="text-sm font-semibold text-slate-900">{data.companyName || '—'}</div>
            </div>
            <div>
              <div className="text-xs text-slate-500">Sigle</div>
              <div className="text-sm font-semibold text-slate-900">{data.sigle || '—'}</div>
            </div>
            <div>
              <div className="text-xs text-slate-500">Téléphone</div>
              <div className="text-sm font-semibold text-slate-900">{data.phone || '—'}</div>
            </div>
            <div>
              <div className="text-xs text-slate-500">Email</div>
              <div className="text-sm font-semibold text-slate-900">{data.email || '—'}</div>
            </div>
          </div>
          {data.logoPreview && (
            <div className="mt-3 pt-3 border-t border-slate-100 flex items-center gap-3">
              <div className="text-xs text-slate-500">Logo</div>
              <img src={data.logoPreview} alt="Logo" className="h-8 object-contain rounded" />
            </div>
          )}
        </div>

        {/* Villes */}
        <div className="bg-slate-50 border border-slate-100 rounded-xl p-4">
          <div className="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-3">
            Villes desservies ({data.cities.length})
          </div>
          {data.cities.length === 0 ? (
            <div className="text-sm text-slate-400">Aucune ville sélectionnée.</div>
          ) : (
            <div className="flex flex-wrap gap-1.5">
              {data.cities.map((c) => (
                <span key={c} className="px-2.5 py-1 bg-blue-100 text-blue-700 text-xs font-medium rounded-lg">{c}</span>
              ))}
            </div>
          )}
        </div>

        {/* Gares */}
        <div className="bg-slate-50 border border-slate-100 rounded-xl p-4">
          <div className="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-3">
            Gares ({data.stations.length})
          </div>
          {data.stations.length === 0 ? (
            <div className="text-sm text-slate-400">Aucune gare — à configurer depuis le dashboard.</div>
          ) : (
            <div className="space-y-1.5">
              {data.stations.map((s) => (
                <div key={s.id} className="flex items-center gap-2 text-sm">
                  <CheckCircle2 size={13} className="text-emerald-500 shrink-0" />
                  <span className="font-medium text-slate-800">{s.name}</span>
                  <span className="text-slate-500">— {s.city}</span>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

// ─── Wizard principal ─────────────────────────────────────────────────────────
export default function CompanySetup() {
  const navigate = useNavigate();
  const [step, setStep]         = useState(1);
  const [loading, setLoading]   = useState(false);
  const [submitted, setSubmitted] = useState(false);
  const [stepError, setStepError] = useState('');

  // Pré-remplissage depuis localStorage (données de l'inscription)
  const savedName  = localStorage.getItem('company_register_name')  || '';
  const savedPhone = localStorage.getItem('company_register_phone') || '';
  const savedEmail = localStorage.getItem('company_register_email') || '';

  const [data, setData] = useState({
    companyName:  savedName,
    sigle:        savedName.split(' ').map((w) => w[0]).join('').toUpperCase().slice(0, 4) || '',
    phone:        savedPhone,
    email:        savedEmail,
    logoFile:     null,
    logoPreview:  '',
    cities:       [],
    stations:     [],
  });

  // ── Validation par étape ────────────────────────────────────────────────────
  const validateStep = (currentStep) => {
    setStepError('');
    if (currentStep === 1) {
      if (!data.companyName.trim()) {
        setStepError('Le nom de la compagnie est obligatoire.');
        return false;
      }
      if (!data.phone.trim()) {
        setStepError('Le numéro de téléphone est obligatoire.');
        return false;
      }
      if (!data.email.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) {
        setStepError('Veuillez saisir une adresse e-mail valide.');
        return false;
      }
    }
    if (currentStep === 2 && data.cities.length === 0) {
      setStepError('Ajoutez au moins une ville desservie.');
      return false;
    }
    return true;
  };

  const goNext = () => {
    if (!validateStep(step)) return;
    if (step < 4) setStep(step + 1);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const goBack = () => {
    setStepError('');
    if (step > 1) setStep(step - 1);
    else navigate('/onboarding/start');
  };

  // ── Soumission finale ───────────────────────────────────────────────────────
  const handleFinish = async () => {
    if (!validateStep(step)) return;
    setLoading(true);
    setStepError('');

    try {
      const { token: authToken } = getStoredSession();
      const normalizedCities = Array.from(
        new Map(data.cities.map((city) => {
          const canonical = canonicalCity(city);
          return [cityKey(canonical), canonical];
        })).values(),
      );
      const normalizedStations = data.stations.map((station) => ({
        ...station,
        city: canonicalCity(station.city),
      }));

      // Construction du payload (multipart si logo, JSON sinon)
      let body;
      let headers = { Accept: 'application/json' };
      if (authToken) headers.Authorization = `Bearer ${authToken}`;

      if (data.logoFile) {
        // Upload via FormData pour inclure le fichier
        const fd = new FormData();
        fd.append('companyName', data.companyName.trim());
        fd.append('sigle',       data.sigle.trim());
        fd.append('phone',       data.phone.trim());
        fd.append('email',       data.email.trim());
        fd.append('cities',      JSON.stringify(normalizedCities));
        fd.append('stations',    JSON.stringify(normalizedStations));
        fd.append('logo',        data.logoFile, data.logoFile.name);
        body = fd;
        // NE PAS mettre Content-Type pour FormData (le navigateur le fait)
      } else {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify({
          companyName: data.companyName.trim(),
          sigle:       data.sigle.trim(),
          phone:       data.phone.trim(),
          email:       data.email.trim(),
          cities:      normalizedCities,
          stations:    normalizedStations,
        });
      }

      const response = await fetch(`${API_BASE}/company_setup.php`, {
        method: 'POST',
        headers,
        body,
      });

      const resData = await response.json().catch(() => null);

      if (!response.ok || resData?.success === false) {
        throw new Error(resData?.message || `Erreur serveur (${response.status}).`);
      }

      // ── Mise à jour de la session locale ──────────────────────────────────
      if (resData?.token && resData?.user) {
        await saveSession(resData.token, resData.user);
      } else if (resData?.user) {
        // Token déjà stocké, on met juste à jour le profil user
        const existingToken = authToken;
        if (existingToken) await saveSession(existingToken, resData.user);
      }

      // Mettre à jour le nom de la compagnie dans le localStorage
      if (data.companyName) {
        localStorage.setItem('company_name', data.companyName.trim());
      }
      if (resData?.logo_url) {
        localStorage.setItem('company_logo_url', resData.logo_url);
      }

      // Sauvegarder localement pour persistance hors-ligne
      localStorage.setItem('company_setup_data', JSON.stringify({
        companyName: data.companyName,
        sigle:       data.sigle,
        phone:       data.phone,
        email:       data.email,
        cities:      normalizedCities,
        stations:    normalizedStations,
        logo_url:    resData?.logo_url || null,
      }));

      setSubmitted(true);
      setTimeout(() => navigate('/proprietaire'), 1400);
    } catch (err) {
      console.error('Erreur setup:', err);
      setStepError(err.message || 'Une erreur est survenue. Vérifiez votre connexion et réessayez.');
    } finally {
      setLoading(false);
    }
  };

  // ── Écran de succès ─────────────────────────────────────────────────────────
  if (submitted) {
    return (
      <div className="min-h-screen bg-[#F8FAFC] flex items-center justify-center antialiased font-sans">
        <div className="text-center max-w-sm px-4">
          <div className="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <CheckCircle2 size={34} className="text-emerald-500" />
          </div>
          <h2 className="text-2xl font-bold text-slate-900 mb-2">Compagnie créée !</h2>
          <p className="text-slate-500 text-sm">Redirection vers votre tableau de bord...</p>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#F8FAFC] antialiased font-sans flex flex-col">
      {/* En-tête : marque + barre d'étapes */}
      <div className="w-full max-w-[820px] mx-auto px-4 sm:px-6 pt-8">
        <Link to="/" className="inline-block hover:opacity-85 transition mb-4">
          <img src="/transportci-logo.svg" alt="Transport CI" className="h-[72px] w-[170px] object-contain object-left" />
        </Link>
        <StepBar current={step} />
      </div>

      {/* Carte principale */}
      <div className="w-full max-w-[820px] mx-auto px-4 sm:px-6 flex-1">
        <div className="bg-white rounded-2xl border border-slate-100 shadow-[0_4px_25px_rgba(0,0,0,0.04)] p-7 sm:p-10 mb-6">
          {step === 1 && <StepInformations data={data} setData={setData} error={stepError} />}
          {step === 2 && <StepVilles data={data} setData={setData} error={stepError} />}
          {step === 3 && <StepGares data={data} setData={setData} error={stepError} />}
          {step === 4 && <StepConfirmation data={data} error={stepError} />}
        </div>
      </div>

      {/* Actions bas de page */}
      <div className="w-full max-w-[820px] mx-auto px-4 sm:px-6 pb-10 flex items-center justify-between">
        <button
          type="button"
          onClick={goBack}
          disabled={loading}
          className="px-5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-[15px] font-medium rounded-xl transition cursor-pointer shadow-sm disabled:opacity-60"
        >
          Retour
        </button>

        {step < 4 ? (
          <button
            type="button"
            onClick={goNext}
            className="px-7 py-2.5 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-[15px] font-medium rounded-xl shadow-sm transition cursor-pointer active:scale-[0.98]"
          >
            Continuer
          </button>
        ) : (
          <button
            type="button"
            onClick={handleFinish}
            disabled={loading}
            className="px-7 py-2.5 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-[15px] font-medium rounded-xl shadow-sm transition cursor-pointer disabled:opacity-60 active:scale-[0.98] inline-flex items-center gap-2"
          >
            {loading ? (
              <>
                <Loader2 size={16} className="animate-spin" />
                Création en cours...
              </>
            ) : (
              <>
                Créer ma compagnie
                <CheckCircle2 size={16} />
              </>
            )}
          </button>
        )}
      </div>
    </div>
  );
}
