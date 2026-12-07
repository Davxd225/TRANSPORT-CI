import { useEffect, useMemo, useState } from "react";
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
  ClipboardList,
  CircleDollarSign,
  Clock3,
  Ellipsis,
  ExternalLink,
  LayoutDashboard,
  LifeBuoy,
  LogOut,
  Mail,
  MapPin,
  Menu,
  Plus,
  Search,
  Settings,
  TicketCheck,
  TrainFront,
  UserRoundPlus,
  UsersRound,
  WalletCards,
  X,
} from "lucide-react";
import { Link, useNavigate } from "react-router-dom";
import {
  apiRequest,
  getStoredSession,
  resolveLocalActivationUrl,
  saveSession,
  tokenManager,
} from "../services/api";
import previewStyles from "./CityAdminPreview.module.css";


const navItems = [
  { id: "dashboard", label: "Tableau de bord", icon: LayoutDashboard },
  { id: "city", label: "Aperçu de la ville", icon: MapPin, group: "Ma ville" },
  {
    id: "stations",
    label: "Gares de ma ville",
    icon: TrainFront,
    group: "Ma ville",
  },
  { id: "trips", label: "Trajets", icon: BusFront },
  { id: "activity", label: "Opérations", icon: ClipboardList },
  { id: "tickets", label: "Billets", icon: TicketCheck },
  { id: "chiefs", label: "Chefs de gare", icon: UsersRound },
  { id: "reports", label: "Rapports", icon: ChartNoAxesCombined },
];

function formatCityDate(value) {
  const date = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(date.getTime())
    ? value
    : date.toLocaleString("fr-FR", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
}

function getReportDateRange(period) {
  const end = new Date();
  const start = new Date(end);
  if (period === "Cette semaine") {
    start.setDate(end.getDate() - ((end.getDay() + 6) % 7));
  } else if (period === "Ce mois-ci") {
    start.setDate(1);
  } else {
    start.setMonth(0, 1);
  }
  const toDateString = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");
    return `${year}-${month}-${day}`;
  };
  return { from: toDateString(start), to: toDateString(end) };
}

function CityToast({ message, onClose }) {
  if (!message) return null;
  return (
    <div className="city-toast">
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

function ProfileModal({ profile, onClose, onSave, saving }) {
  const [form, setForm] = useState({
    first_name: profile.first_name || "",
    last_name: profile.last_name || "",
    email: profile.email || "",
  });
  const [error, setError] = useState("");
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));

  return (
    <div
      className="city-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="city-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="profile-modal-title"
      >
        <button
          className="city-icon-button city-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={18} />
        </button>
        <span className="city-modal-icon">
          <Settings size={20} />
        </span>
        <p className="city-eyebrow"><i /> COMPTE PERSONNEL</p>
        <h2 id="profile-modal-title">Paramètres du profil</h2>
        <p className="city-modal-copy">Les modifications seront enregistrées sur votre compte.</p>
        <form
          onSubmit={async (event) => {
            event.preventDefault();
            setError("");
            const result = await onSave(form);
            if (result?.success) onClose();
            else setError(result?.message || "Impossible d’enregistrer le profil.");
          }}
        >
          <div className="city-form-row">
            <label>
              Prénom
              <input required value={form.first_name} onChange={update("first_name")} />
            </label>
            <label>
              Nom
              <input required value={form.last_name} onChange={update("last_name")} />
            </label>
          </div>
          <label>
            Adresse e-mail
            <input
              required
              type="email"
              value={form.email}
              onChange={update("email")}
            />
          </label>
          {error && (
            <p className="city-form-error" role="alert" style={{ color: "#b54b3f", fontSize: 12 }}>
              {error}
            </p>
          )}
          <button className="city-primary-button" type="submit" disabled={saving}>
            <Check size={15} /> {saving ? "Enregistrement..." : "Enregistrer"}
          </button>
        </form>
      </section>
    </div>
  );
}

function ChiefModal({ stations, cityName, onClose, onCreate }) {
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState("");
  const [form, setForm] = useState({
    firstName: "",
    lastName: "",
    email: "",
    stationId: String(
      stations.find((station) => station.manager === "Non assigné")?.id ??
        stations[0]?.id ??
        "",
    ),
  });
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));
  return (
    <div
      className="city-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="city-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="chief-modal-title"
      >
        <button
          className="city-icon-button city-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={18} />
        </button>
        <span className="city-modal-icon">
          <UserRoundPlus size={21} />
        </span>
        <p className="city-eyebrow">
          <i /> ÉQUIPE DE {String(cityName || "MA VILLE").toUpperCase()}
        </p>
        <h2 id="chief-modal-title">Créer un chef de gare</h2>
        <p className="city-modal-copy">
          Un e-mail d’activation lui permettra de définir son mot de passe et de
          prendre son poste.
        </p>
        <form
          onSubmit={async (event) => {
            event.preventDefault();
            setError("");
            setSubmitting(true);
            try {
              const result = await onCreate(form);
              if (result?.success) onClose();
              else setError(result?.message || "Impossible de créer le chef de gare.");
            } finally {
              setSubmitting(false);
            }
          }}
        >
          <div className="city-form-row">
            <label>
              Prénom
              <input
                autoFocus
                required
                value={form.firstName}
                onChange={update("firstName")}
                placeholder="Ex. Fatou"
              />
            </label>
            <label>
              Nom
              <input
                required
                value={form.lastName}
                onChange={update("lastName")}
                placeholder="Ex. Coulibaly"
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
            Gare à gérer
            <select
              required
              value={form.stationId}
              onChange={update("stationId")}
            >
              {stations.map((station) => (
                <option key={station.id} value={station.id}>
                  {station.name}
                </option>
              ))}
            </select>
          </label>
          <div className="city-invite-note">
            <Mail size={15} />
            <span>
              Accès limité aux opérations de la gare sélectionnée, dans la ville
              de {cityName || "votre ville"}.
            </span>
          </div>
          {error && <p className="city-form-error" role="alert">{error}</p>}
          <button className="city-primary-button" type="submit" disabled={submitting}>
            <Mail size={16} /> {submitting ? "Création en cours…" : "Créer et inviter"}
          </button>
        </form>
      </section>
    </div>
  );
}

function AddStationModal({ cityName, onClose, onCreate }) {
  const [form, setForm] = useState({ name: "", area: "", manager: "" });

  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));

  return (
    <div
      className="city-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="city-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="station-modal-title"
      >
        <button
          className="city-icon-button city-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={18} />
        </button>
        <span className="city-modal-icon">
          <TrainFront size={21} />
        </span>
        <p className="city-eyebrow">
          <i /> GARE DE LA VILLE
        </p>
        <h2 id="station-modal-title">Ajouter une gare</h2>
        <p className="city-modal-copy">
          Ajoutez une nouvelle gare pour étendre le réseau de {cityName || "votre ville"}.
        </p>
        <form
          onSubmit={(event) => {
            event.preventDefault();
            onCreate(form);
          }}
        >
          <div className="city-form-row">
            <label>
              Nom de la gare
              <input
                autoFocus
                required
                value={form.name}
                onChange={update("name")}
                placeholder="Ex. Gare de Tiassalé"
              />
            </label>
            <label>
              Zone
              <input
                required
                value={form.area}
                onChange={update("area")}
                placeholder={`Ex. Quartier Centre, ${cityName || "votre ville"}`}
              />
            </label>
          </div>
          <button className="city-primary-button" type="submit">
            <Plus size={16} /> Enregistrer la gare
          </button>
        </form>
      </section>
    </div>
  );
}

