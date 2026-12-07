import { useEffect, useMemo, useState } from "react"
import { Link, useLocation, useNavigate } from "react-router-dom"
import { apiRequest, tokenManager } from "../services/api"
import {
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
  Command,
  CreditCard,
  Ellipsis,
  FileChartColumnIncreasing,
  LayoutDashboard,
  LogOut,
  Menu,
  Plus,
  Search,
  Settings,
  ShieldAlert,
  TicketCheck,
  UserRound,
  UsersRound,
  X,
} from "lucide-react"

const companiesSeed = [
  { name: "UTB", color: "blue", initials: "UTB", revenue: 3980000, commission: 398000, bookings: 2845, trend: "+15%", settlementStatus: "Versé" },
  { name: "CTM", color: "red", initials: "CTM", revenue: 2860000, commission: 286000, bookings: 1980, trend: "+12%", settlementStatus: "Versé" },
  { name: "Océan Bus", color: "ocean", initials: "OB", revenue: 2230000, commission: 223000, bookings: 1642, trend: "+8%", settlementStatus: "À reverser" },
  { name: "Trans Ivoirien", color: "gold", initials: "TI", revenue: 1890000, commission: 189000, bookings: 1320, trend: "+6%", settlementStatus: "Versé" },
  { name: "Autres", color: "gray", initials: "A", revenue: 1490000, commission: 149000, bookings: 945, trend: "+4%", settlementStatus: "À reverser" },
]

const bookingCommissions = [
  { reference: "TC-250922-0843", date: "22 sept. 2025 · 11:32", company: "UTB", route: "Abidjan → Bouaké", gross: 12000, fee: 1200, net: 10800, status: "Réglé" },
  { reference: "TC-250922-0776", date: "22 sept. 2025 · 10:15", company: "CTM", route: "Abidjan → Yamoussoukro", gross: 8000, fee: 800, net: 7200, status: "Réglé" },
  { reference: "TC-250921-0432", date: "21 sept. 2025 · 18:45", company: "Océan Bus", route: "Abidjan → Korhogo", gross: 15000, fee: 1500, net: 13500, status: "En attente" },
  { reference: "TC-250921-0387", date: "21 sept. 2025 · 16:20", company: "Trans Ivoirien", route: "Bouaké → Abidjan", gross: 10000, fee: 1000, net: 9000, status: "Réglé" },
  { reference: "TC-250920-0194", date: "20 sept. 2025 · 09:08", company: "UTB", route: "Abidjan → San Pedro", gross: 18000, fee: 1800, net: 16200, status: "Réglé" },
]

const activities = [
  { icon: BusFront, tone: "violet", title: "Nouvelle entreprise inscrite", detail: "Trans Ivoirien", time: "il y a 2 h" },
  { icon: TicketCheck, tone: "coral", title: "Réservation confirmée", detail: "Abidjan → Bouaké", time: "il y a 3 h" },
  { icon: CircleDollarSign, tone: "mint", title: "Commission encaissée", detail: "125 000 FCFA", time: "il y a 5 h" },
  { icon: UserRound, tone: "blue", title: "Nouvel utilisateur", detail: "Chauffeur · UTB", time: "il y a 6 h" },
  { icon: ShieldAlert, tone: "red", title: "Entreprise suspendue", detail: "Océan Bus (0% commission)", time: "il y a 8 h" },
]

const chartSets = {
  "7 jours": { revenues: "0,104 55,95 110,90 165,77 220,72 275,65 330,54 385,33 440,36", commissions: "0,137 55,132 110,127 165,117 220,119 275,114 330,101 385,84 440,87", labels: ["Lun", "Mar", "Mer", "Jeu", "Ven", "Sam", "Dim"] },
  "30 jours": { revenues: "0,104 55,99 110,91 165,77 220,73 275,67 330,57 385,34 440,38", commissions: "0,137 55,134 110,128 165,117 220,119 275,115 330,102 385,86 440,89", labels: ["Jan", "Fév", "Mar", "Avr", "Mai", "Juin", "Juil", "Août", "Sep"] },
  "12 mois": { revenues: "0,119 55,108 110,99 165,92 220,76 275,67 330,57 385,40 440,28", commissions: "0,146 55,137 110,130 165,125 220,117 275,109 330,100 385,92 440,79", labels: ["Oct", "Nov", "Déc", "Jan", "Fév", "Mar", "Avr", "Mai", "Juin"] },
}

const navigation = [
  { label: "Tableau de bord", icon: LayoutDashboard },
  { label: "Entreprises", icon: BusFront },
  { label: "Utilisateurs", icon: UsersRound },
  { label: "Trajets & Réservations", icon: TicketCheck },
  { label: "Commissions", icon: CircleDollarSign },
  { label: "Rapports & Analyses", icon: ChartNoAxesCombined },
  { label: "Paramètres", icon: Settings },
]

const navigationPaths = {
  "Tableau de bord": "/",
  Entreprises: "/entreprises",
  Utilisateurs: "/utilisateurs",
  "Trajets & Réservations": "/trajets-reservations",
  Commissions: "/commissions",
  "Rapports & Analyses": "/rapports",
  Paramètres: "/parametres",
}

