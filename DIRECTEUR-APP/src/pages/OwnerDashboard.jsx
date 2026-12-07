import { useEffect, useMemo, useRef, useState } from "react";
import {
  ArrowRight,
  ArrowUpRight,
  Bell,
  BusFront,
  CalendarDays,
  ChartNoAxesCombined,
  Check,
  ChevronDown,
  ChevronRight,
  CircleDollarSign,
  Clock3,
  Ellipsis,
  Eye,
  ImagePlus,
  LayoutDashboard,
  LifeBuoy,
  LogOut,
  Mail,
  MapPin,
  Menu,
  Plus,
  RefreshCw,
  Search,
  Settings,
  ShieldCheck,
  TicketCheck,
  TrainFront,
  UserRoundPlus,
  UsersRound,
  WalletCards,
  X,
} from "lucide-react";
import { Link } from "react-router-dom";
import {
  apiRequest,
  createCompanyBus,
  createLocalTestStation,
  getApiAssetUrl,
  getStoredSession,
  resolveLocalActivationUrl,
  resolveApiMobileUrl,
  saveSession,
  tokenManager,
} from "../services/api";

const navigation = [
  { id: "dashboard", label: "Tableau de bord", icon: LayoutDashboard },
  { id: "company", label: "Ma compagnie", icon: BusFront },
  { id: "cities", label: "Villes desservies", icon: MapPin },
  { id: "stations", label: "Gares", icon: TrainFront },
  { id: "vehicles", label: "Véhicules", icon: BusFront },
  { id: "trips", label: "Trajets", icon: ArrowRight },
  { id: "tickets", label: "Billets", icon: TicketCheck },
  { id: "sales-map", label: "Paiements", icon: WalletCards },
  { id: "revenue", label: "Revenus", icon: WalletCards },
  {
    id: "settlements",
    label: "Commissions & reversements",
    icon: CircleDollarSign,
  },
  { id: "admins", label: "Administrateurs de ville", icon: UsersRound },
  { id: "history", label: "Historique d’activité", icon: Clock3 },
  { id: "stats", label: "Avis clients", icon: ChartNoAxesCombined },
];

const navigationKeywords = {
  dashboard: "accueil principal",
  company: "entreprise coordonnées identité",
  cities: "ville destination réseau",
  stations: "gare station",
  vehicles: "cars bus flotte plaque immatriculation",
  trips: "itinéraire voyage",
  tickets: "réservation",
  "sales-map": "réservations payées rejetées paiement réservation",
  revenue: "ventes chiffre affaires",
  settlements: "commission reversement paiement règlement",
  admins: "administrateur admin équipe utilisateurs",
  history: "historique journal actions équipe audit activité",
  stats: "avis client note réputation",
};

const busFeatureOptions = [
  "WiFi à bord",
  "Prises USB",
  "Sièges inclinables",
  "Eau offerte",
  "Toilettes",
  "Bagages inclus",
];

function normalizeSearch(value) {
  return value
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .trim()
    .toLowerCase();
}

function formatNotificationDate(value) {
  const date = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(date.getTime())
    ? value
    : date.toLocaleString("fr-FR", {
        day: "2-digit",
        month: "short",
        hour: "2-digit",
        minute: "2-digit",
      });
}

function formatRoleName(role) {
  return {
    assistant: "Propriétaire",
    admin: "Administration",
    admin_ville: "Administrateur de ville",
    chef_gare: "Chef de gare",
    guichetier: "Guichetier",
    agent: "Agent compagnie",
  }[role] || role || "Utilisateur";
}

function formatActivityDetails(details = {}) {
  const labels = {
    name: "Nom compagnie",
    first_name: "Prénom",
    last_name: "Nom",
    email: "E-mail",
    phone: "Téléphone",
    role: "Rôle",
    station_id: "Gare ID",
    city_id: "Ville ID",
    amount: "Montant",
    direction: "Sens",
    reason: "Motif",
    status: "Statut",
    departure_date: "Date de départ",
    departure_station_id: "Gare de départ ID",
    arrival_station_id: "Gare d’arrivée ID",
    registration_number: "Immatriculation",
  };
  if (details.changes) {
    return Object.entries(details.changes)
      .map(([field, change]) => `${labels[field] || field} : ${change.before || "vide"} → ${change.after || "vide"}`)
      .join(" · ");
  }
  return Object.entries(details)
    .map(([field, value]) => `${labels[field] || field} : ${String(value)}`)
    .join(" · ");
}

const money = (amount) =>
  `${new Intl.NumberFormat("fr-FR").format(Number(amount || 0))} FCFA`;

function getOwnerGreeting() {
  return new Date().getHours() >= 18 ? "Bonsoir," : "Bonjour,";
}

function InviteAdminModal({ onClose, onInvite, onPreview, onViewInvitations, cities }) {
  const [form, setForm] = useState({
    firstName: "",
    lastName: "",
    email: "",
    city: cities[0] ?? "",
  });
  const [submitting, setSubmitting] = useState(false);
  const [invitationResult, setInvitationResult] = useState(null);
  const [invitationError, setInvitationError] = useState("");
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));
  return (
    <div
      className="owner-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="owner-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="invite-title"
      >
        <button
          className="owner-icon-button owner-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={18} />
        </button>
        <span className="owner-modal-icon">
          <UserRoundPlus size={21} />
        </span>
        <p className="owner-eyebrow">ACCÈS À VOTRE COMPAGNIE</p>
        <h2 id="invite-title">{invitationResult ? "Invitation créée" : "Inviter un administrateur"}</h2>
        <p className="owner-modal-description">
          Le compte sera enregistré dans votre équipe. L’envoi du lien par e-mail dépend de la configuration du serveur de messagerie.
        </p>
        {invitationResult ? (
              <div className="owner-invitation-success" role="status">
            <p className="owner-invite-note">
              <Check size={16} />
              <span>
                Invitation créée pour <strong>{invitationResult.email}</strong> · {invitationResult.city}.
                {invitationResult.email_sent
                  ? " Le serveur de messagerie a accepté la demande d’envoi."
                  : " L’e-mail n’a pas été envoyé; l’invitation est bien enregistrée."}
              </span>
            </p>
            {invitationResult.preview_available && invitationResult.id && (
              <button
                className="owner-button owner-button-primary owner-submit"
                type="button"
                onClick={() => onPreview({ id: invitationResult.id })}
              >
                <Eye size={16} /> Tester l’espace de l’administrateur
              </button>
            )}
            {invitationResult.activation_url ? (
              <a
                className="owner-button owner-button-primary owner-submit"
                href={invitationResult.activation_url}
                target="_blank"
                rel="noreferrer"
              >
                <ArrowRight size={16} /> Ouvrir la page de création
              </a>
            ) : (
              <p className="owner-modal-description">
                {invitationResult.email_sent
                  ? "Le lien de création est disponible dans l’e-mail envoyé au collaborateur."
                  : "Aucun lien de test n’est disponible. Configurez le serveur de messagerie ou créez une nouvelle invitation en environnement local."}
              </p>
            )}
            <button className="owner-button owner-button-primary owner-submit" type="button" onClick={onViewInvitations}>
              <UsersRound size={16} /> Voir les administrateurs
            </button>
            <button className="owner-button owner-button-secondary owner-submit" type="button" onClick={onClose}>
              Fermer
            </button>
          </div>
        ) : (
        <form
          onSubmit={async (event) => {
            event.preventDefault();
            setSubmitting(true);
            setInvitationError("");
            try {
              const result = await onInvite(form);
              if (result?.success) setInvitationResult(result);
              else setInvitationError(result?.message || "L’invitation n’a pas abouti.");
            } finally {
              setSubmitting(false);
            }
          }}
        >
          <div className="owner-form-row">
            <label>
              Prénom
              <input
                autoFocus
                required
                value={form.firstName}
                onChange={update("firstName")}
                placeholder="Ex. Aminata"
              />
            </label>
            <label>
              Nom
              <input
                required
                value={form.lastName}
                onChange={update("lastName")}
                placeholder="Ex. Koné"
              />
            </label>
          </div>
          <label>
            Adresse e-mail
            <input
              required
              type="email"
              value={form.email}
              onChange={update("email")}
              placeholder="nom@compagnie.ci"
            />
          </label>
          <label>
            Ville à administrer
            <select required value={form.city} onChange={update("city")}>
              <option value="" disabled>Choisir une ville</option>
              {cities.map((city) => (
                <option key={city}>{city}</option>
              ))}
            </select>
          </label>
          <div className="owner-invite-note">
            <Mail size={15} />
            <span>
              Une invitation sera créée pour <strong>{form.city}</strong>.
              Chaque ville ne peut avoir qu’un seul administrateur.
            </span>
          </div>
          {invitationError && <p className="owner-notification-feedback" role="alert">{invitationError}</p>}
          <button
            className="owner-button owner-button-primary owner-submit"
            type="submit"
            disabled={submitting || !form.city}
          >
            <Mail size={16} /> {submitting ? "Envoi..." : "Envoyer l’invitation"}
          </button>
        </form>
        )}
      </section>
    </div>
  );
}

function EditCompanyModal({ onClose, onSubmit, company, owner, phone, submitting, error }) {
  const ownerParts = String(owner.nom || "").split(/\s+/).filter(Boolean);
  const [form, setForm] = useState({
    name: company?.name || "",
    first_name: owner.first_name || ownerParts[0] || "",
    last_name: owner.last_name || ownerParts.slice(1).join(" ") || "",
    email: owner.email || "",
    phone: owner.phone || owner.phone_number || phone || "",
  });
  const [saving, setSaving] = useState(false);
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));

  return (
    <div className="owner-modal-backdrop" onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
      <section className="owner-modal" role="dialog" aria-modal="true" aria-labelledby="edit-company-title">
        <button className="owner-icon-button owner-modal-close" onClick={onClose} aria-label="Fermer"><X size={18} /></button>
        <span className="owner-modal-icon"><Settings size={21} /></span>
        <p className="owner-eyebrow">IDENTITÉ & COORDONNÉES</p>
        <h2 id="edit-company-title">Modifier la fiche</h2>
        <form onSubmit={async (event) => {
          event.preventDefault();
          setSaving(true);
          try {
            if (await onSubmit(form)) onClose();
          } finally {
            setSaving(false);
          }
        }}>
          <label>Nom de la compagnie<input required maxLength={120} value={form.name} onChange={update("name")} /></label>
          <div className="owner-form-row">
            <label>Prénom du responsable<input required maxLength={100} value={form.first_name} onChange={update("first_name")} /></label>
            <label>Nom du responsable<input required maxLength={100} value={form.last_name} onChange={update("last_name")} /></label>
          </div>
          <label>E-mail de contact<input required type="email" maxLength={190} value={form.email} onChange={update("email")} /></label>
          <label>Téléphone<input type="tel" pattern={"(?:[0-9+ .]|\\(|\\)|\\x2d){8,20}"} value={form.phone} onChange={update("phone")} /></label>
          {error && <p className="owner-notification-feedback" role="alert">{error}</p>}
          <button className="owner-button owner-button-primary owner-submit" type="submit" disabled={saving || submitting}>
            <Check size={15} /> {saving || submitting ? "Enregistrement..." : "Enregistrer les modifications"}
          </button>
        </form>
      </section>
    </div>
  );
}

function AddStationModal({ onClose, onSubmit, submitting, error }) {
  const [form, setForm] = useState({
    city: "",
    name: "",
    quartier: "",
    address: "",
    latitude: "",
    longitude: "",
  });
  const [locating, setLocating] = useState(false);
  const [locationError, setLocationError] = useState("");
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));

  function useCurrentLocation() {
    if (!navigator.geolocation) {
      setLocationError(
        "La géolocalisation n’est pas disponible sur cet appareil.",
      );
      return;
    }

    setLocating(true);
    setLocationError("");
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        setForm((current) => ({
          ...current,
          latitude: coords.latitude.toFixed(7),
          longitude: coords.longitude.toFixed(7),
        }));
        setLocating(false);
      },
      () => {
        setLocationError(
          "Position indisponible. Autorise la localisation ou saisis les coordonnées GPS.",
        );
        setLocating(false);
      },
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 },
    );
  }

  return (
    <div
      className="owner-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="owner-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="add-station-title"
      >
        <button
          className="owner-icon-button owner-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={18} />
        </button>
        <span className="owner-modal-icon">
          <TrainFront size={21} />
        </span>
        <p className="owner-eyebrow">RÉSEAU DE LA COMPAGNIE</p>
        <h2 id="add-station-title">Ajouter une gare</h2>
        <p className="owner-modal-description">
          La gare sera enregistrée et proposée comme destination pour les
          trajets.
        </p>
        <form
          onSubmit={async (event) => {
            event.preventDefault();
            if (await onSubmit(form)) onClose();
          }}
        >
          <label>
            Ville
            <input
              required
              maxLength={100}
              value={form.city}
              onChange={update("city")}
              placeholder="Ex. Bouaké"
            />
          </label>
          <label>
            Nom de la gare
            <input
              required
              maxLength={150}
              value={form.name}
              onChange={update("name")}
              placeholder="Ex. Gare routière de Bouaké"
            />
          </label>
          <label>
            Quartier
            <input
              maxLength={100}
              value={form.quartier}
              onChange={update("quartier")}
              placeholder="Ex. Commerce, Air France..."
            />
          </label>
          <label>
            Adresse ou repère
            <input
              maxLength={255}
              value={form.address}
              onChange={update("address")}
              placeholder="Rue, carrefour ou repère proche"
            />
          </label>
          <div className="owner-station-location">
            <div className="owner-form-row">
              <label>
                Latitude
                <input
                  type="number"
                  step="any"
                  min="-90"
                  max="90"
                  value={form.latitude}
                  onChange={update("latitude")}
                  placeholder="Ex. 9.4581"
                />
              </label>
              <label>
                Longitude
                <input
                  type="number"
                  step="any"
                  min="-180"
                  max="180"
                  value={form.longitude}
                  onChange={update("longitude")}
                  placeholder="Ex. -5.6292"
                />
              </label>
            </div>
            <button
              className="owner-button owner-button-secondary"
              type="button"
              onClick={useCurrentLocation}
              disabled={locating}
            >
              <MapPin size={14} />{" "}
              {locating
                ? "Localisation..."
                : "Utiliser la position de cet appareil"}
            </button>
            {locationError && (
              <p className="owner-notification-feedback" role="alert">
                {locationError}
              </p>
            )}
            {form.latitude && form.longitude && (
              <a
                className="owner-link-button"
                href={`https://www.openstreetmap.org/?mlat=${form.latitude}&mlon=${form.longitude}#map=17/${form.latitude}/${form.longitude}`}
                target="_blank"
                rel="noreferrer"
              >
                Vérifier le point sur la carte <ArrowUpRight size={12} />
              </a>
            )}
          </div>
          {error && (
            <p className="owner-notification-feedback" role="alert">
              {error}
            </p>
          )}
          <button
            className="owner-button owner-button-primary owner-submit"
            type="submit"
            disabled={submitting}
          >
            <Plus size={15} />{" "}
            {submitting ? "Enregistrement..." : "Enregistrer la gare"}
          </button>
        </form>
      </section>
    </div>
  );
}

function AddCityModal({ onClose, onSubmit, submitting, error }) {
  const [form, setForm] = useState({ nom: "", region: "" });
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));

  return (
    <div
      className="owner-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section className="owner-modal" role="dialog" aria-modal="true" aria-labelledby="add-city-title">
        <button className="owner-icon-button owner-modal-close" onClick={onClose} aria-label="Fermer">
          <X size={18} />
        </button>
        <span className="owner-modal-icon"><MapPin size={21} /></span>
        <p className="owner-eyebrow">RÉSEAU DE TRANSPORT</p>
        <h2 id="add-city-title">Ajouter une ville</h2>
        <form onSubmit={async (event) => {
          event.preventDefault();
          if (await onSubmit(form)) onClose();
        }}>
          <label>Nom de la ville<input required maxLength={100} value={form.nom} onChange={update("nom")} placeholder="Ex. Korhogo" /></label>
          <label>Région<input maxLength={100} value={form.region} onChange={update("region")} placeholder="Facultatif" /></label>
          {error && <p className="owner-notification-feedback" role="alert">{error}</p>}
          <button className="owner-button owner-button-primary owner-submit" type="submit" disabled={submitting}>
            <Plus size={15} /> {submitting ? "Enregistrement..." : "Enregistrer la ville"}
          </button>
        </form>
      </section>
    </div>
  );
}