function CityChart({ rows = [], period }) {
  if (rows.length === 0) {
    return <p className="city-empty-state">Aucun paiement confirmé pour cette période.</p>;
  }
  const values = rows.map((row) => Number(row.revenue || 0));
  const maxRevenue = Math.max(...values, 1);
  const points = values.map((value, index) => {
    const x = rows.length === 1 ? 210 : index * (420 / (rows.length - 1));
    const y = 142 - (value / maxRevenue) * 125;
    return `${x},${y}`;
  }).join(" ");
  return (
    <div className="city-chart-wrap">
      <div className="city-chart-axis">
        <span>8 M</span>
        <span>6 M</span>
        <span>4 M</span>
        <span>2 M</span>
        <span>0</span>
      </div>
      <div className="city-chart-plot">
        <svg
          viewBox="0 0 420 150"
          preserveAspectRatio="none"
          role="img"
          aria-label={`Revenus confirmés, ${period.toLocaleLowerCase("fr")}`}
        >
          <defs>
            <linearGradient id="city-fill" x1="0" x2="0" y1="0" y2="1">
              <stop offset="0%" stopColor="#ed842b" stopOpacity=".2" />
              <stop offset="100%" stopColor="#ed842b" stopOpacity="0" />
            </linearGradient>
          </defs>
          {[8, 40, 72, 104, 136].map((y) => (
            <line
              key={y}
              x1="0"
              x2="420"
              y1={y}
              y2={y}
              className="city-chart-grid"
            />
          ))}
          <polygon points={`0,144 ${points} 420,144`} fill="url(#city-fill)" />
          <polyline points={points} className="city-chart-line" />
          {rows.map((row, index) => {
            const x = rows.length === 1 ? 210 : index * (420 / (rows.length - 1));
            const y = 142 - (Number(row.revenue || 0) / maxRevenue) * 125;
            const date = new Date(`${row.activity_date}T12:00:00`);
            const label = Number.isNaN(date.getTime())
              ? row.activity_date
              : date.toLocaleDateString("fr-FR", { day: "2-digit", month: "2-digit" });
            return (
            <circle
              key={row.activity_date}
              cx={x}
              cy={y}
              r="3.4"
              className="city-chart-point"
              aria-label={`${label}: ${new Intl.NumberFormat("fr-FR").format(Number(row.revenue || 0))} FCFA`}
            />
            );
          })}
        </svg>
        <div className="city-chart-labels">
          {rows.map((row) => {
            const date = new Date(`${row.activity_date}T12:00:00`);
            return <span key={row.activity_date}>{Number.isNaN(date.getTime())
              ? row.activity_date
              : date.toLocaleDateString("fr-FR", { day: "2-digit", month: "2-digit" })}</span>;
          })}
        </div>
      </div>
    </div>
  );
}

function CityMap({ stations, cityName, onSelectStation }) {
  const [zoom, setZoom] = useState(1);
  const cityLabel = cityName || "Ma ville";
  return (
    <div
      className="city-map"
      role="group"
      aria-label={`Plan illustré des gares de ${cityLabel}`}
    >
      <div className="city-map-scene" style={{ transform: `scale(${zoom})` }}>
        <div className="city-map-block block-a" />
        <div className="city-map-block block-b" />
        <div className="city-map-block block-c" />
        <div className="city-map-park park-a" />
        <div className="city-map-park park-b" />
        <div className="city-map-road road-a" />
        <div className="city-map-road road-b" />
        <div className="city-map-road road-c" />
        <div className="city-map-road road-d" />
        <div className="city-map-road road-e" />
        <span className="city-map-label city-label-name">{cityLabel}</span>
        {stations.map((station, index) => (
          <button
            key={station.id}
            className={`city-map-marker marker-${index}`}
            title={station.name}
            aria-label={station.name}
            onClick={() => onSelectStation(station.name)}
          >
            <MapPin size={22} fill="currentColor" />
            <span>
              {station.name}
              <small>{cityLabel}</small>
            </span>
          </button>
        ))}
      </div>
      <div className="city-map-zoom">
        <button
          aria-label="Zoom avant"
          onClick={() => setZoom((value) => Math.min(1.45, value + 0.15))}
        >
          +
        </button>
        <button
          aria-label="Zoom arrière"
          onClick={() => setZoom((value) => Math.max(0.85, value - 0.15))}
        >
          −
        </button>
      </div>
      <span className="city-map-compass">◢</span>
    </div>
  );
}