const navigationLabelsByPath = Object.fromEntries(
  Object.entries(navigationPaths).map(([label, path]) => [path, label]),
)

function formatCurrency(value) {
  return `${new Intl.NumberFormat("fr-FR").format(value)} FCFA`
}

function Trend({ children, neutral = false }) {
  return <span className={`dg-trend${neutral ? " is-neutral" : ""}`}><ArrowUpRight size={13} strokeWidth={2.5} />{children}</span>
}

function CommissionLedger({ companies }) {
  const [query, setQuery] = useState("")
  const [status, setStatus] = useState("Tous")
  const totals = companies.reduce((summary, company) => {
    const net = company.revenue - company.commission
    return {
      gross: summary.gross + company.revenue,
      fee: summary.fee + company.commission,
      paid: summary.paid + (company.settlementStatus === "Versé" ? net : 0),
      pending: summary.pending + (company.settlementStatus !== "Versé" ? net : 0),
    }
  }, { gross: 0, fee: 0, paid: 0, pending: 0 })
  const visibleBookings = bookingCommissions.filter((booking) => {
    const matchesQuery = `${booking.reference} ${booking.company} ${booking.route}`.toLowerCase().includes(query.toLowerCase())
    return matchesQuery && (status === "Tous" || booking.status === status)
  })

  return (
    <section className="dg-commission-page">
      <div className="dg-welcome-row"><div><div className="dg-eyebrow"><span className="dg-live-dot" /> RÈGLEMENTS DES RÉSERVATIONS</div><h1>Commissions & reversements</h1><p>La commission TransportCI est retenue sur chaque réservation avant le reversement du solde à la compagnie.</p></div><span className="dg-fee-rate">Taux illustratif : 10%</span></div>
      <div className="dg-commission-metrics">
        <article><span className="dg-commission-icon gross"><TicketCheck size={18} /></span><div><small>Ventes brutes réservées</small><strong>{formatCurrency(totals.gross)}</strong></div></article>
        <article><span className="dg-commission-icon fee"><CircleDollarSign size={18} /></span><div><small>Commission TransportCI retenue</small><strong>{formatCurrency(totals.fee)}</strong></div></article>
        <article><span className="dg-commission-icon paid"><Check size={18} /></span><div><small>Net déjà reversé aux compagnies</small><strong>{formatCurrency(totals.paid)}</strong></div></article>
        <article><span className="dg-commission-icon pending"><Clock3 size={18} /></span><div><small>Net en attente de reversement</small><strong>{formatCurrency(totals.pending)}</strong></div></article>
      </div>
      <article className="dg-panel dg-commission-companies"><div className="dg-panel-heading"><div><span className="dg-panel-kicker">SYNTHÈSE PAR COMPAGNIE</span><h2>Commission retenue et solde reversé</h2></div></div><div className="dg-commission-table-scroll"><table className="dg-commission-table"><thead><tr><th>Compagnie</th><th>Ventes brutes</th><th>Taux</th><th>Commission TransportCI</th><th>Net compagnie</th><th>Reversement</th></tr></thead><tbody>{companies.map((company) => <tr key={company.name}><td><span className={`dg-company-logo ${company.color}`}>{company.initials}</span><strong>{company.name}</strong></td><td>{formatCurrency(company.revenue)}</td><td>10%</td><td className="dg-commission-fee">− {formatCurrency(company.commission)}</td><td className="dg-commission-net">{formatCurrency(company.revenue - company.commission)}</td><td><span className={`dg-settlement-status${company.settlementStatus !== "Versé" ? " pending" : ""}`}><i />{company.settlementStatus}</span></td></tr>)}</tbody></table></div><p className="dg-commission-formula">Ventes brutes − commission TransportCI = montant net dû à la compagnie. Les taux et montants affichés sont des données de démonstration.</p></article>
      <article className="dg-panel dg-booking-ledger"><div className="dg-panel-heading"><div><span className="dg-panel-kicker">DÉTAIL PAR RÉSERVATION</span><h2>Dernières commissions calculées</h2></div><div className="dg-ledger-controls"><label className="dg-ledger-search"><Search size={14} /><input aria-label="Rechercher une réservation" placeholder="Référence, compagnie, trajet..." value={query} onChange={(event) => setQuery(event.target.value)} /></label><select aria-label="Filtrer le statut de réservation" value={status} onChange={(event) => setStatus(event.target.value)}><option>Tous</option><option>Réglé</option><option>En attente</option></select></div></div><div className="dg-commission-table-scroll"><table className="dg-commission-table dg-booking-table"><thead><tr><th>Réservation</th><th>Compagnie / trajet</th><th>Montant billet</th><th>Commission (10%)</th><th>Net compagnie</th><th>État</th></tr></thead><tbody>{visibleBookings.map((booking) => <tr key={booking.reference}><td><strong>{booking.reference}</strong><small>{booking.date}</small></td><td><strong>{booking.company}</strong><small>{booking.route}</small></td><td>{formatCurrency(booking.gross)}</td><td className="dg-commission-fee">− {formatCurrency(booking.fee)}</td><td className="dg-commission-net">{formatCurrency(booking.net)}</td><td><span className={`dg-settlement-status${booking.status !== "Réglé" ? " pending" : ""}`}><i />{booking.status}</span></td></tr>)}{visibleBookings.length === 0 && <tr><td colSpan="6" className="dg-empty-state">Aucune réservation ne correspond au filtre.</td></tr>}</tbody></table></div></article>
    </section>                                                                                                                                                                                       
  )
}

