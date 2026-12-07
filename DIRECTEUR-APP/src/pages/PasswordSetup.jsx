import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { ArrowRight, CheckCircle2, KeyRound, LoaderCircle, Mail, ShieldAlert } from 'lucide-react';
import { apiRequest } from '../services/api';

export default function PasswordSetup() {
  const [searchParams] = useSearchParams();
  const token = searchParams.get('token') || '';
  const [status, setStatus] = useState(token ? 'checking' : 'invalid');
  const [invitee, setInvitee] = useState(null);
  const [password, setPassword] = useState('');
  const [passwordConfirm, setPasswordConfirm] = useState('');
  const [error, setError] = useState('');
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (!token) return undefined;

    let active = true;
    apiRequest(`/api/auth/verify-reset-token?token=${encodeURIComponent(token)}`, { auth: false })
      .then((response) => {
        if (active) {
          setInvitee(response.data);
          setStatus('ready');
        }
      })
      .catch((requestError) => {
        if (active) {
          setError(requestError.message || 'Ce lien est invalide ou expiré.');
          setStatus('invalid');
        }
      });

    return () => {
      active = false;
    };
  }, [token]);

  async function handleSubmit(event) {
    event.preventDefault();
    setError('');

    if (password.length < 8) {
      setError('Le mot de passe doit contenir au moins 8 caractères.');
      return;
    }
    if (password !== passwordConfirm) {
      setError('Les deux mots de passe ne correspondent pas.');
      return;
    }

    setSubmitting(true);
    try {
      await apiRequest('/api/auth/set-password', {
        method: 'POST',
        auth: false,
        body: { token, password, password_confirm: passwordConfirm },
      });
      setStatus('complete');
    } catch (requestError) {
      setError(requestError.message || 'Impossible de définir le mot de passe.');
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <main className="password-setup-page">
      <section className="password-setup-panel" aria-live="polite">
        <Link to="/login" className="password-setup-brand" aria-label="Transport CI">
          <img src="/transportci-logo.svg" alt="" className="h-[72px] w-[170px] object-contain object-left" />
        </Link>

        {status === 'checking' && (
          <div className="password-setup-state">
            <LoaderCircle className="password-setup-spinner" size={28} aria-hidden="true" />
            <h1>Vérification de l’invitation</h1>
            <p>Nous vérifions que ce lien est encore valide.</p>
          </div>
        )}

        {status === 'ready' && (
          <>
            <div className="password-setup-icon"><KeyRound size={21} /></div>
            <p className="password-setup-eyebrow">ACTIVATION DU COMPTE</p>
            <h1>Choisissez votre mot de passe</h1>
            <p className="password-setup-intro">
              Bonjour {invitee?.first_name}, définissez un mot de passe pour activer votre accès.
            </p>
            <div className="password-setup-email"><Mail size={16} />{invitee?.email}</div>

            {error && <p className="password-setup-error" role="alert">{error}</p>}

            <form className="password-setup-form" onSubmit={handleSubmit}>
              <label htmlFor="new-password">Nouveau mot de passe</label>
              <input
                id="new-password"
                type="password"
                autoComplete="new-password"
                minLength={8}
                required
                value={password}
                onChange={(event) => setPassword(event.target.value)}
              />
              <label htmlFor="confirm-password">Confirmer le mot de passe</label>
              <input
                id="confirm-password"
                type="password"
                autoComplete="new-password"
                minLength={8}
                required
                value={passwordConfirm}
                onChange={(event) => setPasswordConfirm(event.target.value)}
              />
              <p className="password-setup-hint">8 caractères minimum</p>
              <button type="submit" disabled={submitting}>
                {submitting ? 'Activation en cours…' : 'Activer mon compte'}
                {!submitting && <ArrowRight size={17} />}
              </button>
            </form>
          </>
        )}

        {status === 'complete' && (
          <div className="password-setup-state password-setup-success">
            <CheckCircle2 size={34} aria-hidden="true" />
            <p className="password-setup-eyebrow">COMPTE ACTIVÉ</p>
            {invitee?.role && invitee.role !== 'client' ? (
              <>
                <h1>Votre accès professionnel est prêt</h1>
                <p>Le compte de {invitee?.email} est activé. Ouvrez l’application TransportCI pour accéder à l’espace réservé à votre rôle.</p>
                <a className="password-setup-link" href="transportcimobile://staff-login">
                  Ouvrir l’espace professionnel <ArrowRight size={16} />
                </a>
              </>
            ) : (
              <>
                <h1>Votre accès est prêt</h1>
                <p>Le mot de passe de {invitee?.email} a été défini. La session de la personne qui vous a invité n’a pas été modifiée.</p>
                <Link
                  className="password-setup-link"
                  to="/login"
                  state={{ invitee: {
                    first_name: invitee?.first_name,
                    last_name: invitee?.last_name,
                    email: invitee?.email,
                  } }}
                >
                  Aller à la connexion <ArrowRight size={16} />
                </Link>
              </>
            )}
          </div>
        )}

        {status === 'invalid' && (
          <div className="password-setup-state password-setup-invalid">
            <ShieldAlert size={34} aria-hidden="true" />
            <p className="password-setup-eyebrow">INVITATION INDISPONIBLE</p>
            <h1>Ce lien ne peut pas être utilisé</h1>
            <p>{error || 'Le lien est absent, invalide ou a expiré. Demandez une nouvelle invitation à votre responsable.'}</p>
            <Link className="password-setup-link" to="/login">Retour à la connexion <ArrowRight size={16} /></Link>
          </div>
        )}
      </section>
    </main>
  );
}