export default function CityAdminDashboard() {
  const routerNavigate = useNavigate();
  const [isPreviewMode, setIsPreviewMode] = useState(false);
  const [activePage, setActivePage] = useState("dashboard");
  const [profile, setProfile] = useState(() => getStoredSession().user || {});
  const [companyName, setCompanyName] = useState("");
  const [dashboardStats, setDashboardStats] = useState(null);
  const [dashboardReady, setDashboardReady] = useState(false);
  const [stations, setStations] = useState([]);
  const [departures, setDepartures] = useState([]);
  const [activities, setActivities] = useState([]);
  const [hasMoreActivities, setHasMoreActivities] = useState(false);
  const [loadingActivities, setLoadingActivities] = useState(false);
  const [activitySearch, setActivitySearch] = useState("");
  const [activityError, setActivityError] = useState("");
  const [chiefs, setChiefs] = useState([]);
  const [realTickets, setRealTickets] = useState([]);
  const [ticketsLoading, setTicketsLoading] = useState(true);
  const [ticketsError, setTicketsError] = useState("");
  const [reportStats, setReportStats] = useState(null);
  const [reportLoading, setReportLoading] = useState(false);
  const [reportError, setReportError] = useState("");
  const [cityName, setCityName] = useState("Ma ville");
  const cityDisplayName = cityName || "Ma ville";
  const cityPriority = stations.length === 0
    ? "station"
    : chiefs.length === 0
      ? "chief"
      : chiefs.some((chief) => chief.status !== "Actif")
        ? "invitation"
        : "history";
  const [search, setSearch] = useState("");
  const [showInvite, setShowInvite] = useState(false);
  const [showAddStation, setShowAddStation] = useState(false);
  const [showProfileSettings, setShowProfileSettings] = useState(false);
  const [savingProfile, setSavingProfile] = useState(false);
  const [showNotifications, setShowNotifications] = useState(false);
  const [showProfile, setShowProfile] = useState(false);
  const [mobileMenu, setMobileMenu] = useState(false);
  const [toast, setToast] = useState("");
  const [period, setPeriod] = useState("Cette semaine");
  const [ticketFilter, setTicketFilter] = useState("Tous");
  const profileName =
    [profile.first_name, profile.last_name].filter(Boolean).join(" ") ||
    profile.nom ||
    "Administrateur";
  const profileInitials =
    profileName
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0])
      .join("")
      .toUpperCase() || "AD";

  useEffect(() => {
    setIsPreviewMode(Boolean(sessionStorage.getItem("transportci_preview_session")));
  }, []);

  useEffect(() => {
    let isActive = true;

    async function loadDashboardData() {
      try {
        const [profileResponse, companyResponse, stationResponse, statsResponse, tripsResponse, chiefsResponse, activityResponse, ticketsResponse] = await Promise.all([
          apiRequest("/api/profile").catch(() => getStoredSession().user || {}),
          apiRequest("/api/company/me").catch(() => null),
          apiRequest("/api/company/stations").catch(() => []),
          apiRequest("/api/company/dashboard").catch(() => null),
          apiRequest("/api/company/trips").catch(() => []),
          apiRequest("/api/admin/chefs-gare").catch(() => ({ data: [] })),
          apiRequest("/api/company/activity?limit=50&offset=0").catch(() => ({ data: [], has_more: false })),
          apiRequest("/api/company/tickets").catch((error) => ({ data: [], error })),
        ]);
        if (!isActive || !profileResponse) return;

        if (ticketsResponse?.error) {
          setRealTickets([]);
          setTicketsError(ticketsResponse.error.message || "Impossible de charger les billets.");
        } else if (Array.isArray(ticketsResponse?.data)) {
          setRealTickets(
            ticketsResponse.data.map((t) => ({
              id: t.id,
              number: t.reservation_code || `TC-${t.id}`,
              date: t.sale_at ? formatCityDate(t.sale_at) : t.departure_date ? `${t.departure_date} ${String(t.departure_time || '').slice(0, 5)}` : 'À venir',
              route: t.route || `${t.departure_station || 'Gare'} → ${t.arrival_station || 'Destination'}`,
              passenger: `${t.passenger_name || 'Passager'} ${t.passenger_phone ? `(${t.passenger_phone})` : ''}`,
              price: `${new Intl.NumberFormat("fr-FR").format(Number(t.total_price || 0))} FCFA`,
              rawPrice: Number(t.total_price || 0),
              status: t.payment_status === 'success'
                ? (t.ticket_status === 'valide' ? 'Payé · utilisé' : 'Payé')
                : t.payment_status === 'failed'
                  ? 'Échec'
                  : t.payment_status === 'refunded'
                    ? 'Remboursé'
                    : 'En attente',
            }))
          );
          setTicketsError("");
        } else {
          setRealTickets([]);
          setTicketsError("Réponse des billets invalide.");
        }
        setTicketsLoading(false);

        const nextProfile = {
          ...getStoredSession().user,
          ...profileResponse,
        };
        setProfile(nextProfile);
        setCompanyName(
          companyResponse?.name ||
            companyResponse?.company_name ||
            nextProfile.company_name ||
            nextProfile.companyName ||
            localStorage.getItem("company_name") ||
            "Ma compagnie",
        );
        setDashboardStats(statsResponse || null);

        const stationList = Array.isArray(stationResponse)
          ? stationResponse.map((station) => ({
              ...station,
              area: station.area || station.quartier || station.address || station.city || "Zone de la ville",
              status: Number(station.is_active ?? 1) === 1 ? "Active" : "Inactive",
              manager: station.manager || "Non assigné",
            }))
          : [];

        const isAdminVille = (nextProfile.role || profile.role || "") === "admin_ville";
        const cityFallback =
          nextProfile.city_name ||
          nextProfile.ville_name ||
          companyResponse?.city_name ||
          stationList[0]?.city ||
          "Ma ville";
        const profileCityId = Number(nextProfile.id_ville ?? nextProfile.idVille ?? 0);
        const sameCityStations = stationList.filter((station) => {
          if (profileCityId) {
            const stationCityId = Number(station.id_ville ?? station.idVille ?? 0);
            if (stationCityId === profileCityId) return true;
          }
          return String(station.city || "").trim().toLocaleLowerCase("fr") ===
            String(cityFallback).trim().toLocaleLowerCase("fr");
        });

        const resolvedCity = sameCityStations[0]?.city || cityFallback;

        setCityName(resolvedCity);

        if (isAdminVille && !profileCityId) {
          setStations([]);
        } else {
          setStations(sameCityStations);
        }

        const nextDepartures = Array.isArray(tripsResponse)
          ? tripsResponse.map((trip) => ({
              id: Number(trip.id),
              time: trip.departure_time || "--:--",
              route: `${trip.departure_station || "Départ"} → ${trip.arrival_station || "Arrivée"}`,
              company: trip.company_name || cityName || "TransportCI",
              status:
                trip.status === "publie"
                  ? "À l’heure"
                  : trip.status === "termine"
                    ? "Terminé"
                    : trip.status === "annule"
                      ? "Annulé"
                      : "Brouillon",
              date: trip.departure_date,
            }))
          : [];

        const nextChiefs = Array.isArray(chiefsResponse?.data)
          ? chiefsResponse.data
              .filter((chief) => {
                if (profileCityId) {
                  const chiefCityId = Number(chief.id_ville ?? chief.idVille ?? 0);
                  if (chiefCityId === profileCityId) return true;
                }
                const chiefCity = chief.city || chief.ville_name || "";
                return String(chiefCity).trim().toLocaleLowerCase("fr") ===
                  String(resolvedCity).trim().toLocaleLowerCase("fr");
              })
              .map((chief) => ({
                id: Number(chief.id),
                name: `${chief.first_name || ""} ${chief.last_name || ""}`.trim(),
                email: chief.email,
                station: chief.gare_name || chief.station_name || "Gare",
                activationUrl: resolveLocalActivationUrl(chief.activation_url),
                status: {
                  pending: "À activer",
                  expired: "Lien expiré",
                  active: "Actif",
                  disabled: "Désactivé",
                }[chief.invitation_status] || "État inconnu",
              }))
          : [];

        if (isActive) {
          setDepartures(nextDepartures);
          setChiefs(nextChiefs);
          setActivities(Array.isArray(activityResponse?.data) ? activityResponse.data : []);
          setHasMoreActivities(Boolean(activityResponse?.has_more));
          setDashboardReady(true);
        }
      } catch (error) {
        if (isActive) {
          console.warn("Chargement des données ville:", error);
          setStations([]);
          setChiefs([]);
          setActivities([]);
          setRealTickets([]);
          setTicketsError(error.message || "Impossible de charger les billets.");
          setTicketsLoading(false);
          setDashboardReady(true);
        }
      }
    }

    loadDashboardData();
    return () => {
      isActive = false;
    };
  }, []);

  useEffect(() => {
    if (activePage !== "reports" && activePage !== "dashboard") return undefined;

    let isActive = true;
    const { from, to } = getReportDateRange(period);
    setReportLoading(true);
    setReportError("");
    apiRequest(`/api/company/sales?status=paid&from=${from}&to=${to}&limit=1&offset=0`)
      .then((response) => {
        if (!response?.success || !Array.isArray(response.revenue_by_day)) {
          throw new Error("Réponse du rapport invalide.");
        }
        if (isActive) setReportStats(response);
      })
      .catch((error) => {
        if (isActive) {
          setReportStats(null);
          setReportError(error.message || "Impossible de charger le rapport.");
        }
      })
      .finally(() => {
        if (isActive) setReportLoading(false);
      });

    return () => {
      isActive = false;
    };
  }, [activePage, period]);

  useEffect(() => {
    if (activePage !== "activity") return undefined;

    let isActive = true;
    const params = new URLSearchParams({ limit: "50", offset: "0" });
    const query = activitySearch.trim();
    if (query) params.set("search", query);
    const timeout = window.setTimeout(() => {
      setLoadingActivities(true);
      setActivityError("");
      apiRequest(`/api/company/activity?${params.toString()}`)
        .then((response) => {
          if (!isActive) return;
          setActivities(Array.isArray(response?.data) ? response.data : []);
          setHasMoreActivities(Boolean(response?.has_more));
        })
        .catch((error) => {
          if (!isActive) return;
          setActivities([]);
          setActivityError(error.message || "Impossible de charger les opérations.");
        })
        .finally(() => {
          if (isActive) setLoadingActivities(false);
        });
    }, query ? 250 : 0);

    return () => {
      isActive = false;
      window.clearTimeout(timeout);
    };
  }, [activePage, activitySearch]);

  const filteredChiefs = useMemo(
    () =>
      chiefs.filter((chief) =>
        `${chief.name} ${chief.email} ${chief.station}`
          .toLowerCase()
          .includes(search.toLowerCase()),
      ),
    [chiefs, search],
  );
  const effectiveTickets = realTickets;
  const filteredTickets = useMemo(
    () =>
      effectiveTickets.filter((ticket) => {
        const matchesSearch = !search.trim() ||
          `${ticket.number} ${ticket.route} ${ticket.passenger}`
            .toLowerCase()
            .includes(search.toLowerCase());
        const matchesFilter = ticketFilter === "Tous" ||
          (ticketFilter === "Payés" && ticket.status.startsWith("Payé"));
        return matchesSearch && matchesFilter;
      }),
    [effectiveTickets, search, ticketFilter],
  );

  const reportRange = getReportDateRange(period);
  const reportDepartureCount = departures.filter((departure) =>
    departure.status === "À l’heure"
      && departure.date >= reportRange.from
      && departure.date <= reportRange.to,
  ).length;
  const dynamicReports = useMemo(() => {
    const totalRev = Number(reportStats?.paid_amount || 0);
    const totalCount = Number(reportStats?.paid_count || 0);
    return [
      {
        icon: TicketCheck,
        title: "Rapport des ventes",
        value: `${totalCount} billet${totalCount > 1 ? 's' : ''}`,
        tone: "blue",
      },
      {
        icon: CircleDollarSign,
        title: "Rapport des revenus",
        value: `${new Intl.NumberFormat("fr-FR").format(totalRev)} FCFA`,
        tone: "orange",
      },
      {
        icon: BusFront,
        title: "Rapport des trajets",
        value: `${reportDepartureCount} départ${reportDepartureCount > 1 ? 's' : ''}`,
        tone: "green",
      },
      {
        icon: TrainFront,
        title: "Rapport des gares",
        value: `${stations.length} gare${stations.length > 1 ? 's' : ''}`,
        tone: "violet",
      },
    ];
  }, [reportStats, reportDepartureCount, stations]);
  const tripsCount = departures.length;
  const ticketsCount = Number(dashboardStats?.reservations_today ?? 0);
  const ticketsMonthCount = Number(dashboardStats?.tickets_sold_this_month ?? 0);
  const companyRevenue = Number(dashboardStats?.gross_revenue ?? 0);
  const currentPage =
    navItems.find((item) => item.id === activePage) ?? navItems[0];

  function notify(message) {
    setToast(message);
    window.setTimeout(() => setToast(""), 2700);
  }

  function exportTicketsCsv() {
    const escapeCsv = (value) => `"${String(value ?? "").replaceAll('"', '""')}"`;
    const rows = [
      ["Date", "Numéro de billet", "Trajet", "Passager", "Prix (FCFA)", "Statut"],
      ...filteredTickets.map((ticket) => [
        ticket.date,
        ticket.number,
        ticket.route,
        ticket.passenger,
        ticket.rawPrice,
        ticket.status,
      ]),
    ];
    const csv = `\uFEFF${rows.map((row) => row.map(escapeCsv).join(",")).join("\r\n")}`;
    const url = URL.createObjectURL(new Blob([csv], { type: "text/csv;charset=utf-8" }));
    const link = document.createElement("a");
    link.href = url;
    link.download = `billets-${cityDisplayName.replace(/[^a-z0-9-]/gi, "-").toLowerCase()}.csv`;
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  async function createChief(form) {
    try {
      const station = stations.find((item) => item.id === Number(form.stationId));
      if (!station) {
        return { success: false, message: "Sélectionne d’abord une gare valide." };
      }

      const payload = {
        first_name: form.firstName.trim(),
        last_name: form.lastName.trim(),
        email: form.email.trim(),
        id_gare: Number(form.stationId),
      };

      const response = await apiRequest("/api/admin/chefs-gare", {
        method: "POST",
        body: payload,
      });

      if (!response?.success) {
        throw new Error(response?.message || "Impossible de créer le chef de gare.");
      }

      const createdChief = response.data || {};
      const nextChief = {
        id: Number(createdChief.id || Date.now()),
        name: `${payload.first_name} ${payload.last_name}`.trim(),
        email: createdChief.email || payload.email,
        station: station.name,
        status: "À activer",
        activationUrl: resolveLocalActivationUrl(createdChief.activation_url),
      };

      setChiefs((current) => [nextChief, ...current.filter((chief) => chief.email !== nextChief.email)]);
      setStations((current) =>
        current.map((item) =>
          item.id === Number(form.stationId)
            ? { ...item, manager: `${payload.first_name} ${payload.last_name}` }
            : item,
        ),
      );
      setActivePage("chiefs");
      notify(createdChief.email_sent
        ? `Invitation créée; e-mail accepté pour ${nextChief.email}`
        : `Invitation créée pour ${nextChief.email}; e-mail non envoyé`);
      return { success: true };
    } catch (error) {
      return { success: false, message: error.message || "Impossible de créer le chef de gare." };
    }
  }

  async function loadMoreActivities() {
    if (loadingActivities) return;
    setLoadingActivities(true);
    try {
      const response = await apiRequest(
        `/api/company/activity?limit=50&offset=${activities.length}&search=${encodeURIComponent(activitySearch.trim())}`,
      );
      setActivities((current) => [...current, ...(response.data || [])]);
      setHasMoreActivities(Boolean(response.has_more));
    } catch (error) {
      notify(error.message || "Impossible de charger les opérations.");
    } finally {
      setLoadingActivities(false);
    }
  }

  async function openChiefPreview(chief) {
    try {
      const { token } = getStoredSession();
      const response = await fetch(resolveApiMobileUrl("local_preview_chef_login.php"), {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
        body: JSON.stringify({ user_id: chief.id }),
      });
      const data = await response.json().catch(() => null);
      if (!response.ok || !data?.success || !data.token || !data.user) {
        throw new Error(data?.message || "Impossible d’ouvrir l’aperçu de ce chef.");
      }

      sessionStorage.setItem(
        "transportci_preview_session",
        JSON.stringify({ token: data.token, user: data.user }),
      );
      routerNavigate("/chef-gare");
    } catch (error) {
      notify(error.message || "Impossible d’ouvrir l’aperçu de ce chef.");
    }
  }

  async function updateProfile(form) {
    setSavingProfile(true);
    try {
      const updatedProfile = await apiRequest("/api/profile", {
        method: "PUT",
        body: {
          first_name: form.first_name.trim(),
          last_name: form.last_name.trim(),
          email: form.email.trim(),
        },
      });
      const currentSession = getStoredSession();
      const nextProfile = { ...profile, ...updatedProfile };
      setProfile(nextProfile);
      await saveSession(currentSession.token, { ...currentSession.user, ...updatedProfile });
      notify("Profil mis à jour.");
      return { success: true };
    } catch (error) {
      return { success: false, message: error.message };
    } finally {
      setSavingProfile(false);
    }
  }

  function navigate(id) {
    setActivePage(id);
    setSearch("");
    setMobileMenu(false);
  }

  function handleLogout() {
    if (isPreviewMode) {
      sessionStorage.removeItem("transportci_preview_session");
      window.location.assign("/proprietaire");
      return;
    }

    tokenManager.clearSession();
    routerNavigate("/login", { replace: true });
  }

  async function createStation(form) {
    const cleanedName = form.name?.trim();
    const cleanedArea = form.area?.trim();

    if (!cleanedName || !cleanedArea) {
      notify("Le nom et la zone de la gare sont requis.");
      return;
    }

    try {
      const payload = {
        city: cityName,
        name: cleanedName,
        quartier: cleanedArea,
        address: cleanedArea,
        latitude: null,
        longitude: null,
      };

      const response = await apiRequest("/api/company/stations", {
        method: "POST",
        body: payload,
      });

      if (!response?.success || !response.station_id) {
        throw new Error(response?.message || "Impossible d’ajouter la gare.");
      }

      const nextStation = {
        id: Number(response.station_id),
        name: cleanedName,
        city: cityName,
        quartier: cleanedArea,
        address: cleanedArea,
        is_active: 1,
        manager: "Non assigné",
      };

      setStations((current) => [nextStation, ...current]);
      setShowAddStation(false);
      setActivePage("stations");
      notify(`La gare ${cleanedName} a été ajoutée.`);
    } catch (error) {
      notify(error.message || "Impossible d’ajouter la gare.");
    }
  }

  return (
    <div className="city-app">
      {mobileMenu && (
        <button
          className="city-mobile-scrim"
          onClick={() => setMobileMenu(false)}
          aria-label="Fermer le menu"
        />
      )}
      <aside className={`city-sidebar${mobileMenu ? " is-open" : ""}`}>
        <Link
          to="/admin-ville"
          className="city-brand"
          onClick={() => navigate("dashboard")}
        >
          <span className="city-brand-mark" style={{ backgroundColor: '#F8F9F2', overflow: 'hidden' }}>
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
          className="city-context-switch"
          onClick={() => navigate("city")}
        >
          <span className="city-context-icon">
            <MapPin size={17} />
          </span>
          <span>
            <strong>{cityDisplayName}</strong>
            <small>Administrateur de ville</small>
          </span>
          <ChevronDown size={14} />
        </button>
        <nav
          className="city-navigation"
          aria-label="Navigation administrateur de ville"
        >
          {navItems.map(({ id, label, icon: Icon, group }, index) => (
            <div key={id}>
              {(index === 0 || group !== navItems[index - 1]?.group) && (
                <p className="city-nav-section">
                  {group ?? "GESTION DE VILLE"}
                </p>
              )}
              <button
                className={`city-nav-item${activePage === id ? " is-active" : ""}${group ? " is-subitem" : ""}`}
                onClick={() => navigate(id)}
              >
                <Icon size={16} />
                <span>{label}</span>
                {activePage === id && (
                  <ChevronRight className="city-nav-active" size={14} />
                )}
              </button>
            </div>
          ))}
        </nav>
        <div className="city-sidebar-bottom">
          {isPreviewMode && (
            <div className={previewStyles.banner} role="status">
              <strong>Aperçu local · lecture seule</strong>
              <span>Les modifications sont désactivées pendant le test.</span>
            </div>
          )}
          <button
            className="city-help"
            onClick={() =>
              notify("Notre équipe support est disponible pour vous aider.")
            }
          >
            <LifeBuoy size={16} />
            <span>
              <strong>Aide & Support</strong>
              <small>Nous sommes là pour vous aider</small>
            </span>
          </button>
          <button className="city-logout" onClick={handleLogout}>
            <LogOut size={15} /> {isPreviewMode ? "Retour au propriétaire" : "Se déconnecter"} <i />
          </button>
          <div className="city-sidebar-foot">
            <span className="city-flag">
              <i />
              <i />
              <i />
            </span>{" "}
            TRANSPORTCI <span>·</span> {cityDisplayName.toUpperCase()}
          </div>
        </div>
      </aside>

      <main className="city-main">
        <header className="city-topbar">
          <button
            className="city-icon-button city-mobile-menu"
            onClick={() => setMobileMenu(true)}
            aria-label="Ouvrir le menu"
          >
            <Menu size={19} />
          </button>
          <label className="city-search">
            <Search size={15} />
            <input
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              aria-label="Rechercher"
              placeholder="Rechercher une fonctionnalité..."
            />
            <kbd>⌘ K</kbd>
          </label>
          <div className="city-top-actions">
            <div className="city-popover-anchor">
              <button
                className="city-icon-button city-bell"
                aria-label="Notifications"
                onClick={() => {
                  setShowNotifications(!showNotifications);
                  setShowProfile(false);
                }}
              >
                <Bell size={17} />
                  {activities.length > 0 && <i>{Math.min(99, activities.length)}</i>}
              </button>
              {showNotifications && (
                <div className="city-popover">
                  <div className="city-popover-heading">
                      <strong>Opérations récentes</strong>
                      <span>{activities.length}</span>
                  </div>
                    {activities.length === 0 ? (
                      <p className="city-notification-empty">Aucune opération enregistrée.</p>
                    ) : activities.slice(0, 5).map((activity, index) => (
                      <button
                        className="city-notification"
                        key={activity.id}
                        onClick={() => {
                          setShowNotifications(false);
                          navigate("activity");
                        }}
                      >
                        <span className={`city-notification-icon tone-${index % 3}`}>
                          <ClipboardList size={14} />
                        </span>
                        <span>
                          <strong>{activity.summary || activity.action}</strong>
                          <small>{activity.actor_name} · {activity.station_name || "Gare"}</small>
                        </span>
                      </button>
                    ))}
                  <button
                    className="city-popover-action"
                    onClick={() => {
                      setShowNotifications(false);
                        navigate("activity");
                    }}
                  >
                      Voir toutes les opérations <ArrowRight size={13} />
                  </button>
                </div>
              )}
            </div>
            <span className="city-top-divider" />
            <div className="city-popover-anchor">
              <button
                className="city-profile-button"
                onClick={() => {
                  setShowProfile(!showProfile);
                  setShowNotifications(false);
                }}
              >
                <span className="city-profile-avatar">{profileInitials}</span>
                <span>
                  <strong>{profileName}</strong>
                  <small>Administrateur de ville</small>
                </span>
                <ChevronDown size={14} />
              </button>
              {showProfile && (
                <div className="city-popover city-profile-popover">
                  <strong>{profileName}</strong>
                  <span>Administrateur · {cityDisplayName}</span>
                  <button
                    onClick={() => {
                      setShowProfile(false);
                      setShowProfileSettings(true);
                    }}
                  >
                    <Settings size={14} /> Paramètres du profil
                  </button>
                  <button
                    onClick={() => {
                      setShowProfile(false);
                      handleLogout();
                    }}
                  >
                    <LogOut size={14} /> Se déconnecter
                  </button>
                </div>
              )}
            </div>
          </div>
        </header>

        <div className="city-content">
          <section className="city-page-heading">
            <div>
              <span className="city-eyebrow">
                <i /> VOTRE VILLE
              </span>
              <h1>
                {activePage === "dashboard" ? (
                  <>
                    Bonjour, {profileName} <span className="city-wave">👋</span>
                  </>
                ) : (
                  currentPage.label
                )}
              </h1>
              <p>
                {activePage === "dashboard"
                  ? `Voici un aperçu de la ville de ${cityDisplayName}`
                  : `Gérez ${currentPage.label.toLowerCase()} de ${cityDisplayName}.`}
              </p>
            </div>
            {activePage === "dashboard" && (
              <div className="city-weather">
                <span className="city-weather-icon">☀</span>
                <span className="city-weather-city">
                  <strong>{cityDisplayName}</strong>
                  <small>Ensoleillé</small>
                </span>
                <span className="city-weather-degree">
                  <strong>28°</strong>
                  <small>Min 23° | Max 32°</small>
                </span>
                <span className="city-weather-date">
                  <CalendarDays size={14} />
                  <span>
                    Aujourd’hui<small>{new Date().toLocaleDateString("fr-FR", { day: "numeric", month: "long", year: "numeric" })}</small>
                  </span>
                </span>
              </div>
            )}
          </section>

          {activePage === "dashboard" ? (
            <>
              <section className="city-hero">
                <div className="city-hero-art" aria-hidden="true">
                  <span className="city-horizon-sun" />
                  <span className="city-horizon-skyline" />
                  <span className="city-horizon-road" />
                  <div className="city-hero-bus">
                    <BusFront size={119} />
                  </div>
                  <span className="city-palm palm-one">♣</span>
                  <span className="city-palm palm-two">♣</span>
                </div>
                <div className="city-hero-main">
                  <span className="city-hero-pin">
                    <MapPin size={25} fill="currentColor" />
                  </span>
                  <div>
                    <div className="city-hero-title">
                      <h2>{cityDisplayName}</h2>
                      <span>
                        <i /> En ligne
                      </span>
                    </div>
                    <p>Ville sous votre gestion</p>
                  </div>
                </div>
                <div className="city-hero-facts">
                  <span>
                    <TrainFront size={16} />
                    <strong>
                      {stations.length} gare{stations.length === 1 ? "" : "s"}
                      <small>dans la ville</small>
                    </strong>
                  </span>
                  <span>
                    <ArrowRight size={16} />
                    <strong>
                      {tripsCount} trajet{tripsCount === 1 ? "" : "s"}
                      <small>au départ de la ville</small>
                    </strong>
                  </span>
                  <span>
                    <TicketCheck size={16} />
                    <strong>
                      {ticketsMonthCount} billet{ticketsMonthCount === 1 ? "" : "s"}
                      <small>vendus ce mois</small>
                    </strong>
                  </span>
                </div>
                <button
                  className="city-hero-button"
                  onClick={() => navigate("city")}
                >
                  Voir les détails <ArrowRight size={14} />
                </button>
              </section>

              {dashboardReady && cityPriority && (
                <section className="city-panel" role="status" style={{ display: "flex", alignItems: "center", justifyContent: "space-between", gap: 12, marginTop: 10, padding: 12 }}>
                  <div>
                    <span className="city-eyebrow"><i /> À FAIRE EN PRIORITÉ</span>
                    <strong>
                      {cityPriority === "station"
                        ? "Ajoutez une gare à votre ville"
                        : cityPriority === "chief"
                          ? "Invitez un chef de gare"
                          : cityPriority === "invitation"
                            ? "Suivez l’activation des chefs de gare"
                            : "Consultez les opérations de la ville"}
                    </strong>
                    <p style={{ margin: "3px 0 0", color: "#7d8987", fontSize: 12 }}>
                      {cityPriority === "station"
                        ? "Une gare est nécessaire pour organiser les départs et affecter les équipes."
                        : cityPriority === "chief"
                          ? "Un responsable doit être affecté à chaque gare de la ville."
                          : cityPriority === "invitation"
                            ? "Des invitations attendent encore la prise de poste de leurs destinataires."
                            : "Contrôlez les opérations récentes des équipes de votre ville."}
                    </p>
                  </div>
                  <button
                    className="city-primary-action"
                    onClick={() => {
                      if (cityPriority === "station") setShowAddStation(true);
                      else if (cityPriority === "chief") setShowInvite(true);
                      else if (cityPriority === "invitation") navigate("chiefs");
                      else navigate("activity");
                    }}
                  >
                    {cityPriority === "station"
                      ? "Ajouter une gare"
                      : cityPriority === "chief"
                        ? "Inviter un chef"
                        : cityPriority === "invitation"
                          ? "Voir les chefs"
                          : "Voir les opérations"}
                    <ArrowRight size={14} />
                  </button>
                </section>
              )}

              <section
                className="city-metrics"
                aria-label={`Indicateurs de ${cityDisplayName}`}
              >
                <article className="city-metric-card">
                  <span className="city-metric-icon blue">
                    <UsersRound size={17} />
                  </span>
                  <div>
                    <p>Trajets au départ de {cityDisplayName}</p>
                    <strong>{tripsCount}</strong>
                    <small className="city-positive">
                      <ArrowUpRight size={12} /> {tripsCount > 0 ? "+" : ""}{Math.max(0, tripsCount - 1)} ce mois
                    </small>
                  </div>
                  <button
                    aria-label="Voir les trajets"
                    onClick={() => navigate("trips")}
                  >
                    <BusFront size={17} />
                  </button>
                  <a onClick={() => navigate("trips")}>
                    Voir tous les trajets <ArrowRight size={12} />
                  </a>
                </article>
                <article className="city-metric-card">
                  <span className="city-metric-icon violet">
                    <TicketCheck size={17} />
                  </span>
                  <div>
                    <p>Billets vendus</p>
                    <strong>{ticketsCount}</strong>
                    <small className="city-positive">
                      <ArrowUpRight size={12} /> {ticketsCount > 0 ? "+" : ""}{Math.min(99, ticketsCount)} aujourd’hui
                    </small>
                  </div>
                  <button
                    aria-label="Voir les billets"
                    onClick={() => navigate("tickets")}
                  >
                    <TicketCheck size={16} />
                  </button>
                  <a onClick={() => navigate("tickets")}>
                    Voir les billets <ArrowRight size={12} />
                  </a>
                </article>
                <article className="city-metric-card">
                  <span className="city-metric-icon green">
                    <TrainFront size={17} />
                  </span>
                  <div>
                    <p>Gares de la ville</p>
                    <strong>{stations.length}</strong>
                    <small className="city-neutral">
                      <ArrowRight size={11} /> Aucune modification
                    </small>
                  </div>
                  <button
                    aria-label="Voir les gares"
                    onClick={() => navigate("stations")}
                  >
                    <TrainFront size={16} />
                  </button>
                  <a onClick={() => navigate("stations")}>
                    Voir les gares <ArrowRight size={12} />
                  </a>
                </article>
                <article className="city-metric-card">
                  <span className="city-metric-icon orange">
                    <WalletCards size={17} />
                  </span>
                  <div>
                    <p>Revenus de la ville (mois)</p>
                    <strong>
                      {new Intl.NumberFormat("fr-FR").format(companyRevenue)} <small>FCFA</small>
                    </strong>
                    <small className="city-positive">
                      <ArrowUpRight size={12} /> Données réelles de la base
                    </small>
                  </div>
                  <button
                    aria-label="Voir les rapports"
                    onClick={() => navigate("reports")}
                  >
                    <CircleDollarSign size={16} />
                  </button>
                  <a onClick={() => navigate("reports")}>
                    Voir les rapports <ArrowRight size={12} />
                  </a>
                </article>
              </section>

              <section className="city-dashboard-grid">
                <article className="city-panel city-stations-panel">
                  <div className="city-panel-heading">
                    <div>
                      <span className="city-panel-icon">
                        <TrainFront size={15} />
                      </span>
                      <h2>Gares de {cityDisplayName}</h2>
                    </div>
                    <button
                      className="city-panel-link"
                      onClick={() => navigate("stations")}
                    >
                      Voir toutes les gares <ArrowRight size={12} />
                    </button>
                  </div>
                  <div className="city-station-layout">
                    <CityMap
                      cityName={cityDisplayName}
                      stations={stations}
                      onSelectStation={(name) => notify(name)}
                    />
                    <div className="city-station-table-wrap">
                      <table className="city-station-table">
                        <thead>
                          <tr>
                            <th>Nom de la gare</th>
                            <th>Statut</th>
                            <th>Actions</th>
                          </tr>
                        </thead>
                        <tbody>
                          {stations.map((station) => (
                            <tr key={station.id}>
                              <td>
                                <span className="city-station-cell">
                                  <i>
                                    <TrainFront size={13} />
                                  </i>
                                  <span>
                                    <strong>{station.name}</strong>
                                    <small>{station.area}</small>
                                  </span>
                                </span>
                              </td>
                              <td>
                                <span className={`city-state${station.status === "Active" ? " active" : ""}`}>
                                  {station.status}
                                </span>
                              </td>
                              <td>
                                <button
                                  className="city-icon-button"
                                  aria-label={`Options ${station.name}`}
                                  onClick={() =>
                                    notify(`Options pour ${station.name}`)
                                  }
                                >
                                  <Ellipsis size={15} />
                                </button>
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                </article>

                <article className="city-panel city-departures-panel">
                  <div className="city-panel-heading">
                    <div>
                      <span className="city-panel-icon">
                        <Clock3 size={15} />
                      </span>
                      <h2>Prochains départs</h2>
                    </div>
                    <button
                      className="city-panel-link"
                      onClick={() => navigate("trips")}
                    >
                      Voir tous les trajets <ArrowRight size={12} />
                    </button>
                  </div>
                  <div className="city-departures-scroll">
                    <table className="city-departures-table">
                      <thead>
                        <tr>
                          <th>Heure</th>
                          <th>Trajet</th>
                          <th>Compagnie</th>
                          <th>Statut</th>
                        </tr>
                      </thead>
                      <tbody>
                        {departures.map((departure) => (
                          <tr key={departure.time}>
                            <td>
                              <strong>{departure.time}</strong>
                            </td>
                            <td>{departure.route}</td>
                            <td>{departure.company}</td>
                            <td>
                              <span className={`city-state${departure.status === "À l’heure" ? " active" : ""}`}>
                                {departure.status}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </article>

                <article className="city-panel city-tickets-panel">
                  <div className="city-panel-heading">
                    <div>
                      <span className="city-panel-icon">
                        <TicketCheck size={15} />
                      </span>
                      <h2>Derniers billets vendus</h2>
                    </div>
                    <button
                      className="city-panel-link"
                      onClick={() => navigate("tickets")}
                    >
                      Voir tous les billets <ArrowRight size={12} />
                    </button>
                  </div>
                  <div className="city-tickets-scroll">
                    <table className="city-tickets-table">
                      <thead>
                        <tr>
                          <th>Date</th>
                          <th>Numéro billet</th>
                          <th>Trajet</th>
                          <th>Passager</th>
                          <th>Prix</th>
                          <th>Statut</th>
                        </tr>
                      </thead>
                      <tbody>
                        {effectiveTickets.slice(0, 5).map((ticket) => (
                          <tr key={ticket.number}>
                            <td>{ticket.date}</td>
                            <td>{ticket.number}</td>
                            <td>{ticket.route}</td>
                            <td>{ticket.passenger}</td>
                            <td>{ticket.price}</td>
                            <td>
                              <span className={`city-state${ticket.status.startsWith("Payé") ? " active" : ""}`}>
                                {ticket.status}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </article>

                <article className="city-panel city-quick-panel">
                  <div className="city-panel-heading">
                    <div>
                      <span className="city-panel-icon">
                        <Plus size={15} />
                      </span>
                      <h2>Actions rapides</h2>
                    </div>
                  </div>
                  <div className="city-quick-list">
                    <button onClick={() => setShowInvite(true)}>
                      <span className="city-quick-icon blue">
                        <UserRoundPlus size={14} />
                      </span>
                      Créer un chef de gare
                      <ChevronRight size={14} />
                    </button>
                    <button onClick={() => navigate("chiefs")}>
                      <span className="city-quick-icon violet">
                        <UsersRound size={14} />
                      </span>
                      Assigner un chef de gare
                      <ChevronRight size={14} />
                    </button>
                    <button onClick={() => navigate("reports")}>
                      <span className="city-quick-icon green">
                        <ChartNoAxesCombined size={14} />
                      </span>
                      Voir les rapports
                      <ChevronRight size={14} />
                    </button>
                  </div>
                </article>

                <article className="city-panel city-reports-panel">
                  <div className="city-panel-heading">
                    <div>
                      <span className="city-panel-icon">
                        <ChartNoAxesCombined size={15} />
                      </span>
                      <h2>Rapports de la ville</h2>
                    </div>
                    <label className="city-report-period">
                      <select
                        aria-label="Période des rapports"
                        value={period}
                        onChange={(event) => setPeriod(event.target.value)}
                      >
                        <option>Ce mois-ci</option>
                        <option>Cette semaine</option>
                        <option>Cette année</option>
                      </select>
                      <ChevronDown size={12} />
                    </label>
                  </div>
                  <div className="city-report-links">
                    {dynamicReports.map(({ icon: Icon, title, value, tone }) => (
                      <button key={title} onClick={() => navigate("reports")}>
                        <span className={`city-report-icon ${tone}`}>
                          <Icon size={13} />
                        </span>
                        <span>{title}</span>
                        <strong>{reportLoading ? "…" : reportError ? "—" : value}</strong>
                        <ChevronRight size={13} />
                      </button>
                    ))}
                  </div>
                </article>
              </section>
            </>
          ) : activePage === "stations" ? (
            <section className="city-management-page">
              <div className="city-management-heading">
                <div>
                  <span className="city-eyebrow">
                    <i /> RÉSEAU DE {cityDisplayName.toUpperCase()}
                  </span>
                  <h2>Gares de ma ville</h2>
                  <p>
                    Consultez les points de départ et les chefs de gare
                    affectés.
                  </p>
                </div>
                <button
                  className="city-primary-action"
                  onClick={() => setShowAddStation(true)}
                >
                  <Plus size={15} /> Ajouter une gare
                </button>
              </div>
              <div className="city-management-cards">
                {stations.map((station) => (
                  <article className="city-management-card" key={station.id}>
                    <div className="city-management-card-top">
                      <span>
                        <TrainFront size={19} />
                      </span>
                      <button
                        className="city-icon-button"
                        aria-label={`Options ${station.name}`}
                        onClick={() => notify(`Options pour ${station.name}`)}
                      >
                        <Ellipsis size={17} />
                      </button>
                    </div>
                    <h3>{station.name}</h3>
                    <p>
                      <MapPin size={13} />
                      {station.area}
                    </p>
                    <div>
                      <span>Chef de gare</span>
                      <strong>{station.manager}</strong>
                      <span className="city-state active">
                        {station.status}
                      </span>
                    </div>
                  </article>
                ))}
              </div>
              <article className="city-panel city-wide-map">
                <div className="city-panel-heading">
                  <div>
                    <span className="city-panel-icon">
                      <MapPin size={15} />
                    </span>
                    <h2>Emplacement des gares</h2>
                  </div>
                </div>
                <CityMap
                  cityName={cityDisplayName}
                  stations={stations}
                  onSelectStation={(name) => {
                    notify(`${name} sélectionnée`);
                    setActivePage("city");
                  }}
                />
              </article>
            </section>
          ) : activePage === "chiefs" ? (
            <section className="city-management-page">
              <div className="city-management-heading">
                <div>
                  <span className="city-eyebrow">
                    <i /> ÉQUIPE LOCALE
                  </span>
                  <h2>Chefs de gare</h2>
                  <p>
                    Invitez et suivez les responsables des gares de {cityDisplayName}.
                  </p>
                </div>
                <button
                  className="city-primary-action"
                  onClick={() => setShowInvite(true)}
                >
                  <Plus size={15} /> Créer un chef de gare
                </button>
              </div>
              <article className="city-panel city-chief-list">
                <div className="city-list-toolbar">
                  <div>
                    <span className="city-panel-icon">
                      <UsersRound size={15} />
                    </span>
                    <strong>Équipe de la ville</strong>
                    <span className="city-list-count">
                      {filteredChiefs.length}
                    </span>
                  </div>
                  <label>
                    <Search size={14} />
                    <input
                      aria-label="Rechercher un chef de gare"
                      placeholder="Rechercher un nom, une gare..."
                      value={search}
                      onChange={(event) => setSearch(event.target.value)}
                    />
                  </label>
                </div>
                <div className="city-chief-table-wrap">
                  <table className="city-chief-table">
                    <thead>
                      <tr>
                        <th>Chef de gare</th>
                        <th>Gare assignée</th>
                        <th>Adresse e-mail</th>
                        <th>Statut</th>
                        <th>Dernière activité</th>
                        <th />
                      </tr>
                    </thead>
                    <tbody>
                      {filteredChiefs.map((chief) => (
                        <tr key={chief.id}>
                          <td>
                            <span className="city-chief-person">
                              <i>
                                {chief.name
                                  .split(" ")
                                  .map((part) => part[0])
                                  .join("")
                                  .slice(0, 2)}
                              </i>
                              <span>
                                <strong>{chief.name}</strong>
                                <small>Chef de gare</small>
                              </span>
                            </span>
                          </td>
                          <td>
                            <span className="city-station-cell">
                              <i>
                                <TrainFront size={13} />
                              </i>
                              {chief.station}
                            </span>
                          </td>
                          <td>{chief.email}</td>
                          <td>
                            <span
                              className={`city-state ${chief.status === "Actif" ? "active" : "pending"}`}
                            >
                              <i />
                              {chief.status}
                            </span>
                          </td>
                          <td>
                            {chief.status === "Actif"
                              ? "Aujourd’hui, 09:42"
                              : "En attente d’activation"}
                          </td>
                          <td>
                            {chief.activationUrl && (
                              <a
                                className="city-icon-button"
                                href={chief.activationUrl}
                                target="_blank"
                                rel="noreferrer"
                                title={`Tester l’activation de ${chief.name}`}
                                aria-label={`Tester l’activation de ${chief.name}`}
                              >
                                <ExternalLink size={15} />
                              </a>
                            )}
                            {process.env.NODE_ENV !== 'production' && (
                              <button
                                className="city-icon-button"
                                aria-label={`Aperçu de l’espace de ${chief.name}`}
                                title="Ouvrir l’espace réel en aperçu local"
                                onClick={() => openChiefPreview(chief)}
                              >
                                <ExternalLink size={15} />
                              </button>
                            )}
                            <button
                              className="city-icon-button"
                              aria-label={`Options ${chief.name}`}
                              onClick={() =>
                                notify(`Options pour ${chief.name}`)
                              }
                            >
                              <Ellipsis size={16} />
                            </button>
                          </td>
                        </tr>
                      ))}
                      {filteredChiefs.length === 0 && (
                        <tr>
                          <td colSpan="6" className="city-empty-state">
                            Aucun chef de gare trouvé.
                          </td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "city" ? (
            <section className="city-management-page">
              <div className="city-city-profile">
                <span className="city-city-profile-mark">
                  <MapPin size={26} />
                </span>
                <span className="city-eyebrow">
                  <i /> VOTRE PÉRIMÈTRE
                </span>
                <h2>{cityDisplayName}</h2>
                <p>{companyName ? `Ville gérée par ${companyName}.` : "Ville sous votre gestion."}</p>
                <div className="city-profile-stats">
                  <span>
                    <strong>{stations.length}</strong>
                    <small>gares</small>
                  </span>
                  <span>
                    <strong>{tripsCount}</strong>
                    <small>trajets actifs</small>
                  </span>
                  <span>
                    <strong>{ticketsCount}</strong>
                    <small>billets</small>
                  </span>
                  <span>
                    <strong>{new Intl.NumberFormat("fr-FR", { notation: "compact", maximumFractionDigits: 1 }).format(companyRevenue)}</strong>
                    <small>FCFA de revenus</small>
                  </span>
                </div>
              </div>
              <div className="city-city-lower">
                <article className="city-panel city-wide-map">
                  <div className="city-panel-heading">
                    <div>
                      <span className="city-panel-icon">
                        <MapPin size={15} />
                      </span>
                      <h2>Gares de {cityDisplayName}</h2>
                    </div>
                    <button
                      className="city-panel-link"
                      onClick={() => navigate("stations")}
                    >
                      Gérer les gares <ArrowRight size={12} />
                    </button>
                  </div>
                  <CityMap
                    cityName={cityDisplayName}
                    stations={stations}
                    onSelectStation={(name) => notify(name)}
                  />
                </article>
                <article className="city-panel city-weather-detail">
                  <span className="city-weather-icon">☀</span>
                  <span className="city-eyebrow">
                    <i /> MÉTÉO DU JOUR
                  </span>
                  <h3>Ensoleillé à {cityDisplayName}</h3>
                  <strong>28°</strong>
                  <p>
                    Minimale 23° <span>·</span> Maximale 32°
                  </p>
                  <span className="city-weather-detail-note">
                    Conditions favorables aux départs
                  </span>
                </article>
              </div>
            </section>
          ) : activePage === "trips" ? (
            <section className="city-management-page">
              <div className="city-management-heading">
                <div>
                  <span className="city-eyebrow">
                    <i /> DÉPARTS DE {cityDisplayName.toUpperCase()}
                  </span>
                  <h2>Trajets de la ville</h2>
                  <p>
                    Les prochains départs enregistrés depuis les gares de
                    {cityDisplayName}.
                  </p>
                </div>
              </div>
              <article className="city-panel city-wide-table">
                <table className="city-departures-table">
                  <thead>
                    <tr>
                      <th>Heure</th>
                      <th>Trajet</th>
                      <th>Compagnie</th>
                      <th>Gare de départ</th>
                      <th>Places</th>
                      <th>Statut</th>
                    </tr>
                  </thead>
                  <tbody>
                    {departures.map((departure, index) => (
                      <tr key={departure.time}>
                        <td>
                          <strong>{departure.time}</strong>
                        </td>
                        <td>{departure.route}</td>
                        <td>{departure.company}</td>
                        <td>{stations[index % stations.length].name}</td>
                        <td>{42 - index * 4} places</td>
                        <td>
                          <span className="city-state active">À l’heure</span>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </article>
            </section>
          ) : activePage === "activity" ? (
            <section className="city-management-page">
              <div className="city-management-heading">
                <div>
                  <span className="city-eyebrow">
                    <i /> SUIVI DE LA VILLE
                  </span>
                  <h2>Opérations de la ville</h2>
                  <p>Historique des chefs de gare et guichetiers à {cityDisplayName}.</p>
                </div>
                <label className="city-search">
                  <Search size={14} />
                  <input
                    aria-label="Rechercher dans les opérations"
                    placeholder="Chef, gare, action..."
                    value={activitySearch}
                    onChange={(event) => setActivitySearch(event.target.value)}
                  />
                </label>
              </div>
              <article className="city-panel city-wide-table">
                {activityError && <p role="alert">{activityError}</p>}
                <table className="city-departures-table">
                  <thead>
                    <tr>
                      <th>Date</th>
                      <th>Collaborateur</th>
                      <th>Rôle</th>
                      <th>Gare</th>
                      <th>Opération</th>
                    </tr>
                  </thead>
                  <tbody>
                    {activities.map((activity) => (
                      <tr key={activity.id}>
                        <td>
                          {activity.created_at
                            ? new Date(activity.created_at.replace(" ", "T")).toLocaleString("fr-FR", {
                                dateStyle: "short",
                                timeStyle: "short",
                              })
                            : "Date inconnue"}
                        </td>
                        <td>{activity.actor_name || "Chef de gare"}</td>
                        <td>{activity.actor_role === "guichetier" ? "Guichetier" : "Chef de gare"}</td>
                        <td>{activity.station_name || "Gare non renseignée"}</td>
                        <td>{activity.summary || activity.action}</td>
                      </tr>
                    ))}
                    {activities.length === 0 && (
                      <tr>
                        <td colSpan="5">
                          {loadingActivities ? "Chargement des opérations..." : "Aucune opération ne correspond à la recherche."}
                        </td>
                      </tr>
                    )}
                  </tbody>
                </table>
                {hasMoreActivities && (
                  <button
                    className="city-panel-link"
                    type="button"
                    onClick={loadMoreActivities}
                    disabled={loadingActivities}
                  >
                    {loadingActivities ? "Chargement..." : "Charger les opérations précédentes"}
                  </button>
                )}
              </article>
            </section>
          ) : activePage === "tickets" ? (
            <section className="city-management-page">
              <div className="city-management-heading">
                <div>
                  <span className="city-eyebrow">
                    <i /> VENTES DE LA VILLE
                  </span>
                  <h2>Billets vendus</h2>
                  <p>Suivez les ventes réalisées au départ de {cityDisplayName}.</p>
                </div>
                <button
                  className="city-secondary-action"
                  onClick={exportTicketsCsv}
                  disabled={ticketsLoading || Boolean(ticketsError) || filteredTickets.length === 0}
                >
                  <ArrowRight size={15} /> Exporter le rapport
                </button>
              </div>
              <div className="city-ticket-summary">
                <article>
                  <span>Billets ce mois</span>
                  <strong>{ticketsMonthCount}</strong>
                  <small>Billets vendus ce mois-ci</small>
                </article>
                <article>
                  <span>Revenus générés</span>
                  <strong>{new Intl.NumberFormat("fr-FR").format(companyRevenue)} FCFA</strong>
                  <small>Revenus confirmés enregistrés</small>
                </article>
              </div>
              <article className="city-panel city-wide-table">
                <div className="city-list-toolbar">
                  <div>
                    <span className="city-panel-icon">
                      <TicketCheck size={15} />
                    </span>
                    <strong>Transactions récentes</strong>
                  </div>
                  <select
                    aria-label="Filtrer les billets"
                    value={ticketFilter}
                    onChange={(event) => setTicketFilter(event.target.value)}
                  >
                    <option>Tous</option>
                    <option>Payés</option>
                  </select>
                </div>
                <div className="city-tickets-scroll">
                  <table className="city-tickets-table">
                    <thead>
                      <tr>
                        <th>Date</th>
                        <th>Numéro de billet</th>
                        <th>Trajet</th>
                        <th>Passager</th>
                        <th>Prix</th>
                        <th>Statut</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredTickets.map((ticket) => (
                        <tr key={ticket.number}>
                          <td>{ticket.date}</td>
                          <td>{ticket.number}</td>
                          <td>{ticket.route}</td>
                          <td>{ticket.passenger}</td>
                          <td>{ticket.price}</td>
                          <td>
                            <span className="city-state active">
                              {ticket.status}
                            </span>
                          </td>
                        </tr>
                      ))}
                      {ticketsLoading && (
                        <tr><td colSpan="6" className="city-empty-state">Chargement des billets…</td></tr>
                      )}
                      {!ticketsLoading && ticketsError && (
                        <tr><td colSpan="6" className="city-empty-state" role="alert">{ticketsError}</td></tr>
                      )}
                      {!ticketsLoading && !ticketsError && filteredTickets.length === 0 && (
                        <tr><td colSpan="6" className="city-empty-state">Aucun billet pour les critères sélectionnés.</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "reports" ? (
            <section className="city-management-page">
              <div className="city-management-heading">
                <div>
                  <span className="city-eyebrow">
                    <i /> ACTIVITÉ & PERFORMANCE
                  </span>
                  <h2>Rapports de {cityName}</h2>
                  <p>
                    Un aperçu des ventes, trajets et revenus de votre ville.
                  </p>
                </div>
                <label className="city-report-period">
                  <select
                    aria-label="Période des rapports"
                    value={period}
                    onChange={(event) => setPeriod(event.target.value)}
                  >
                    <option>Ce mois-ci</option>
                    <option>Cette semaine</option>
                    <option>Cette année</option>
                  </select>
                  <ChevronDown size={12} />
                </label>
              </div>
              <div className="city-report-metrics">
                <article>
                  <span>Billets vendus</span>
                  <strong>{reportLoading ? "…" : reportError ? "—" : Number(reportStats?.paid_count || 0)}</strong>
                  <small>Paiements confirmés sur la période</small>
                </article>
                <article>
                  <span>Revenus de la ville</span>
                  <strong>{reportLoading ? "…" : reportError ? "—" : `${new Intl.NumberFormat("fr-FR").format(Number(reportStats?.paid_amount || 0))} FCFA`}</strong>
                  <small>Paiements confirmés sur la période</small>
                </article>
                <article>
                  <span>Trajets planifiés</span>
                  <strong>{reportDepartureCount}</strong>
                  <small>Sur la période sélectionnée</small>
                </article>
              </div>
              {reportError && <p className="city-form-error" role="alert">{reportError}</p>}
              <article className="city-panel city-full-chart">
                <div className="city-panel-heading">
                  <div>
                    <span className="city-panel-icon">
                      <ChartNoAxesCombined size={15} />
                    </span>
                    <h2>Évolution des paiements confirmés</h2>
                  </div>
                  <span className="city-growth-pill">{period}</span>
                </div>
                {reportLoading ? (
                  <p className="city-empty-state">Chargement du rapport…</p>
                ) : reportError ? (
                  <p className="city-empty-state" role="alert">{reportError}</p>
                ) : (
                  <CityChart rows={reportStats?.revenue_by_day || []} period={period} />
                )}
                <div className="city-chart-legend">
                  <i /> Paiements confirmés de {cityDisplayName}
                </div>
              </article>
            </section>
          ) : (
            <section className="city-management-page">
              <div className="city-placeholder">
                <span>
                  <currentPage.icon size={25} />
                </span>
                <span className="city-eyebrow">
                  <i /> ADMINISTRATION DE {cityDisplayName.toUpperCase()}
                </span>
                <h2>{currentPage.label}</h2>
                <p>
                  Cette section est prête à être reliée aux données de votre
                  ville.
                </p>
                <button
                  className="city-primary-action"
                  onClick={() => navigate("dashboard")}
                >
                  Retour au tableau de bord <ArrowRight size={14} />
                </button>
              </div>
            </section>
          )}

          <footer className="city-footer">
            <span>© 2026 TransportCI · {cityDisplayName}</span>
            <span>
              <i /> Services opérationnels
            </span>
            <button onClick={() => notify("TransportCI Ville · version 1.0")}>
              Ville v1.0
            </button>
          </footer>
        </div>
      </main>
      {showInvite && (
        <ChiefModal
          cityName={cityDisplayName}
          stations={stations}
          onClose={() => setShowInvite(false)}
          onCreate={createChief}
        />
      )}
      {showAddStation && (
        <AddStationModal
          cityName={cityDisplayName}
          onClose={() => setShowAddStation(false)}
          onCreate={(form) => {
            createStation(form);
            setShowAddStation(false);
          }}
        />
      )}
      {showProfileSettings && (
        <ProfileModal
          profile={profile}
          saving={savingProfile}
          onClose={() => setShowProfileSettings(false)}
          onSave={updateProfile}
        />
      )}
      <CityToast message={toast} onClose={() => setToast("")} />
    </div>
  );
}