function RevenueChart({ period }) {
  const chart = chartSets[period]
  const revenuePoints = chart.revenues.split(" ").map((point) => point.split(",").map(Number))
  const areaPoints = `0,164 ${chart.revenues} 440,164`
  return (
    <div className="dg-chart-wrap">
      <div className="dg-chart-ylabels"><span>10 M</span><span>8 M</span><span>6 M</span><span>4 M</span><span>2 M</span><span>0</span></div>
      <div className="dg-chart-plot">
        <svg className="dg-line-chart" viewBox="0 0 440 170" preserveAspectRatio="none" role="img" aria-label={`Évolution des revenus sur ${period}`}>
          <defs>
            <linearGradient id="revenue-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stopColor="#3b72f6" stopOpacity=".2" /><stop offset="100%" stopColor="#3b72f6" stopOpacity="0" /></linearGradient>
            <linearGradient id="commission-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stopColor="#0daf8b" stopOpacity=".15" /><stop offset="100%" stopColor="#0daf8b" stopOpacity="0" /></linearGradient>
          </defs>
          {[12, 42, 72, 102, 132, 162].map((y) => <line key={y} x1="0" x2="440" y1={y} y2={y} className="dg-grid-line" />)}
          <polygon points={areaPoints} fill="url(#revenue-fill)" />
          <polygon points={`0,164 ${chart.commissions} 440,164`} fill="url(#commission-fill)" />
          <polyline points={chart.revenues} className="dg-revenue-line" />
          <polyline points={chart.commissions} className="dg-commission-line" />
          {revenuePoints.map(([x, y]) => <circle key={`revenue-${x}`} cx={x} cy={y} r="3.4" className="dg-revenue-dot" />)}
          {chart.commissions.split(" ").map((point) => {
            const [x, y] = point.split(",").map(Number)
            return <circle key={`commission-${x}`} cx={x} cy={y} r="3" className="dg-commission-dot" />
          })}
        </svg>
        <div className="dg-chart-xlabels">{chart.labels.map((label) => <span key={label}>{label}</span>)}</div>
      </div>
    </div>
  )
}

function DashboardModal({ modal, onClose, onAddCompany, onNavigate }) {
  const [name, setName] = useState("")
  const [email, setEmail] = useState("")
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState("")
  if (!modal) return null
  const isCompany = modal === "Ajouter une entreprise"
  const isUsers = modal === "Gérer les utilisateurs"
  const isReports = modal === "Voir les rapports"
  async function handleCompanySubmit(event) {
    event.preventDefault()
    setError("")
    setSubmitting(true)
    try {
      await onAddCompany(name.trim(), email.trim())
      setName("")
      setEmail("")
      onClose()
    } catch (requestError) {
      setError(requestError.message || "Impossible d’enregistrer l’entreprise.")
    } finally {
      setSubmitting(false)
    }
  }
  return (
    <div className="dg-modal-backdrop" onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
      <section className="dg-modal" role="dialog" aria-modal="true" aria-labelledby="dg-modal-title">
        <button className="dg-icon-button dg-modal-close" onClick={onClose} aria-label="Fermer"><X size={18} /></button>
        <div className="dg-modal-mark"><Plus size={20} /></div>
        <p className="dg-eyebrow">ESPACE ADMINISTRATION</p>
        <h2 id="dg-modal-title">{modal}</h2>
        <p className="dg-modal-copy">
          {isCompany
            ? "Ajoutez un nouveau partenaire transporteur à votre réseau TransportCI."
            : isUsers
            ? "Consultez et gérez les comptes assistants, directeurs et chefs de gare."
            : "Accédez aux synthèses de performance et volumes financiers."}
        </p>
        {isCompany ? (
          <form onSubmit={handleCompanySubmit}>
            <label htmlFor="company-name">Nom de l’entreprise</label>
            <input id="company-name" autoFocus required value={name} onChange={(event) => setName(event.target.value)} placeholder="Ex. Ivoire Express" />
            <label htmlFor="company-email">Adresse e-mail de contact</label>
            <input id="company-email" type="email" value={email} onChange={(event) => setEmail(event.target.value)} placeholder="contact@entreprise.ci" />
            {error && <p className="dg-modal-error" role="alert">{error}</p>}
            <button className="dg-primary-button dg-modal-submit" type="submit" disabled={submitting}>
              <Plus size={16} /> {submitting ? "Enregistrement…" : "Ajouter au réseau"}
            </button>
          </form>
        ) : isUsers ? (
          <button className="dg-primary-button dg-modal-submit" onClick={() => { onClose(); onNavigate("Utilisateurs"); }}><UsersRound size={16} /> Voir les utilisateurs</button>
        ) : isReports ? (
          <button className="dg-primary-button dg-modal-submit" onClick={() => { onClose(); onNavigate("Rapports & Analyses"); }}><FileChartColumnIncreasing size={16} /> Ouvrir les rapports</button>
        ) : (
          <button className="dg-primary-button dg-modal-submit" onClick={onClose}><Check size={16} /> Compris</button>
        )}
      </section>
    </div>
  )
}