function RevenueChart({ rows = [] }) {
  if (rows.length === 0) {
    return (
      <p className="owner-empty-state">
        Aucun paiement confirmé sur les sept derniers jours.
      </p>
    );
  }

  const maxRevenue = Math.max(
    ...rows.map((item) => Number(item.revenue || 0)),
    1,
  );
  const points = rows
    .map((item, index) => {
      const x = rows.length === 1 ? 210 : index * (420 / (rows.length - 1));
      const y = 150 - (Number(item.revenue || 0) / maxRevenue) * 125;
      return `${x},${y}`;
    })
    .join(" ");
  const labels = rows.map((item) => {
    const date = new Date(`${item.activity_date}T12:00:00`);
    return Number.isNaN(date.getTime())
      ? item.activity_date
      : date.toLocaleDateString("fr-FR", { day: "2-digit", month: "2-digit" });
  });
  return (
    <div className="owner-chart-wrap">
      <div className="owner-chart-y">
        <span>{money(maxRevenue)}</span>
        <span>{money(maxRevenue / 2)}</span>
        <span>0 FCFA</span>
      </div>
      <div className="owner-chart-plot">
        <svg
          className="owner-chart-svg"
          viewBox="0 0 420 160"
          preserveAspectRatio="none"
          role="img"
          aria-label="Paiements confirmés sur les sept derniers jours"
        >
          {[10, 45, 80, 115, 150].map((y) => (
            <line
              key={y}
              x1="0"
              x2="420"
              y1={y}
              y2={y}
              className="owner-chart-grid"
            />
          ))}
          <polyline points={points} className="owner-chart-line" />
          {rows.map((item, index) => {
            const x =
              rows.length === 1 ? 210 : index * (420 / (rows.length - 1));
            const y = 150 - (Number(item.revenue || 0) / maxRevenue) * 125;
            return (
              <circle
                key={item.activity_date}
                cx={x}
                cy={y}
                r="3.4"
                className="owner-chart-point"
              />
            );
          })}
        </svg>
        <div className="owner-chart-labels">
          {labels.map((label) => (
            <span key={label}>{label}</span>
          ))}
        </div>
      </div>
    </div>
  );
}

function OwnerToast({ message, onClose }) {
  if (!message) return null;
  return (
    <div className="owner-toast">
      <span>
        <Check size={15} />
      </span>
      {message}
      <button onClick={onClose} aria-label="Fermer">
        <X size={14} />
      </button>
    </div>
  );
}

