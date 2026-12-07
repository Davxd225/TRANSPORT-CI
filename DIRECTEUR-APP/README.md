# TransportCI Director Dashboard

The company and station dashboards now run through Next.js. Existing dashboard
screens and client-side navigation remain in `src/`; the Next.js catch-all page
provides server-rendered dashboard entry content and requests company summary
statistics from the PHP API when a valid session is available.

## Run locally

1. Copy `.env.example` to `.env.local` and set `NEXT_PUBLIC_API_URL` to the
   PHP API URL, for example:

   ```env
   NEXT_PUBLIC_API_URL=http://localhost/TransportCI/public/index.php?url=
   ```

2. Install dependencies and start Next.js:

   ```bash
   npm install
   npm run dev
   ```

3. Open `http://localhost:3000`.

Use `npm run build` followed by `npm start` for a production build. `npm run
lint` runs Oxlint.

## Server rendering and sessions

On each request, `pages/[[...slug]].jsx` uses `getServerSideProps` to load
`api/company/dashboard` from the PHP API. The API verifies the bearer token
before returning scoped dashboard totals. The token is mirrored into an
HttpOnly, SameSite cookie by `pages/api/ssr-session.js`; it is not exposed in
the page props. The existing browser dashboard remains interactive after the
server-rendered entry content hydrates.

Configure the API URL with the `NEXT_PUBLIC_API_URL` name (formerly
`VITE_API_URL`) in `.env.local` and in the production environment.