export default function SuperAdminDashboard() {
  const navigate = useNavigate()
  const location = useLocation()
  const activeNav = navigationLabelsByPath[location.pathname] || "Tableau de bord"
  const [search, setSearch] = useState("")
  const [period, setPeriod] = useState("30 jours")
  const [modal, setModal] = useState("")
  const [companies, setCompanies] = useState(companiesSeed)
  const [notificationsOpen, setNotificationsOpen] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const [toast, setToast] = useState("")
  const date = new Intl.DateTimeFormat("fr-FR", { weekday: "long", day: "numeric", month: "long", year: "numeric" }).format(new Date())
  const filteredCompanies = useMemo(() => companies.filter((company) => company.name.toLowerCase().includes(search.toLowerCase())), [companies, search])

  useEffect(() => {
    let isMounted = true
    apiRequest('/api/companies', { auth: false })
      .then((data) => {
        if (!isMounted || !Array.isArray(data) || data.length === 0) return
        const mapped = data.map((comp, idx) => ({
          name: comp.name || comp.nom || `Compagnie ${idx + 1}`,
          color: ['blue', 'red', 'ocean', 'gold', 'amber', 'mint'][idx % 6],
          initials: (comp.sigle || comp.name || 'CI').slice(0, 3).toUpperCase(),
          revenue: Number(comp.total_revenue || 0) || Math.floor(Math.random() * 2000000 + 500000),
          commission: Math.round((Number(comp.total_revenue || 0) || 1000000) * 0.1),
          bookings: Number(comp.total_bookings || 0) || Math.floor(Math.random() * 800 + 100),
          trend: "+10%",
          settlementStatus: "Versé",
          email: comp.contact_email || comp.email || "",
        }))
        setCompanies(mapped)
      })
      .catch(() => {
        // Keep initial seeds on error
      })
    return () => { isMounted = false }
  }, [])

  function notify(message) {
    setToast(message)
    window.setTimeout(() => setToast(""), 2600)
  }

  function navigateToSection(label) {
    navigate(navigationPaths[label] || "/", { replace: false })
    setSidebarOpen(false)
  }

  function handleLogout() {
    tokenManager.clearSession()
    try {
      const sessionKeys = [
        'company_name',
        'company_verified',
        'transportci_preview_session',
        'transportci-web-auth',
      ]
      sessionKeys.forEach((key) => {
        localStorage.removeItem(key)
        sessionStorage.removeItem(key)
      })
    } catch (error) {
      console.error('Erreur lors du nettoyage de la session:', error)
    }
    navigate('/login', { replace: true })
  }

  async function addCompany(name, email) {
    const response = await apiRequest('/api/companies', {
      method: 'POST',
      body: { name, email },
    })
    if (response?.success !== true || !response.company_id) {
      throw new Error(response?.message || "Le serveur n’a pas confirmé l’enregistrement de l’entreprise.")
    }
    notify(`${response.company_name || name} a été enregistrée en base de données`)
    setCompanies((current) => [
      { id: response.company_id, name: response.company_name || name, color: "blue", initials: name.slice(0, 3).toUpperCase(), revenue: 0, commission: 0, bookings: 0, trend: "Nouveau", settlementStatus: "À reverser", email },
      ...current,
    ])
  }

  return (
    <div className="dg-app">
      {sidebarOpen && <button className="dg-mobile-scrim" onClick={() => setSidebarOpen(false)} aria-label="Fermer le menu" />}
      <aside className={`dg-sidebar${sidebarOpen ? " is-open" : ""}`}>
        <Link className="dg-brand" to="/">
          <span className="dg-brand-icon" style={{ borderRadius: 7, overflow: 'hidden' }}><img src="/transportci-mark.svg" alt="" aria-hidden="true" style={{ width: '100%', height: '100%', objectFit: 'contain' }} /></span>
          <span><strong>Transport<span>CI</span></strong><small>Le transport, en mouvement.</small></span>
        </Link>
        <div className="dg-admin-identity"><span className="dg-crown">♛</span><div><strong>DIRECTEUR DE L’APPLICATION</strong><span>Super Admin</span></div></div>
        <nav className="dg-navigation" aria-label="Navigation principale">
          <p className="dg-nav-caption">ESPACE DE PILOTAGE</p>
          {navigation.map(({ label, icon: Icon }) => (
            <button
              key={label}
              className={`dg-nav-item${activeNav === label ? " is-active" : ""}`}
              aria-current={activeNav === label ? "page" : undefined}
              onClick={() => navigateToSection(label)}
            >
              <Icon size={17} strokeWidth={2} />
              <span>{label}</span>
              {activeNav === label && <ChevronRight className="dg-nav-chevron" size={15} />}
            </button>
          ))}
        </nav>
        <div className="dg-sidebar-spacer" />
        <div className="dg-mission"><div className="dg-mission-mark"><Command size={17} /></div><strong>Une vision partagée</strong><p>Une plateforme, plusieurs compagnies. Un même cap : le transport ivoirien.</p><span><span className="dg-live-dot" /> Système opérationnel</span></div>
        <button className="dg-logout" onClick={handleLogout}><LogOut size={16} /> Se déconnecter</button>
        <div className="dg-sidebar-foot">TRANSPORTCI <span>·</span> ADMINISTRATION</div>
      </aside>

      <main className="dg-main" id="dashboard">
        <header className="dg-topbar">
          <button className="dg-icon-button dg-mobile-menu" onClick={() => setSidebarOpen(true)} aria-label="Ouvrir le menu"><Menu size={19} /></button>
          <label className="dg-search"><Search size={17} /><input aria-label="Rechercher" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Rechercher une entreprise, un trajet, un utilisateur..." /><kbd>⌘ K</kbd></label>
          <div className="dg-top-actions">
            <div className="dg-popover-anchor">
              <button className={`dg-icon-button dg-bell${notificationsOpen ? " is-selected" : ""}`} aria-label="Notifications" onClick={() => { setNotificationsOpen(!notificationsOpen); setProfileOpen(false) }}><Bell size={18} /><span className="dg-notification-count">3</span></button>
              {notificationsOpen && <div className="dg-popover dg-notifications"><div className="dg-popover-head"><strong>Notifications</strong><span>3 nouvelles</span></div>{activities.slice(0, 3).map((item) => <div className="dg-notification-row" key={item.title}><span className={`dg-activity-icon ${item.tone}`}><item.icon size={15} /></span><span><strong>{item.title}</strong><small>{item.time}</small></span></div>)}<button className="dg-popover-link" onClick={() => { setNotificationsOpen(false); notify("Toutes les notifications sont à jour") }}>Tout marquer comme lu <Check size={13} /></button></div>}
            </div>
            <div className="dg-user-divider" />
            <div className="dg-popover-anchor">
              <button className="dg-profile-button" onClick={() => { setProfileOpen(!profileOpen); setNotificationsOpen(false) }}><span className="dg-avatar">D</span><span className="dg-profile-copy"><strong>Directeur</strong><small>Super Administrateur</small></span><ChevronDown size={15} /></button>
              {profileOpen && <div className="dg-popover dg-profile-menu"><strong>David Kouassi</strong><span>Administrateur principal</span><button onClick={() => { setProfileOpen(false); navigateToSection("Paramètres") }}><Settings size={15} /> Paramètres du compte</button><button onClick={handleLogout}><LogOut size={15} /> Se déconnecter</button></div>}
            </div>
          </div>
        </header>

        <div className="dg-content">
          {activeNav === "Commissions" ? (
            <CommissionLedger companies={companies} />
          ) : activeNav === "Entreprises" ? (
            <section className="dg-panel dg-companies-page" style={{ padding: '24px' }}>
              <div className="dg-welcome-row">
                <div>
                  <div className="dg-eyebrow"><span className="dg-live-dot" /> COMPAGNIES PARTENAIRES</div>
                  <h1>Gestion des entreprises de transport ({companies.length})</h1>
                  <p>Supervisez l’ensemble des compagnies de bus agréées et connectées au réseau national TransportCI.</p>
                </div>
                <button className="dg-primary-button" onClick={() => setModal("Ajouter une entreprise")}><Plus size={16} /> Ajouter une entreprise</button>
              </div>
              <div className="dg-table-scroll" style={{ marginTop: '20px' }}>
                <table className="dg-company-table">
                  <thead>
                    <tr><th>#</th><th>Entreprise</th><th>Ventes brutes</th><th>Commission (10%)</th><th>Réservations</th><th>Statut</th><th>Contact</th></tr>
                  </thead>
                  <tbody>
                    {filteredCompanies.map((company, index) => (
                      <tr key={`${company.name}-${index}`}>
                        <td className="dg-rank">{String(index + 1).padStart(2, "0")}</td>
                        <td><span className={`dg-company-logo ${company.color}`}>{company.initials}</span><strong>{company.name}</strong></td>
                        <td>{formatCurrency(company.revenue)}</td>
                        <td className="dg-commission-fee">{formatCurrency(company.commission)}</td>
                        <td>{new Intl.NumberFormat("fr-FR").format(company.bookings)}</td>
                        <td><span className="dg-settlement-status"><i />{company.settlementStatus}</span></td>
                        <td><small style={{ color: '#64748B' }}>{company.email || 'direction@compagnie.ci'}</small></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </section>
          ) : activeNav === "Utilisateurs" ? (
            <section className="dg-panel" style={{ padding: '24px' }}>
              <div className="dg-welcome-row">
                <div>
                  <div className="dg-eyebrow"><span className="dg-live-dot" /> GESTION DES ACCÈS</div>
                  <h1>Rôles et utilisateurs de la plateforme</h1>
                  <p>Vue d’ensemble des niveaux hiérarchiques et des comptes actifs sur TransportCI.</p>
                </div>
              </div>
              <div className="dg-table-scroll" style={{ marginTop: '20px' }}>
                <table className="dg-company-table">
                  <thead>
                    <tr><th>Rôle</th><th>Niveau d’accès</th><th>Périmètre</th><th>Missions principales</th><th>État</th></tr>
                  </thead>
                  <tbody>
                    <tr><td><strong>Super Admin (Assistant)</strong></td><td>Niveau 1 · Global</td><td>Toute la Côte d’Ivoire</td><td>Création de compagnies, régulation globale, reversements</td><td><span className="dg-settlement-status"><i />Actif</span></td></tr>
                    <tr><td><strong>Directeur Compagnie</strong></td><td>Niveau 2 · Compagnie</td><td>Sa compagnie</td><td>Gestion de la flotte, villes, gares, admins</td><td><span className="dg-settlement-status"><i />Actif</span></td></tr>
                    <tr><td><strong>Admin de Ville</strong></td><td>Niveau 3 · Ville</td><td>Sa ville de rattachement</td><td>Supervision des gares locales, chefs de gare</td><td><span className="dg-settlement-status"><i />Actif</span></td></tr>
                    <tr><td><strong>Chef de Gare</strong></td><td>Niveau 4 · Gare</td><td>Sa gare locale</td><td>Création des départs, gestion des cars et caisse</td><td><span className="dg-settlement-status"><i />Actif</span></td></tr>
                    <tr><td><strong>Guichetier / Contrôleur</strong></td><td>Niveau 5 · Terrain</td><td>Sa gare / Mobile</td><td>Vente au guichet, scan QR des billets à bord</td><td><span className="dg-settlement-status"><i />Actif</span></td></tr>
                  </tbody>
                </table>
              </div>
            </section>
          ) : activeNav === "Trajets & Réservations" ? (
            <section className="dg-panel" style={{ padding: '24px' }}>
              <div className="dg-welcome-row">
                <div>
                  <div className="dg-eyebrow"><span className="dg-live-dot" /> TRANSACTIONS EN DIRECT</div>
                  <h1>Flux des trajets et réservations</h1>
                  <p>Historique des billets émis et des liaisons interurbaines opérées par les compagnies.</p>
                </div>
              </div>
              <div className="dg-table-scroll" style={{ marginTop: '20px' }}>
                <table className="dg-company-table dg-booking-table">
                  <thead>
                    <tr><th>Référence</th><th>Compagnie & Trajet</th><th>Montant brut</th><th>Commission (10%)</th><th>Net reversé</th><th>État</th></tr>
                  </thead>
                  <tbody>
                    {bookingCommissions.map((booking) => (
                      <tr key={booking.reference}>
                        <td><strong>{booking.reference}</strong><small>{booking.date}</small></td>
                        <td><strong>{booking.company}</strong><small>{booking.route}</small></td>
                        <td>{formatCurrency(booking.gross)}</td>
                        <td className="dg-commission-fee">− {formatCurrency(booking.fee)}</td>
                        <td className="dg-commission-net">{formatCurrency(booking.net)}</td>
                        <td><span className={`dg-settlement-status${booking.status !== "Réglé" ? " pending" : ""}`}><i />{booking.status}</span></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </section>
          ) : activeNav === "Rapports & Analyses" ? (
            <section className="dg-panel" style={{ padding: '24px' }}>
              <div className="dg-welcome-row">
                <div>
                  <div className="dg-eyebrow"><span className="dg-live-dot" /> RAPPORTS FINANCIERS</div>
                  <h1>Analyses et performances du réseau</h1>
                  <p>Évolution des volumes bruts et commissions perçues au fil du temps.</p>
                </div>
                <label className="dg-period-select"><span className="sr-only">Période</span><select value={period} onChange={(e) => setPeriod(e.target.value)}>{Object.keys(chartSets).map((p) => <option key={p}>{p}</option>)}</select><ChevronDown size={13} /></label>
              </div>
              <div style={{ marginTop: '20px' }}>
                <RevenueChart period={period} />
              </div>
            </section>
          ) : activeNav === "Paramètres" ? (
            <section className="dg-panel" style={{ padding: '24px' }}>
              <div className="dg-welcome-row">
                <div>
                  <div className="dg-eyebrow"><span className="dg-live-dot" /> CONFIGURATION</div>
                  <h1>Paramètres généraux de la plateforme</h1>
                  <p>Règles de commissionnement, sécurité et politique de reversement.</p>
                </div>
              </div>
              <div style={{ marginTop: '24px', display: 'grid', gap: '16px', maxWidth: '640px' }}>
                <div style={{ padding: '16px', background: '#F8FAFC', borderRadius: '12px', border: '1px solid #E2E8F0' }}>
                  <strong style={{ display: 'block', fontSize: '14px', color: '#0F172A' }}>Taux de commission standard</strong>
                  <span style={{ fontSize: '13px', color: '#64748B' }}>10% prélevés automatiquement sur chaque billet vendu via l’application passager.</span>
                </div>
                <div style={{ padding: '16px', background: '#F8FAFC', borderRadius: '12px', border: '1px solid #E2E8F0' }}>
                  <strong style={{ display: 'block', fontSize: '14px', color: '#0F172A' }}>Fréquence de reversement aux compagnies</strong>
                  <span style={{ fontSize: '13px', color: '#64748B' }}>Règlement hebdomadaire (chaque lundi ouvré) par virement bancaire ou mobile money entreprise.</span>
                </div>
                <div style={{ padding: '16px', background: '#F8FAFC', borderRadius: '12px', border: '1px solid #E2E8F0' }}>
                  <strong style={{ display: 'block', fontSize: '14px', color: '#0F172A' }}>Validation des billets par QR code</strong>
                  <span style={{ fontSize: '13px', color: '#64748B' }}>Chiffrement AES et horodatage dynamique pour empêcher toute fraude ou double utilisation.</span>
                </div>
              </div>
            </section>
          ) : (
            <>
              <section className="dg-welcome-row"><div><div className="dg-eyebrow"><span className="dg-live-dot" /> VUE D’ENSEMBLE</div><h1>Bonjour David <span className="dg-wave">✋</span></h1><p>Voici un aperçu de l’activité de votre plateforme TransportCI.</p></div><div className="dg-date"><CalendarDays size={15} /><span>{date}</span></div></section>

              <section className="dg-metrics" aria-label="Indicateurs clés">
                <article className="dg-metric-card"><div className="dg-metric-top"><span className="dg-metric-icon mint"><CircleDollarSign size={19} /></span><button className="dg-card-menu" aria-label="Options volume réservé" onClick={() => navigateToSection("Commissions")}><Ellipsis size={17} /></button></div><p>Volume brut des réservations</p><strong className="dg-metric-value">12 450 000 <small>FCFA</small></strong><div className="dg-metric-foot"><Trend>+12%</Trend><span>par rapport au mois dernier</span></div></article>
                <article className="dg-metric-card"><div className="dg-metric-top"><span className="dg-metric-icon blue"><CreditCard size={19} /></span><button className="dg-card-menu" aria-label="Options commissions" onClick={() => navigateToSection("Commissions")}><Ellipsis size={17} /></button></div><p>Commissions TransportCI retenues</p><strong className="dg-metric-value">1 245 000 <small>FCFA</small></strong><div className="dg-metric-foot"><Trend>+18%</Trend><span>sur les réservations du mois</span></div></article>
                <article className="dg-metric-card"><div className="dg-metric-top"><span className="dg-metric-icon amber"><BusFront size={19} /></span><button className="dg-card-menu" aria-label="Options entreprises" onClick={() => navigateToSection("Entreprises")}><Ellipsis size={17} /></button></div><p>Entreprises partenaires</p><strong className="dg-metric-value">{companies.length}</strong><div className="dg-metric-foot"><Trend neutral>+2</Trend><span>ce mois</span></div></article>
                <article className="dg-metric-card"><div className="dg-metric-top"><span className="dg-metric-icon violet"><TicketCheck size={19} /></span><button className="dg-card-menu" aria-label="Options réservations" onClick={() => navigateToSection("Trajets & Réservations")}><Ellipsis size={17} /></button></div><p>Réservations totales</p><strong className="dg-metric-value">8 732</strong><div className="dg-metric-foot"><Trend>+24%</Trend><span>par rapport au mois dernier</span></div></article>
              </section>

              <section className="dg-middle-grid">
                <article className="dg-panel dg-revenue-panel"><div className="dg-panel-heading"><div><span className="dg-panel-kicker">PERFORMANCE</span><h2>Réservations brutes & commissions</h2></div><div className="dg-chart-tools"><div className="dg-chart-legend"><span><i className="legend-revenue" /> Réservations</span><span><i className="legend-commission" /> Commission TransportCI</span></div><label className="dg-period-select"><span className="sr-only">Période du graphique</span><select value={period} onChange={(event) => setPeriod(event.target.value)}>{Object.keys(chartSets).map((option) => <option key={option}>{option}</option>)}</select><ChevronDown size={13} /></label></div></div><RevenueChart period={period} /><div className="dg-chart-summary"><span><i className="legend-revenue" /> Volume brut <strong>12,45 M</strong></span><span><i className="legend-commission" /> Commission retenue <strong>1,24 M</strong></span><span className="dg-chart-change"><ArrowUpRight size={14} /> 12,8%</span></div></article>

                <article className="dg-panel dg-breakdown-panel"><div className="dg-panel-heading"><div><span className="dg-panel-kicker">PARTENAIRES</span><h2>Répartition des revenus</h2></div><button className="dg-icon-button dg-small-more" aria-label="Plus d’options" onClick={() => navigateToSection("Entreprises")}><Ellipsis size={18} /></button></div><div className="dg-donut-zone"><div className="dg-donut"><div className="dg-donut-label"><strong>12,45 M</strong><span>FCFA</span></div></div></div><div className="dg-legend-list"><div><i className="dot-utb" />UTB<span>32%</span></div><div><i className="dot-ctm" />CTM<span>24%</span></div><div><i className="dot-ocean" />Océan Bus<span>18%</span></div><div><i className="dot-trans" />Trans Ivoirien<span>14%</span></div><div><i className="dot-other" />Autres<span>12%</span></div></div></article>

                <div className="dg-right-column"><article className="dg-panel dg-quick-panel"><div className="dg-panel-heading"><div><span className="dg-panel-kicker">RACCOURCIS</span><h2>Actions rapides</h2></div></div><button className="dg-quick-action primary" onClick={() => setModal("Ajouter une entreprise")}><Plus size={16} />Ajouter une entreprise<ChevronRight size={15} /></button><button className="dg-quick-action" onClick={() => navigateToSection("Utilisateurs")}><UsersRound size={16} />Gérer les utilisateurs<ChevronRight size={15} /></button><button className="dg-quick-action" onClick={() => navigateToSection("Rapports & Analyses")}><FileChartColumnIncreasing size={16} />Voir les rapports<ChevronRight size={15} /></button><button className="dg-quick-action" onClick={() => navigateToSection("Paramètres")}><Settings size={16} />Paramètres<ChevronRight size={15} /></button></article>

                <article className="dg-panel dg-activity-panel"><div className="dg-panel-heading"><div><span className="dg-panel-kicker">EN DIRECT</span><h2>Activité récente</h2></div><button className="dg-text-link" onClick={() => notify("Vous consultez les activités récentes")}>Voir tout <ChevronRight size={13} /></button></div><div className="dg-activity-list">{activities.map(({ icon: Icon, tone, title, detail, time }) => <button className="dg-activity-row" key={title} onClick={() => notify(`${title} · ${detail}`)}><span className={`dg-activity-icon ${tone}`}><Icon size={15} /></span><span className="dg-activity-copy"><strong>{title}</strong><small>{detail}</small></span><time>{time}</time></button>)}</div></article></div>
              </section>

              <section className="dg-panel dg-companies-panel"><div className="dg-panel-heading"><div><span className="dg-panel-kicker">RÉSEAU PARTENAIRE</span><h2>Top entreprises par chiffre d’affaires</h2></div><div className="dg-table-head-actions"><span className="dg-result-count">{filteredCompanies.length} entreprises</span><button className="dg-text-link" onClick={() => navigateToSection("Entreprises")}>Voir tout <ChevronRight size={13} /></button></div></div><div className="dg-table-scroll"><table className="dg-company-table"><thead><tr><th>#</th><th>Entreprise</th><th>Ventes brutes</th><th>Commission TransportCI</th><th>Réservations</th><th>Tendance</th></tr></thead><tbody>{filteredCompanies.slice(0, 5).map((company, index) => <tr key={`${company.name}-${index}`}><td className="dg-rank">{String(index + 1).padStart(2, "0")}</td><td><span className={`dg-company-logo ${company.color}`}>{company.initials}</span><strong>{company.name}</strong></td><td>{formatCurrency(company.revenue)}</td><td>{formatCurrency(company.commission)}</td><td>{new Intl.NumberFormat("fr-FR").format(company.bookings)}</td><td>{company.trend === "Nouveau" ? <span className="dg-new-tag">Nouveau</span> : <span className="dg-table-trend"><ArrowUpRight size={13} />{company.trend}</span>}</td></tr>)}{filteredCompanies.length === 0 && <tr><td colSpan="6" className="dg-empty-state"><Search size={17} />Aucune entreprise ne correspond à « {search} ».</td></tr>}</tbody></table></div><div className="dg-table-footer"><span>Affichage de <strong>{Math.min(filteredCompanies.length, 5)}</strong> sur <strong>{filteredCompanies.length}</strong> entreprises</span><button onClick={() => setSearch("")} disabled={!search}>Effacer la recherche <X size={13} /></button></div></section>
            </>
          )}
          <footer className="dg-footer"><span>© 2026 TransportCI</span><span><i className="dg-live-dot" /> Tous les systèmes sont opérationnels</span><button onClick={() => notify("Version TransportCI Admin 1.0.0")}>Admin v1.0.0</button></footer>
        </div>
      </main>

      <DashboardModal modal={modal} onClose={() => setModal("")} onAddCompany={addCompany} onNavigate={navigateToSection} />
      {toast && <div className="dg-toast"><span><Check size={15} /></span>{toast}<button aria-label="Fermer" onClick={() => setToast("")}><X size={14} /></button></div>}
    </div>
  )
}