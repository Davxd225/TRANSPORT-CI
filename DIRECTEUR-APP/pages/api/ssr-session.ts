import type { NextApiRequest, NextApiResponse } from 'next';
import { TLSSocket } from 'node:tls';

function isSameOriginRequest(req: NextApiRequest) {
  const origin = req.headers.origin;
  const forwardedHost = req.headers['x-forwarded-host'];
  const host = (Array.isArray(forwardedHost) ? forwardedHost[0] : forwardedHost) || req.headers.host;
  const forwardedProtocol = req.headers['x-forwarded-proto'];
  const protocol = (Array.isArray(forwardedProtocol) ? forwardedProtocol[0] : forwardedProtocol)
    || (req.socket instanceof TLSSocket ? 'https' : 'http');

  return typeof origin === 'string' && typeof host === 'string' && origin === `${protocol}://${host}`;
}

export default function handler(req: NextApiRequest, res: NextApiResponse) {
  if (!isSameOriginRequest(req)) {
    res.status(403).json({ message: 'Origine de requête invalide.' });
    return;
  }

  const forwardedProtocol = req.headers['x-forwarded-proto'];
  const protocol = (Array.isArray(forwardedProtocol) ? forwardedProtocol[0] : forwardedProtocol)
    || (req.socket instanceof TLSSocket ? 'https' : 'http');
  const secure = protocol === 'https'
    ? '; Secure'
    : '';

  if (req.method === 'POST') {
    const token = req.body?.token;
    if (typeof token !== 'string' || token.length < 20 || token.length > 8192) {
      res.status(400).json({ message: 'Jeton de session invalide.' });
      return;
    }

    res.setHeader(
      'Set-Cookie',
      `transportci_ssr_token=${encodeURIComponent(token)}; Path=/; Max-Age=3600; HttpOnly; SameSite=Lax${secure}`,
    );
    res.status(204).end();
    return;
  }

  if (req.method === 'DELETE') {
    res.setHeader(
      'Set-Cookie',
      `transportci_ssr_token=; Path=/; Max-Age=0; HttpOnly; SameSite=Lax${secure}`,
    );
    res.status(204).end();
    return;
  }

  res.setHeader('Allow', 'POST, DELETE');
  res.status(405).json({ message: 'Méthode non autorisée.' });
}
