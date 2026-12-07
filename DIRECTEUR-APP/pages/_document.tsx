import type { ReactElement } from 'react';
import { Html, Head, Main, NextScript } from 'next/document';

export default function Document(): ReactElement {
  return (
    <Html lang="fr">
      <Head>
        <meta name="theme-color" content="#F8F9F2" />
        <meta name="description" content="Espace de gestion de votre compagnie TransportCI." />
        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png" />
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
      </Head>
      <body>
        <Main />
        <NextScript />
      </body>
    </Html>
  );
}