function CommissionStatement({
  companyName,
  companyStats,
  sales = [],
  salesLoading,
  salesError,
  summaryLoading,
  summaryError,
  onNavigate,
  onRefresh,
}) {
  const gross = Number(companyStats?.gross_revenue || 0);
  const feeRate = 0.10;
  const feeTotal = Math.round(gross * feeRate);
  const netTotal = gross - feeTotal;
  const totalDisplay = summaryLoading
    ? "Chargement…"
    : summaryError
      ? "Indisponible"
      : money(gross);
  const feeDisplay = summaryLoading
    ? "Chargement…"
    : summaryError
      ? "Indisponible"
      : `− ${money(feeTotal)}`;
  const netDisplay = summaryLoading
    ? "Chargement…"
    : summaryError
      ? "Indisponible"
      : money(netTotal);

  return (
    <section className="owner-management-page">
      <div className="owner-admin-intro">
        <div>
          <span className="owner-eyebrow">
            <i /> GESTION COMPTABLE
          </span>
          <h2>Commissions & reversements · {companyName}</h2>
          <p>
            Relevé des paiements confirmés et estimation de la commission plateforme (10%).
          </p>
        </div>
        <div style={{ display: 'flex', gap: '8px' }}>
          <button
            type="button"
            className="owner-primary-button"
            onClick={onRefresh}
            disabled={summaryLoading || salesLoading}
          >
            <RefreshCw size={15} /> Actualiser
          </button>
          <button
            type="button"
            className="owner-primary-button"
            onClick={() => onNavigate && onNavigate("sales-map")}
          >
            <WalletCards size={15} /> Voir les paiements
          </button>
        </div>
      </div>

      <div className="owner-admin-stats" style={{ gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', marginBottom: '24px' }}>
        <article>
          <span className="owner-admin-stat-icon orange"><CircleDollarSign size={18} /></span>
          <span>
            <strong>{totalDisplay}</strong>
            <small>Ventes brutes enregistrées</small>
          </span>
        </article>
        <article>
          <span className="owner-admin-stat-icon pale-orange"><ArrowRight size={18} /></span>
          <span>
            <strong>{feeDisplay}</strong>
            <small>Commission estimée TransportCI (10%)</small>
          </span>
        </article>
        <article>
          <span className="owner-admin-stat-icon green"><Check size={18} /></span>
          <span>
            <strong>{netDisplay}</strong>
            <small>Net estimé avant versement</small>
          </span>
        </article>
        <article>
          <span className="owner-admin-stat-icon green"><Clock3 size={18} /></span>
          <span>
            <strong>Non suivi</strong>
            <small>Versements bancaires non connectés</small>
          </span>
        </article>
      </div>

      <p className="owner-security-note" role="status">
        <Clock3 size={15} /> Les montants proviennent des paiements confirmés. La commission (10%) et le net sont estimatifs ; aucun versement bancaire n’est enregistré ou confirmé par l’application.
      </p>
      {(summaryError || salesError) && (
        <p className="owner-notification-feedback" role="alert">
          {summaryError || salesError}
        </p>
      )}

      <article className="owner-panel owner-admin-list-panel">
        <div className="owner-panel-heading">
          <h2>100 derniers paiements confirmés et commission estimée</h2>
        </div>
        <div className="owner-admin-table-scroll">
          <table className="owner-admin-table">
            <thead>
              <tr>
                <th>Référence</th>
                <th>Date d’encaissement</th>
                <th>Trajet</th>
                <th>Passager</th>
                <th>Moyen de paiement</th>
                <th>Montant encaissé</th>
                <th>Commission estimée (10%)</th>
                <th>Net estimé</th>
              </tr>
            </thead>
            <tbody>
              {sales.slice(0, 100).map((sale) => {
                const price = Number(sale.total_price || 0);
                const fee = Math.round(price * 0.1);
                const net = price - fee;
                return (
                  <tr key={sale.id}>
                    <td><strong>{sale.reservation_code}</strong></td>
                    <td>{sale.sale_at ? formatNotificationDate(sale.sale_at) : "—"}</td>
                    <td>{sale.route}</td>
                    <td>{sale.passenger_name}</td>
                    <td>{sale.payment_method || "—"}</td>
                    <td>{money(price)}</td>
                    <td style={{ color: '#E11D48', fontWeight: 600 }}>− {money(fee)}</td>
                    <td style={{ color: '#059669', fontWeight: 700 }}>{money(net)}</td>
                  </tr>
                );
              })}
              {salesLoading && (
                <tr>
                  <td colSpan="8" className="owner-empty-state">
                    Chargement des paiements confirmés…
                  </td>
                </tr>
              )}
              {!salesLoading && !salesError && sales.length === 0 && (
                <tr>
                  <td colSpan="8" className="owner-empty-state">
                    Aucun paiement confirmé pour le moment.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </article>
    </section>
  );
}

export default function OwnerDashboard() {
  const [previewingAdminId, setPreviewingAdminId] = useState(null);
  const [activePage, setActivePage] = useState("dashboard");
  const [greeting, setGreeting] = useState(() => getOwnerGreeting());
  const [profileUser, setProfileUser] = useState(() => {
    try {
      return (
        JSON.parse(localStorage.getItem("transportci_auth_user") || "{}") || {}
      );
    } catch {
      return {};
    }
  });

  const [setupData] = useState(() => {
    try {
      return (
        JSON.parse(localStorage.getItem("company_setup_data") || "{}") || {}
      );
    } catch {
      return {};
    }
  });

  const [dbData, setDbData] = useState(null);

  useEffect(() => {
    let isMounted = true;
    async function fetchCompanyInfo() {
      const [companyResult, cityResult, stationResult] =
        await Promise.allSettled([
          apiRequest("/api/company/me"),
          profileUser.role === "assistant"
            ? apiRequest("/api/admin/villes")
            : Promise.resolve(null),
          apiRequest("/api/company/stations"),
        ]);

      if (!isMounted) return;

      const company =
        companyResult.status === "fulfilled" ? companyResult.value : null;
      const cityResponse =
        cityResult.status === "fulfilled" ? cityResult.value : null;
      const stationResponse =
        stationResult.status === "fulfilled" ? stationResult.value : null;
      const stations = Array.isArray(stationResponse) ? stationResponse : [];
      const cityNames = Array.isArray(cityResponse?.data)
        ? cityResponse.data.map((city) => city.nom).filter(Boolean)
        : [];
      const availableCities = cityNames.length
        ? cityNames
        : [...new Set(stations.map((station) => station.city).filter(Boolean))];

      setDbData({ company, cities: availableCities, stations });
      if (companyResult.status === "rejected") {
        console.warn("Chargement de la compagnie:", companyResult.reason);
      }
    }

    fetchCompanyInfo();
    return () => {
      isMounted = false;
    };
  }, [profileUser.role]);

  const companyName =
    dbData?.company?.name ||
    profileUser.company_name ||
    localStorage.getItem("company_name") ||
    setupData?.companyName ||
    localStorage.getItem("company_register_name") ||
    "Ma Compagnie";
  const profileName =
    dbData?.user?.nom ||
    profileUser.nom ||
    [profileUser.first_name, profileUser.last_name].filter(Boolean).join(" ") ||
    localStorage.getItem("company_register_manager") ||
    "Directeur";
  const companyPhone =
    dbData?.user?.phone ||
    profileUser.phone ||
    setupData?.phone ||
    localStorage.getItem("company_register_phone") ||
    "Non renseigné";
  const companyEmail =
    dbData?.company?.contact_email ||
    dbData?.user?.email ||
    profileUser.email ||
    setupData?.email ||
    localStorage.getItem("company_register_email") ||
    "Non renseigné";

  const cities = useMemo(() => {
    return dbData?.cities || [];
  }, [dbData]);

  const stations = useMemo(() => {
    return dbData?.stations || [];
  }, [dbData]);
  const localStationTestUser =
    process.env.NODE_ENV !== 'production' &&
    profileUser.role === "chef_gare" &&
    /^local-test-chef-gare-\d+@transportci\.test$/.test(
      profileUser.email || "",
    );
  const canAddStation =
    localStationTestUser || ["assistant", "admin"].includes(profileUser.role);
  const canManageCities = profileUser.role === "assistant";
  const canEditCompany = ["assistant", "admin"].includes(profileUser.role);
  const canManageVehicles = ["assistant", "admin"].includes(profileUser.role);

  const [buses, setBuses] = useState([]);
  const [busesLoading, setBusesLoading] = useState(false);
  const [fleetLimit, setFleetLimit] = useState({
    max_buses: 0,
    active_buses: 0,
    available_slots: 0,
  });
  const [fleetLimitValue, setFleetLimitValue] = useState("0");
  const [fleetLimitSubmitting, setFleetLimitSubmitting] = useState(false);
  const [showAddBus, setShowAddBus] = useState(false);
  const [busSubmitting, setBusSubmitting] = useState(false);
  const [busError, setBusError] = useState("");
  const [showNotifications, setShowNotifications] = useState(false);
  const [notifications, setNotifications] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [notificationsLoading, setNotificationsLoading] = useState(true);
  const [notificationsError, setNotificationsError] = useState("");
  const [showProfile, setShowProfile] = useState(false);
  const [mobileMenu, setMobileMenu] = useState(false);
  const [toast, setToast] = useState("");
  const [adminFilter, setAdminFilter] = useState("Tous");

  useEffect(() => {
    const greetingTimer = window.setInterval(
      () => setGreeting(getOwnerGreeting()),
      60_000,
    );
    return () => window.clearInterval(greetingTimer);
  }, []);

  const ownerPriority = !dbData || (canManageVehicles && busesLoading)
    ? null
    : canManageCities && cities.length === 0
      ? "city"
      : canAddStation && stations.length === 0
        ? "station"
        : canManageVehicles && buses.length === 0
          ? "vehicle"
          : "history";

  const profilePhoto =
    profileUser.photo_url ||
    profileUser.profile_photo ||
    profileUser.avatar_url ||
    profileUser.photoUrl ||
    profileUser.avatar ||
    profileUser.profile_picture ||
    profileUser.image_url;
  const profilePhotoSrc = profilePhoto ? getApiAssetUrl(profilePhoto) : "";
  const profileInitials =
    profileName
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0])
      .join("")
      .toUpperCase() || "CI";
  const [profileImageFailed, setProfileImageFailed] = useState(false);
  const profilePhotoInputRef = useRef(null);
  const [profilePhotoUploading, setProfilePhotoUploading] = useState(false);
  const [profilePhotoError, setProfilePhotoError] = useState("");
  const [admins, setAdmins] = useState([]);
  const [adminsLoading, setAdminsLoading] = useState(false);
  const [adminsError, setAdminsError] = useState("");
  const [companyStats, setCompanyStats] = useState(null);
  const [summaryLoading, setSummaryLoading] = useState(false);
  const [summaryError, setSummaryError] = useState("");
  const [trips, setTrips] = useState([]);
  const [tripsLoading, setTripsLoading] = useState(false);
  const [tripsError, setTripsError] = useState("");
  const [tickets, setTickets] = useState([]);
  const [ticketsLoading, setTicketsLoading] = useState(false);
  const [ticketsError, setTicketsError] = useState("");
  const [salesRows, setSalesRows] = useState([]);
  const [salesRoutes, setSalesRoutes] = useState([]);
  const [salesTotal, setSalesTotal] = useState(0);
  const [salesLoading, setSalesLoading] = useState(false);
  const [salesError, setSalesError] = useState("");
  const [settlementSales, setSettlementSales] = useState([]);
  const [settlementSalesLoading, setSettlementSalesLoading] = useState(false);
  const [settlementSalesError, setSettlementSalesError] = useState("");
  const [settlementRefreshKey, setSettlementRefreshKey] = useState(0);
  const [salesFilters, setSalesFilters] = useState({
    status: "all",
    from: "",
    to: "",
    tripId: "",
    stationId: "",
  });
  const [salesOffset, setSalesOffset] = useState(0);
  const [salesRefreshKey, setSalesRefreshKey] = useState(0);
  const [salesSortBy, setSalesSortBy] = useState("sale_at");
  const [salesSortDir, setSalesSortDir] = useState("desc");
  const [focusedSalesStationId, setFocusedSalesStationId] = useState("");
  const [focusedSalesTripId, setFocusedSalesTripId] = useState(null);
  const [activityLogs, setActivityLogs] = useState([]);
  const [activityLoading, setActivityLoading] = useState(false);
  const [activityLoadingMore, setActivityLoadingMore] = useState(false);
  const [activityHasMore, setActivityHasMore] = useState(false);
  const [activityTotal, setActivityTotal] = useState(0);
  const [activityError, setActivityError] = useState("");
  const [activitySearch, setActivitySearch] = useState("");
  const [activityRoleFilter, setActivityRoleFilter] = useState("all");
  const [sessionRecords, setSessionRecords] = useState([]);
  const [sessionStats, setSessionStats] = useState({ online_count: 0, active_today_count: 0, latest_login_at: null });
  const [sessionTotal, setSessionTotal] = useState(0);
  const [sessionHasMore, setSessionHasMore] = useState(false);
  const [sessionLoading, setSessionLoading] = useState(false);
  const [sessionLoadingMore, setSessionLoadingMore] = useState(false);
  const [sessionError, setSessionError] = useState("");
  const [search, setSearch] = useState("");
  const [featureSearch, setFeatureSearch] = useState("");
  const globalSearchRef = useRef(null);
  const globalSearchContainerRef = useRef(null);
  const [featureSearchOpen, setFeatureSearchOpen] = useState(false);
  const [activeFeatureIndex, setActiveFeatureIndex] = useState(0);
  const [showInvite, setShowInvite] = useState(false);
  const [showEditCompany, setShowEditCompany] = useState(false);
  const [companySubmitting, setCompanySubmitting] = useState(false);
  const [companyError, setCompanyError] = useState("");
  const [showAddStation, setShowAddStation] = useState(false);
  const [showAddCity, setShowAddCity] = useState(false);
  const [citySubmitting, setCitySubmitting] = useState(false);
  const [cityError, setCityError] = useState("");
  const [stationSubmitting, setStationSubmitting] = useState(false);
  const [stationError, setStationError] = useState("");

  const publishedTrips = Number(companyStats?.trips_published || 0);
  const availableSeats = Number(companyStats?.available_seats || 0);
  const reservationsToday = Number(companyStats?.reservations_today || 0);
  const splitTotal = Math.max(publishedTrips + availableSeats, 1);
  const publishedRatio = (publishedTrips / splitTotal) * 100;
  const availableRatio = (availableSeats / splitTotal) * 100;
  const reservationDonutStyle = splitTotal > 0 && (publishedTrips > 0 || availableSeats > 0)
    ? {
        background: `conic-gradient(#e77924 0 ${publishedRatio}%, #159968 ${publishedRatio}% ${publishedRatio + availableRatio}%, #edf1ee ${publishedRatio + availableRatio}% 100%)`,
      }
    : { background: 'conic-gradient(#dfe7e3 0 100%)' };

  useEffect(() => {
    if (activePage !== "admins") return undefined;
    let isMounted = true;

    async function loadAdmins() {
      setAdminsLoading(true);
      setAdminsError("");
      try {
        const response = await apiRequest("/api/admin/villes/admins");
        if (!response?.success || !Array.isArray(response.data)) {
          throw new Error("Réponse invalide de la liste des administrateurs.");
        }

        const mappedAdmins = response.data.map((admin) => ({
          id: Number(admin.id),
          firstName: admin.first_name,
          lastName: admin.last_name,
          email: admin.email,
          city: admin.id_ville
            ? cities.find((cityName) => cityName === admin.ville_name) ||
              admin.ville_name ||
              "Ville"
            : "Ville",
          activationUrl: resolveLocalActivationUrl(admin.activation_url),
          previewAvailable: Boolean(admin.preview_available),
          state: {
            pending: "À activer",
            expired: "Lien expiré",
            active: "Actif",
            disabled: "Désactivé",
          }[admin.invitation_status] || "État inconnu",
          initials:
            `${String(admin.first_name || "").charAt(0)}${String(admin.last_name || "").charAt(0)}`.toUpperCase() ||
            "AD",
        }));

        if (isMounted) setAdmins(mappedAdmins);
      } catch (error) {
        console.warn("Chargement des admins de ville:", error);
        if (isMounted) setAdminsError(error.message || "Impossible de charger les invitations.");
      } finally {
        if (isMounted) setAdminsLoading(false);
      }
    }

    loadAdmins();
    return () => {
      isMounted = false;
    };
  }, [activePage, cities]);

  useEffect(() => {
    if (activePage !== "vehicles") return undefined;

    let isMounted = true;
    setBusesLoading(true);
    setBusError("");
    Promise.all([
      apiRequest("/api/company/buses"),
      apiRequest("/api/company/fleet-limit"),
    ])
      .then(([busResponse, fleetResponse]) => {
        if (!isMounted) return;
        setBuses(Array.isArray(busResponse) ? busResponse : []);
        const nextLimit = fleetResponse?.data || {
          max_buses: 0,
          active_buses: 0,
          available_slots: 0,
        };
        setFleetLimit(nextLimit);
        setFleetLimitValue(String(nextLimit.max_buses));
      })
      .catch((error) => {
        if (isMounted)
          setBusError(error.message || "Impossible de charger les cars.");
      })
      .finally(() => {
        if (isMounted) setBusesLoading(false);
      });

    return () => {
      isMounted = false;
    };
  }, [activePage]);

  useEffect(() => {
    if (!["dashboard", "revenue", "stats", "settlements"].includes(activePage))
      return undefined;

    let isMounted = true;
    setSummaryLoading(true);
    setSummaryError("");
    apiRequest("/api/company/dashboard")
      .then((response) => {
        if (isMounted) setCompanyStats(response || null);
      })
      .catch((error) => {
        if (isMounted)
          setSummaryError(
            error.message || "Impossible de charger les statistiques.",
          );
      })
      .finally(() => {
        if (isMounted) setSummaryLoading(false);
      });

    return () => {
      isMounted = false;
    };
  }, [activePage, settlementRefreshKey]);

  useEffect(() => {
    if (activePage !== "settlements") return undefined;

    let isMounted = true;
    setSettlementSalesLoading(true);
    setSettlementSalesError("");
    apiRequest("/api/company/sales?status=paid&limit=100&offset=0")
      .then((response) => {
        if (!response?.success || !Array.isArray(response.data)) {
          throw new Error("Réponse des paiements confirmés invalide.");
        }
        if (isMounted) setSettlementSales(response.data);
      })
      .catch((error) => {
        if (isMounted) {
          setSettlementSalesError(
            error.message || "Impossible de charger les paiements confirmés.",
          );
        }
      })
      .finally(() => {
        if (isMounted) setSettlementSalesLoading(false);
      });

    return () => {
      isMounted = false;
    };
  }, [activePage, settlementRefreshKey]);

  useEffect(() => {
    if (!["dashboard", "trips", "sales-map"].includes(activePage)) return undefined;

    let isMounted = true;
    setTripsLoading(true);
    setTripsError("");
    apiRequest("/api/company/trips")
      .then((response) => {
        if (isMounted) setTrips(Array.isArray(response) ? response : []);
      })
      .catch((error) => {
        if (isMounted)
          setTripsError(error.message || "Impossible de charger les trajets.");
      })
      .finally(() => {
        if (isMounted) setTripsLoading(false);
      });

    return () => {
      isMounted = false;
    };
  }, [activePage]);

  useEffect(() => {
    if (activePage !== "sales-map") return undefined;

    let isMounted = true;
    const params = new URLSearchParams({
      status: salesFilters.status,
      limit: "25",
      offset: String(salesOffset),
    });
    if (salesFilters.from) params.set("from", salesFilters.from);
    if (salesFilters.to) params.set("to", salesFilters.to);
    if (salesFilters.tripId) params.set("trip_id", salesFilters.tripId);
    if (salesFilters.stationId) params.set("station_id", salesFilters.stationId);

    setSalesLoading(true);
    setSalesError("");
    apiRequest(`/api/company/sales?${params.toString()}`)
      .then((response) => {
        if (!response?.success || !Array.isArray(response.data) || !Array.isArray(response.map_routes)) {
          throw new Error("Réponse des ventes invalide.");
        }
        if (!isMounted) return;
        setSalesRows(response.data);
        setSalesRoutes(response.map_routes);
        setSalesTotal(Number(response.total || 0));
      })
      .catch((error) => {
        if (isMounted) setSalesError(error.message || "Impossible de charger les ventes.");
      })
      .finally(() => {
        if (isMounted) setSalesLoading(false);
      });

    return () => {
      isMounted = false;
    };
  }, [activePage, salesFilters, salesOffset, salesRefreshKey]);

  useEffect(() => {
    if (activePage !== "sales-map") return undefined;

    const refreshTimer = window.setInterval(() => {
      if (!document.hidden) setSalesRefreshKey((current) => current + 1);
    }, 45_000);
    return () => window.clearInterval(refreshTimer);
  }, [activePage]);

  useEffect(() => {
    if (activePage !== "tickets") return undefined;

    let isMounted = true;
    setTicketsLoading(true);
    setTicketsError("");
    apiRequest("/api/company/tickets")
      .then((response) => {
        if (!Array.isArray(response?.data))
          throw new Error("Réponse de billets invalide.");
        if (isMounted) setTickets(response.data);
      })
      .catch((error) => {
        if (isMounted)
          setTicketsError(
            error.message || "Impossible de charger les billets.",
          );
      })
      .finally(() => {
        if (isMounted) setTicketsLoading(false);
      });

    return () => {
      isMounted = false;
    };
  }, [activePage]);

  useEffect(() => {
    if (!["dashboard", "history"].includes(activePage)) return undefined;

    let isMounted = true;
    const limit = activePage === "history" ? 50 : 5;
    setActivityLoading(true);
    setActivityError("");
    setActivityLogs([]);
    const searchTerm = activePage === "history" ? activitySearch.trim() : "";
    const params = new URLSearchParams({ limit: String(limit), offset: "0" });
    if (searchTerm) params.set("search", searchTerm);
    const timeout = window.setTimeout(() => apiRequest(`/api/company/activity?${params.toString()}`)
      .then((response) => {
        if (!Array.isArray(response?.data)) {
          throw new Error("Réponse d’historique invalide.");
        }
        if (isMounted) {
          setActivityLogs(response.data);
          setActivityTotal(Number(response.total || 0));
          setActivityHasMore(Boolean(response.has_more));
        }
      })
      .catch((error) => {
        if (isMounted) {
          setActivityError(error.message || "Impossible de charger l’historique.");
        }
      })
      .finally(() => {
        if (isMounted) setActivityLoading(false);
      }), searchTerm ? 250 : 0);

    return () => {
      isMounted = false;
      window.clearTimeout(timeout);
    };
  }, [activePage, activitySearch]);

  useEffect(() => {
    if (!["dashboard", "history"].includes(activePage)) return undefined;

    let isMounted = true;
    const loadSessions = async () => {
      if (isMounted) setSessionLoading(true);
      try {
        const params = new URLSearchParams({ limit: activePage === "history" ? "50" : "50", offset: "0" });
        if (activePage === "history" && activityRoleFilter !== "all") {
          params.set("role", activityRoleFilter);
        }
        const response = await apiRequest(`/api/company/sessions?${params.toString()}`);
        if (!Array.isArray(response?.data)) {
          throw new Error("Réponse des sessions invalide.");
        }
        if (isMounted) {
          setSessionRecords(response.data);
          setSessionStats({
            online_count: Number(response.online_count || 0),
            active_today_count: Number(response.active_today_count || 0),
            latest_login_at: response.latest_login_at || null,
          });
          setSessionTotal(Number(response.total || 0));
          setSessionHasMore(Boolean(response.has_more));
          setSessionError("");
        }
      } catch (error) {
        if (isMounted) setSessionError(error.message || "Impossible de charger les sessions.");
      } finally {
        if (isMounted) setSessionLoading(false);
      }
    };

    loadSessions();
    const refreshTimer = activePage === "dashboard"
      ? window.setInterval(loadSessions, 60_000)
      : null;

    return () => {
      isMounted = false;
      if (refreshTimer !== null) window.clearInterval(refreshTimer);
    };
  }, [activePage, activityRoleFilter]);

  const visibleNavigation = useMemo(
    () => canEditCompany ? navigation : navigation.filter((item) => item.id !== "history"),
    [canEditCompany],
  );
  const currentPage =
    visibleNavigation.find((item) => item.id === activePage) ?? navigation[0];
  const normalizedFeatureSearch = normalizeSearch(featureSearch);
  const filteredFeatures = useMemo(() => {
    if (!normalizedFeatureSearch) return [];
    return visibleNavigation.filter((item) =>
      normalizeSearch(
        `${item.label} ${item.id} ${navigationKeywords[item.id]}`,
      ).includes(normalizedFeatureSearch),
    );
  }, [normalizedFeatureSearch, visibleNavigation]);
  const searchFeatures = normalizedFeatureSearch
    ? filteredFeatures
    : visibleNavigation.slice(0, 5);
  const filteredAdmins = useMemo(
    () =>
      admins.filter((admin) => {
        const searchableAdmin = normalizeSearch(
          `${admin.firstName} ${admin.lastName} ${admin.city} ${admin.email} ${admin.state}`,
        );
        const matchesSearch = searchableAdmin.includes(normalizeSearch(search));
        const matchesFilter =
          adminFilter === "Tous" ||
          (adminFilter === "Actifs"
            ? admin.state === "Actif"
            : ["À activer", "Lien expiré"].includes(admin.state));
        return matchesSearch && matchesFilter;
      }),
    [admins, search, adminFilter],
  );
  const topDestinations = companyStats?.top_destinations || [];
  const maxDestinationTickets = Math.max(
    1,
    ...topDestinations.map((destination) => Number(destination.tickets || 0)),
  );
  const activityRoleOptions = useMemo(
    () => [
      { value: "all", label: "Tous les rôles" },
      { value: "assistant", label: "Propriétaires" },
      { value: "admin", label: "Administration" },
      { value: "admin_ville", label: "Admins de ville" },
      { value: "chef_gare", label: "Chefs de gare" },
      { value: "guichetier", label: "Guichetiers" },
      { value: "agent", label: "Agents" },
    ],
    [],
  );
  const recentActivePeople = useMemo(() => {
    const byPerson = new Map();

    sessionRecords.forEach((session) => {
      const key = String(session.user_id || `${session.actor_name}|${session.actor_role}`);
      const timestamp = new Date(String(session.last_seen_at || session.logged_in_at || "").replace(" ", "T")).getTime();
      if (!Number.isFinite(timestamp)) return;
      const current = byPerson.get(key) || {
        key,
        name: session.actor_name || "Utilisateur",
        role: session.actor_role || "inconnu",
        lastSeen: timestamp,
        isOnline: Number(session.is_online) === 1,
      };

      if (timestamp > current.lastSeen) {
        current.lastSeen = timestamp;
        current.isOnline = Number(session.is_online) === 1;
      }

      byPerson.set(key, current);
    });

    return [...byPerson.values()]
      .sort((a, b) => b.lastSeen - a.lastSeen)
      .slice(0, 5)
      .map((person) => {
        const lastSeenMs = Math.max(0, Date.now() - person.lastSeen);
        const minutesAgo = Math.max(1, Math.round(lastSeenMs / 60000));
        const label = minutesAgo < 60
          ? `Il y a ${minutesAgo} min`
          : minutesAgo < 1440
            ? `Il y a ${Math.round(minutesAgo / 60)} h`
            : `Il y a ${Math.round(minutesAgo / 1440)} j`;

        return {
          ...person,
          label,
        };
      });
  }, [sessionRecords]);
  const filteredActivityLogs = useMemo(() => {
    if (activityRoleFilter === "all") return activityLogs;
    return activityLogs.filter((activity) => String(activity.actor_role || "") === activityRoleFilter);
  }, [activityLogs, activityRoleFilter]);
  const latestConnectionDate = useMemo(() => {
    if (!sessionStats.latest_login_at) return "Aucune donnée";
    const latest = new Date(String(sessionStats.latest_login_at).replace(" ", "T")).getTime();
    if (!Number.isFinite(latest)) return "Aucune donnée";
    const lastSeenMs = Math.max(0, Date.now() - latest);
    const minutesAgo = Math.max(1, Math.round(lastSeenMs / 60000));
    if (minutesAgo < 60) return `Il y a ${minutesAgo} min`;
    if (minutesAgo < 1440) return `Il y a ${Math.round(minutesAgo / 60)} h`;
    return `Il y a ${Math.round(minutesAgo / 1440)} j`;
  }, [sessionStats.latest_login_at]);
  const salesSummary = useMemo(
    () => salesRows.reduce((summary, row) => {
      const isPaid = String(row.sale_status || "").toLowerCase() === "paid";
      const amount = Number(row.total_price || 0);
      return {
        paidCount: summary.paidCount + (isPaid ? 1 : 0),
        rejectedCount: summary.rejectedCount + (!isPaid ? 1 : 0),
        paidAmount: summary.paidAmount + (isPaid ? amount : 0),
        rejectedAmount: summary.rejectedAmount + (!isPaid ? amount : 0),
      };
    }, { paidCount: 0, rejectedCount: 0, paidAmount: 0, rejectedAmount: 0 }),
    [salesRows],
  );
  const sortedSalesRows = useMemo(() => {
    const rows = [...salesRows];
    rows.sort((a, b) => {
      const dir = salesSortDir === "asc" ? 1 : -1;
      const aValue = a[salesSortBy] ?? "";
      const bValue = b[salesSortBy] ?? "";
      if (salesSortBy === "total_price") return (Number(aValue) - Number(bValue)) * dir;
      if (salesSortBy === "sale_at") return ((new Date(aValue) || 0) - (new Date(bValue) || 0)) * dir;
      return String(aValue).localeCompare(String(bValue), "fr", { numeric: true }) * dir;
    });
    return rows;
  }, [salesRows, salesSortBy, salesSortDir]);

  useEffect(() => {
    function focusGlobalSearch(event) {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
        event.preventDefault();
        globalSearchRef.current?.focus();
        globalSearchRef.current?.select();
        setFeatureSearchOpen(true);
      }
    }

    window.addEventListener("keydown", focusGlobalSearch);
    return () => window.removeEventListener("keydown", focusGlobalSearch);
  }, []);

  useEffect(() => {
    function closeSearchOnOutsideClick(event) {
      if (!globalSearchContainerRef.current?.contains(event.target)) {
        setFeatureSearchOpen(false);
        setActiveFeatureIndex(0);
      }
    }

    document.addEventListener("mousedown", closeSearchOnOutsideClick);
    return () =>
      document.removeEventListener("mousedown", closeSearchOnOutsideClick);
  }, []);

  useEffect(() => {
    setActiveFeatureIndex(0);
  }, [featureSearch]);

  useEffect(() => {
    let isActive = true;
    let requestInProgress = false;

    async function loadNotifications() {
      if (requestInProgress) return;
      requestInProgress = true;

      try {
        const response = await apiRequest("/api/notifications");
        if (!response.success || !Array.isArray(response.data)) {
          throw new Error("Réponse de notification invalide.");
        }

        if (isActive) {
          setNotifications(response.data);
          setUnreadCount(
            Number(
              response.unread_count ??
                response.data.filter((item) => Number(item.is_read) === 0)
                  .length,
            ),
          );
          setNotificationsError("");
        }
      } catch (error) {
        if (isActive)
          setNotificationsError(
            error.message || "Impossible de charger les notifications.",
          );
      } finally {
        requestInProgress = false;
        if (isActive) setNotificationsLoading(false);
      }
    }

    loadNotifications();
    const interval = window.setInterval(loadNotifications, 10000);

    return () => {
      isActive = false;
      window.clearInterval(interval);
    };
  }, []);

  async function markNotificationRead(notification) {
    if (Number(notification.is_read) === 1) return;

    try {
      await apiRequest(`/api/notifications/${notification.id}`, {
        method: "POST",
      });
      setNotifications((current) =>
        current.map((item) =>
          item.id === notification.id ? { ...item, is_read: 1 } : item,
        ),
      );
      setUnreadCount((current) => Math.max(0, current - 1));
    } catch (error) {
      setNotificationsError(
        error.message || "Impossible de marquer la notification comme lue.",
      );
    }
  }

  async function markAllNotificationsRead() {
    try {
      await apiRequest("/api/notifications/read-all", { method: "POST" });
      setNotifications((current) =>
        current.map((item) => ({ ...item, is_read: 1 })),
      );
      setUnreadCount(0);
      setNotificationsError("");
    } catch (error) {
      setNotificationsError(
        error.message || "Impossible de marquer les notifications comme lues.",
      );
    }
  }

  function notify(message) {
    setToast(message);
    window.setTimeout(() => setToast(""), 2800);
  }

  async function handleProfilePhotoChange(event) {
    const file = event.target.files?.[0];
    event.target.value = "";
    if (!file) return;

    const allowedTypes = ["image/jpeg", "image/png", "image/webp"];
    if (!allowedTypes.includes(file.type)) {
      setProfilePhotoError("Choisis une image JPG, PNG ou WebP.");
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      setProfilePhotoError("La photo ne doit pas dépasser 5 Mo.");
      return;
    }

    setProfilePhotoError("");
    setProfilePhotoUploading(true);
    try {
      const body = new FormData();
      body.append("photo", file);
      const response = await apiRequest("/api/company/profile-photo", {
        method: "POST",
        body,
      });
      const updatedUser = { ...profileUser, photo_url: response?.data?.photo_url };
      setProfileUser(updatedUser);
      setProfileImageFailed(false);
      await saveSession(getStoredSession().token, updatedUser);
      notify("La photo de profil a été mise à jour.");
    } catch (error) {
      setProfilePhotoError(error.message || "Impossible d’enregistrer la photo.");
    } finally {
      setProfilePhotoUploading(false);
    }
  }

  async function handleProfilePhotoRemove() {
    setProfilePhotoError("");
    setProfilePhotoUploading(true);
    try {
      await apiRequest("/api/company/profile-photo", { method: "DELETE" });
      const updatedUser = { ...profileUser, photo_url: null };
      setProfileUser(updatedUser);
      setProfileImageFailed(false);
      await saveSession(getStoredSession().token, updatedUser);
      notify("La photo a été retirée. Vos initiales sont affichées.");
    } catch (error) {
      setProfilePhotoError(error.message || "Impossible de retirer la photo.");
    } finally {
      setProfilePhotoUploading(false);
    }
  }

  async function saveCompanyProfile(form) {
    setCompanySubmitting(true);
    setCompanyError("");
    try {
      const response = await apiRequest("/api/company/me", {
        method: "PUT",
        body: {
          name: form.name.trim(),
          first_name: form.first_name.trim(),
          last_name: form.last_name.trim(),
          email: form.email.trim(),
          phone: form.phone.trim(),
        },
      });
      if (!response?.success || !response.data?.company || !response.data?.user) {
        throw new Error(response?.message || "Impossible d’enregistrer la fiche.");
      }

      const updatedUser = {
        ...response.data.user,
        company_name: response.data.company.name,
      };
      setDbData((current) => ({ ...(current || {}), company: response.data.company, user: updatedUser }));
      setProfileUser((current) => ({ ...current, ...updatedUser }));
      localStorage.setItem("company_name", response.data.company.name);
      const session = getStoredSession();
      await saveSession(session.token, { ...profileUser, ...updatedUser });
      notify("La fiche de la compagnie a été mise à jour.");
      return true;
    } catch (error) {
      setCompanyError(error.message || "Impossible d’enregistrer la fiche.");
      return false;
    } finally {
      setCompanySubmitting(false);
    }
  }

  async function loadMoreActivity() {
    if (activityLoadingMore || !activityHasMore) return;
    setActivityLoadingMore(true);
    setActivityError("");
    try {
      const response = await apiRequest(
        `/api/company/activity?limit=50&offset=${activityLogs.length}&search=${encodeURIComponent(activitySearch.trim())}`,
      );
      if (!Array.isArray(response?.data)) {
        throw new Error("Réponse d’historique invalide.");
      }
      setActivityLogs((current) => [...current, ...response.data]);
      setActivityTotal(Number(response.total || 0));
      setActivityHasMore(Boolean(response.has_more));
    } catch (error) {
      setActivityError(error.message || "Impossible de charger la suite de l’historique.");
    } finally {
      setActivityLoadingMore(false);
    }
  }

  async function loadMoreSessions() {
    if (sessionLoadingMore || !sessionHasMore) return;
    setSessionLoadingMore(true);
    setSessionError("");
    try {
      const params = new URLSearchParams({ limit: "50", offset: String(sessionRecords.length) });
      if (activityRoleFilter !== "all") params.set("role", activityRoleFilter);
      const response = await apiRequest(`/api/company/sessions?${params.toString()}`);
      if (!Array.isArray(response?.data)) throw new Error("Réponse des sessions invalide.");
      setSessionRecords((current) => [...current, ...response.data]);
      setSessionTotal(Number(response.total || 0));
      setSessionHasMore(Boolean(response.has_more));
    } catch (error) {
      setSessionError(error.message || "Impossible de charger la suite des sessions.");
    } finally {
      setSessionLoadingMore(false);
    }
  }

  async function addCity(form) {
    setCitySubmitting(true);
    setCityError("");
    try {
      const response = await apiRequest("/api/admin/villes/create", {
        method: "POST",
        body: { nom: form.nom.trim(), region: form.region.trim() },
      });
      if (!response?.success || !response.data?.nom) {
        throw new Error(response?.message || "Impossible d’enregistrer cette ville.");
      }
      setDbData((current) => ({
        ...(current || {}),
        cities: [...new Set([...(current?.cities || []), response.data.nom])],
      }));
      notify(`La ville ${response.data.nom} est ajoutée au réseau.`);
      return true;
    } catch (error) {
      setCityError(error.message || "Impossible d’enregistrer cette ville.");
      return false;
    } finally {
      setCitySubmitting(false);
    }
  }

  async function addStation(form) {
    setStationSubmitting(true);
    setStationError("");

    try {
      const city = form.city.trim();
      const name = form.name.trim();
      const quartier = form.quartier.trim();
      const address = form.address.trim();
      const latitudeText = form.latitude.trim();
      const longitudeText = form.longitude.trim();
      if (Boolean(latitudeText) !== Boolean(longitudeText)) {
        throw new Error("Renseigne la latitude et la longitude ensemble.");
      }
      const latitude = latitudeText ? Number(latitudeText) : null;
      const longitude = longitudeText ? Number(longitudeText) : null;
      if (
        latitude !== null &&
        (!Number.isFinite(latitude) || latitude < -90 || latitude > 90)
      ) {
        throw new Error("La latitude doit être comprise entre -90 et 90.");
      }
      if (
        longitude !== null &&
        (!Number.isFinite(longitude) || longitude < -180 || longitude > 180)
      ) {
        throw new Error("La longitude doit être comprise entre -180 et 180.");
      }
      const response = localStationTestUser
        ? await createLocalTestStation({
            city,
            name,
            quartier,
            address,
            latitude,
            longitude,
          })
        : await apiRequest("/api/company/stations", {
            method: "POST",
            body: { city, name, quartier, address, latitude, longitude },
          });

      if (!response?.success || !response.station_id) {
        throw new Error(
          response?.message || "Impossible d’enregistrer cette gare.",
        );
      }

      const createdStation = {
        id: Number(response.station_id),
        city,
        name,
        quartier,
        address,
        latitude,
        longitude,
        is_active: 1,
      };
      setDbData((current) => ({
        ...(current || {}),
        cities: (current?.cities || []).some(
          (item) => item.toLowerCase() === city.toLowerCase(),
        )
          ? current.cities
          : [...(current?.cities || []), city],
        stations: [...(current?.stations || []), createdStation],
      }));
      notify(
        `La gare ${name} est enregistrée et disponible comme destination.`,
      );
      return true;
    } catch (error) {
      setStationError(error.message || "Impossible d’enregistrer cette gare.");
      return false;
    } finally {
      setStationSubmitting(false);
    }
  }

  async function addBus(formData) {
    setBusSubmitting(true);
    setBusError("");

    try {
      await createCompanyBus(formData);
      const [updatedBuses, updatedFleetLimit] = await Promise.all([
        apiRequest("/api/company/buses"),
        apiRequest("/api/company/fleet-limit"),
      ]);
      setBuses(Array.isArray(updatedBuses) ? updatedBuses : []);
      setFleetLimit(updatedFleetLimit.data);
      setFleetLimitValue(String(updatedFleetLimit.data.max_buses));
      notify("Le car est ajouté à la flotte de la compagnie.");
      return true;
    } catch (error) {
      setBusError(error.message || "Impossible d’enregistrer ce car.");
      return false;
    } finally {
      setBusSubmitting(false);
    }
  }

  async function saveFleetLimit() {
    setFleetLimitSubmitting(true);
    setBusError("");
    try {
      const response = await apiRequest("/api/company/fleet-limit", {
        method: "PUT",
        body: { max_buses: Number(fleetLimitValue) },
      });
      setFleetLimit(response.data);
      setFleetLimitValue(String(response.data.max_buses));
      notify("La limite de la flotte est mise à jour.");
    } catch (error) {
      setBusError(
        error.message || "Impossible de modifier la limite de la flotte.",
      );
    } finally {
      setFleetLimitSubmitting(false);
    }
  }

  async function inviteAdmin(form) {
    try {
      const villeList = await apiRequest("/api/admin/villes");
      const selectedCity = villeList?.data?.find(
        (city) => city.nom === form.city || city.name === form.city,
      );
      if (!selectedCity) {
        const message = `La ville ${form.city} n’existe pas pour votre compagnie.`;
        notify(message);
        return { success: false, message };
      }

      const response = await apiRequest("/api/admin/villes", {
        method: "POST",
        body: {
          first_name: form.firstName,
          last_name: form.lastName,
          email: form.email,
          id_ville: Number(selectedCity.id),
        },
      });

      if (!response?.success) {
        throw new Error(
          response?.message || "Impossible d’envoyer l’invitation.",
        );
      }

      const createdAdmin = response.data || {};
      const nextAdmin = {
        id: Number(createdAdmin.id || Date.now()),
        firstName: form.firstName,
        lastName: form.lastName,
        email: form.email,
        city: form.city,
        state: "À activer",
        previewAvailable: Boolean(createdAdmin.preview_available),
        initials:
          `${String(form.firstName || "").charAt(0)}${String(form.lastName || "").charAt(0)}`.toUpperCase() ||
          "AD",
      };

      setAdmins((current) => [
        nextAdmin,
        ...current.filter((admin) => admin.email !== form.email),
      ]);
      setActivePage("admins");
      notify(createdAdmin.email_sent
        ? `Invitation enregistrée; demande e-mail acceptée pour ${form.email}`
        : `Invitation enregistrée pour ${form.email}; e-mail non envoyé`);
      return {
        success: true,
        email: createdAdmin.email || form.email,
        city: createdAdmin.ville || form.city,
        email_sent: Boolean(createdAdmin.email_sent),
        activation_url: resolveLocalActivationUrl(createdAdmin.activation_url),
        id: Number(createdAdmin.id) || null,
        preview_available: Boolean(createdAdmin.preview_available),
      };
    } catch (error) {
      notify(error.message || "Impossible d’envoyer l’invitation.");
      return { success: false, message: error.message || "Impossible d’envoyer l’invitation." };
    }

  }

  async function openAdminPreview(admin) {
    setPreviewingAdminId(admin.id);
    try {
      const token = tokenManager.getToken();
      if (!token) throw new Error("Votre session propriétaire a expiré. Reconnectez-vous.");

      const response = await fetch(resolveApiMobileUrl("local_preview_admin_ville.php"), {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          Authorization: `Bearer ${token}`,
        },
        body: JSON.stringify({ user_id: admin.id }),
      });
      const data = await response.json().catch(() => null);
      if (!response.ok || !data?.success || !data.token || !data.user) {
        throw new Error(data?.message || "Impossible d’ouvrir l’aperçu de cet administrateur.");
      }

      sessionStorage.setItem(
        "transportci_preview_session",
        JSON.stringify({ token: data.token, user: data.user }),
      );
      window.location.assign("/admin-ville");
    } catch (error) {
      notify(error instanceof Error ? error.message : "Impossible d’ouvrir l’aperçu de cet administrateur.");
      setPreviewingAdminId(null);
    }
  }

  function handleNavigation(id) {
    setActivePage(id);
    setMobileMenu(false);
    setSearch("");
    setFeatureSearch("");
    setFeatureSearchOpen(false);
    setActiveFeatureIndex(0);
  }

  function updateSalesFilter(field, value) {
    setSalesFilters((current) => ({ ...current, [field]: value }));
    setSalesOffset(0);
    setFocusedSalesTripId(null);
    if (field === "stationId") setFocusedSalesStationId(value);
  }

  function resetSalesFilters() {
    setSalesFilters({ status: "all", from: "", to: "", tripId: "", stationId: "" });
    setSalesOffset(0);
    setFocusedSalesStationId("");
    setFocusedSalesTripId(null);
  }

  function selectSalesRow(row) {
    setFocusedSalesTripId(Number(row.trip_id));
    setFocusedSalesStationId(Number(row.departure_station_id));
  }

  const handleLogout = async () => {
    try {
      await apiRequest("/api/company/session/logout", { method: "POST" });
    } catch {
      // Clear local credentials even if the network is unavailable.
    }
    tokenManager.clearSession();
    window.location.href = "/login";
  };

  return (
    <div className="owner-app">
      {mobileMenu && (
        <button
          className="owner-mobile-scrim"
          onClick={() => setMobileMenu(false)}
          aria-label="Fermer le menu"
        />
      )}
      <aside className={`owner-sidebar${mobileMenu ? " is-open" : ""}`}>
        <Link
          className="owner-brand"
          to="/proprietaire"
          onClick={() => handleNavigation("dashboard")}
        >
          <span className="owner-brand-mark" style={{ backgroundColor: '#F8F9F2', overflow: 'hidden' }}>
            <img src="/transportci-mark.svg" alt="" aria-hidden="true" style={{ width: '100%', height: '100%', objectFit: 'contain' }} />
          </span>
          <span>
            <strong>
              Transport<span>CI</span>
            </strong>
            <small>Voyagez en toute confiance</small>
          </span>
        </Link>
        <button
          className="owner-company-switch"
          onClick={() => handleNavigation("company")}
        >
          <span className="owner-company-avatar">
            <BusFront size={20} />
          </span>
          <span>
            <strong>{companyName}</strong>
            <small>Propriétaire de compagnie</small>
          </span>
          <ChevronDown size={15} />
        </button>
        <p className="owner-nav-label">ESPACE COMPAGNIE</p>
        <nav className="owner-navigation" aria-label="Navigation compagnie">
          {visibleNavigation.map(({ id, label, icon: Icon }) => (
            <button
              key={id}
              className={`owner-nav-item${activePage === id ? " is-active" : ""}`}
              onClick={() => handleNavigation(id)}
            >
              <Icon size={17} />
              <span>{label}</span>
              {id === "admins" &&
                admins.some((admin) => admin.state !== "Actif") && (
                  <i className="owner-nav-badge" />
                )}
            </button>
          ))}
        </nav>
        <div className="owner-sidebar-bottom">
          <button
            className="owner-support"
            onClick={() =>
              notify("Notre équipe support est là pour vous accompagner.")
            }
          >
            <LifeBuoy size={17} />
            <span>
              <strong>Aide & Support</strong>
              <small>Nous sommes là pour vous aider</small>
            </span>
          </button>
          <button className="owner-logout" onClick={handleLogout}>
            <LogOut size={16} /> Se déconnecter{" "}
            <span className="owner-logout-indicator" />
          </button>
          <div className="owner-sidebar-foot">
            <span className="owner-flag">
              <i />
              <i />
              <i />
            </span>{" "}
            COMPAGNIE <span>·</span> 2026
          </div>
        </div>
      </aside>

      <main className="owner-main">
        <header className="owner-topbar">
          <button
            className="owner-icon-button owner-mobile-menu"
            onClick={() => setMobileMenu(true)}
            aria-label="Ouvrir le menu"
          >
            <Menu size={19} />
          </button>
          <div className="owner-global-search" ref={globalSearchContainerRef}>
            <label className="owner-search">
              <Search size={16} />
              <input
                ref={globalSearchRef}
                role="combobox"
                aria-autocomplete="list"
                aria-expanded={featureSearchOpen}
                aria-controls="owner-global-search-results"
                aria-activedescendant={
                  featureSearchOpen && searchFeatures[activeFeatureIndex]
                    ? `owner-global-result-${searchFeatures[activeFeatureIndex].id}`
                    : undefined
                }
                value={featureSearch}
                onChange={(event) => setFeatureSearch(event.target.value)}
                onFocus={() => setFeatureSearchOpen(true)}
                onKeyDown={(event) => {
                  if (event.key === "ArrowDown" && searchFeatures.length) {
                    event.preventDefault();
                    setFeatureSearchOpen(true);
                    setActiveFeatureIndex((index) =>
                      (index + 1) % searchFeatures.length,
                    );
                  }
                  if (event.key === "ArrowUp" && searchFeatures.length) {
                    event.preventDefault();
                    setFeatureSearchOpen(true);
                    setActiveFeatureIndex((index) =>
                      (index - 1 + searchFeatures.length) % searchFeatures.length,
                    );
                  }
                  if (event.key === "Escape") {
                    setFeatureSearch("");
                    setFeatureSearchOpen(false);
                  }
                  if (event.key === "Enter" && searchFeatures[activeFeatureIndex]) {
                    event.preventDefault();
                    handleNavigation(searchFeatures[activeFeatureIndex].id);
                  }
                }}
                aria-label="Rechercher une fonctionnalité"
                placeholder="Rechercher une fonctionnalité..."
              />
              <kbd>Ctrl K</kbd>
            </label>
            {featureSearchOpen && (
              <div
                className="owner-global-results"
                id="owner-global-search-results"
                role="listbox"
                aria-label={normalizedFeatureSearch ? "Résultats de recherche" : "Accès rapides"}
              >
                <div className="owner-global-results-heading">
                  <span>{normalizedFeatureSearch ? "Résultats" : "Accès rapides"}</span>
                  {searchFeatures.length > 0 && <small>{searchFeatures.length}</small>}
                </div>
                {searchFeatures.length ? (
                  searchFeatures.map((feature, index) => (
                    <button
                      key={feature.id}
                      id={`owner-global-result-${feature.id}`}
                      role="option"
                      aria-selected={index === activeFeatureIndex}
                      className={`owner-global-result${index === activeFeatureIndex ? " is-active" : ""}`}
                      onMouseEnter={() => setActiveFeatureIndex(index)}
                      onClick={() => handleNavigation(feature.id)}
                    >
                      <feature.icon size={15} />
                      <span>{feature.label}</span>
                      <ChevronRight size={13} />
                    </button>
                  ))
                ) : (
                  <p className="owner-global-no-results">
                    Aucun résultat pour « {featureSearch.trim()} ».
                  </p>
                )}
              </div>
            )}
          </div>
          <div className="owner-topbar-actions">
            <div className="owner-popover-anchor">
              <button
                className="owner-icon-button owner-bell"
                aria-label={`Notifications${unreadCount ? `, ${unreadCount} non lues` : ""}`}
                aria-expanded={showNotifications}
                onClick={() => {
                  setShowNotifications(!showNotifications);
                  setShowProfile(false);
                }}
              >
                <Bell size={18} />
                {unreadCount > 0 && (
                  <span>{unreadCount > 99 ? "99+" : unreadCount}</span>
                )}
              </button>
              {showNotifications && (
                <div className="owner-popover owner-notifications">
                  <div className="owner-popover-title">
                    <strong>Notifications</strong>
                    <span>
                      {unreadCount} non lue{unreadCount === 1 ? "" : "s"}
                    </span>
                  </div>
                  {notificationsError && (
                    <p className="owner-notification-feedback">
                      {notificationsError}
                    </p>
                  )}
                  {notificationsLoading ? (
                    <p className="owner-notification-feedback">Chargement...</p>
                  ) : notifications.length === 0 && !notificationsError ? (
                    <p className="owner-notification-feedback">
                      Aucune notification pour le moment.
                    </p>
                  ) : (
                    notifications.map((notification) => {
                      const NotificationIcon = notification.title
                        .toLowerCase()
                        .includes("réservation")
                        ? TicketCheck
                        : Bell;
                      return (
                        <button
                          className={`owner-notification${Number(notification.is_read) === 1 ? " is-read" : ""}`}
                          key={notification.id}
                          onClick={() => markNotificationRead(notification)}
                        >
                          <span
                            className={`owner-activity-symbol ${notification.type === "reminder" ? "green" : "orange"}`}
                          >
                            <NotificationIcon size={15} />
                          </span>
                          <span className="owner-notification-copy">
                            <strong>{notification.title}</strong>
                            <small>{notification.message}</small>
                            <small>
                              {formatNotificationDate(notification.created_at)}
                            </small>
                          </span>
                        </button>
                      );
                    })
                  )}
                  {unreadCount > 0 && (
                    <button
                      className="owner-popover-action"
                      onClick={markAllNotificationsRead}
                    >
                      Tout marquer comme lu <Check size={13} />
                    </button>
                  )}
                  {activityLogs.length > 0 && (
                    <>
                      <div className="owner-popover-title">
                        <strong>Actions récentes</strong>
                        <span>{activityLogs.length}</span>
                      </div>
                      {activityLogs.slice(0, 3).map((activity) => (
                        <button
                          className="owner-notification"
                          key={activity.id}
                          onClick={() => {
                            setShowNotifications(false);
                            handleNavigation("history");
                          }}
                        >
                          <span className="owner-activity-symbol orange">
                            <Clock3 size={15} />
                          </span>
                          <span className="owner-notification-copy">
                            <strong>{activity.actor_name} · {formatRoleName(activity.actor_role)}</strong>
                            <small>{activity.summary}</small>
                            <small>{formatNotificationDate(activity.created_at)}</small>
                          </span>
                        </button>
                      ))}
                      <button
                        className="owner-popover-action"
                        onClick={() => {
                          setShowNotifications(false);
                          handleNavigation("history");
                        }}
                      >
                        Ouvrir l’historique complet <ArrowRight size={13} />
                      </button>
                    </>
                  )}
                </div>
              )}
            </div>
            <span className="owner-topbar-separator" />
            <div className="owner-popover-anchor">
              <button
                className="owner-profile-button"
                onClick={() => {
                  setShowProfile(!showProfile);
                  setShowNotifications(false);
                }}
              >
                <span className="owner-profile-avatar">
                  {profilePhoto && !profileImageFailed ? (
                    <img
                      src={profilePhotoSrc}
                      alt=""
                      aria-hidden="true"
                      className="owner-profile-avatar-image"
                      onError={() => setProfileImageFailed(true)}
                    />
                  ) : (
                    profileInitials
                  )}
                </span>
                <span>
                  <strong>{profileName}</strong>
                  <small>Propriétaire</small>
                </span>
                <ChevronDown size={14} />
              </button>
              {showProfile && (
                <div className="owner-popover owner-profile-menu">
                  <div className="owner-profile-menu-identity">
                    <span className="owner-profile-avatar owner-profile-menu-avatar">
                      {profilePhoto && !profileImageFailed ? (
                        <img
                          src={profilePhotoSrc}
                          alt=""
                          aria-hidden="true"
                          className="owner-profile-avatar-image"
                          onError={() => setProfileImageFailed(true)}
                        />
                      ) : profileInitials}
                    </span>
                    <span>
                      <strong>{profileName}</strong>
                      <small>Propriétaire · {companyName}</small>
                    </span>
                  </div>
                  <input
                    ref={profilePhotoInputRef}
                    className="owner-profile-photo-input"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    aria-label="Choisir une photo de profil"
                    onChange={handleProfilePhotoChange}
                  />
                  <div className="owner-profile-photo-actions">
                    <button
                      className="owner-profile-photo-action"
                      type="button"
                      disabled={profilePhotoUploading}
                      onClick={() => profilePhotoInputRef.current?.click()}
                    >
                      <ImagePlus size={14} />
                      {profilePhotoUploading
                        ? "Enregistrement..."
                        : profilePhoto
                          ? "Changer la photo"
                          : "Ajouter une photo"}
                    </button>
                    {profilePhoto && (
                      <button
                        className="owner-profile-photo-action owner-profile-photo-remove"
                        type="button"
                        disabled={profilePhotoUploading}
                        onClick={handleProfilePhotoRemove}
                        aria-label="Retirer la photo de profil"
                      >
                        <X size={14} />
                      </button>
                    )}
                  </div>
                  {profilePhotoError && (
                    <p className="owner-profile-photo-error" role="alert">
                      {profilePhotoError}
                    </p>
                  )}
                  <button
                    onClick={() => {
                      setShowProfile(false);
                      handleNavigation("company");
                    }}
                  >
                    <Settings size={15} /> Paramètres de la compagnie
                  </button>
                  <button onClick={handleLogout}>
                    <LogOut size={15} /> Se déconnecter
                  </button>
                </div>
              )}
            </div>
          </div>
        </header>

        <div className="owner-content">
          <section className="owner-page-heading" aria-labelledby="owner-page-title">
            <div className="owner-page-heading-copy">
              <span className="owner-eyebrow">
                <i /> ESPACE PROPRIÉTAIRE
              </span>
              <h1
                id="owner-page-title"
                className={activePage === "dashboard" ? "owner-page-title-greeting" : undefined}
              >
                {activePage === "dashboard" ? (
                  <>
                    <span className="owner-greeting-prefix">{greeting}</span>
                    <span className="owner-greeting-name">{profileName}</span>
                    <span className="owner-wave">👋</span>
                  </>
                ) : (
                  currentPage.label
                )}
              </h1>
              <p>
                {activePage === "dashboard"
                  ? <>Retrouvez les performances et l’activité de <strong>{companyName}</strong> ici.</>
                  : activePage === "stats"
                    ? <>Suivez la réputation de <strong>{companyName}</strong> auprès de ses voyageurs.</>
                  : <>Gérez {currentPage.label.toLowerCase()} pour <strong>{companyName}</strong>.</>}
              </p>
            </div>
            {activePage === "dashboard" && (
              <time className="owner-date">
                <span className="owner-date-symbol" aria-hidden="true">
                  <CalendarDays size={16} />
                </span>
                <span className="owner-date-copy">
                  <small>Date du jour</small>
                  <strong>
                    {new Date().toLocaleDateString("fr-FR", {
                      weekday: "long",
                      day: "numeric",
                      month: "long",
                      year: "numeric",
                    })}
                  </strong>
                </span>
              </time>
            )}
          </section>

          {activePage === "dashboard" ? (
            <>
              <section className="owner-company-hero">
                <div className="owner-hero-copy">
                  <div className="owner-hero-logo">
                    <BusFront size={41} strokeWidth={1.8} />
                  </div>
                  <div className="owner-hero-text">
                    <div className="owner-company-title">
                      <h2>{companyName}</h2>
                      <span>
                        <i /> Active
                      </span>
                    </div>
                    <p>Réseau de transport interurbain</p>
                    <div className="owner-company-details">
                      <span>
                        <span className="owner-white-icon">⌕</span>{" "}
                        {companyPhone}
                      </span>
                      <span>
                        <Mail size={14} /> {companyEmail}
                      </span>
                      <span>
                        <MapPin size={15} /> {cities[0] || "Ville non renseignée"}, Côte
                        d’Ivoire
                      </span>
                    </div>
                    <button
                      className="owner-hero-button"
                      onClick={() => handleNavigation("company")}
                    >
                      Voir les détails <ArrowRight size={15} />
                    </button>
                  </div>
                </div>
                <div className="owner-road-art" aria-hidden="true">
                  <span className="owner-brand-watermark-label">RÉSEAU DE TRANSPORT</span>
                  <strong className="owner-brand-watermark-name">{companyName}</strong>
                  <span className="owner-brand-watermark-rule" />
                </div>
              </section>

              {ownerPriority && (
                <section className="owner-panel owner-priority-panel" role="status">
                  <div className="owner-priority-copy">
                    <span className="owner-eyebrow"><i /> À FAIRE EN PRIORITÉ</span>
                    <strong>
                      {ownerPriority === "city"
                        ? "Ajoutez la première ville de votre réseau"
                        : ownerPriority === "station"
                          ? "Ajoutez une gare à votre réseau"
                          : ownerPriority === "vehicle"
                            ? "Ajoutez un véhicule à votre flotte"
                            : "Consultez l’historique de votre compagnie"}
                    </strong>
                    <p className="owner-priority-description">
                      {ownerPriority === "city"
                        ? "Vous pourrez ensuite créer ses gares et inviter son administrateur."
                        : ownerPriority === "station"
                          ? "Les gares permettent d’organiser les départs et d’affecter les chefs."
                          : ownerPriority === "vehicle"
                            ? "Les véhicules pourront ensuite être affectés aux trajets."
                            : "Suivez les actions réalisées par les équipes et les clients."}
                    </p>
                  </div>
                  <button
                    className="owner-primary-action"
                    onClick={() => {
                      if (ownerPriority === "city") setShowAddCity(true);
                      else if (ownerPriority === "station") setShowAddStation(true);
                      else if (ownerPriority === "vehicle") setShowAddBus(true);
                      else handleNavigation("history");
                    }}
                  >
                    <Plus size={14} />
                    {ownerPriority === "city"
                      ? "Créer une ville"
                      : ownerPriority === "station"
                        ? "Ajouter une gare"
                        : ownerPriority === "vehicle"
                          ? "Ajouter un véhicule"
                          : "Ouvrir l’historique"}
                  </button>
                </section>
              )}

              {summaryError && <p className="owner-notification-feedback" role="alert">{summaryError}</p>}
              <section className="owner-metrics" aria-label="Indicateurs de la compagnie">
                <article className="owner-metric-card">
                  <div className="owner-metric-head"><span className="owner-metric-icon orange"><WalletCards size={19} /></span></div>
                  <p>Ventes confirmées</p>
                  <strong>{summaryLoading ? "Chargement..." : money(companyStats?.gross_revenue)}</strong>
                  <div className="owner-metric-trend">Paiements réussis en base</div>
                </article>
                <article className="owner-metric-card">
                  <div className="owner-metric-head"><span className="owner-metric-icon saffron"><ArrowRight size={19} /></span></div>
                  <p>Trajets publiés</p>
                  <strong>{summaryLoading ? "..." : Number(companyStats?.trips_published || 0)}</strong>
                  <div className="owner-metric-trend">Départs à venir</div>
                </article>
                <article className="owner-metric-card">
                  <div className="owner-metric-head"><span className="owner-metric-icon green"><TicketCheck size={19} /></span></div>
                  <p>Réservations aujourd’hui</p>
                  <strong>{summaryLoading ? "..." : Number(companyStats?.reservations_today || 0)}</strong>
                  <div className="owner-metric-trend">Toutes catégories de réservation</div>
                </article>
                <article className="owner-metric-card">
                  <div className="owner-metric-head"><span className="owner-metric-icon pale-orange"><UsersRound size={19} /></span></div>
                  <p>Places disponibles</p>
                  <strong>{summaryLoading ? "..." : Number(companyStats?.available_seats || 0)}</strong>
                  <div className="owner-metric-trend">Sur les trajets publiés à venir</div>
                </article>
              </section>

              <section className="owner-panel owner-active-people-panel">
                <div className="owner-panel-heading">
                  <div>
                    <span className="owner-panel-icon">
                      <UsersRound size={16} />
                    </span>
                    <h2>Membres connectés</h2>
                  </div>
                  <button
                    className="owner-link-button"
                    onClick={() => handleNavigation("history")}
                  >
                    Voir tout <ChevronRight size={13} />
                  </button>
                </div>
                <div className="owner-active-summary">
                  <div>
                    <small>En ligne maintenant</small>
                    <strong>{sessionStats.online_count}</strong>
                  </div>
                  <div>
                    <small>Actifs aujourd’hui</small>
                    <strong>{sessionStats.active_today_count}</strong>
                  </div>
                  <div>
                    <small>Dernière connexion</small>
                    <strong>{latestConnectionDate}</strong>
                  </div>
                </div>
                <div className="owner-active-people-list">
                  {recentActivePeople.length > 0 ? recentActivePeople.map((person) => (
                    <div className="owner-active-person" key={person.key}>
                      <span className="owner-active-person-avatar">
                        {person.name
                          .split(" ")
                          .filter(Boolean)
                          .slice(0, 2)
                          .map((segment) => segment[0])
                          .join("")
                          .toUpperCase()
                          .slice(0, 2) || "CI"}
                      </span>
                      <div className="owner-active-person-meta">
                        <strong>{person.name}</strong>
                        <small>{formatRoleName(person.role)}</small>
                      </div>
                      <div className="owner-active-person-status">
                        <span className={`owner-active-status-dot ${person.isOnline ? "online" : "recent"}`} />
                        {person.isOnline ? "En ligne" : "Actif"}
                      </div>
                      <small className="owner-active-person-time">{person.label}</small>
                    </div>
                  )) : sessionLoading ? (
                    <p className="owner-empty-state">Chargement des membres…</p>
                  ) : (
                    <p className="owner-empty-state">Aucune activité récente détectée pour le moment.</p>
                  )}
                </div>
                {sessionError && <p className="owner-notification-feedback" role="alert">{sessionError}</p>}
              </section>

              <section className="owner-dashboard-grid">
                <article className="owner-panel owner-revenue-panel">
                  <div className="owner-panel-heading">
                    <div>
                      <span className="owner-panel-icon">
                        <ChartNoAxesCombined size={16} />
                      </span>
                      <h2>Revenus confirmés</h2>
                    </div>
                    <span className="owner-range">7 derniers jours</span>
                  </div>
                  <RevenueChart rows={companyStats?.revenue_by_day || []} />
                  <div className="owner-panel-footer">
                    <span>
                      <i className="owner-legend-dot" /> Total payé : {money(companyStats?.gross_revenue)}
                    </span>
                  </div>
                </article>

                <article className="owner-panel owner-split-panel">
                  <div className="owner-panel-heading">
                    <div>
                      <span className="owner-panel-icon">
                        <CircleDollarSign size={16} />
                      </span>
                      <h2>Répartition des réservations</h2>
                    </div>
                    <button
                      className="owner-icon-button"
                      aria-label="Voir les reversements"
                      onClick={() => handleNavigation("settlements")}
                    >
                      <Ellipsis size={17} />
                    </button>
                  </div>
                  <div className="owner-donut-layout">
                    <div className="owner-donut" style={reservationDonutStyle}>
                      <div>
                        <strong>{summaryLoading ? "..." : reservationsToday}</strong>
                        <span>réservations aujourd’hui</span>
                      </div>
                    </div>
                    <div className="owner-split-legend">
                      <div>
                        <i className="owner-dot orange-dot" />
                        Trajets publiés<span>{publishedTrips}</span>
                      </div>
                      <div>
                        <i className="owner-dot green-dot" />
                        Places disponibles<span>{availableSeats}</span>
                      </div>
                    </div>
                  </div>
                </article>

                <article className="owner-panel owner-quick-panel">
                  <div className="owner-panel-heading">
                    <div>
                      <span className="owner-panel-icon">
                        <Plus size={16} />
                      </span>
                      <h2>Actions rapides</h2>
                    </div>
                  </div>
                  <div className="owner-quick-list">
                    <button onClick={() => handleNavigation("company")}>
                      <span className="quick-symbol orange-bg">
                        <BusFront size={14} />
                      </span>
                      Gérer ma compagnie
                      <ChevronRight size={14} />
                    </button>
                    <button onClick={() => handleNavigation("cities")}>
                      <span className="quick-symbol green-bg">
                        <MapPin size={14} />
                      </span>
                      Ajouter une ville desservie
                      <ChevronRight size={14} />
                    </button>
                    <button onClick={() => handleNavigation("stations")}>
                      <span className="quick-symbol violet-bg">
                        <TrainFront size={14} />
                      </span>
                      Gérer les gares
                      <ChevronRight size={14} />
                    </button>
                    <button onClick={() => handleNavigation("trips")}>
                      <span className="quick-symbol amber-bg">
                        <ArrowRight size={14} />
                      </span>
                      Consulter les trajets
                      <ChevronRight size={14} />
                    </button>
                    <button onClick={() => handleNavigation("tickets")}>
                      <span className="quick-symbol teal-bg">
                        <TicketCheck size={14} />
                      </span>
                      Voir les billets
                      <ChevronRight size={14} />
                    </button>
                    <button onClick={() => handleNavigation("revenue")}>
                      <span className="quick-symbol pink-bg">
                        <WalletCards size={14} />
                      </span>
                      Voir les revenus
                      <ChevronRight size={14} />
                    </button>
                    <button onClick={() => handleNavigation("admins")}>
                      <span className="quick-symbol indigo-bg">
                        <UsersRound size={14} />
                      </span>
                      Administrateurs de ville
                      <ChevronRight size={14} />
                    </button>
                  </div>
                  <div className="owner-quick-footer">
                    <ShieldCheck size={14} /> Vos accès sont protégés par
                    TransportCI
                  </div>
                </article>

                <article className="owner-panel owner-activity-panel">
                  <div className="owner-panel-heading">
                    <div>
                      <span className="owner-panel-icon">
                        <Clock3 size={16} />
                      </span>
                      <h2>Mes dernières activités</h2>
                    </div>
                    <button
                      className="owner-link-button"
                      onClick={() => handleNavigation("history")}
                    >
                      Voir tout <ChevronRight size={13} />
                    </button>
                  </div>
                  <div className="owner-table-scroll">
                    <table className="owner-activity-table">
                      <thead>
                        <tr>
                          <th>Date</th>
                          <th>Collaborateur</th>
                          <th>Action</th>
                          <th>Détails</th>
                        </tr>
                      </thead>
                      <tbody>
                        {activityLogs.slice(0, 5).map((activity) => (
                          <tr key={activity.id}>
                            <td>{formatNotificationDate(activity.created_at)}</td>
                            <td>
                              <span className="owner-activity-title">
                                <span className="owner-activity-symbol orange"><UsersRound size={13} /></span>
                                <span>{activity.actor_name}<small>{formatRoleName(activity.actor_role)}</small></span>
                              </span>
                            </td>
                            <td>{activity.summary}</td>
                            <td>{activity.entity_type}{activity.entity_id ? ` · #${activity.entity_id}` : ""}</td>
                          </tr>
                        ))}
                        {!activityLoading && activityLogs.length === 0 && (
                          <tr><td colSpan="4" className="owner-empty-state">Aucune activité enregistrée depuis l’activation du journal.</td></tr>
                        )}
                        {activityLoading && (
                          <tr><td colSpan="4" className="owner-empty-state">Chargement de l’historique...</td></tr>
                        )}
                      </tbody>
                    </table>
                  </div>
                </article>

                <article className="owner-panel owner-destinations-panel">
                  <div className="owner-panel-heading">
                    <div>
                      <span className="owner-panel-icon">
                        <MapPin size={16} />
                      </span>
                      <h2>Top destinations</h2>
                    </div>
                    <button
                      className="owner-link-button"
                      onClick={() => handleNavigation("trips")}
                    >
                      Voir tout <ChevronRight size={13} />
                    </button>
                  </div>
                  <div className="owner-destination-list">
                    {topDestinations.map((destination, index) => (
                      <div
                        className="owner-destination"
                        key={destination.route}
                      >
                        <span className="owner-destination-rank">
                          {index + 1}
                        </span>
                        <div className="owner-destination-body">
                          <div>
                            <strong>{destination.route}</strong>
                            <span>{Number(destination.tickets || 0)} réservations · {Number(destination.trips || 0)} trajets</span>
                          </div>
                          <div className="owner-progress">
                            <i style={{ width: `${(Number(destination.tickets || 0) / maxDestinationTickets) * 100}%` }} />
                          </div>
                        </div>
                      </div>
                    ))}
                    {topDestinations.length === 0 && (
                      <p className="owner-empty-state">Aucune destination avec réservation.</p>
                    )}
                  </div>
                </article>

                <button
                  className="owner-stats-banner"
                  onClick={() => handleNavigation("stats")}
                >
                  <span className="owner-stats-icon">
                    <ChartNoAxesCombined size={20} />
                  </span>
                  <span>
                    <strong>Avis clients et réputation</strong>
                    <small>
                      Consultez la note moyenne et les avis laissés par vos voyageurs.
                    </small>
                    <i>
                      Voir les avis <ArrowRight size={14} />
                    </i>
                  </span>
                  <span className="owner-banner-bus">
                    <BusFront size={65} />
                  </span>
                </button>
              </section>
            </>
          ) : activePage === "trips" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow"><i /> PROGRAMME DES DÉPARTS</span>
                  <h2>Trajets de {companyName} ({trips.length})</h2>
                  <p>Trajets et disponibilités transmis par le service de la compagnie.</p>
                </div>
              </div>
              {tripsError && <p className="owner-notification-feedback" role="alert">{tripsError}</p>}
              <article className="owner-panel owner-admin-list-panel">
                <div className="owner-admin-table-scroll">
                  <table className="owner-admin-table">
                    <thead><tr><th>Itinéraire</th><th>Départ</th><th>Arrivée</th><th>Car</th><th>Prix</th><th>Places</th><th>Statut</th></tr></thead>
                    <tbody>
                      {trips.map((trip) => (
                        <tr key={trip.id}>
                          <td><strong>{trip.departure_station} → {trip.arrival_station}</strong></td>
                          <td>{trip.departure_date} {String(trip.departure_time || "").slice(0, 5)}</td>
                          <td>{trip.arrival_date} {String(trip.arrival_time || "").slice(0, 5)}</td>
                          <td>{trip.registration_number || trip.bus_label || "Non affecté"}</td>
                          <td>{money(trip.price)}</td>
                          <td>{Number(trip.available_seats || 0)}</td>
                          <td><span className="owner-admin-status"><i />{trip.status}</span></td>
                        </tr>
                      ))}
                      {!tripsLoading && trips.length === 0 && <tr><td colSpan="7" className="owner-empty-state">Aucun trajet enregistré pour cette compagnie.</td></tr>}
                      {tripsLoading && <tr><td colSpan="7" className="owner-empty-state">Chargement des trajets...</td></tr>}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "tickets" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow"><i /> RÉSERVATIONS & BILLETS</span>
                  <h2>Billets de la compagnie ({tickets.length})</h2>
                  <p>Réservations associées aux trajets de votre compagnie.</p>
                </div>
              </div>
              {ticketsError && <p className="owner-notification-feedback" role="alert">{ticketsError}</p>}
              <article className="owner-panel owner-admin-list-panel">
                <div className="owner-admin-table-scroll">
                  <table className="owner-admin-table">
                    <thead><tr><th>Référence</th><th>Passager</th><th>Itinéraire</th><th>Départ</th><th>Siège</th><th>Montant</th><th>Réservation</th><th>Paiement</th></tr></thead>
                    <tbody>
                      {tickets.map((ticket) => (
                        <tr key={ticket.id}>
                          <td><strong>{ticket.reservation_code}</strong></td>
                          <td>{ticket.passenger_name}<small>{ticket.passenger_phone}</small></td>
                          <td>{ticket.route}</td>
                          <td>{ticket.departure_date} {String(ticket.departure_time || "").slice(0, 5)}</td>
                          <td>{ticket.seat_number}</td>
                          <td>{money(ticket.total_price)}</td>
                          <td>{ticket.booking_status}</td>
                          <td>{ticket.payment_status || "Non renseigné"}</td>
                        </tr>
                      ))}
                      {!ticketsLoading && tickets.length === 0 && <tr><td colSpan="8" className="owner-empty-state">Aucun billet enregistré pour cette compagnie.</td></tr>}
                      {ticketsLoading && <tr><td colSpan="8" className="owner-empty-state">Chargement des billets...</td></tr>}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "sales-map" ? (
            <section className="owner-management-page owner-sales-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow"><i /> PAIEMENTS</span>
                  <h2>Réservations payées et rejetées de {companyName} ({salesTotal})</h2>
                  <p>Suivi des paiements de réservation de votre compagnie.</p>
                </div>
                <button
                  className="owner-button owner-button-secondary"
                  type="button"
                  disabled={salesLoading}
                  onClick={() => setSalesRefreshKey((current) => current + 1)}
                >
                  <RefreshCw size={14} className={salesLoading ? "owner-spin" : ""} />
                  Actualiser
                </button>
              </div>

              <div className="owner-panel owner-sales-filters">
                <label>
                  Statut
                  <select
                    value={salesFilters.status}
                    onChange={(event) => updateSalesFilter("status", event.target.value)}
                  >
                    <option value="all">Tous</option>
                    <option value="paid">Payées</option>
                    <option value="rejected">Annulées</option>
                  </select>
                </label>
                <label>
                  Du
                  <input
                    type="date"
                    value={salesFilters.from}
                    max={salesFilters.to || undefined}
                    onChange={(event) => updateSalesFilter("from", event.target.value)}
                  />
                </label>
                <label>
                  Au
                  <input
                    type="date"
                    value={salesFilters.to}
                    min={salesFilters.from || undefined}
                    onChange={(event) => updateSalesFilter("to", event.target.value)}
                  />
                </label>
                <label>
                  Trajet
                  <select
                    value={salesFilters.tripId}
                    onChange={(event) => updateSalesFilter("tripId", event.target.value)}
                  >
                    <option value="">Tous les trajets</option>
                    {trips.map((trip) => (
                      <option key={trip.id} value={trip.id}>
                        {trip.departure_station} → {trip.arrival_station} · {trip.departure_date}
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  Gare / agence
                  <select
                    value={salesFilters.stationId}
                    onChange={(event) => updateSalesFilter("stationId", event.target.value)}
                  >
                    <option value="">Toutes les gares</option>
                    {stations.map((station) => (
                      <option key={station.id} value={station.id}>
                        {station.name} · {station.city}
                      </option>
                    ))}
                  </select>
                </label>
                <button
                  className="owner-sales-reset"
                  type="button"
                  onClick={resetSalesFilters}
                  disabled={salesLoading && salesTotal === 0}
                >
                  Réinitialiser
                </button>
              </div>

              {salesError && <p className="owner-notification-feedback" role="alert">{salesError}</p>}

              <div className="owner-sales-summary">
                <article className="owner-panel owner-sales-summary-card is-paid">
                  <span className="owner-sales-summary-dot" />
                  <span><small>Payées</small><strong>{salesSummary.paidCount}</strong></span>
                  <b>{money(salesSummary.paidAmount)}</b>
                </article>
                <article className="owner-panel owner-sales-summary-card is-rejected">
                  <span className="owner-sales-summary-dot" />
                  <span><small>Annulées</small><strong>{salesSummary.rejectedCount}</strong></span>
                  <b>{money(salesSummary.rejectedAmount)}</b>
                </article>
                <article className="owner-panel owner-sales-summary-card is-meta">
                  <span className="owner-sales-summary-dot orphan" />
                  <span><small>Dernière MAJ</small><strong>{new Date().toLocaleString("fr-FR", { day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" })}</strong></span>
                  <b>{salesTotal} total</b>
                </article>
              </div>

              <div className="owner-sales-status-legend" aria-label="Légende des statuts">
                <span><i className="legend-paid" /> Payée</span>
                <span><i className="legend-rejected" /> Annulée</span>
              </div>

              <article className="owner-panel owner-sales-table-panel">
                <div className="owner-panel-heading owner-sales-section-heading">
                  <div>
                    <span className="owner-panel-icon"><TicketCheck size={16} /></span>
                    <h2>Réservations ({salesTotal})</h2>
                  </div>
                  <span>Page {Math.floor(salesOffset / 25) + 1} / {Math.max(1, Math.ceil(salesTotal / 25))}</span>
                </div>
                <div className="owner-admin-table-scroll">
                  <table className="owner-admin-table owner-sales-table">
                    <thead>
                      <tr>
                        <th onClick={() => toggleSalesSort("reservation_code")}>Référence</th>
                        <th onClick={() => toggleSalesSort("sale_status")}>Statut</th>
                        <th onClick={() => toggleSalesSort("passenger_name")}>Passager</th>
                        <th onClick={() => toggleSalesSort("route")}>Trajet</th>
                        <th onClick={() => toggleSalesSort("departure_station")}>Gare de départ</th>
                        <th onClick={() => toggleSalesSort("sale_at")}>Date</th>
                        <th onClick={() => toggleSalesSort("seat_number")}>Siège</th>
                        <th onClick={() => toggleSalesSort("total_price")}>Montant</th>
                      </tr>
                    </thead>
                    <tbody>
                      {sortedSalesRows.map((sale) => (
                        <tr
                          key={sale.id}
                          className={Number(focusedSalesTripId) === Number(sale.trip_id) ? "is-selected" : ""}
                          tabIndex={0}
                          aria-selected={Number(focusedSalesTripId) === Number(sale.trip_id)}
                          onClick={() => selectSalesRow(sale)}
                          onKeyDown={(event) => {
                            if (event.key === "Enter" || event.key === " ") {
                              event.preventDefault();
                              selectSalesRow(sale);
                            }
                          }}
                        >
                          <td><strong>{sale.reservation_code}</strong></td>
                          <td>
                            <span className={`owner-sale-status ${sale.sale_status}`}>
                              <i />{sale.sale_status === "paid" ? "Payée" : "Annulée"}
                            </span>
                          </td>
                          <td>{sale.passenger_name}<small>{sale.passenger_phone}</small></td>
                          <td>{sale.route}</td>
                          <td>{sale.departure_station}<small>{sale.departure_city}</small></td>
                          <td>{formatNotificationDate(sale.sale_at)}</td>
                          <td>{sale.seat_number}</td>
                          <td>{money(sale.total_price)}</td>
                        </tr>
                      ))}
                      {!salesLoading && sortedSalesRows.length === 0 && (
                        <tr><td colSpan="8" className="owner-empty-state">Aucune réservation payée ou rejetée pour ces filtres.</td></tr>
                      )}
                      {salesLoading && sortedSalesRows.length === 0 && (
                        <tr><td colSpan="8" className="owner-empty-state">Chargement des paiements…</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
                <div className="owner-sales-pagination">
                  <span>{salesTotal === 0 ? "Aucune réservation" : `Affichage ${salesOffset + 1}–${Math.min(salesOffset + sortedSalesRows.length, salesTotal)} sur ${salesTotal}`}</span>
                  <div>
                    <button
                      className="owner-button owner-button-secondary"
                      type="button"
                      disabled={salesOffset === 0 || salesLoading}
                      onClick={() => setSalesOffset((offset) => Math.max(0, offset - 25))}
                    >
                      Précédent
                    </button>
                    <button
                      className="owner-button owner-button-secondary"
                      type="button"
                      disabled={salesOffset + 25 >= salesTotal || salesLoading}
                      onClick={() => setSalesOffset((offset) => offset + 25)}
                    >
                      Suivant
                    </button>
                  </div>
                </div>
              </article>
            </section>
          ) : activePage === "history" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow"><i /> JOURNAL DE LA COMPAGNIE</span>
                  <h2>Historique complet ({activityTotal})</h2>
                  <p>Actions réalisées par les membres de {companyName}, classées de la plus récente à la plus ancienne.</p>
                </div>
              </div>
              <p className="owner-security-note">
                <ShieldCheck size={17} />
                <span>Le journal conserve l’auteur, son rôle, l’action et la ressource. Les opérations antérieures à l’activation du journal ne peuvent pas être reconstituées.</span>
              </p>
              <div className="owner-activity-toolbar">
                <label className="owner-search" style={{ width: "100%", maxWidth: 420, marginBottom: 0 }}>
                  <Search size={15} />
                  <input
                    aria-label="Rechercher dans l’historique"
                    placeholder="Nom, action, gare, ressource..."
                    value={activitySearch}
                    onChange={(event) => setActivitySearch(event.target.value)}
                  />
                </label>
                <label className="owner-role-filter" style={{ minWidth: 170 }}>
                  <span>Rôle</span>
                  <select
                    value={activityRoleFilter}
                    onChange={(event) => setActivityRoleFilter(event.target.value)}
                  >
                    {activityRoleOptions.map((role) => (
                      <option key={role.value} value={role.value}>{role.label}</option>
                    ))}
                  </select>
                </label>
              </div>
              <section className="owner-session-history">
                <div className="owner-session-history-heading">
                  <div>
                    <h3>Historique des sessions</h3>
                    <span>{sessionTotal} connexion{sessionTotal === 1 ? "" : "s"} enregistrée{sessionTotal === 1 ? "" : "s"}</span>
                  </div>
                  <span>{sessionStats.online_count} membre{sessionStats.online_count === 1 ? "" : "s"} en ligne</span>
                </div>
                {sessionError && <p className="owner-notification-feedback" role="alert">{sessionError}</p>}
                <article className="owner-panel owner-admin-list-panel">
                  <div className="owner-admin-table-scroll">
                    <table className="owner-admin-table">
                      <thead><tr><th>Connexion</th><th>Membre</th><th>Rôle</th><th>Dernière activité</th><th>Statut</th><th>Adresse IP</th></tr></thead>
                      <tbody>
                        {sessionRecords.map((session) => {
                          const isOnline = Number(session.is_online) === 1;
                          return (
                            <tr key={session.id}>
                              <td>{new Date(String(session.logged_in_at).replace(" ", "T")).toLocaleString("fr-FR")}</td>
                              <td><strong>{session.actor_name}</strong></td>
                              <td>{formatRoleName(session.actor_role)}</td>
                              <td>{new Date(String(session.last_seen_at).replace(" ", "T")).toLocaleString("fr-FR")}</td>
                              <td>
                                <span className={`owner-session-status ${isOnline ? "is-online" : session.ended_at ? "is-ended" : "is-idle"}`}>
                                  {isOnline ? "En ligne" : session.ended_at ? "Déconnecté" : "Inactif"}
                                </span>
                              </td>
                              <td>{session.ip_address || "Non disponible"}</td>
                            </tr>
                          );
                        })}
                        {!sessionLoading && sessionRecords.length === 0 && <tr><td colSpan="6" className="owner-empty-state">Aucune session enregistrée pour ce filtre.</td></tr>}
                        {sessionLoading && sessionRecords.length === 0 && <tr><td colSpan="6" className="owner-empty-state">Chargement des sessions...</td></tr>}
                      </tbody>
                    </table>
                  </div>
                  {sessionHasMore && (
                    <div className="owner-admin-table-footer">
                      <span>{sessionRecords.length} sur {sessionTotal} session{sessionTotal === 1 ? "" : "s"}</span>
                      <button onClick={loadMoreSessions} disabled={sessionLoadingMore}>
                        <Plus size={13} /> {sessionLoadingMore ? "Chargement..." : "Charger les 50 suivantes"}
                      </button>
                    </div>
                  )}
                </article>
              </section>
              {activityError && <p className="owner-notification-feedback" role="alert">{activityError}</p>}
              <article className="owner-panel owner-admin-list-panel">
                <div className="owner-admin-table-scroll">
                  <table className="owner-admin-table">
                    <thead><tr><th>Date et heure</th><th>Collaborateur</th><th>Action</th><th>Ressource</th><th>Adresse IP</th></tr></thead>
                    <tbody>
                      {filteredActivityLogs.map((activity) => (
                        <tr key={activity.id}>
                          <td>{new Date(String(activity.created_at).replace(" ", "T")).toLocaleString("fr-FR")}</td>
                          <td><strong>{activity.actor_name}</strong><small>{formatRoleName(activity.actor_role)}</small></td>
                          <td>
                            <div>{activity.summary}</div>
                            {formatActivityDetails(activity.details) && <small>{formatActivityDetails(activity.details)}</small>}
                          </td>
                          <td>{activity.entity_type}{activity.entity_id ? ` · #${activity.entity_id}` : ""}</td>
                          <td>{activity.ip_address || "Non disponible"}</td>
                        </tr>
                      ))}
                      {!activityLoading && filteredActivityLogs.length === 0 && <tr><td colSpan="5" className="owner-empty-state">Aucune action enregistrée pour ce filtre.</td></tr>}
                      {activityLoading && <tr><td colSpan="5" className="owner-empty-state">Chargement de l’historique...</td></tr>}
                    </tbody>
                  </table>
                </div>
                <div className="owner-admin-table-footer">
                  <span>{filteredActivityLogs.length} sur {activityTotal} action{activityTotal === 1 ? "" : "s"}</span>
                  {activityHasMore && <button onClick={loadMoreActivity} disabled={activityLoadingMore}><Plus size={13} /> {activityLoadingMore ? "Chargement..." : "Charger les 50 suivantes"}</button>}
                </div>
              </article>
            </section>
          ) : activePage === "revenue" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro"><div><span className="owner-eyebrow"><i /> REVENUS</span><h2>Revenus confirmés</h2><p>Somme des paiements réussis enregistrés pour les trajets de {companyName}.</p></div></div>
              {summaryError && <p className="owner-notification-feedback" role="alert">{summaryError}</p>}
              <article className="owner-panel owner-revenue-panel">
                <div className="owner-panel-heading"><h2>Évolution sur les sept derniers jours</h2></div>
                <RevenueChart rows={companyStats?.revenue_by_day || []} />
                <div className="owner-panel-footer"><strong>Total payé : {summaryLoading ? "Chargement..." : money(companyStats?.gross_revenue)}</strong></div>
              </article>
            </section>
          ) : activePage === "stats" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro"><div><span className="owner-eyebrow"><i /> AVIS CLIENTS</span><h2>Réputation de {companyName}</h2><p>Suivez la note moyenne et le volume d’avis de vos voyageurs.</p></div></div>
              {summaryError && <p className="owner-notification-feedback" role="alert">{summaryError}</p>}
              <div className="owner-admin-stats owner-review-stats">
                <article><span className="owner-admin-stat-icon orange"><Check size={17} /></span><span><strong>{Number(companyStats?.avg_rating || 0)} / 5</strong><small>Note moyenne</small></span></article>
                <article><span className="owner-admin-stat-icon green"><UsersRound size={17} /></span><span><strong>{Number(companyStats?.reviews_count || 0)}</strong><small>Avis clients</small></span></article>
              </div>
            </section>
          ) : activePage === "settlements" ? (
            <CommissionStatement
              companyName={companyName}
              companyStats={companyStats}
              sales={settlementSales}
              salesLoading={settlementSalesLoading}
              salesError={settlementSalesError}
              summaryLoading={summaryLoading}
              summaryError={summaryError}
              onNavigate={(page) => handleNavigation(page)}
              onRefresh={() => setSettlementRefreshKey((current) => current + 1)}
            />
          ) : activePage === "admins" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow">
                    <i /> ÉQUIPE LOCALE
                  </span>
                  <h2>Les administrateurs de vos villes</h2>
                  <p>
                    Conformément au protocole, les administrateurs de ville et
                    chefs de gare doivent être activés uniquement après
                    invitation personnelle.
                  </p>
                </div>
                <button
                  className="owner-button owner-button-primary"
                  onClick={() => setShowInvite(true)}
                >
                  <Plus size={16} /> Inviter un administrateur
                </button>
              </div>
              <div className="owner-admin-stats">
                <article>
                  <span className="owner-admin-stat-icon green">
                    <UsersRound size={17} />
                  </span>
                  <span>
                    <strong>
                      {admins.filter((admin) => admin.state === "Actif").length}
                    </strong>
                    <small>Administrateurs actifs</small>
                  </span>
                </article>
                <article>
                  <span className="owner-admin-stat-icon orange">
                    <Mail size={17} />
                  </span>
                  <span>
                    <strong>
                      {admins.filter((admin) => ["À activer", "Lien expiré"].includes(admin.state)).length}
                    </strong>
                    <small>Invitations à traiter</small>
                  </span>
                </article>
                <article>
                  <span className="owner-admin-stat-icon pale-orange">
                    <MapPin size={17} />
                  </span>
                  <span>
                    <strong>{cities.length}</strong>
                    <small>Villes disponibles</small>
                  </span>
                </article>
              </div>
              {adminsError && <p className="owner-notification-feedback" role="alert">{adminsError}</p>}
              <article className="owner-panel owner-admin-list-panel">
                <div className="owner-admin-list-heading">
                  <div>
                    <span className="owner-panel-icon">
                      <UsersRound size={16} />
                    </span>
                    <h2>Équipe d’administration</h2>
                    <span className="owner-count-pill">
                      {filteredAdmins.length}
                    </span>
                  </div>
                  <div className="owner-admin-filters">
                    <label className="owner-admin-search">
                      <Search size={15} />
                      <input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Rechercher un nom, une ville..."
                      />
                    </label>
                    <select
                      aria-label="Filtrer par statut"
                      value={adminFilter}
                      onChange={(event) => setAdminFilter(event.target.value)}
                    >
                      <option>Tous</option>
                      <option>Actifs</option>
                      <option>En attente</option>
                    </select>
                  </div>
                </div>
                <div className="owner-admin-table-scroll">
                  <table className="owner-admin-table">
                    <thead>
                      <tr>
                        <th>Administrateur</th>
                        <th>Ville assignée</th>
                        <th>Adresse e-mail</th>
                        <th>Statut</th>
                        <th>Dernière activité</th>
                        <th />
                      </tr>
                    </thead>
                    <tbody>
                      {filteredAdmins.map((admin) => (
                        <tr key={admin.id}>
                          <td>
                            <span className="owner-admin-person">
                              <i>{admin.initials}</i>
                              <span>
                                <strong>
                                  {admin.firstName} {admin.lastName}
                                </strong>
                                <small>Administrateur de ville</small>
                              </span>
                            </span>
                          </td>
                          <td>
                            <span className="owner-city-cell">
                              <MapPin size={14} />
                              {admin.city}
                            </span>
                          </td>
                          <td>{admin.email}</td>
                          <td>
                            <span
                              className={`owner-admin-status${admin.state !== "Actif" ? " pending" : ""}`}
                            >
                              <i />
                              {admin.state}
                            </span>
                          </td>
                          <td className="owner-last-active">
                            {admin.state === "Actif"
                              ? "Actif"
                              : "En attente d’activation"}
                          </td>
                          <td>
                            <div className="owner-admin-row-actions">
                              {admin.activationUrl && (
                                <a
                                  className="owner-icon-button"
                                  href={admin.activationUrl}
                                  target="_blank"
                                  rel="noreferrer"
                                  title={`Ouvrir l’activation de ${admin.firstName} ${admin.lastName}`}
                                  aria-label={`Ouvrir la page d’activation de ${admin.firstName} ${admin.lastName}`}
                                >
                                  <ArrowUpRight size={16} />
                                </a>
                              )}
                              {admin.previewAvailable && (
                                <button
                                  className="owner-icon-button"
                                  type="button"
                                  disabled={previewingAdminId === admin.id}
                                  title={`Tester l’espace de ${admin.firstName} ${admin.lastName}`}
                                  aria-label={`Ouvrir l’aperçu de ${admin.firstName} ${admin.lastName}`}
                                  onClick={() => openAdminPreview(admin)}
                                >
                                  <Eye size={16} />
                                </button>
                              )}
                              <button
                                className="owner-icon-button"
                                aria-label={`Options pour ${admin.firstName} ${admin.lastName}`}
                                onClick={() =>
                                  notify(
                                    `Options pour ${admin.firstName} ${admin.lastName}`,
                                  )
                                }
                              >
                                <Ellipsis size={17} />
                              </button>
                            </div>
                          </td>
                        </tr>
                      ))}
                      {adminsLoading && filteredAdmins.length === 0 && (
                        <tr><td colSpan="6" className="owner-empty-state">Chargement des administrateurs…</td></tr>
                      )}
                      {!adminsLoading && !adminsError && filteredAdmins.length === 0 && (
                        <tr>
                          <td colSpan="6" className="owner-empty-state">
                            Aucun administrateur invité pour le moment. Cliquez
                            sur "Inviter un administrateur" pour démarrer.
                          </td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
                <div className="owner-admin-table-footer">
                  <span>
                    Affichage de {filteredAdmins.length} administrateur
                    {filteredAdmins.length > 1 ? "s" : ""}
                  </span>
                </div>
              </article>
              <div className="owner-security-note">
                <ShieldCheck size={17} />
                <span>
                  <strong>Activation sur invitation uniquement :</strong> Les
                  administrateurs de ville et chefs de gare reçoivent un lien
                  d’activation sécurisé et sont limités aux gares et opérations
                  de leur ville.
                </span>
              </div>
            </section>
          ) : activePage === "cities" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow">
                    <i /> RÉSEAU DE TRANSPORT
                  </span>
                  <h2>Villes desservies ({cities.length})</h2>
                  <p>
                    Les destinations couvertes par {companyName} et leurs gares
                    rattachées.
                  </p>
                </div>
                {canManageCities && (
                  <button
                    className="owner-button owner-button-primary"
                    onClick={() => {
                      setCityError("");
                      setShowAddCity(true);
                    }}
                  >
                    <Plus size={16} /> Ajouter une ville
                  </button>
                )}
              </div>
              {cityError && (
                <p className="owner-notification-feedback" role="alert">
                  {cityError}
                </p>
              )}
              <div className="owner-city-grid">
                {cities.map((city) => {
                  const cityAdmin = admins.find((admin) => admin.city === city);
                  const cityStations = stations.filter(
                    (s) => (s.city || "").toLowerCase() === city.toLowerCase(),
                  );
                  return (
                    <article className="owner-city-card" key={city}>
                      <div className="owner-city-card-head">
                        <span className="owner-city-pin">
                          <MapPin size={18} />
                        </span>
                        <span className="owner-city-routes">
                          {cityStations.length} gare
                          {cityStations.length > 1 ? "s" : ""}
                        </span>
                      </div>
                      <h3>{city}</h3>
                      <p>
                        {cityStations.map((s) => s.name).join(" · ") ||
                          "Côte d’Ivoire"}
                      </p>
                      <div className="owner-city-admin">
                        <span className="owner-city-admin-avatar">
                          {cityAdmin?.initials ?? "?"}
                        </span>
                        <span>
                          <small>Administrateur</small>
                          <strong>
                            {cityAdmin
                              ? `${cityAdmin.firstName} ${cityAdmin.lastName}`
                              : "Non assigné (invitation requise)"}
                          </strong>
                        </span>
                        {cityAdmin ? (
                          <Check size={15} className="owner-city-check" />
                        ) : (
                          <button
                            onClick={() => {
                              setShowInvite(true);
                            }}
                            aria-label={`Inviter un administrateur pour ${city}`}
                          >
                            <Plus size={15} />
                          </button>
                        )}
                      </div>
                    </article>
                  );
                })}
              </div>
            </section>
          ) : activePage === "vehicles" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow">
                    <i /> PARC AUTOMOBILE
                  </span>
                  <h2>
                    Cars de {companyName} ({fleetLimit.active_buses} /{" "}
                    {fleetLimit.max_buses})
                  </h2>
                  <p>
                    La limite est fixée par le propriétaire; seuls les cars
                    actifs sont comptabilisés.
                  </p>
                </div>
                {canManageVehicles && (
                  <div className="owner-fleet-limit-control">
                    <label>
                      Cars autorisés
                      <input
                        type="number"
                        min={fleetLimit.active_buses}
                        max="500"
                        step="1"
                        value={fleetLimitValue}
                        onChange={(event) =>
                          setFleetLimitValue(event.target.value)
                        }
                      />
                    </label>
                    <button
                      className="owner-button owner-button-secondary"
                      disabled={
                        fleetLimitSubmitting ||
                        fleetLimitValue === "" ||
                        Number(fleetLimitValue) < fleetLimit.active_buses ||
                        Number(fleetLimitValue) > 500
                      }
                      onClick={saveFleetLimit}
                    >
                      <Check size={15} />{" "}
                      {fleetLimitSubmitting ? "Enregistrement..." : "Appliquer"}
                    </button>
                    {fleetLimit.active_buses < fleetLimit.max_buses && (
                      <button
                        className="owner-button owner-button-primary"
                        onClick={() => {
                          setBusError("");
                          setShowAddBus(true);
                        }}
                      >
                        <Plus size={16} /> Ajouter un car
                      </button>
                    )}
                  </div>
                )}
              </div>
              <div className="owner-admin-stats">
                <article>
                  <span className="owner-admin-stat-icon orange">
                    <BusFront size={17} />
                  </span>
                  <span>
                    <strong>
                      {fleetLimit.active_buses} / {fleetLimit.max_buses}
                    </strong>
                    <small>Cars actifs autorisés</small>
                  </span>
                </article>
                <article>
                  <span className="owner-admin-stat-icon green">
                    <UsersRound size={17} />
                  </span>
                  <span>
                    <strong>
                      {buses.reduce(
                        (total, bus) => total + Number(bus.total_seats || 0),
                        0,
                      )}
                    </strong>
                    <small>Places disponibles</small>
                  </span>
                </article>
              </div>
              {busError && (
                <p className="owner-notification-feedback" role="alert">
                  {busError}
                </p>
              )}
              <article className="owner-panel owner-admin-list-panel">
                <div className="owner-admin-list-heading">
                  <div>
                    <span className="owner-panel-icon">
                      <BusFront size={16} />
                    </span>
                    <h2>Flotte de la compagnie</h2>
                    <span className="owner-count-pill">{buses.length}</span>
                  </div>
                </div>
                <div className="owner-admin-table-scroll">
                  <table className="owner-admin-table">
                    <thead>
                      <tr>
                        <th>Photo</th>
                        <th>Plaque</th>
                        <th>Classe</th>
                        <th>Équipements</th>
                        <th>Places</th>
                        <th>Statut</th>
                      </tr>
                    </thead>
                    <tbody>
                      {buses.map((bus) => (
                        <tr key={bus.id}>
                          <td>
                            {bus.photo_url ? (
                              <img
                                className="owner-bus-thumbnail"
                                src={getApiAssetUrl(bus.photo_url)}
                                alt={`Car ${bus.registration_number}`}
                                loading="lazy"
                              />
                            ) : (
                              <span className="owner-bus-thumbnail owner-bus-placeholder">
                                <BusFront size={18} />
                              </span>
                            )}
                          </td>
                          <td>
                            <strong>{bus.registration_number}</strong>
                          </td>
                          <td>{bus.bus_type}</td>
                          <td>
                            {bus.bus_features?.length
                              ? bus.bus_features.join(", ")
                              : "Aucun équipement déclaré"}
                          </td>
                          <td>
                            <strong>{bus.total_seats}</strong>
                            {bus.bus_type === "Premium" && (
                              <small className="owner-bus-cabin-counts">
                                Gold {bus.gold_seats} · Silver {bus.silver_seats}
                              </small>
                            )}
                          </td>
                          <td>
                            <span
                              className={`owner-admin-status${Number(bus.is_active) === 1 ? "" : " pending"}`}
                            >
                              <i />
                              {Number(bus.is_active) === 1
                                ? "Disponible"
                                : "Inactif"}
                            </span>
                          </td>
                        </tr>
                      ))}
                      {!busesLoading && buses.length === 0 && (
                        <tr>
                          <td colSpan="6" className="owner-empty-state">
                            Aucun car enregistré. Ajoute-le par sa plaque
                            d’immatriculation.
                          </td>
                        </tr>
                      )}
                      {busesLoading && (
                        <tr>
                          <td colSpan="6" className="owner-empty-state">
                            Chargement de la flotte...
                          </td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "stations" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow">
                    <i /> GARES & POINTS DE DÉPART
                  </span>
                  <h2>Gares de la compagnie ({stations.length})</h2>
                  <p>
                    Gares et comptoirs d’embarquement enregistrés pour{" "}
                    {companyName}.
                  </p>
                </div>
                {canAddStation && (
                  <button
                    className="owner-button owner-button-primary"
                    onClick={() => {
                      setStationError("");
                      setShowAddStation(true);
                    }}
                  >
                    <Plus size={16} /> Ajouter une gare
                  </button>
                )}
              </div>
              <div className="owner-admin-stats">
                <article>
                  <span className="owner-admin-stat-icon green">
                    <TrainFront size={17} />
                  </span>
                  <span>
                    <strong>{stations.length}</strong>
                    <small>Gares enregistrées</small>
                  </span>
                </article>
                <article>
                  <span className="owner-admin-stat-icon orange">
                    <MapPin size={17} />
                  </span>
                  <span>
                    <strong>{cities.length}</strong>
                    <small>Villes couvertes</small>
                  </span>
                </article>
              </div>
              <article className="owner-panel owner-admin-list-panel">
                <div className="owner-admin-list-heading">
                  <div>
                    <span className="owner-panel-icon">
                      <TrainFront size={16} />
                    </span>
                    <h2>Liste des gares</h2>
                    <span className="owner-count-pill">{stations.length}</span>
                  </div>
                </div>
                <div className="owner-admin-table-scroll">
                  <table className="owner-admin-table">
                    <thead>
                      <tr>
                        <th>Nom de la gare</th>
                        <th>Ville</th>
                        <th>Quartier / repère</th>
                        <th>Adresse et coordonnées</th>
                        <th>Statut</th>
                      </tr>
                    </thead>
                    <tbody>
                      {stations.map((st) => (
                        <tr key={st.id || st.name}>
                          <td>
                            <span className="owner-admin-person">
                              <i
                                style={{
                                  background: "#EFF6FF",
                                  color: "#2563EB",
                                }}
                              >
                                <TrainFront size={14} />
                              </i>
                              <span>
                                <strong>{st.name}</strong>
                                <small>Gare routière</small>
                              </span>
                            </span>
                          </td>
                          <td>
                            <span className="owner-city-cell">
                              <MapPin size={14} />
                              {st.city}
                            </span>
                          </td>
                          <td>{st.quartier || "Non précisé"}</td>
                          <td>
                            <div>{st.address || "Adresse non précisée"}</div>
                            {st.latitude != null && st.longitude != null && (
                              <a
                                className="owner-link-button"
                                href={`https://www.openstreetmap.org/?mlat=${st.latitude}&mlon=${st.longitude}#map=17/${st.latitude}/${st.longitude}`}
                                target="_blank"
                                rel="noreferrer"
                              >
                                Voir sur la carte <ArrowUpRight size={12} />
                              </a>
                            )}
                          </td>
                          <td>
                            <span className={`owner-admin-status${Number(st.is_active) === 1 ? "" : " pending"}`}>
                              <i />
                              {Number(st.is_active) === 1 ? "Opérationnelle" : "Inactive"}
                            </span>
                          </td>
                        </tr>
                      ))}
                      {stations.length === 0 && (
                        <tr>
                          <td colSpan="5" className="owner-empty-state">
                            Aucune gare enregistrée pour le moment.
                          </td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "company" ? (
            <section className="owner-management-page">
              <div className="owner-admin-intro">
                <div>
                  <span className="owner-eyebrow">
                    <i /> IDENTITÉ & COORDONNÉES
                  </span>
                  <h2>Ma compagnie</h2>
                  <p>
                    Les informations réelles visibles par vos voyageurs et
                    partenaires.
                  </p>
                </div>
                {canEditCompany && (
                  <button
                    className="owner-button owner-button-secondary"
                    onClick={() => {
                      setCompanyError("");
                      setShowEditCompany(true);
                    }}
                  >
                    <Settings size={15} /> Modifier les informations
                  </button>
                )}
              </div>
              {companyError && (
                <p className="owner-notification-feedback" role="alert">
                  {companyError}
                </p>
              )}
              <article className="owner-panel owner-company-details-panel">
                <div className="owner-company-detail-brand">
                  <span className="owner-company-avatar large">
                    <BusFront size={27} />
                  </span>
                  <span>
                    <strong>{companyName}</strong>
                    <small>
                      <i /> Compagnie active
                    </small>
                  </span>
                </div>
                <div className="owner-company-detail-grid">
                  <div>
                    <span>Nom commercial</span>
                    <strong>{companyName}</strong>
                  </div>
                  <div>
                    <span>Responsable</span>
                    <strong>{profileName}</strong>
                  </div>
                  <div>
                    <span>Téléphone</span>
                    <strong>{companyPhone}</strong>
                  </div>
                  <div>
                    <span>E-mail</span>
                    <strong>{companyEmail}</strong>
                  </div>
                  <div>
                    <span>Ville principale</span>
                    <strong>{cities[0] || "Ville non renseignée"}, Côte d’Ivoire</strong>
                  </div>
                  <div>
                    <span>Villes desservies</span>
                    <strong>
                      {cities.length} ville{cities.length > 1 ? "s" : ""}
                    </strong>
                  </div>
                  <div>
                    <span>Gares enregistrées</span>
                    <strong>
                      {stations.length} gare{stations.length > 1 ? "s" : ""}
                    </strong>
                  </div>
                </div>
              </article>
            </section>
          ) : (
            <section className="owner-management-page">
              <div className="owner-placeholder">
                <span className="owner-placeholder-icon">
                  <currentPage.icon size={25} />
                </span>
                <span className="owner-eyebrow">
                  <i /> ESPACE COMPAGNIE
                </span>
                <h2>{currentPage.label}</h2>
                <p>
                  Cette section est prête à accueillir vos données et outils de
                  gestion.
                </p>
                <button
                  className="owner-button owner-button-primary"
                  onClick={() => handleNavigation("dashboard")}
                >
                  Retour au tableau de bord <ArrowRight size={15} />
                </button>
              </div>
            </section>
          )}

          <footer className="owner-footer">
            <span>© 2026 TransportCI · {companyName}</span>
            <span>
              <i /> Services opérationnels
            </span>
            <button
              onClick={() => notify("TransportCI Compagnie · version 1.0")}
            >
              Compagnie v1.0
            </button>
          </footer>
        </div>
      </main>
      {showInvite && (
        <InviteAdminModal
          cities={cities}
          onClose={() => setShowInvite(false)}
          onInvite={inviteAdmin}
          onPreview={openAdminPreview}
          onViewInvitations={() => {
            setShowInvite(false);
            handleNavigation("admins");
          }}
        />
      )}
      {showEditCompany && (
        <EditCompanyModal
          onClose={() => setShowEditCompany(false)}
          onSubmit={saveCompanyProfile}
          company={dbData?.company}
          owner={profileUser}
          phone={companyPhone}
          submitting={companySubmitting}
          error={companyError}
        />
      )}
      {showAddCity && (
        <AddCityModal
          onClose={() => setShowAddCity(false)}
          onSubmit={addCity}
          submitting={citySubmitting}
          error={cityError}
        />
      )}
      {showAddStation && (
        <AddStationModal
          onClose={() => setShowAddStation(false)}
          onSubmit={addStation}
          submitting={stationSubmitting}
          error={stationError}
        />
      )}
      {showAddBus && (
        <AddBusModal
          onClose={() => setShowAddBus(false)}
          onSubmit={addBus}
          submitting={busSubmitting}
          error={busError}
        />
      )}
      <OwnerToast message={toast} onClose={() => setToast("")} />
    </div>
  );
}

function AddBusModal({ onClose, onSubmit, submitting, error }) {
  const [form, setForm] = useState({
    registrationNumber: "",
    busType: "Ordinaire",
    seats: "40",
    goldSeats: "24",
    silverSeats: "24",
    busFeatures: [],
  });
  const [photo, setPhoto] = useState(null);
  const [photoPreview, setPhotoPreview] = useState("");
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));

  useEffect(() => {
    if (!photo) {
      setPhotoPreview("");
      return undefined;
    }

    const previewUrl = URL.createObjectURL(photo);
    setPhotoPreview(previewUrl);
    return () => URL.revokeObjectURL(previewUrl);
  }, [photo]);

  return (
    <div
      className="owner-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="owner-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="add-bus-title"
      >
        <button
          className="owner-icon-button owner-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={18} />
        </button>
        <span className="owner-modal-icon">
          <BusFront size={21} />
        </span>
        <p className="owner-eyebrow">FLOTTE DE LA COMPAGNIE</p>
        <h2 id="add-bus-title">Ajouter un car</h2>
        <p className="owner-modal-description">
          Enregistre le car avec sa plaque. La photo est facultative.
        </p>
        <form
          onSubmit={async (event) => {
            event.preventDefault();
            const payload = new FormData();
            payload.append(
              "registration_number",
              form.registrationNumber.trim().toUpperCase(),
            );
            payload.append("bus_type", form.busType);
            const totalSeats = form.busType === "Premium"
              ? Number(form.goldSeats) + Number(form.silverSeats)
              : Number(form.seats);
            payload.append("total_seats", String(totalSeats));
            payload.append("gold_seats", form.busType === "Premium" ? form.goldSeats : "0");
            payload.append("silver_seats", form.busType === "Premium" ? form.silverSeats : "0");
            payload.append("bus_features", JSON.stringify(form.busFeatures));
            if (photo) payload.append("photo", photo);
            if (await onSubmit(payload)) onClose();
          }}
        >
          <label>
            Plaque d’immatriculation
            <input
              required
              maxLength={30}
              pattern={"[A-Za-z0-9 \\x2d]{4,30}"}
              value={form.registrationNumber}
              onChange={update("registrationNumber")}
              placeholder="Ex. AB 1234 CI 01"
            />
          </label>
          <label>
            Classe du car
            <select value={form.busType} onChange={update("busType")}>
              <option>Ordinaire</option>
              <option>VIP</option>
              <option>Premium</option>
            </select>
          </label>
          {form.busType === "Premium" ? (
            <>
              <div className="owner-form-row">
                <label>
                  Places cabine Gold
                  <input
                    required
                    min="1"
                    max={Math.max(1, 100 - Number(form.silverSeats || 0))}
                    type="number"
                    value={form.goldSeats}
                    onChange={update("goldSeats")}
                  />
                </label>
                <label>
                  Places cabine Silver
                  <input
                    required
                    min="1"
                    max={Math.max(1, 100 - Number(form.goldSeats || 0))}
                    type="number"
                    value={form.silverSeats}
                    onChange={update("silverSeats")}
                  />
                </label>
              </div>
              <p className="owner-modal-capacity" aria-live="polite">
                Capacité totale : {Number(form.goldSeats || 0) + Number(form.silverSeats || 0)} places
              </p>
            </>
          ) : (
            <label>
              Nombre de places
              <input
                required
                min="1"
                max="100"
                type="number"
                value={form.seats}
                onChange={update("seats")}
              />
            </label>
          )}
          <fieldset className="owner-feature-options">
            <legend>Équipements et services affichés sur mobile</legend>
            {busFeatureOptions.map((feature) => (
              <label key={feature}>
                <input
                  type="checkbox"
                  checked={form.busFeatures.includes(feature)}
                  onChange={(event) =>
                    setForm((current) => ({
                      ...current,
                      busFeatures: event.target.checked
                        ? [...current.busFeatures, feature]
                        : current.busFeatures.filter(
                            (item) => item !== feature,
                          ),
                    }))
                  }
                />
                {feature}
              </label>
            ))}
          </fieldset>
          <label>
            Photo du car (facultatif)
            <input
              type="file"
              accept="image/jpeg,image/png,image/webp"
              onChange={(event) => setPhoto(event.target.files?.[0] || null)}
            />
          </label>
          {photoPreview && (
            <img
              className="owner-bus-photo-preview"
              src={photoPreview}
              alt="Aperçu du car"
            />
          )}
          {error && (
            <p className="owner-notification-feedback" role="alert">
              {error}
            </p>
          )}
          <button
            className="owner-button owner-button-primary owner-submit"
            type="submit"
            disabled={
              submitting
              || (form.busType === "Premium"
                && Number(form.goldSeats || 0) + Number(form.silverSeats || 0) > 100)
            }
          >
            <ImagePlus size={15} />{" "}
            {submitting ? "Enregistrement..." : "Enregistrer le car"}
          </button>
        </form>
      </section>
    </div>
  );
}
